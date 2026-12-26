<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

const LAUNCH_GROUPS = [
    'screening'=>'รอบคัดกรอง',
    'appointment'=>'ขอนัดตรวจ',
    'callback'=>'ฝากเบอร์ติดต่อกลับ',
    'demo'=>'คิวทดสอบ',
];

function launchSettings(PDO $db, bool $lock=false): array
{
    return $db->query('SELECT starts_on,revision FROM anemia_project_start WHERE id=1'.($lock?' FOR UPDATE':''))->fetch(PDO::FETCH_ASSOC);
}

function launchCounts(PDO $db, ?string $date): array
{
    $counts = array_fill_keys(array_keys(LAUNCH_GROUPS), 0);
    $before = $date ? ' AND submitted_at < ?' : '';
    $params = $date ? [$date] : [];
    $query = $db->prepare("SELECT COUNT(*) FROM anemia_draft_activity WHERE event_name='start'".($date?' AND started_on < ?':''));
    $query->execute($params);
    $counts['screening'] = (int)$query->fetchColumn();
    $query = $db->prepare("SELECT request_kind,COUNT(*) FROM anemia_contact_queue WHERE request_kind IN ('appointment','callback')$before GROUP BY request_kind");
    $query->execute($params);
    foreach ($query->fetchAll(PDO::FETCH_KEY_PAIR) as $kind=>$count) $counts[$kind]=(int)$count;
    $query = $db->prepare("SELECT COUNT(*) FROM anemia_contact_demo_queue WHERE 1=1$before");
    $query->execute($params);
    $counts['demo'] = (int)$query->fetchColumn();
    return $counts;
}

function launchZipAvailable(): bool
{
    return class_exists(ZipArchive::class) && method_exists(ZipArchive::class,'isEncryptionMethodSupported')
        && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256);
}

// Read the same rows in the same order for export and for the locked comparison before removal.
function launchSnapshot(PDO $db, string $group, string $date, bool $lock): array
{
    $read = static function (string $sql, array $params) use ($db,$lock): array {
        $query = $db->prepare($sql.($lock?' FOR UPDATE':''));
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    };
    if ($group === 'screening') {
        $rows = $read('SELECT * FROM anemia_draft_activity WHERE started_on < ? ORDER BY round_id,event_name',[$date]);
        return ['anemia_draft_activity'=>$rows];
    }
    $demo = $group === 'demo';
    $queue = $demo ? 'anemia_contact_demo_queue' : 'anemia_contact_queue';
    $where = 'q.submitted_at < ?'.($demo?'':' AND q.request_kind=?');
    $params = $demo ? [$date] : [$date,$group];
    $tables = [$queue=>$read("SELECT q.* FROM $queue q WHERE $where ORDER BY q.receipt",$params)];
    $related = ['anemia_request_history'=>'id','anemia_request_confirmation'=>'receipt'];
    if (!$demo && $db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='anemia_line_delivery'")->fetchColumn()) {
        $related['anemia_line_delivery']='receipt';
    }
    foreach ($related as $table=>$key) {
        $tables[$table]=$read("SELECT r.* FROM $table r JOIN $queue q ON q.receipt=r.receipt WHERE $where ORDER BY r.$key",$params);
    }
    return $tables;
}

function launchArchive(string $json, string $password): string
{
    if (!launchZipAvailable()) throw new DomainException('โฮสต์ต้องเปิด PHP Zip ที่รองรับ AES-256 ก่อนสำรองข้อมูล');
    if (!preg_match('/^.{12,}$/usD',$password) || strlen($password)>256 || trim($password)==='' || str_contains($password,"\0")) {
        throw new DomainException('กรุณาตั้งรหัสผ่านไฟล์สำรองอย่างน้อย 12 ตัวอักษร');
    }
    $path = tempnam(sys_get_temp_dir(),'anemia-launch-');
    if (!$path) throw new RuntimeException('Temporary storage unavailable');
    try {
        $zip = new ZipArchive();
        if ($zip->open($path,ZipArchive::OVERWRITE)!==true ||
            !$zip->addFromString('records.json',$json) ||
            !$zip->setEncryptionName('records.json',ZipArchive::EM_AES_256,$password) ||
            !$zip->close()) throw new RuntimeException('Archive write failed');
        if ($zip->open($path)!==true || !$zip->setPassword($password) ||
            $zip->getFromName('records.json')!==$json) throw new RuntimeException('Archive verification failed');
        $zip->close();
        $bytes = file_get_contents($path);
        if (!$bytes) throw new RuntimeException('Archive read failed');
        return $bytes;
    } finally {
        unset($zip);
        unlink($path);
    }
}

function removeLaunchRows(PDO $db, array $tables): void
{
    // Delete by the exact primary keys in the verified archive, children before parents.
    foreach (array_reverse($tables,true) as $table=>$rows) {
        $keys = match ($table) {
            'anemia_draft_activity'=>['round_id','event_name'],
            'anemia_request_history'=>['id'],
            'anemia_contact_queue','anemia_contact_demo_queue','anemia_request_confirmation','anemia_line_delivery'=>['receipt'],
        };
        $filter = implode('=? AND ',$keys).'=?';
        $delete = $db->prepare("DELETE FROM $table WHERE $filter");
        foreach ($rows as $row) {
            $delete->execute(array_map(static fn($key)=>$row[$key],$keys));
            if ($delete->rowCount()!==1) throw new RuntimeException('Launch data changed');
        }
    }
}

