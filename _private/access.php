<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

const ANEMIA_REPORT_ROLES = [
    'school_teacher' => 'ครูผู้ดูแลกิจกรรม',
    'central_report' => 'ผู้ดูรายงานส่วนกลาง',
    'regional_admin' => 'ผู้ดูแลเขตสุขภาพ',
    'regional_report' => 'ผู้ดูรายงานระดับเขต',
    'provincial_report' => 'ผู้ดูรายงานระดับจังหวัด',
];

function anemiaStaffIdentity(PDO $db, string $username): ?array
{
    $query = $db->prepare('SELECT s.username,s.role,s.credential_epoch,a.region,a.province_code,p.region AS province_region
        FROM anemia_staff s LEFT JOIN anemia_staff_access a ON a.username=s.username
        LEFT JOIN anemia_province p ON p.code=a.province_code WHERE s.username=? AND s.enabled=1 AND s.must_change_password=0');
    $query->execute([$username]);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    if (!$account || (($_SESSION['username']??null)===$username &&
        (int)($_SESSION['credential_epoch']??0)!==(int)$account['credential_epoch'])) return null;
    return match ($account['role']) {
        'account_admin', 'central_report', 'school_teacher' => $account,
        'regional_admin', 'regional_report' => (int)$account['region'] >= 1 && (int)$account['region'] <= 13 ? $account : null,
        'provincial_report' => $account['province_region'] !== null ? $account : null,
        default => null,
    };
}

function anemiaProvinceScope(array $account, int $region): array
{
    if ($account['role'] === 'provincial_report') return ['code=?', [$account['province_code']]];
    if (in_array($account['role'],['regional_report','regional_admin'],true)) return ['region=?', [(int)$account['region']]];
    return $region ? ['region=?', [$region]] : ['', []];
}

function anemiaAccessInput(array $input, bool $reset=false): ?array
{
    $username = is_string($input['username'] ?? null) ? strtolower(trim($input['username'])) : '';
    if ($reset) return preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/D',$username)?['username'=>$username]:null;
    $role = $input['role'] ?? null;
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/D', $username) ||
        !is_string($role) || !isset(ANEMIA_REPORT_ROLES[$role])) return null;
    $region = in_array($role,['regional_report','regional_admin'],true) ? filter_var($input['region'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>13]]) : null;
    $province = $role === 'provincial_report' ? ($input['province'] ?? '') : null;
    if ($region === false || ($province !== null && (!is_string($province) || !preg_match('/^[0-9]{2}$/D', $province)))) return null;
    return ['username'=>$username,'role'=>$role,'region'=>$region,'province'=>$province,'enabled'=>($input['enabled'] ?? '') === '1' ? 1 : 0];
}

function saveAnemiaAccess(PDO $db, string $actor, string $action, array $data): array
{
    if ($data['username']==='admin') throw new DomainException('บัญชี admin จัดการรหัสผ่านจากเมนูบัญชีของตนเอง');
    $db->beginTransaction();
    try {
        $query = $db->prepare('SELECT s.role,s.enabled,s.must_change_password,a.region,a.province_code,p.region AS province_region
            FROM anemia_staff s LEFT JOIN anemia_staff_access a ON a.username=s.username
            LEFT JOIN anemia_province p ON p.code=a.province_code WHERE s.username=? FOR UPDATE');
        $query->execute([$actor]);
        $owner = $query->fetch(PDO::FETCH_ASSOC);
        if (!$owner || !in_array($owner['role'],['account_admin','regional_admin'],true) ||
            (int)$owner['enabled']!==1 || (int)$owner['must_change_password']!==0) throw new DomainException('ผู้ใช้ไม่มีสิทธิ์จัดการบัญชี');
        $query->execute([$data['username']]);
        $existing = $query->fetch(PDO::FETCH_ASSOC);
        $teamReset=$action==='reset' && $actor==='admin' && $owner['role']==='account_admin' && $data['username']==='anemia-admin';
        if ($existing && $existing['role']==='account_admin' && !$teamReset) {
            throw new DomainException('บัญชีผู้ดูแลระบบแก้ไขจากหน้านี้ไม่ได้');
        }
        if ($action === 'create' && $existing) throw new DomainException('ชื่อบัญชีนี้มีอยู่แล้ว');
        if ($action !== 'create' && !$existing) throw new DomainException('ไม่พบบัญชีที่จะแก้ไข');
        if ($action==='reset') {
            $data['role']=$existing['role'];
            $data['region']=$existing['region'];
            $data['province']=$existing['province_code'];
            $data['enabled']=$existing['enabled'];
        }
        $targetRegion=null;
        if ($data['province'] !== null) {
            $province = $db->prepare('SELECT region FROM anemia_province WHERE code=?');
            $province->execute([$data['province']]);
            $targetRegion=$province->fetchColumn();
            if (!$targetRegion) throw new DomainException('จังหวัดนี้ไม่อยู่ในทะเบียน');
        }
        if ($owner['role']==='regional_admin' &&
            ($data['role']!=='provincial_report' || (int)$targetRegion!==(int)$owner['region'] ||
             ($existing && ($existing['role']!=='provincial_report' || (int)$existing['province_region']!==(int)$owner['region'])))) {
            throw new DomainException('จัดการได้เฉพาะบัญชีจังหวัดในเขตที่รับผิดชอบ');
        }
        $password = null;
        if (in_array($action,['create','reset'],true)) {
            $password=$teamReset?bin2hex(random_bytes(16)):getenv('ANEMIA_STAFF_INITIAL_PASSWORD');
            if ($password===false || $password==='') $password=bin2hex(random_bytes(12));
            if (!is_string($password) || strlen($password)>128 || !preg_match('/^.{8,}$/uD',$password)) {
                throw new DomainException('กรุณาตั้ง ANEMIA_STAFF_INITIAL_PASSWORD บนโฮสต์ให้มีอย่างน้อย 8 ตัวอักษร');
            }
            $salt = bin2hex(random_bytes(24));
            $hash = hash_pbkdf2('sha256', $password, $salt, 600000, 64);
            if ($action==='create') {
                $db->prepare('INSERT INTO anemia_staff(username,salt,password_hash,role,enabled,must_change_password) VALUES(?,?,?,?,?,1)')
                    ->execute([$data['username'],$salt,$hash,$data['role'],$data['enabled']]);
            } else {
                $db->prepare('UPDATE anemia_staff SET salt=?,password_hash=?,must_change_password=1,credential_epoch=credential_epoch+1 WHERE username=?')
                    ->execute([$salt,$hash,$data['username']]);
            }
        } else {
            $save = $db->prepare('UPDATE anemia_staff SET role=?,enabled=? WHERE username=?');
            $save->execute([$data['role'],$data['enabled'],$data['username']]);
        }
        $scope = $db->prepare('INSERT INTO anemia_staff_access(username,region,province_code) VALUES(?,?,?)
            ON DUPLICATE KEY UPDATE region=VALUES(region),province_code=VALUES(province_code)');
        $scope->execute([$data['username'],$data['region'],$data['province']]);
        $audit = $db->prepare('INSERT INTO anemia_access_audit(actor,target_username,action_name,role_name,region,province_code,enabled) VALUES(?,?,?,?,?,?,?)');
        $audit->execute([$actor,$data['username'],$action,$data['role'],$data['region'],$data['province'],$data['enabled']]);
        $db->commit();
        return ['username'=>$data['username'],'password'=>$password,'action'=>$action];
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