function handleProjectLaunch(PDO $db, array $identity, array $input): never
{
    if (($identity['role']??null)!=='account_admin' || ($identity['username']??null)!=='admin') {
        http_response_code(403);
        exit('เฉพาะผู้ดูแลระบบหลัก');
    }
    $action = $input['launch_action'];
    try {
        usageAuditEnsure($db);
        $db->beginTransaction();
        $project = launchSettings($db,true);
        if (($input['revision']??null)!==(string)$project['revision']) {
            throw new DomainException('วันเริ่มนับสถิติเปลี่ยนแล้ว กรุณาตรวจสอบอีกครั้ง');
        }
        if ($action==='date') {
            $value=$input['starts_on']??null;
            if (!is_string($value) || ($value!=='' && (!preg_match('/^20\d\d-\d\d-\d\d$/D',$value) ||
                !checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))))) {
                throw new DomainException('กรุณาตรวจสอบวันเริ่มนับสถิติ');
            }
            $db->prepare('UPDATE anemia_project_start SET starts_on=?,revision=revision+1 WHERE id=1')->execute([$value===''?null:$value]);
            usageAuditWrite($db,$identity,'data-change','project-start-'.($value?:'all'));
            $db->commit();
            unset($_SESSION['launch_backup']);
            $_SESSION['launch_notice']=['ok'=>true,'text'=>'บันทึกช่วงนับสถิติแล้ว ข้อมูลเดิมยังอยู่ครบ'];
        } else {
            $group=$input['group']??'';
            $date=$project['starts_on'];
            if (!in_array($action,['backup','verify','clear'],true) || !is_string($group) || !isset(LAUNCH_GROUPS[$group]) ||
                !$date || $date>date('Y-m-d')) throw new DomainException('ตรวจสอบประเภทข้อมูลและวันเริ่มโครงการ');
            if ($action!=='backup') {
                $proof=$_SESSION['launch_backup']??[];
                if (($proof['until']??0)<time() || $proof['group']!==$group || $proof['revision']!==$input['revision'] ||
                    !is_string($input['digest']??null) || !hash_equals($proof['digest'],$input['digest']) ||
                    ($action==='clear' && (empty($proof['verified']) || ($input['confirm_launch']??null)!=='ล้างข้อมูล'))) {
                    throw new DomainException('กรุณาเลือกไฟล์สำรองล่าสุดของประเภทนี้และพิมพ์ยืนยัน หากเกิน 30 นาทีให้สำรองใหม่');
                }
            }
            if ($action==='verify') {
                $db->commit();
                header('Content-Type: application/json; charset=utf-8');
                $_SESSION['launch_backup']['verified']=true;
                echo json_encode($proof['summary'],JSON_THROW_ON_ERROR);
                exit;
            }
            $tables=launchSnapshot($db,$group,$date,$action==='clear');
            if (!reset($tables)) throw new DomainException('ไม่มีข้อมูลประเภทนี้ก่อนวันเริ่มโครงการ');
            $json=json_encode(['format'=>1,'before'=>$date,'group'=>$group,'tables'=>$tables],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $checksum=hash('sha256',$json);
            if ($action==='backup') {
                $password=$input['archive_password']??null;
                if (!is_string($password) || $password!==($input['repeat_password']??null)) throw new DomainException('รหัสผ่านไฟล์สำรองทั้งสองช่องต้องตรงกัน');
                $summary=count(reset($tables));
                if ($group==='screening') {
                    $summary=0;
                    foreach ($tables['anemia_draft_activity'] as $event) {
                        if ($event['event_name']==='start') $summary++;
                    }
                }
                $db->commit();
                $bytes=launchArchive($json,$password);
                usageAuditWrite($db,$identity,'data-change',"project-backup-$group-$date");
                $_SESSION['launch_backup']=['group'=>$group,'revision'=>$input['revision'],'until'=>time()+1800,
                    'summary'=>['label'=>LAUNCH_GROUPS[$group],'count'=>$summary,'rows'=>array_map('count',$tables)],
                    'digest'=>hash('sha256',$bytes),'checksum'=>$checksum];
                session_write_close();
                header('Content-Type: application/zip');
                header("Content-Disposition: attachment; filename=anemia-$group-before-$date.zip");
                echo $bytes;
                exit;
            }
            if (!hash_equals($proof['checksum'],$checksum)) throw new DomainException('ข้อมูลเปลี่ยนหลังสำรอง กรุณาตรวจยอดและสำรองใหม่');
            unset($json);
            removeLaunchRows($db,$tables);
            usageAuditWrite($db,$identity,'data-change',"project-clear-$group-$date");
            $db->commit();
            unset($_SESSION['launch_backup']);
            $_SESSION['launch_notice']=['ok'=>true,'text'=>'ล้างข้อมูลเฉพาะประเภท '.LAUNCH_GROUPS[$group].' ก่อนวันเริ่มโครงการแล้ว'];
        }
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        if (!$error instanceof DomainException) error_log('Anemia launch: '.get_class($error));
        if ($action==='verify') {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error'=>'กรุณาเลือกไฟล์สำรองล่าสุดให้ตรงกับประเภทที่เลือก หรือสำรองใหม่หากเกิน 30 นาที'],JSON_THROW_ON_ERROR);
            exit;
        }
        $_SESSION['launch_notice']=['ok'=>false,'text'=>$error instanceof DomainException?$error->getMessage():'ดำเนินการไม่สำเร็จ กรุณาตรวจสอบการตั้งค่าโฮสต์'];
    }
    header('Location: dashboard.php?view=sample-settings#project-launch',true,303);
    exit;
}
