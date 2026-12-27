<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
if (!$secure && PHP_SAPI !== 'cli-server') { http_response_code(403); exit('เปิดหน้าเจ้าหน้าที่ผ่าน HTTPS'); }
ini_set('session.use_strict_mode', '1');
session_name('anemia_staff_session');
session_set_cookie_params(['secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
session_start();
function loginRequired(): never
{
    $next = match ($_GET['view'] ?? '') {
        'scan-request'=>($_GET['app'] ?? '')==='unit' ? (($_GET['launch']??'')==='scanner'?'?next=unit-launch':'?next=unit-scan') : '?next=scan',
        'scanner-install'=>'?next=unit-install','mobile'=>'?next=mobile',
        'contact-queue'=>($_GET['app']??'')==='staff'?'?next=mobile':'',default=>'',
    };
    $receipt=$_GET['request']??null;
    if (($_GET['view']??'')==='contact-queue' && is_string($receipt) && preg_match('/^AN-[0-9A-F]{16}$/D',$receipt)) {
        $next='?next=request&request='.$receipt;
    }
    header('Location: login'.$next, true, 303);
    exit;
}
if (!isset($_SESSION['username'], $_SESSION['until']) || (int)$_SESSION['until'] <= time()) {
    $_SESSION = [];
    loginRequired();
}
define('ANEMIA_STAFF_BOOT', true);
const STAFF_AVATAR_ICONS=['person'=>'บุคคล','leaf'=>'ใบไม้','star'=>'ดาว','flower'=>'ดอกไม้','sun'=>'ดวงอาทิตย์'];
require __DIR__ . '/_private/request-states.php';
require_once __DIR__ . '/_private/request-screening.php';
function queueScreeningBadge(array $row): string
{
    if (empty($row['screening_version'])) {
        return '<b class="queue-screening">ไม่มีผลแนบ</b>';
    }
    if (!isset($row['screening_score'])) {
        return '<b class="queue-screening">ข้อมูลไม่ครบ</b>';
    }
    $score = (int)$row['screening_score'];
    $risk = requestScreeningRisk($score,(int)$row['screening_version']);
    return sprintf('<b class="queue-screening" data-risk="%s">%d คะแนน · เสี่ยง%s</b>',
        esc($risk['level']), $score, esc($risk['label']));
}

function esc(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function zoneLabel(int $region): string
{
    return $region === 13 ? 'เขตสุขภาพที่ 13 กรุงเทพมหานคร' : 'เขตสุขภาพที่ ' . $region;
}
$view = $_GET['view'] ?? 'overview';
if (!in_array($view, ['overview', 'reports', 'assessment', 'access', 'evaluation', 'audit', 'usage-audit', 'sample', 'team', 'guide', 'staff-features', 'about', 'release', 'activity', 'sample-settings', 'services', 'voice-coach', 'regional-queue', 'contact-queue', 'scan-request', 'scanner-install', 'mobile', 'network', 'members', 'programme-report', 'schools'], true)) $view = 'overview';
$unitScanner = $view==='scan-request' && ($_GET['app'] ?? '')==='unit';
$scannerApp = $unitScanner || $view==='scanner-install';
$mobileQueue = $view==='contact-queue' && ($_GET['app']??'')==='staff';
$staffAppView = $scannerApp || $mobileQueue || $view==='mobile';
$staffWorkDock = $mobileQueue || $unitScanner;
date_default_timezone_set('Asia/Bangkok');
$callbackTimes = ['08:30','09:30','10:30','11:30','13:00','14:00','15:00','16:00'];
$callbackClosedDays = preg_split('/[\s,]+/',trim(getenv('ANEMIA_CONTACT_CLOSED_DATES') ?: ''),-1,PREG_SPLIT_NO_EMPTY);
$evaluationAudience = $_GET['audience'] ?? '';
$evaluationMonth = $_GET['month'] ?? date('Y-m');
if (in_array($view,['reports','activity','evaluation'],true) && array_key_exists('month_number',$_GET)) {
    $monthYear=$_GET['month_year']??null;
    $monthNumber=$_GET['month_number'];
    $evaluationMonth=is_string($monthYear) && is_string($monthNumber)
        ? $monthYear.'-'.$monthNumber : '';
}
if (!is_string($evaluationAudience)) $evaluationAudience='';
if (!is_string($evaluationMonth) || !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$evaluationMonth)) $evaluationMonth='';
$region = filter_input(INPUT_GET, 'region', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>13]]) ?: 0;
try {
    $config = require __DIR__ . '/_private/config.php';
    require __DIR__ . '/_private/database.php';
    $db = anemiaDatabase($config);
    initializeAnemia($db, $config);
    require __DIR__ . '/_private/access.php';
    require_once __DIR__ . '/_private/usage-audit.php';
    $identity = anemiaStaffIdentity($db, (string)$_SESSION['username']);
    if (!$identity) { $_SESSION = []; loginRequired(); }
    if ($identity['role']==='school_teacher') {
        header('Location: school-workspace.php',true,303);
        exit;
    }
    $staff = $identity['username'];
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $token = $_SESSION['csrf'];
    if (($_GET['account_photo']??'')==='1' && $_SERVER['REQUEST_METHOD']==='GET') {
        $photoQuery=$db->prepare('SELECT photo FROM anemia_staff_photo WHERE username=?');
        $photoQuery->execute([$staff]);
        $photo=$photoQuery->fetchColumn();
        if (!is_string($photo)) { http_response_code(404); exit; }
        header('Content-Type: image/jpeg');
        header('Cross-Origin-Resource-Policy: same-origin');
        echo $photo;
        exit;
    }
    if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['account_action']??'')==='save_photo') {
        header('Content-Type: application/json; charset=UTF-8');
        $status=200;
        try {
            if (!is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) {
                $status=403;
                throw new DomainException('กรุณาเปิดหน้าใหม่แล้วลองอีกครั้ง');
            }
            $choice=$_POST['avatar_choice']??'upload';
            if ($choice==='upload') {
                require_once __DIR__.'/_private/profile-photo.php';
                $photo=anemiaProfilePhoto($_FILES['profile_photo']??[]);
                if ($photo===null) throw new DomainException('กรุณาเลือกรูปโปรไฟล์');
                $db->prepare('INSERT INTO anemia_staff_photo(username,photo) VALUES (?,?) ON DUPLICATE KEY UPDATE photo=VALUES(photo),avatar_icon=NULL')->execute([$staff,$photo]);
                $message='บันทึกรูปโปรไฟล์แล้ว';
            } elseif ($choice==='remove') {
                $db->prepare('UPDATE anemia_staff_photo SET photo=NULL WHERE username=?')->execute([$staff]);
                $message='ลบรูปโปรไฟล์แล้ว';
            } elseif ($choice==='restore') {
                $db->prepare('UPDATE anemia_staff_photo SET avatar_icon=NULL WHERE username=? AND photo IS NOT NULL')->execute([$staff]);
                $message='ใช้รูปโปรไฟล์แล้ว';
            } elseif (is_string($choice) && isset(STAFF_AVATAR_ICONS[$choice])) {
                $db->prepare('INSERT INTO anemia_staff_photo(username,avatar_icon) VALUES (?,?) ON DUPLICATE KEY UPDATE avatar_icon=VALUES(avatar_icon)')->execute([$staff,$choice]);
                $message='เปลี่ยนไอคอนโปรไฟล์แล้ว';
            } else {
                throw new DomainException('กรุณาเลือกไอคอนที่มีในรายการ');
            }
            $avatar=staffAvatar($db,$staff);
        } catch (DomainException $error) {
            if ($status===200) $status=422;
            $message=$error->getMessage();
        } catch (Throwable $error) {
            error_log('Anemia staff photo: '.get_class($error));
            $status=503;
            $message='บันทึกรูปไม่ได้ กรุณาลองอีกครั้ง';
        }
        http_response_code($status);
        echo json_encode(['message'=>$message,'avatar'=>$avatar??null],JSON_THROW_ON_ERROR);
        exit;
    }
    $isAdmin = $identity['role'] === 'account_admin';
    $canManageAccess=$isAdmin || $identity['role']==='regional_admin';
    $canViewServices=$canManageAccess;
    $serviceLineGrant=$identity['role']==='regional_admin'
        ?['scope_kind'=>'region','scope_code'=>(int)$identity['region']]:null;
    $canChooseRegion = $isAdmin || $identity['role'] === 'central_report';
    $roleLabel = $isAdmin ? ($staff==='admin'?'ผู้ดูแลระบบหลัก':'ผู้ดูแลระบบ · ทีมพัฒนา') : ANEMIA_REPORT_ROLES[$identity['role']];
    $schoolSummaryRequest=$view==='overview' && $_SERVER['REQUEST_METHOD']==='GET' && ($_GET['school_summary']??'')==='1';
    $canUsageAudit=usageCanPreviewTeacher($identity);
    if ($view==='usage-audit' && !$canUsageAudit) {
        http_response_code(403); exit('บัญชีนี้ไม่มีสิทธิ์ดูประวัติการใช้งาน');
    }
    if ($view==='usage-audit') {
        if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit('หน้านี้ใช้สำหรับดูประวัติเท่านั้น'); }
        require_once __DIR__.'/_private/schools.php';
        anemiaEnsureSchools($db);
        usageAuditEnsure($db);
    }
    if ($view==='overview' || ($view==='programme-report' && $isAdmin)) {
        if (!$canChooseRegion) $region=(int)($identity['province_region']??$identity['region']);
        $schoolSummary=null;
        $schoolProgress=null;
        try {
            require_once __DIR__.'/_private/schools.php';
            require_once __DIR__.'/_private/participant-programme.php';
            require_once __DIR__.'/_private/school-report.php';
            anemiaEnsureSchools($db);
            $includeWeeks=$view==='programme-report' || ($schoolSummaryRequest && $isAdmin && ($_GET['weekly']??'')==='1');
            if ($includeWeeks) $db->beginTransaction();
            $schoolSummary=schoolReport($db,$identity,$region,'',0,date('Y-m-d'));
            if ($includeWeeks) {
                $schoolProgress=schoolWeeklyProgress($db,$identity,$region);
                $db->commit();
            }
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $schoolSummary=null;
            $schoolProgress=null;
            error_log('Anemia school dashboard: '.get_class($error));
        }
        if ($schoolSummaryRequest) {
            header('Content-Type: application/json; charset=UTF-8');
            if ($schoolSummary===null) http_response_code(503);
            $payload=$schoolSummary;
            if ($payload!==null && $schoolProgress!==null) $payload['weekly']=$schoolProgress;
            echo json_encode($payload,JSON_THROW_ON_ERROR);
            exit;
        }
    }

    require __DIR__.'/_private/network.php';
    $grantQuery=$db->prepare('SELECT scope_kind,scope_code FROM anemia_network_grant WHERE username=?');
    $grantQuery->execute([$staff]);
    $grant=$grantQuery->fetch(PDO::FETCH_ASSOC) ?: null;
    $canScreening=$isAdmin || in_array($identity['role'],['regional_admin','regional_report','provincial_report'],true);
    $canQueue=$isAdmin || ($grant['scope_kind']??'')==='facility';
    $canRegionalQueue=in_array($identity['role'],['regional_admin','provincial_report'],true);
    $canNetwork=$isAdmin || in_array($grant['scope_kind']??'',['region','province','district','facility'],true);
    [$queueScope,$queueParams]=anemiaQueueNetworkScope($isAdmin,$grant);
    if (($view==='assessment' && !$canScreening) || ($view==='regional-queue' && !$canRegionalQueue) || ($view==='services' && !$canViewServices) || ($view==='access' && !$canManageAccess) || (in_array($view,['audit','sample','release','sample-settings','voice-coach','members','programme-report'],true) && !$isAdmin) ||
        (in_array($view,['contact-queue','scan-request','scanner-install'],true) && !$canQueue) || ($view==='network' && !$canNetwork)) {
        http_response_code(403); exit('บัญชีนี้ไม่มีสิทธิ์เข้าหน้านี้');
    }
    $scanUnit = $isAdmin ? 'ตามสิทธิ์ผู้ดูแลระบบ' : '';
    if (!$isAdmin && $canQueue && $staffAppView) {
        $unitQuery=$db->prepare('SELECT name FROM anemia_network_facility WHERE code=?');
        $unitQuery->execute([$grant['scope_code']]);
        $scanUnit=$unitQuery->fetchColumn() ?: 'หน่วยบริการตามสิทธิ์บัญชี';
    }
    if ($view==='mobile' && $canQueue) {
        header('Location: dashboard.php?view=contact-queue&app=staff',true,303);
        exit;
    }
    $sampleSetting = $db->query("SELECT enabled,changed_by,changed_at FROM anemia_host_setting WHERE setting_key='staff_sample'")->fetch(PDO::FETCH_ASSOC);
    $sampleEnabled = (int)($sampleSetting['enabled'] ?? 0) === 1;
    if ($view === 'sample-settings') {
        require_once __DIR__.'/_private/voice-coach.php';
        anemiaEnsureVoiceCoach($db);
        $videoStorageInside = anemiaKnowledgeVideoStorageKey($db)==='inside';
        $videoStorageNotice = $_SESSION['video_storage_notice'] ?? '';
        unset($_SESSION['video_storage_notice']);
        $demoReportCount = (int)$db->query('SELECT COUNT(*) FROM anemia_demo_report')->fetchColumn();
        $demoQueueCount = (int)$db->query('SELECT COUNT(*) FROM anemia_contact_demo_queue')->fetchColumn();
        $canPrepareLaunch = $isAdmin && $staff === 'admin';
        if ($canPrepareLaunch) {
            require_once __DIR__.'/_private/project-launch.php';
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $project = launchSettings($db);
                $launchCounts = launchCounts($db, $project['starts_on']);
                $launchNotice = $_SESSION['launch_notice'] ?? null;
                unset($_SESSION['launch_notice']);
            }
        }
    }
    $sampleAllRegions = (int)$db->query("SELECT enabled FROM anemia_host_setting WHERE setting_key='staff_sample_all_regions'")->fetchColumn() === 1;
    if ($view === 'sample') {
        header('Location: dashboard.php?view=overview'.($sampleEnabled?'&preview=sample':''),true,303);
        exit;
    }
    $sampleViews = ['overview','reports','activity','evaluation','assessment','audit','access'];
    $canSwitchDataMode=$sampleEnabled && in_array($view,$sampleViews,true) && ($view!=='access'||$isAdmin);
    $sampleMode=false;
    if ($canSwitchDataMode) {
        $preview=$_GET['preview']??null;
        if (in_array($preview,['sample','live'],true)) {
            $sampleMode=$preview==='sample';
            if (($_GET['format']??'')!=='print' && !isset($_GET['download']) && $_SERVER['REQUEST_METHOD']==='GET') {
                $save=$db->prepare('INSERT INTO anemia_staff_data_mode (username,use_sample) VALUES (?,?)
                    ON DUPLICATE KEY UPDATE use_sample=VALUES(use_sample)');
                $save->execute([$staff,(int)$sampleMode]);
            }
        } else {
            $lookup=$db->prepare('SELECT use_sample FROM anemia_staff_data_mode WHERE username=?');
            $lookup->execute([$staff]);
            $stored=$lookup->fetchColumn();
            $sampleMode=$stored===false ? ($_SESSION['preview_sample']??true) : (bool)$stored;
        }
    }
    if ($sampleMode) require __DIR__ . '/_private/sample-reports.php';
    if (!$canChooseRegion) $region = (int)($identity['province_region'] ?? $identity['region']);
    if ($view==='voice-coach') {
        require_once __DIR__.'/_private/voice-coach.php';
        anemiaEnsureVoiceCoach($db);
        $slot=$_GET['slot']??'home';
        if (!is_string($slot) || !isset(anemiaVoiceSlots()[$slot])) { http_response_code(404); exit; }
        if (isset($_GET['preview_voice']) && $_SERVER['REQUEST_METHOD']==='GET') {
            $edition=$_GET['preview_voice'];
            if (!in_array($edition,['draft','published'],true)) { http_response_code(400); exit; }
            $query=$db->prepare("SELECT v.display_text,v.audio IS NOT NULL AS has_audio,m.video_url,m.video_position,m.audio_position
                FROM anemia_voice_coach v LEFT JOIN anemia_knowledge_media m ON m.slot=v.slot AND m.edition=v.edition
                WHERE v.slot=? AND v.edition=?");
            $query->execute([$slot,$edition]);
            $entry=$query->fetch(PDO::FETCH_ASSOC);
            if ($entry) {
                $base='dashboard.php?view=voice-coach&slot='.rawurlencode($slot);
                $entry['audio_url']=$edition==='draft'?$base.'&draft_audio=1':'voice-coach.php?audio='.rawurlencode($slot);
                if (anemiaKnowledgeVideoPath($entry['video_url']??'')!==null) {
                    $entry['video_url']=$edition==='draft'?$base.'&draft_video=1':'voice-coach.php?video='.rawurlencode($slot);
                }
            }
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            echo json_encode(['slots'=>(object)($entry?[$slot=>$entry]:[])],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            exit;
        }
        if (isset($_GET['draft_video']) && in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) {
            session_write_close();
            anemiaKnowledgeVideoStream($db,$slot,'draft');
        }
        if (isset($_GET['draft_audio']) && in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) {
            session_write_close();
            anemiaVoiceStream($db,$slot,'draft');
        }
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH']??0)>0) {
                http_response_code(413); exit('ไฟล์เกินขนาดที่โฮสต์รองรับ');
            }
            if (!is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ'); }
            $action=$_POST['voice_action']??'';
            if (!in_array($action,['save','publish'],true)) { http_response_code(400); exit; }
            usageAuditEnsure($db);
            $input=$_POST;
            unset($input['uploaded_video']);
            $uploaded=null;
            $superseded='';
            $db->beginTransaction();
            try {
                if (anemiaVoiceSupportsVideo($slot)) {
                    $lock=$db->prepare("SELECT edition,video_url FROM anemia_knowledge_media WHERE slot=? ORDER BY edition FOR UPDATE");
                    $lock->execute([$slot]);
                    $previous=$lock->fetchAll(PDO::FETCH_KEY_PAIR);
                    $superseded=$previous[$action==='publish'?'published':'draft']??'';
                    if ($action==='save' && ($input['video_source']??'')==='upload' && ($_FILES['video_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                        $input['uploaded_video']=$uploaded=anemiaKnowledgeVideoUpload($db,$_FILES['video_file']);
                    }
                }
                if ($action==='publish') anemiaVoicePublish($db,$slot,$staff);
                else anemiaVoiceSave($db,$slot,$input,$_FILES['audio']??[],$staff);
                usageAuditWrite($db,$identity,'data-change','voice-'.$action);
                $db->commit();
                $_SESSION['voice_notice']=$action==='publish'?'เผยแพร่แล้ว':'บันทึกฉบับร่างแล้ว';
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                if ($uploaded!==null) anemiaKnowledgeVideoClean($db,$uploaded);
                if (!$error instanceof DomainException) throw $error;
                $_SESSION['voice_notice']=$error->getMessage();
            }
            anemiaKnowledgeVideoClean($db,$superseded);
            header('Location: dashboard.php?view=voice-coach&slot='.$slot,true,303); exit;
        }
        $voiceNotice=$_SESSION['voice_notice']??'';
        unset($_SESSION['voice_notice']);
    }
    $memberNotice='';
    if ($view==='members') {
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ'); }
            require __DIR__.'/_private/members.php';
            $id=$_POST['member']??'';
            $action=$_POST['member_action']??'';
            $reason=$_POST['reason']??'';
            if (!is_string($id)||!is_string($action)||!is_string($reason)) { http_response_code(400); exit('ข้อมูลไม่ถูกต้อง'); }
            try {
                usageAuditEnsure($db);
                if (in_array($action,['demo-create','demo-clear'],true)) {
                    $changed=anemiaSetDemoMemberNetwork($db,$id,$staff,$action==='demo-create');
                    $_SESSION['member_notice']=$changed?($action==='demo-create'?'สร้างลูกทีมจำลองแล้ว':'ล้างลูกทีมจำลองแล้ว'):'ข้อมูลจำลองไม่มีการเปลี่ยนแปลง';
                } elseif ($action==='rename') {
                    $username=$_POST['new_username']??null;
                    if (!is_string($username)) throw new DomainException('กรุณาระบุชื่อบัญชีใหม่');
                    $changed=anemiaRenameMember($db,$id,$username,$reason,$staff);
                } else {
                    $changed=anemiaSetMemberStatus($db,$id,$action,$reason,$staff);
                }
                if ($changed) {
                    unset($_SESSION['member_summary']);
                    usageAuditWrite($db,$identity,'data-change','member-'.$action);
                }
                if (!in_array($action,['demo-create','demo-clear'],true)) $_SESSION['member_notice']=$changed?'บันทึกการเปลี่ยนแปลงแล้ว':'ข้อมูลไม่มีการเปลี่ยนแปลง';
            } catch (DomainException $error) {
                $_SESSION['member_notice']=$error->getMessage();
            }
            $return=$_GET;
            $return['view']='members';
            header('Location: dashboard.php?'.http_build_query($return),true,303); exit;
        }
        if ($_SERVER['REQUEST_METHOD']==='GET' && ($_SERVER['HTTP_X_MEMBER_DIRECTORY']??'')==='1') {
            require_once __DIR__.'/_private/icons.php';
            $memberDirectoryFragment=true;
            header('Content-Type: text/html; charset=UTF-8');
            require __DIR__.'/_private/members-view.php';
            exit;
        }
        $memberNotice=$_SESSION['member_notice']??'';
        unset($_SESSION['member_notice']);
    }
    $networkNotice='';
    if ($view==='network') {
        anemiaEnsureDistrictHospitals($db);
        if ($isAdmin && ($_GET['directory']??'')==='1') {
            header('Content-Type: application/json; charset=UTF-8');
            header('Content-Disposition: attachment; filename="anemia-directory-index.json"');
            $directory=anemiaFacilityDirectory();
            echo json_encode(array_map(static fn($row,$index)=>['index'=>$index,'name'=>$row[0],'address'=>$row[1]],$directory,array_keys($directory)),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            exit;
        }
        if ($isAdmin && ($_GET['registry_template']??'')==='1') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="anemia-network-template.csv"');
            echo "code,district,kind,name,directory_index\r\n";
            exit;
        }
        $registryAction=$_POST['network_action']??null;
        if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($registryAction,['registry-preview','registry-apply'],true)) {
            if (!$isAdmin || !is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) {
                http_response_code(403); exit('ไม่มีสิทธิ์หรือคำขอหมดอายุ');
            }
            require_once __DIR__.'/_private/network-registry.php';
            try {
                if ($registryAction==='registry-preview') {
                    unset($_SESSION['network_registry']);
                    $file=$_FILES['registry_file']??[];
                    if (($file['error']??null)!==UPLOAD_ERR_OK || ($file['size']??0)>3*1024*1024 || !is_uploaded_file($file['tmp_name'])) {
                        throw new DomainException('กรุณาเลือกไฟล์ CSV ขนาดไม่เกิน 3 MB');
                    }
                    $csv=file_get_contents($file['tmp_name']);
                    if ($csv===false) throw new DomainException('อ่านไฟล์ทะเบียนไม่ได้');
                    $plan=anemiaRegistryPlan($db,$csv);
                    $_SESSION['network_registry']=['csv'=>$csv,'digest'=>hash('sha256',serialize($plan['rows'])),
                        'counts'=>$plan['counts'],'samples'=>$plan['samples']];
                } else {
                    $pending=$_SESSION['network_registry']??null;
                    if (!$pending || !is_string($_POST['registry_digest']??null) || !hash_equals($pending['digest'],$_POST['registry_digest'])) {
                        throw new DomainException('กรุณาตรวจตัวอย่างไฟล์ก่อนนำเข้า');
                    }
                    usageAuditEnsure($db);
                    $db->beginTransaction();
                    $plan=anemiaRegistryPlan($db,$pending['csv'],true);
                    if (!hash_equals($pending['digest'],hash('sha256',serialize($plan['rows'])))) {
                        unset($_SESSION['network_registry']);
                        throw new DomainException('ทะเบียนเปลี่ยนหลังตรวจตัวอย่าง กรุณาตรวจไฟล์อีกครั้ง');
                    }
                    anemiaRegistryApply($db,$plan);
                    anemiaFillDistrictHospitals($db);
                    usageAuditWrite($db,$identity,'data-change','network-registry-import');
                    $db->commit();
                    unset($_SESSION['network_registry']);
                    $_SESSION['network_notice']='นำเข้าทะเบียนแล้ว · เพิ่ม '.$plan['counts']['new'].' · ปรับปรุง '.$plan['counts']['changed'].' · รอจับคู่ '.$plan['counts']['unmatched'];
                }
            } catch (DomainException | PDOException $error) {
                if ($db->inTransaction()) $db->rollBack();
                $_SESSION['network_notice']=$error instanceof DomainException?$error->getMessage():'นำเข้าไม่ได้ กรุณาตรวจไฟล์แล้วลองอีกครั้ง';
            }
            header('Location: dashboard.php?view=network#network-registry',true,303);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['network_action'])) {
            if (!is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ'); }
            $toggleAction=$_POST['network_action']==='booking-toggle';
            $bookingAction=$toggleAction || $_POST['network_action']==='booking';
            $toggleValue=$_POST['booking_enabled']??null;
            if ($toggleAction && !in_array($toggleValue,['0','1'],true)) { http_response_code(400); exit; }
            $trialAction=$_POST['network_action']==='booking-trial';
            $matchAction=$_POST['network_action']==='directory-match';
            $trialEnabled=$_POST['trial_enabled']??null;
            if ($trialAction && (!$isAdmin || !in_array($trialEnabled,['0','1'],true))) {
                http_response_code(403); exit('ไม่มีสิทธิ์ตั้งค่าโหมดทดลองจอง');
            }
            if ($bookingAction) { anemiaEnsureBooking($db); anemiaEnsureBookingVisibility($db); }
            usageAuditEnsure($db);
            $db->beginTransaction();
            try {
                if ($trialAction) {
                    $db->prepare("INSERT INTO anemia_host_setting (setting_key,enabled,changed_by,changed_at) VALUES ('booking_trial',?,?,NOW())
                        ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),changed_by=VALUES(changed_by),changed_at=VALUES(changed_at)")
                        ->execute([(int)$trialEnabled,$staff]);
                    $_SESSION['network_notice']=$trialEnabled==='1'?'เปิดทดลองจองโรงพยาบาลแล้ว':'ปิดทดลองจองโรงพยาบาลแล้ว';
                } elseif ($matchAction) {
                    $_SESSION['network_notice']=anemiaSaveDirectoryMatch($db,$isAdmin,$grant,$staff,$_POST);
                } else {
                    $_SESSION['network_notice']=$bookingAction?anemiaSaveBooking($db,$isAdmin,$grant,$staff,$_POST,$toggleAction?$toggleValue==='1':null):anemiaSaveNetwork($db,$isAdmin,$grant,$staff,$_POST);
                }
                if ($toggleAction) {
                    $query=$db->prepare('SELECT callback FROM anemia_network_booking WHERE facility_code=?');
                    $query->execute([$_POST['facility']]);
                    $toggleCallback=(bool)$query->fetchColumn();
                }
                usageAuditWrite($db,$identity,'data-change','network-'.$_POST['network_action'],null,($toggleAction||$matchAction)?$_POST['facility']:null);
                $db->commit();
                $networkSaved=true;
            } catch (DomainException | PDOException $error) {
                $db->rollBack();
                $networkSaved=false;
                $_SESSION['network_notice']=$error instanceof DomainException ? $error->getMessage() : 'บันทึกไม่ได้ กรุณาตรวจรหัสหน่วยหรือรายการที่ซ้ำ';
            }
            if ($toggleAction && ($_SERVER['HTTP_ACCEPT']??'')==='application/json') {
                header('Content-Type: application/json; charset=UTF-8');
                header('Cache-Control: no-store');
                http_response_code($networkSaved?200:422);
                echo json_encode(['message'=>$_SESSION['network_notice'],'enabled'=>$toggleValue==='1','callback'=>$toggleCallback??false],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                unset($_SESSION['network_notice']);
                exit;
            }
            $district=$_GET['district']??'';
            $back=['view'=>'network']+($bookingAction||$trialAction||$matchAction?['network_tab'=>'booking']:[]);
            if (is_string($district) && preg_match('/^\d{4}$/D',$district)) $back['district']=$district;
            $bookingProvince=$_GET['booking_province']??'';
            if (is_string($bookingProvince) && preg_match('/^\d{2}$/D',$bookingProvince)) $back['booking_province']=$bookingProvince;
            $networkRegion=$_GET['network_region']??'';
            if (is_string($networkRegion) && preg_match('/^(?:[1-9]|1[0-3])$/D',$networkRegion)) $back['network_region']=$networkRegion;
            foreach (['booking_search','booking_type','booking_status','booking_page','booking_match_state'] as $filter) {
                if (($bookingAction||$matchAction) && is_string($_GET[$filter]??null)) $back[$filter]=$_GET[$filter];
            }
            if ($matchAction) {
                $matchCode=$networkSaved?($_POST['next_match']??null):($_POST['facility']??null);
                if (is_string($matchCode) && preg_match('/^\d{5,12}$/D',$matchCode)) $back['booking_match']=$matchCode;
            }
            $anchor=isset($back['booking_match'])?'#booking-match-heading':'';
            header('Location: dashboard.php?'.http_build_query($back).$anchor,true,303); exit;
        }
        $networkNotice=$_SESSION['network_notice']??'';
        unset($_SESSION['network_notice']);
    }
    if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['line_action']) &&
        (($view==='services' && $canViewServices && ($_GET['service']??'')==='line-messaging') ||
         ($view==='network' && ($_GET['network_tab']??'')==='line'))) {
        $action=$_POST['line_action'];
        $lineGrant=$view==='services'?$serviceLineGrant:$grant;
        if ((!$isAdmin && !in_array($lineGrant['scope_kind']??'',['region','province','district'],true)) ||
            !is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf']) ||
            !in_array($action,['line-link','line-unlink','line-pause','line-resume'],true)) {
            http_response_code(403); exit('ไม่มีสิทธิ์ดำเนินการหรือคำขอหมดอายุ');
        }
        require_once __DIR__.'/_private/service-settings.php';
        require_once __DIR__.'/_private/line-messaging.php';
        try {
            $_SESSION['line_notice']=anemiaLineSaveRoute($db,$isAdmin,$lineGrant,$_POST);
        } catch (DomainException $error) {
            $_SESSION['line_notice']=$error->getMessage();
        }
        $return=$view==='services'?['view'=>'services','service'=>'line-messaging']:['view'=>'network','network_tab'=>'line'];
        foreach (['line_show','line_region','line_province','line_district','line_search','line_status','line_page'] as $key) {
            if (is_string($_GET[$key]??null) && strlen($_GET[$key])<=120) $return[$key]=$_GET[$key];
        }
        header('Location: dashboard.php?'.http_build_query($return).'#line-hospitals',true,303);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['account_action'] ?? '') === 'change_password') {
        header('Content-Type: application/json; charset=UTF-8');
        $reply = static function (int $status,string $message): never {
            http_response_code($status);
            echo json_encode(['message'=>$message],JSON_THROW_ON_ERROR);
            exit;
        };
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token,$_POST['csrf'])) $reply(403,'กรุณาเปิดหน้าใหม่แล้วลองอีกครั้ง');
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $minimum=$isAdmin?12:8;
        if (!is_string($current) || $current === '' || strlen($current)>128 ||
            !is_string($new) || strlen($new)>128 || preg_match('/^.{'.$minimum.',}$/usD',$new)!==1) {
            $reply(422,'กรอกรหัสผ่านปัจจุบัน และตั้งรหัสใหม่อย่างน้อย '.$minimum.' ตัวอักษร โดยยาวไม่เกิน 128 ไบต์');
        }
        if ($new !== $confirm) $reply(422,'รหัสผ่านใหม่ทั้งสองช่องไม่ตรงกัน');
        if ($new === $current) $reply(422,'กรุณาตั้งรหัสผ่านใหม่ที่ต่างจากรหัสปัจจุบัน');
        if ($staff==='admin' && $new===getenv('ANEMIA_STAFF_INITIAL_PASSWORD')) $reply(422,'รหัสผู้ดูแลหลักต้องต่างจากรหัสชั่วคราวกลาง');
        if (!consumeAnemiaAttempt($db,'change-password:'.$staff)) $reply(429,'ลองหลายครั้งเกินไป กรุณารอสักครู่');
        $lookup = $db->prepare('SELECT salt,password_hash FROM anemia_staff WHERE username=? AND enabled=1');
        $lookup->execute([$staff]);
        $account = $lookup->fetch(PDO::FETCH_ASSOC);
        if (!$account || !hash_equals($account['password_hash'],hash_pbkdf2('sha256',$current,$account['salt'],600000,64))) {
            $reply(422,'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        }
        $salt = bin2hex(random_bytes(24));
        $hash = hash_pbkdf2('sha256',$new,$salt,600000,64);
        $save = $db->prepare('UPDATE anemia_staff SET salt=?,password_hash=? WHERE username=? AND enabled=1 AND password_hash=?');
        $save->execute([$salt,$hash,$staff,$account['password_hash']]);
        if ($save->rowCount()!==1) $reply(409,'ข้อมูลบัญชีเปลี่ยนแล้ว กรุณาลองอีกครั้ง');
        session_regenerate_id(true);
        $reply(200,'เปลี่ยนรหัสผ่านแล้ว ครั้งถัดไปให้เข้าสู่ระบบด้วยรหัสใหม่');
    }
    $demoQueue = $view === 'contact-queue' && ($_GET['demo'] ?? '') === '1';
    $queueFacility=$_GET['queue_facility']??null;
    if ($view==='contact-queue' && !$demoQueue && is_string($queueFacility) && preg_match('/^\d{5,12}$/D',$queueFacility)) {
        $queueScope.=" AND EXISTS (SELECT 1 FROM anemia_network_facility queue_unit WHERE queue_unit.code=? AND queue_unit.facility_key=q.facility_key)";
        $queueParams[]=$queueFacility;
    }
    $contactTable = $demoQueue ? 'anemia_contact_demo_queue' : 'anemia_contact_queue';
    $pendingContactCounts = ['appointment'=>0,'callback'=>0];
    $pendingDemoCounts = $pendingContactCounts;
    if ($canQueue) {
        $countPending=static function(string $table) use ($db,$queueScope,$queueParams): array {
            $query=$db->prepare("SELECT request_kind,COUNT(*) FROM $table q WHERE state='pending' AND $queueScope GROUP BY request_kind");
            $query->execute($queueParams);
            return array_map('intval',$query->fetchAll(PDO::FETCH_KEY_PAIR));
        };
        $pendingContactCounts = array_replace($pendingContactCounts,$countPending('anemia_contact_queue'));
        if ($view === 'contact-queue') {
            $pendingDemoCounts = array_replace($pendingDemoCounts,$countPending('anemia_contact_demo_queue'));
            if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['counts'] ?? '') === '1') {
                session_write_close();
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['live'=>$pendingContactCounts,'demo'=>$pendingDemoCounts],JSON_THROW_ON_ERROR);
                exit;
            }
        }
    }
    $scannedRequest = null;
    $scanMessage = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'scan-request') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ'); }
        $reference = $_POST['receipt'] ?? null;
        if (is_string($reference)) $reference = strtoupper(trim($reference));
        if (is_string($reference) && preg_match('/^(?:AN|DE)-[0-9A-F]{16}$/D',$reference)) {
            $table = str_starts_with($reference,'DE-') ? 'anemia_contact_demo_queue' : 'anemia_contact_queue';
            if (($_POST['scan_action'] ?? '') === 'check_in') {
                $db->beginTransaction();
                $allowed=$db->prepare("SELECT q.receipt FROM $table q WHERE q.receipt=? AND $queueScope FOR UPDATE");
                $allowed->execute([$reference,...$queueParams]);
                $checkedIn = $allowed->fetchColumn() && anemiaApplyRequestAction($db,$table,$reference,'attended',$staff,null);
                $db->commit();
                $scanMessage = $checkedIn ? 'ยืนยันการเข้ารับบริการแล้ว' : 'คำขอนี้ไม่อยู่ในขั้นเช็กอิน';
            }
            $lookup = $db->prepare("SELECT q.*, (SELECT MIN(changed_at) FROM anemia_request_history h WHERE h.receipt=q.receipt AND h.state='attended') AS checked_in_at FROM $table q WHERE q.receipt=? AND $queueScope");
            $lookup->execute([$reference,...$queueParams]);
            $scannedRequest = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$scannedRequest) $scanMessage = 'ไม่พบคำขอ กรุณาตรวจเลขหรือสแกนใบรับคำขออีกครั้ง';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($view === 'contact-queue') {
            if (!$canQueue || !is_string($_POST['csrf'] ?? null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ'); }
            $deleteRequest = ($_POST['queue_action'] ?? '') === 'delete';
            if ($deleteRequest && !$isAdmin) { http_response_code(403); exit('เฉพาะผู้ดูแลระบบ'); }
            $receipt = $_POST['receipt'] ?? null;
            $state = $_POST['state'] ?? null;
            if (!is_string($receipt) || !preg_match($demoQueue ? '/^DE-[0-9A-F]{16}$/D' : '/^AN-[0-9A-F]{16}$/D',$receipt) || ($state !== null && (!is_string($state) || !isset(ANEMIA_REQUEST_STATES[$state])))) { http_response_code(400); exit('ข้อมูลไม่ถูกต้อง'); }
            if ($deleteRequest || $state!==null) usageAuditEnsure($db);
            $db->beginTransaction();
            $contactFields=$mobileQueue?',contact_name,phone':'';
            $lookup = $db->prepare("SELECT state,facility,facility_key,submitted_at,preferred_date,appointment_at,appointment_slot,next_contact_at,screening_version,screening_score$contactFields FROM $contactTable q WHERE receipt=? AND $queueScope FOR UPDATE");
            $lookup->execute([$receipt,...$queueParams]);
            $request = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$request) { $db->rollBack(); http_response_code(404); exit('ไม่พบคำขอ'); }
            if ($deleteRequest) {
                foreach (['anemia_request_confirmation','anemia_request_history',$contactTable] as $table) {
                    $delete=$db->prepare("DELETE FROM $table WHERE receipt=?");
                    $delete->execute([$receipt]);
                }
                usageAuditWrite($db,$identity,'data-change',$demoQueue?'demo-queue-delete':'queue-delete',usageAuditFacilityArea($db,$request['facility_key']));
                $db->commit();
                error_log(sprintf('Anemia queue deleted receipt=%s actor=%s',$receipt,$staff));
                http_response_code(204);
                exit;
            }
            if ($state === null && isset($_POST['round_day'])) {
                $day = $_POST['round_day'];
                if (!is_string($day) || !preg_match('/^\d{4}-\d\d-\d\d$/D',$day) || !checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4))) {
                    $db->rollBack(); http_response_code(422); exit;
                }
                $counts = $db->prepare("SELECT COALESCE(q.appointment_slot,IF(HOUR(q.appointment_at)<12,'morning','afternoon')) AS slot,
                    SUM(q.state IN ('scheduled','attended','test_completed','follow_up') OR h.receipt IS NOT NULL) AS booked,
                    SUM(h.receipt IS NOT NULL) AS checked_in
                    FROM $contactTable q LEFT JOIN (SELECT DISTINCT receipt FROM anemia_request_history WHERE state='attended') h ON h.receipt=q.receipt
                    WHERE q.facility=? AND q.facility_key<=>? AND $queueScope AND q.appointment_at>=? AND q.appointment_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY slot");
                $counts->execute([$request['facility'],$request['facility_key'],...$queueParams,$day,$day]);
                $rounds = array_fill_keys(array_keys(ANEMIA_APPOINTMENT_SLOTS),['booked'=>0,'checkedIn'=>0]);
                foreach ($counts as $count) $rounds[$count['slot']] = ['booked'=>(int)$count['booked'],'checkedIn'=>(int)$count['checked_in']];
                $db->commit();
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode($rounds,JSON_THROW_ON_ERROR);
                exit;
            }
            if ($state !== null && ($_POST['previous'] ?? '') !== $request['state']) {
                $db->rollBack(); http_response_code(409); exit('สถานะเปลี่ยนแล้ว กรุณาเปิดไทม์ไลน์อีกครั้ง');
            }
            if ($state !== null) {
                if (!in_array($request['state'],ANEMIA_REQUEST_ACTIONS[$state][1] ?? [],true)) { $db->rollBack(); http_response_code(409); exit('ดำเนินการขั้นนี้ไม่ได้'); }
                $when = null;
                $slot = null;
                if ($state==='scheduled') {
                    $raw = $_POST['appointment_day'] ?? '';
                    $slot = $_POST['appointment_slot'] ?? '';
                    $date = is_string($raw) && preg_match('/^\d{4}-\d\d-\d\d$/D',$raw) ? DateTimeImmutable::createFromFormat('!Y-m-d',$raw) : false;
                    if (!$date || $date->format('Y-m-d')!==$raw || $raw<date('Y-m-d') || !is_string($slot) || !isset(ANEMIA_APPOINTMENT_SLOTS[$slot])) {
                        $db->rollBack(); http_response_code(422); exit('กรุณาเลือกวันและรอบนัด');
                    }
                    $when = $date->format('Y-m-d H:i:s');
                } elseif (in_array($state,['retry_contact','follow_up'],true)) {
                    $day = $_POST['appointment_day'] ?? '';
                    $time = $_POST['callback_time'] ?? '';
                    if ($state==='follow_up') {
                        $hour = $_POST['contact_hour'] ?? '';
                        $minute = $_POST['contact_minute'] ?? '';
                        $time = is_string($hour) && is_string($minute) ? $hour.':'.$minute : '';
                    }
                    $raw = is_string($day) && is_string($time) ? $day.'T'.$time : '';
                    $date = is_string($raw) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/D',$raw) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw) : false;
                    if (!$date || $date->format('Y-m-d\TH:i') !== $raw || $day<date('Y-m-d')) { $db->rollBack(); http_response_code(422); exit('กรุณาระบุวันและเวลา'); }
                    if ($state==='retry_contact' && (!in_array($time,$callbackTimes,true) || (int)$date->format('N')>5 || in_array($day,$callbackClosedDays,true) || $raw<=date('Y-m-d\TH:i'))) {
                        $db->rollBack(); http_response_code(422); exit('กรุณาเลือกวันทำการและเวลาติดต่อที่ยังไม่ผ่าน');
                    }
                    $when = $date->format('Y-m-d H:i:s');
                }
                if ($state==='test_completed') {
                    $result = $_POST['confirmation_result'] ?? '';
                    $day = $_POST['examined_on'] ?? '';
                    $date = is_string($day) && preg_match('/^\d{4}-\d\d-\d\d$/D',$day) ? DateTimeImmutable::createFromFormat('!Y-m-d',$day) : false;
                    if (!is_string($result) || !isset(ANEMIA_CONFIRMATION_RESULTS[$result]) || !$date || $date->format('Y-m-d')!==$day || $day>date('Y-m-d') || $day<substr($request['submitted_at'],0,10)) {
                        $db->rollBack(); http_response_code(422); exit('กรุณาระบุผลตรวจและวันที่ตรวจจริง');
                    }
                    $db->prepare('INSERT INTO anemia_request_confirmation (receipt,result_code,examined_on) VALUES (?,?,?)')->execute([$receipt,$result,$day]);
                }
                anemiaApplyRequestAction($db,$contactTable,$receipt,$state,$staff,$when,$slot);
                $lookup->execute([$receipt,...$queueParams]);
                $request = $lookup->fetch(PDO::FETCH_ASSOC);
                if (!$request) { $db->rollBack(); http_response_code(409); exit('สิทธิ์เข้าถึงคำขอเปลี่ยนแล้ว'); }
                usageAuditWrite($db,$identity,'data-change',$demoQueue?'demo-queue-update':'queue-update',usageAuditFacilityArea($db,$request['facility_key']));
            }
            $request['screening'] = requestScreeningDetails($request);
            unset($request['screening_version'], $request['screening_score']);
            $request['actions'] = array_filter(ANEMIA_REQUEST_ACTIONS,static fn($action)=>in_array($request['state'],$action[1],true));
            $request['appointment_label'] = $request['appointment_at'] && in_array($request['state'],['scheduled','attended','test_completed','follow_up'],true) ? anemiaAppointmentLabel($request['appointment_at'],$request['appointment_slot']) : null;
            $request['next_contact_label'] = $request['next_contact_at'] ? anemiaAppointmentLabel($request['next_contact_at'],null) : null;
            $history = $db->prepare('SELECT state,actor,changed_at FROM anemia_request_history WHERE receipt=? ORDER BY id');
            $history->execute([$receipt]);
            $request['history'] = $history->fetchAll(PDO::FETCH_ASSOC);
            $confirmation = $db->prepare('SELECT result_code,examined_on FROM anemia_request_confirmation WHERE receipt=?');
            $confirmation->execute([$receipt]);
            $exam = $confirmation->fetch(PDO::FETCH_ASSOC);
            $request['confirmation_label'] = $exam ? ANEMIA_CONFIRMATION_RESULTS[$exam['result_code']].' · '.workspaceThaiShortDate($exam['examined_on']) : null;
            $db->commit();
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($request,JSON_THROW_ON_ERROR);
            exit;
        }
        if ($view==='assessment') {
            if (!$isAdmin || $sampleMode || !is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) {
                http_response_code(403); exit('ตรวจสิทธิ์และโหมดข้อมูลก่อนบันทึก');
            }
            require_once __DIR__.'/_private/screening.php';
            try {
                if (($_POST['operation']??'')==='preview') {
                    $data=json_decode((string)($_POST['definition']??''),true,32);
                    if (!is_array($data)) throw new DomainException('อ่านฉบับร่างไม่ได้');
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(screeningDefinition($data),JSON_THROW_ON_ERROR); exit;
                }
                screeningManage($db,$staff,$_POST);
            }
            catch (DomainException $error) { http_response_code(422); header('Content-Type: text/plain; charset=utf-8'); exit($error->getMessage()); }
        } elseif ($view === 'services') {
            if (!$isAdmin || !is_string($_POST['csrf']??null) || !hash_equals($token,$_POST['csrf'])) {
                http_response_code(403); exit('คำขอหมดอายุ');
            }
            require_once __DIR__.'/_private/service-settings.php';
            $service=$_POST['service']??'';
            if (!is_string($service) || !isset(anemiaServiceDefinitions()[$service])) {
                http_response_code(400); exit('ไม่พบบริการ');
            }
            try {
                $action=$_POST['service_action']??'';
                if ($action==='save') {
                    usageAuditEnsure($db);
                    if ($service==='line-messaging') {
                        require_once __DIR__.'/_private/line-messaging.php';
                        anemiaLineEnsure($db);
                    }
                    anemiaSaveService($service,$_POST,$staff,$db);
                    usageAuditWrite($db,$identity,'data-change','service-'.$service);
                    if ($service==='otp') unset($_SESSION['service_otp_test'],$_SESSION['service_otp_verified_at']);
                    $_SESSION['service_notice']=match ($_POST['mode']) {
                        'live'=>'บันทึกและเปิดใช้จริงแล้ว กรุณาทดสอบการเชื่อมต่อกับผู้ให้บริการ',
                        'test'=>'บันทึกค่าในโหมดทดสอบแล้ว',
                        'pending'=>'บันทึกข้อมูลการขอเชื่อมต่อแล้ว',
                        default=>'บันทึกแล้ว บริการนี้ปิดอยู่',
                    };
                } elseif ($service==='line-messaging' && $action==='line-check') {
                    $_SESSION['service_notice']=anemiaTestLineBot();
                } elseif ($service==='facebook' && $action==='facebook-check') {
                    $_SESSION['service_notice']=anemiaTestFacebook();
                } elseif ($service==='otp' && in_array($action,['otp-send','otp-check'],true)) {
                    $_SESSION['service_notice']=anemiaTestServiceOtp($action,$_POST);
                } else {
                    throw new DomainException('คำขอไม่ถูกต้อง');
                }
            } catch (DomainException $error) {
                $_SESSION['service_notice']=$error->getMessage();
            }
            header('Location: dashboard.php?view=services&service='.$service,true,303);
            exit;
        }
        if ($view === 'sample-settings') {
            $enabled = $_POST['sample_enabled'] ?? null;
            $allRegions = isset($_POST['sample_all_regions']) ? '1' : '0';
            if (!$isAdmin || !is_string($_POST['csrf'] ?? null) || !hash_equals($token,$_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ กรุณาเปิดหน้าใหม่'); }
            if (isset($_POST['launch_action'])) {
                if (!$canPrepareLaunch) { http_response_code(403); exit('เฉพาะผู้ดูแลระบบหลัก'); }
                handleProjectLaunch($db, $identity, $_POST);
            }
            if (($_POST['settings_action'] ?? '')==='video-storage') {
                usageAuditEnsure($db);
                try {
                    anemiaKnowledgeVideoSaveStorage($db,$_POST['storage_key']??null);
                    usageAuditWrite($db,$identity,'data-change','voice-video-storage');
                    $_SESSION['video_storage_notice']='บันทึกตำแหน่งเก็บวิดีโอแล้ว';
                } catch (DomainException $error) {
                    $_SESSION['video_storage_notice']=$error->getMessage();
                }
                header('Location: dashboard.php?view=sample-settings#video-storage',true,303);
                exit;
            }
            $demoAction = $_POST['demo_action'] ?? '';
            if ($demoAction === 'generate' || $demoAction === 'clear') {
                if ($demoAction === 'clear' && ($_POST['confirm_clear'] ?? '') !== '1') { http_response_code(400); exit('กรุณายืนยันการล้างข้อมูลจำลอง'); }
                require_once __DIR__.'/_private/demo-data.php';
                anemiaManageDemoData($db,$demoAction,$staff);
                unset($_SESSION['preview_sample']);
                $_SESSION['sample_setting_saved'] = $demoAction;
                header('Location: dashboard.php?view=sample-settings',true,303);
                exit;
            }
            if (!in_array($enabled,['0','1'],true)) { http_response_code(400); exit('กรุณาเลือกสถานะข้อมูลจำลอง'); }
            $save = $db->prepare("INSERT INTO anemia_host_setting (setting_key,enabled,changed_by,changed_at)
                VALUES ('staff_sample',?,?,?),('staff_sample_all_regions',?,?,?)
                ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),changed_by=VALUES(changed_by),changed_at=VALUES(changed_at)");
            $changedAt = date('Y-m-d H:i:s');
            $save->execute([(int)$enabled,$staff,$changedAt,(int)$allRegions,$staff,$changedAt]);
            unset($_SESSION['preview_sample']);
            $_SESSION['sample_setting_saved'] = true;
            header('Location: dashboard.php?view=sample-settings',true,303);
            exit;
        }
        if ($sampleMode) { http_response_code(403); exit('โหมดข้อมูลจำลองใช้สำหรับดูตัวอย่าง'); }
        if ($view !== 'access' || !$canManageAccess) { http_response_code(403); exit('บัญชีนี้ไม่มีสิทธิ์แก้ข้อมูล'); }
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf'])) { http_response_code(403); exit('คำขอหมดอายุ กรุณาเปิดหน้าใหม่'); }
        $action = $_POST['action'] ?? '';
        $data = anemiaAccessInput($_POST,$action==='reset');
        try {
            if (!$data || !in_array($action, ['create','update','reset'], true)) throw new DomainException('ตรวจชื่อผู้ใช้ บทบาท และพื้นที่อีกครั้ง');
            usageAuditEnsure($db);
            $_SESSION['access_notice'] = saveAnemiaAccess($db, $staff, $action, $data);
            usageAuditWrite($db,$identity,'access-change','access-'.$action);
        } catch (DomainException $error) {
            $_SESSION['access_notice'] = ['error'=>$error->getMessage()];
        }
        header('Location: dashboard.php?view=access', true, 303);
        exit;
    }
    if ($view==='regional-queue') {
        require_once __DIR__.'/_private/regional-queue.php';
        require_once __DIR__.'/_private/service-settings.php';
        $regionalKind=in_array($_GET['kind']??null,['appointment','callback'],true)?$_GET['kind']:'';
        $requestedState=$_GET['status']??'';
        $regionalState=is_string($requestedState) && ($requestedState==='served' || isset(ANEMIA_REQUEST_STATES[$requestedState]))?$requestedState:'';
        $regionalPage=filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000]])?:1;
        $lineSettings=anemiaServiceSettings('line-messaging',$db);
        $regionalHasLine=isset($lineSettings['updated_at']);
        $regionalIsProvince=$identity['role']==='provincial_report';
        $regionalRegion=(int)($regionalIsProvince?$identity['province_region']:$identity['region']);
        $regionalProvincesQuery=$db->prepare('SELECT code,name FROM anemia_province WHERE region=?'.($regionalIsProvince?' AND code=?':'').' ORDER BY name,code');
        $regionalProvincesQuery->execute($regionalIsProvince?[$regionalRegion,$identity['province_code']]:[$regionalRegion]);
        $regionalProvinces=$regionalProvincesQuery->fetchAll(PDO::FETCH_KEY_PAIR);
        $regionalProvince=$regionalIsProvince?$identity['province_code']:($_GET['province']??'');
        if (!is_string($regionalProvince) || !isset($regionalProvinces[$regionalProvince])) $regionalProvince='';
        $regionalFailed=($_GET['line']??'')==='failed';
        $regionalSummary=$regionalProvince===''?anemiaRegionalQueueSummary($db,$regionalRegion,$regionalHasLine):[];
        $regionalQueue=$regionalProvince!==''
            ?anemiaRegionalQueue($db,$regionalRegion,$regionalProvince,$regionalKind,$regionalState,$regionalPage,$regionalHasLine,$regionalFailed):[];
        $regionalNext=count($regionalQueue)>25;
        if ($regionalNext) array_pop($regionalQueue);
    }
    [$where,$params] = anemiaProvinceScope($identity, in_array($view, ['reports','overview','activity','evaluation'], true) ? $region : 0);
    $filter = $where ? ' WHERE ' . $where : '';
    $query = $db->prepare('SELECT COUNT(*) AS provinces, COUNT(DISTINCT region) AS regions, COALESCE(SUM(enabled=1),0) AS province_enabled FROM anemia_province' . $filter);
    $query->execute($params);
    $stats = $query->fetch(PDO::FETCH_ASSOC);
    $query = $db->prepare('SELECT code,name,region,enabled FROM anemia_province' . $filter . ' ORDER BY region,code');
    $query->execute($params);
    $provinces = $query->fetchAll(PDO::FETCH_ASSOC);
    $demoScope = $identity['role'] === 'provincial_report' ? 'p:'.$identity['province_code'] : ($region ? 'r:'.$region : 'all');
    if ($sampleMode) {
        $provinces = anemiaSampleProvinces($provinces,$sampleAllRegions);
        $stats['province_enabled'] = array_sum(array_column($provinces,'enabled'));
    }
    if ($isAdmin && $view==='overview') {
        $overviewData=['region'=>$region,'rows'=>null,'periods'=>null,'year'=>$_GET['overview_year']??null,'month'=>$_GET['overview_month']??null];
        if (!$sampleMode) {
            require_once __DIR__.'/_private/overview-counts.php';
            $now=new DateTimeImmutable('first day of this month');
            $from=$now->setDate((int)$now->format('Y')-2,1,1);
            $until=$now->modify('+1 month');
            $overviewData['periods']=array_map(static fn(DateTimeInterface $month): string => $month->format('Y-m'),iterator_to_array(new DatePeriod($from,new DateInterval('P1M'),$until),false));
            $overviewData['rows']=anemiaOverviewCounts($db,$from->format('Y-m-d'),$until->format('Y-m-d'));
        }
    }
    $activityEdition='all';
    $publishedVersions=[];
    if (in_array($view,['activity','reports'],true)) {
        require_once __DIR__.'/_private/screening-report.php';
        if (!$sampleMode) $publishedVersions=screeningRegistry($db);
        [$activityEdition,$activityVersions]=screeningReportFilter($publishedVersions,$_GET['form_version']??'all');
        $versionCaption=$activityVersions[$activityEdition];
    }
    if ($view==='reports') {
        require_once __DIR__.'/_private/province-report.php';
        $reportMonth=workspaceReportYearPeriod($_GET);
        $provinceEditionNote='คำขอใช้รุ่นจากรอบเริ่มประเมิน หากไม่พบรอบจะใช้รุ่นที่แนบกับคำขอ ข้อมูลที่ตรวจสอบรุ่นไม่ได้จัดอยู่ใน “ไม่ระบุรุ่น”';
        $provinceCriteria=[];
        if (!$sampleMode && isset($publishedVersions[$activityEdition])) {
            $provinceCriteria=screeningReportForms($db,[$activityEdition]);
        }
        $provinceScoreNote=$provinceCriteria
            ?'เกณฑ์คะแนน V'.$activityEdition.' · '.screeningCriteria($provinceCriteria[$activityEdition])
            :($activityEdition==='all'?'แต่ละรุ่นอาจใช้เกณฑ์ต่างกัน กรุณาเลือกรุ่นเพื่อดูเกณฑ์คะแนน':'ไม่สามารถยืนยันเกณฑ์คะแนนของข้อมูลที่ไม่ระบุรุ่น');
        $provinceReport=anemiaProvinceReport($db,$provinces,$reportMonth,$sampleMode,$activityEdition,$publishedVersions);
    }
    $attentionOnly = ($_GET['attention'] ?? '') === '1';
    $queueNow = $db->quote(date('Y-m-d H:i:s'));
    $overdue = "(state='scheduled' AND CASE WHEN appointment_slot IS NULL THEN appointment_at<$queueNow ELSE DATE(appointment_at)<DATE($queueNow) END)";
    $attention = "($overdue OR state IN ('pending','accepted') OR (state IN ('retry_contact','follow_up') AND next_contact_at<=$queueNow))";
    $todayStart=$db->quote(date('Y-m-d').' 00:00:00');
    $tomorrowStart=$db->quote(date('Y-m-d',strtotime('tomorrow')).' 00:00:00');
    $mobileFilters=[
        'pending'=>['รอรับเรื่อง',"q.state='pending'"],
        'today'=>['นัดวันนี้',"q.state='scheduled' AND q.appointment_at >= $todayStart AND q.appointment_at < $tomorrowStart"],
        'follow'=>['ต้องติดตาม',"($overdue OR q.state IN ('accepted','contacted','retry_contact','follow_up'))"],
        'history'=>['ประวัติ',"q.state IN ('attended','test_completed','closed')"],
    ];
    $queueTab = $_GET['tab'] ?? ($attentionOnly?'follow':'pending');
    if (!is_string($queueTab) || !isset($mobileFilters[$queueTab])) $queueTab='pending';
    $contactQueue=[];
    if ($view==='contact-queue') {
        if ($mobileQueue) {
            $metrics=array_map(static fn($entry)=>'COALESCE(SUM('.$entry[1].'),0)',$mobileFilters);
            $counts=$db->prepare('SELECT '.implode(', ',$metrics)." FROM $contactTable q WHERE $queueScope");
            $counts->execute($queueParams);
            $mobileTotals=array_combine(array_keys($mobileFilters),$counts->fetch(PDO::FETCH_NUM));
        } else {
        $stateCounts=$db->prepare("SELECT q.state,COUNT(*) FROM $contactTable q WHERE $queueScope".
            ($attentionOnly?' AND '.$attention:'').' GROUP BY q.state');
        $stateCounts->execute($queueParams);
        $queueStateTotals=$stateCounts->fetchAll(PDO::FETCH_KEY_PAIR);

        }
        $focusReceipt=$_GET['request'] ?? '';
        if (!is_string($focusReceipt) || !preg_match($demoQueue ? '/^DE-[0-9A-F]{16}$/D' : '/^AN-[0-9A-F]{16}$/D',$focusReceipt)) $focusReceipt='';
        $queuePage = filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]) ?: 1;
        $queueState = $_GET['status'] ?? '';
        if (!is_string($queueState) || !isset(ANEMIA_REQUEST_STATES[$queueState]) || $mobileQueue) $queueState='';
        $queueKind = $_GET['kind'] ?? '';
        if ($queueState!=='pending' || !in_array($queueKind,['appointment','callback'],true)) $queueKind='';
        $pageSize = $mobileQueue ? 3 : 15;
        $offset = $focusReceipt!=='' ? 0 : ($queuePage-1)*$pageSize;
        $queueLimit = ($pageSize+1).' OFFSET '.$offset;
        $listParams=$queueParams;
        $queueCondition=$focusReceipt!==''?' AND q.receipt=?':($mobileQueue?' AND ('.$mobileFilters[$queueTab][1].')':($attentionOnly?' AND '.$attention:''));
        if ($focusReceipt!=='') {
            $listParams[]=$focusReceipt;
        } elseif ($queueState!=='') {
            $queueCondition.=' AND q.state=?';
            $listParams[]=$queueState;
            if ($queueKind!=='') {
                $queueCondition.=' AND q.request_kind=?';
                $listParams[]=$queueKind;
            }
        }
        $queue=$db->prepare("SELECT receipt,facility,request_kind,contact_name,phone,preferred_date,submitted_at,state,appointment_slot,screening_version,screening_score,$overdue AS overdue FROM $contactTable q WHERE $queueScope".$queueCondition.' ORDER BY submitted_at DESC,receipt DESC LIMIT '.$queueLimit);
        $queue->execute($listParams);
        $contactQueue=$queue->fetchAll(PDO::FETCH_ASSOC);
        $queueNext=count($contactQueue)>$pageSize;
        if ($queueNext) array_pop($contactQueue);
    }
    if ($view==='assessment') {
        require_once __DIR__.'/_private/screening.php';
        $editions=screeningVersions($db,$isAdmin);
    }

    if ($view==='programme-report') {
        require_once __DIR__.'/_private/participant-programme.php';
        $query=$db->prepare("SELECT COUNT(*) AS started, COUNT(a.account_id) AS paired,
            AVG(CASE WHEN a.account_id IS NOT NULL THEN 100.0*b.score/NULLIF(b.max_score,0) END) AS before_mean,
            AVG(100.0*a.score/NULLIF(a.max_score,0)) AS after_mean
            FROM anemia_participant_programme_assessment b
            LEFT JOIN anemia_participant_programme_assessment a ON a.account_id=b.account_id AND a.programme_version=b.programme_version
                AND a.instrument_version=b.instrument_version AND a.phase='after'
            WHERE b.programme_version=? AND b.instrument_version=? AND b.phase='before'");
        $query->execute([ANEMIA_PROGRAMME_VERSION,ANEMIA_PROGRAMME_INSTRUMENT_VERSION]);
        $programmeStats=$query->fetch(PDO::FETCH_ASSOC);
        $query=$db->prepare('SELECT week_no,COUNT(*) AS completed FROM anemia_participant_programme_progress WHERE programme_version=? GROUP BY week_no');
        $query->execute([ANEMIA_PROGRAMME_VERSION]);
        $programmeProgress=$query->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $accessAccounts=[];
    if ($view==='access') {
        $scope=$isAdmin?'':" WHERE s.role='provincial_report' AND p.region=?";
        $accounts=$db->prepare('SELECT s.username,s.role,s.enabled,s.must_change_password,a.region,a.province_code
            FROM anemia_staff s LEFT JOIN anemia_staff_access a ON a.username=s.username
            LEFT JOIN anemia_province p ON p.code=a.province_code'.$scope.' ORDER BY s.username');
        $accounts->execute($isAdmin?[]:[(int)$identity['region']]);
        $accessAccounts=$accounts->fetchAll(PDO::FETCH_ASSOC);
        if (!$isAdmin) $provinces=array_values(array_filter($provinces,static fn(array $p): bool=>(int)$p['region']===(int)$identity['region']));
    }
    $auditRows = $view === 'audit' ? $db->query('SELECT actor,target_username,action_name,role_name,region,province_code,enabled,changed_at FROM anemia_access_audit ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($sampleMode && $view === 'access') {
        $accessAccounts = [['username'=>'sample-admin','role'=>'account_admin','enabled'=>1,'region'=>null,'province_code'=>null]];
        for ($zone=1;$zone<=13;$zone++) {
            $accessAccounts[] = ['username'=>sprintf('sample-zone-%02d',$zone),'role'=>'regional_report',
                'region'=>$zone,'province_code'=>null,'enabled'=>(int)($zone%4 !== 0)];
        }
    }
    if ($sampleMode && $view === 'audit') {
        $auditRows = [];
        for ($zone=1;$zone<=13;$zone++) {
            $auditRows[] = ['actor'=>'sample-admin','target_username'=>sprintf('sample-zone-%02d',$zone),
                'action_name'=>$zone%2 ? 'create' : 'update','role_name'=>'regional_report','region'=>$zone,
                'province_code'=>null,'enabled'=>(int)($zone%4 !== 0),'changed_at'=>date('Y-m-01 09:00:00')];
        }
    }
    $regionTotals = [];
    if ($view === 'overview') {
        foreach ($provinces as $province) {
            $zone = (int)$province['region'];
            $regionTotals[$zone] ??= ['all'=>0,'enabled'=>0];
            $regionTotals[$zone]['all']++;
            $regionTotals[$zone]['enabled'] += (int)$province['enabled'];
        }
    }
    if (in_array($view, ['overview','evaluation'], true)) {
        require_once __DIR__ . '/_private/evaluation.php';
        if (!isset(EVALUATION_AUDIENCES[$evaluationAudience])) $evaluationAudience='';
        $selectedVersion = ($_GET['version'] ?? '') === EVALUATION_LEGACY_VERSION && $view === 'evaluation' ? EVALUATION_LEGACY_VERSION : EVALUATION_VERSION;
        $selectedMonth = $view === 'overview' ? date('Y-m') : $evaluationMonth;
        $selectedAudience = $view === 'overview' ? '' : $evaluationAudience;
        if ($sampleMode && $selectedMonth === '') $evaluationMonth = $selectedMonth = date('Y-m');
        if ($sampleMode) require_once __DIR__ . '/_private/demo-data.php';
        $evaluation = $sampleMode
            ? (anemiaDemoReport($db,$demoScope,$selectedMonth)['evaluation'][$selectedAudience] ?? anemiaSampleEvaluation([],$selectedMonth,$selectedAudience))
            : evaluationReport($db,$identity,$region,$selectedAudience,$selectedMonth,$view === 'evaluation' && !in_array($_GET['download']??'',['csv','xlsx'],true),$selectedVersion);
    }
    if (in_array($view, ['overview','activity'], true)) {
        require_once __DIR__ . '/_private/activity.php';
        $activityMonth=$view==='activity'?workspaceReportYearPeriod($_GET):date('Y-m');
        $activityPeriodLabel=str_ends_with($activityMonth,'-all')
            ?'ทุกเดือน ปี '.((int)substr($activityMonth,0,4)+543):workspaceThaiMonth($activityMonth);
        [$activityWhere,$activityParams] = anemiaProvinceScope($identity,$region);
        if ($sampleMode) require_once __DIR__ . '/_private/demo-data.php';
        if ($view==='activity') $activityPeriodLabel.=' · '.$activityVersions[$activityEdition];
        $activity = $sampleMode ? anemiaDemoActivity($db,$demoScope,$activityMonth) : anemiaActivitySummary($db,$activityMonth,$activityWhere,$activityParams,$view==='activity',$activityEdition,$publishedVersions);
        if ($view==='activity') {
            $selectedIds=$activityEdition==='all'?array_keys($activity['compare']??[]):[$activityEdition];
            $reportForms=screeningReportForms($db,array_intersect($selectedIds,array_keys($publishedVersions)));
            $criteria=[];
            foreach ($reportForms as $id=>$form) $criteria['V'.$id]=screeningCriteria($form);
            $questionRows=screeningQuestionRows($activity,$reportForms);
            $priorAnswers=0;
            foreach ($activity['items']??[] as $entries) $priorAnswers+=array_sum(array_column($entries,'prior'));
            $comparison=[];
            $comparisonLabels=['start'=>'เริ่มประเมิน','first'=>'ทำครบ','review_done'=>'ทบทวน','high'=>'เสี่ยงสูงรอบแรก','directory'=>'เปิดค้นหา'];
            if ($activityEdition==='all') {
                $byVersion=$activity['compare']??[];
                if ($sampleMode) $byVersion['legacy']=$activity['counts']+['high'=>$activity['outcomes']['first']['high']??0];
                foreach ($activityVersions as $v=>$label) {
                    if ($v==='all') continue;
                    foreach ($comparisonLabels as $k=>$caption) $comparison[$label][$k]=(int)($byVersion[$v][$k]??0);
                }
            }
        }
    }
    $accessNotice = $sampleMode ? null : ($_SESSION['access_notice'] ?? null);
    if ($view === 'access' && !$sampleMode) unset($_SESSION['access_notice']);
    $sampleSettingSaved = $view === 'sample-settings' ? ($_SESSION['sample_setting_saved'] ?? false) : false;
    if ($view === 'sample-settings') unset($_SESSION['sample_setting_saved']);
    session_write_close();
    require __DIR__ . '/_private/release.php';
    $localRelease = anemiaRelease((string)@file_get_contents(__DIR__ . '/release.json'));
    if ($view === 'release') {
        $releaseSource = getenv('ANEMIA_RELEASE_MANIFEST') ?: '';
        $releaseChecked = $releaseSource !== '' && ($_GET['check'] ?? '') === '1';
        $centralRelease = $releaseChecked ? anemiaReadCentralRelease($releaseSource) : null;
    }
    if ($sampleMode && isset($_GET['download'])) { http_response_code(403); exit('ปิดการดาวน์โหลดในโหมดข้อมูลจำลอง'); }
    $exportFormat=$_GET['download']??'';
    if (in_array($exportFormat,['csv','xlsx'],true) && in_array($view,['reports','evaluation','activity','programme-report'],true)) {
        require_once __DIR__.'/_private/report-export.php';
    }
    if ($view === 'evaluation' && in_array($exportFormat,['csv','xlsx'],true)) {
        $scopeLabel=$identity['role']==='provincial_report'?'จังหวัดรหัส '.$identity['province_code']:($region?zoneLabel($region):'ทุกเขตและไม่ระบุจังหวัด');
        $n=(int)$evaluation['overall']['n'];
        $meta=[$selectedVersion,$scopeLabel,$evaluationMonth?:'ทุกเดือน',EVALUATION_AUDIENCES[$evaluationAudience]??'ทุกกลุ่ม'];
        $rows=[['รุ่นแบบประเมิน','พื้นที่','เดือน','กลุ่มผู้ตอบ','รายการ','จำนวนผู้ตอบ','จำนวนคำตอบ','ค่าเฉลี่ยเต็ม 5','ส่วนเบี่ยงเบนมาตรฐาน','ร้อยละระดับมากขึ้นไป']];
        $write=static function(array $cells) use (&$rows,$meta): void { $rows[]=[...$meta,...$cells]; };
        $write(['ความพึงพอใจรวม',$n,$n,$n?round((float)$evaluation['overall']['average'],2):'',isset($evaluation['overall']['sd'])?round((float)$evaluation['overall']['sd'],2):'',$n?round((int)$evaluation['overall']['satisfied']*100/$n,1):'']);
        foreach(EVALUATION_DOMAINS as $key=>$label){
            $data=$evaluation['domains'][$key]??null;
            $write([$label,(int)($data['respondents']??0),(int)($data['n']??0),$data?round((float)$data['average'],2):'',isset($data['sd'])?round((float)$data['sd'],2):'','']);
        }
        foreach(EVALUATION_TOPICS as $key=>$label)$write(['ข้อเสนอแนะ: '.$label,'',(int)($evaluation['topics'][$key]??0),'','','']);
        anemiaReportDownload($exportFormat,'anemia-satisfaction-summary',$rows);
    }
    if ($view === 'reports' && in_array($exportFormat,['csv','xlsx'],true)) {
        $rows=[['ช่วงเวลา','รุ่นแบบประเมิน','รหัสจังหวัด','จังหวัด','เขตสุขภาพ',...array_values(ANEMIA_PROVINCE_METRICS),'หมายเหตุรุ่น']];
        foreach ($provinceReport as $row) {
            $rows[]=[str_ends_with($reportMonth,'-all')?anemiaProvincePeriodLabel($reportMonth):$reportMonth,$versionCaption,$row['code'],$row['name'],zoneLabel((int)$row['region']),
                ...array_map(static fn($key): int=>(int)($row[$key]??0),array_keys(ANEMIA_PROVINCE_METRICS)),$provinceScoreNote];
        }
        anemiaReportDownload($exportFormat,'anemia-province-'.$reportMonth.'-'.$activityEdition,$rows);
    }
    if ($view==='activity' && in_array($exportFormat,['csv','xlsx'],true)) {
        $area=$identity['role']==='provincial_report'?($provinces[0]['name']??'จังหวัดที่รับผิดชอบ'):($region?zoneLabel($region):'ทุกเขตและผู้ไม่ระบุจังหวัด');
        $rows=[['ช่วงเวลา','พื้นที่','แหล่งข้อมูล','รุ่นแบบประเมิน','หมวด','รายการ','จำนวน']];
        $meta=[$activityMonth,$area,$sampleMode?'ข้อมูลจำลอง':'ข้อมูลจากระบบ',$activityVersions[$activityEdition]];
        foreach (['start'=>'เริ่มประเมิน','first'=>'ทำรอบแรกครบ','review_done'=>'ทบทวนแล้ว','directory'=>'เปิดค้นหาสถานบริการ'] as $key=>$label) {
            $rows[]=[...$meta,'ภาพรวม',$label,(int)$activity['counts'][$key]];
        }
        if ($sampleMode) foreach ($activity['counts'] as $key=>$count) {
            if (str_starts_with($key,'step_')) $rows[]=[...$meta,'ข้อมูลจำลอง','ข้อ '.substr($key,5),(int)$count];
        }
        foreach ($criteria as $versionLabel=>$ranges) $rows[]=[$meta[0],$area,$meta[2],$versionLabel,'เกณฑ์คะแนน',$ranges,''];
        foreach ($questionRows as $item) {
            $questionLabel='ข้อ '.$item['order'].' · '.$item['id'].' · '.$item['prompt'];
            foreach (['shown'=>'แสดง (รอบ)','answered'=>'ตอบ (รอบ)','percent'=>'ร้อยละที่ตอบ','prior'=>'ตอบก่อนเก็บยอดแสดง'] as $field=>$caption)
                $rows[]=[$meta[0],$area,$meta[2],$item['version'],$caption,$questionLabel,$item[$field]];
        }
        foreach (['first'=>'ครั้งแรก','review_done'=>'หลังทบทวน'] as $round=>$roundLabel) {
            foreach (['low'=>'ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','unknown'=>'ยังสรุปไม่ได้'] as $level=>$label) {
                $rows[]=[...$meta,$roundLabel,$label,(int)($activity['outcomes'][$round][$level]??0)];
            }
        }
        foreach ($comparison as $label=>$values) foreach ($comparisonLabels as $k=>$caption) {
            $rows[]=[$activityMonth,$area,$meta[2],$label,'เปรียบเทียบรุ่น',$caption,$values[$k]];
        }
        if (!$sampleMode) foreach (['appointment'=>'ขอนัดตรวจ','callback'=>'ฝากเบอร์ติดต่อกลับ'] as $kind=>$label) {
            foreach (['phones'=>'เบอร์ไม่ซ้ำ','rounds'=>'รอบ','requests'=>'คำขอ'] as $k=>$caption)
                $rows[]=[...$meta,$label,$caption,(int)($activity['requests'][$kind][$k]??0)];
        }
        anemiaReportDownload($exportFormat,'anemia-assessment-activity-'.$activityMonth.'-'.$activityEdition,$rows);
    }
    if ($view==='programme-report' && in_array($exportFormat,['csv','xlsx'],true)) {
        $rows=[
            ['รุ่นทั่วไป','เริ่มทำแบบประเมิน','ตอบครบทั้งสองครั้ง','เฉลี่ยก่อนเรียน (%)','เฉลี่ยหลังเรียน (%)'],
            ['ทุกเขต',(int)$programmeStats['started'],(int)$programmeStats['paired'],
                $programmeStats['before_mean']===null?'':round((float)$programmeStats['before_mean'],1),
                $programmeStats['after_mean']===null?'':round((float)$programmeStats['after_mean'],1)],
            [],
            ['สัปดาห์','กิจกรรม','รุ่นทั่วไป (คน)','กิจกรรมโรงเรียน (คน)','พื้นที่กิจกรรมโรงเรียน'],
        ];
        foreach (anemiaProgrammeWeeks() as $week=>[$title]) {
            $rows[]=[$week,$title,(int)($programmeProgress[$week]??0),
                $schoolProgress===null?'':(int)($schoolProgress[$week]??0),$region?zoneLabel($region):'ทุกเขต'];
        }
        anemiaReportDownload($exportFormat,'anemia-learning-progress',$rows);
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    http_response_code(503);
    error_log('Anemia dashboard failed (' . get_class($error) . ')');
    exit('ไม่สามารถโหลดข้อมูลหลังบ้านได้ กรุณาลองใหม่อีกครั้ง');
}
$tabs = ['overview'=>'ภาพรวม','reports'=>'รายงานจังหวัด','evaluation'=>'ประเมินโครงการ','activity'=>'สถิติการทดลองแบบประเมิน','team'=>'ทีมวิจัยและพัฒนา','guide'=>'คู่มือการใช้งาน','staff-features'=>'ฟีเจอร์เด่นสำหรับเจ้าหน้าที่','about'=>'เกี่ยวกับระบบ'];
$tabs['mobile'] = 'Anemia Staff';
$tabs['scanner-install'] = 'ติดตั้งแอปสแกน QR';
if ($isAdmin) $tabs += ['assessment'=>'แบบประเมิน','access'=>'จัดการสิทธิ์','audit'=>'ประวัติสิทธิ์','release'=>'เวอร์ชันและอัปเดต','sample-settings'=>'จัดการข้อมูล','services'=>'การเชื่อมต่อบริการ','contact-queue'=>'คำขอนัดและติดต่อกลับ','scan-request'=>'สแกน QR คำขอ'];
if ($canScreening) $tabs['assessment']='แบบประเมิน';
if ($canManageAccess) $tabs['access']='จัดการสิทธิ์';
if ($canViewServices) $tabs['services']='การเชื่อมต่อบริการ';
if ($canRegionalQueue) $tabs['regional-queue']='คำขอนัดและติดต่อกลับรายจังหวัด';
if ($canQueue) $tabs += ['contact-queue'=>'คำขอนัดและติดต่อกลับ','scan-request'=>'สแกน QR คำขอ'];
if ($isAdmin) $tabs['programme-report']='ผลการเรียนรู้';
if ($canNetwork) $tabs['network']='เครือข่ายหน่วยบริการ';
if ($isAdmin) $tabs['members']='สมาชิก';
if ($isAdmin) $tabs['voice-coach']='Voice Coach';
$showOverviewCharts = isset($overviewData);
$tabIcons = ['overview'=>'chart','reports'=>'map','evaluation'=>'ready','activity'=>'chart','assessment'=>'ready','access'=>'users','audit'=>'history','team'=>'users','guide'=>'book','staff-features'=>'spark','about'=>'info','release'=>'history','sample-settings'=>'chart','services'=>'spark','contact-queue'=>'phone','regional-queue'=>'phone','scan-request'=>'scan'];
$tabIcons['network']='hospital';
$tabIcons['members']='users';
$tabIcons['programme-report']='book';
$tabs['schools']='กิจกรรมโรงเรียน';
$tabIcons['schools']='users';
if ($canUsageAudit) $tabs['usage-audit']='ประวัติการใช้งาน';
$tabIcons['usage-audit']='history';
$tabIcons['voice-coach']='play';
$scopeName = $identity['role'] === 'provincial_report' ? ($provinces[0]['name'] ?? 'จังหวัดที่รับผิดชอบ') : ($region ? zoneLabel($region) : 'ทุกเขตสุขภาพ');
function accessFields(array $record, array $provinces, ?int $managedRegion=null): void
{
    ?>
    <label>บทบาท<select name="role" required>
     <?php foreach (($managedRegion===null?ANEMIA_REPORT_ROLES:['provincial_report'=>ANEMIA_REPORT_ROLES['provincial_report']]) as $key=>$label): ?><option value="<?= esc($key) ?>" <?= ($record['role'] ?? '') === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?>
    </select></label>
    <?php
    $selectedRegion=$managedRegion??(int)($record['region']??0);
    if (!$selectedRegion && !empty($record['province_code'])) {
        $selectedRegion=(int)(array_column($provinces,'region','code')[$record['province_code']]??0);
    }
    ?>
    <label>เขตสุขภาพ<select name="region"><?php if ($managedRegion===null): ?><option value="">ทุกเขตสุขภาพ</option><?php endif; ?>
     <?php foreach ($managedRegion===null?range(1,13):[$managedRegion] as $i): ?><option value="<?= $i ?>" <?= $selectedRegion === $i ? 'selected' : '' ?>><?= esc(zoneLabel($i)) ?></option><?php endforeach; ?>
    </select></label>
    <label data-access-province>จังหวัดสำหรับบัญชีระดับจังหวัด<select name="province"><option value="">เลือกจังหวัด</option>
     <?php foreach ($provinces as $province): ?><option value="<?= esc($province['code']) ?>" data-region="<?= (int)$province['region'] ?>" <?= ($record['province_code'] ?? '') === $province['code'] ? 'selected' : '' ?>><?= esc($province['name']) ?></option><?php endforeach; ?>
    </select></label>
    <label class="sample-option-switch access-enabled-switch">
     <strong>สถานะบัญชี</strong>
     <input type="checkbox" role="switch" name="enabled" value="1" <?= (int)($record['enabled'] ?? 1) ? 'checked' : '' ?>>
     <span class="access-enabled-status" aria-hidden="true"><span>ปิดใช้งาน</span><span>เปิดให้ใช้งาน</span></span>
     <span class="sample-option-track" aria-hidden="true"></span>
    </label>
    <?php
}
function workspaceThaiShortDate(string $value): string
{
    $date = new DateTimeImmutable($value,new DateTimeZone('Asia/Bangkok'));
    $days = ['อาทิตย์','จันทร์','อังคาร','พุธ','พฤหัสบดี','ศุกร์','เสาร์'];
    $months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return $days[(int)$date->format('w')].'ที่ '.$date->format('j').' '.$months[(int)$date->format('n')-1].' '.((int)$date->format('Y')+543);
}

function workspaceThaiMonth(string $month): string
{
    $months = [1=>'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    [$year,$number] = array_map('intval',explode('-',$month));
    return $months[$number] . ' ' . ($year + 543);
}

function workspaceReportDownloadMenu(array $filters): void
{
    ?>
    <details class="report-download-menu">
     <summary class="action" aria-label="เลือกรูปแบบดาวน์โหลด"><?= workspaceIcon('download') ?> ดาวน์โหลด <span aria-hidden="true">▾</span></summary>
     <div class="report-download-options">
      <?php foreach (['xlsx'=>'Excel (.xlsx)','csv'=>'CSV (.csv)'] as $format=>$label): ?>
       <a class="action" href="dashboard.php?<?= esc(http_build_query($filters+['download'=>$format])) ?>"><?= esc($label) ?></a>
      <?php endforeach; ?>
     </div>
    </details>
    <?php
}

function workspaceReportYearPeriod(array $filters): string
{
    $year=$filters['month_year']??null;
    $month=$filters['month_number']??null;
    $period=array_key_exists('month_number',$filters)
        ?(is_string($year) && is_string($month)?$year.'-'.($month===''?'all':$month):'')
        :($filters['month']??'');
    return is_string($period) && preg_match('/^20[0-9]{2}-(?:0[1-9]|1[0-2]|all)$/D',$period)
        ?$period:date('Y').'-all';
}

function workspaceMonthFilters(string $selected, bool $allowAll, string $monthLabel='เดือน'): void
{
    $currentYear=(int)date('Y');
    $year=$selected!==''?(int)substr($selected,0,4):$currentYear;
    $years=array_unique([...range($currentYear,$currentYear-3),$year]);
    rsort($years);
    ?>
    <label>ปี พ.ศ.<select name="month_year">
     <?php foreach ($years as $option): ?><option value="<?= $option ?>" <?= $option===$year?'selected':'' ?>><?= $option+543 ?></option><?php endforeach; ?>
    </select></label>
    <label><?= esc($monthLabel) ?><select name="month_number">
     <?php if ($allowAll): ?><option value="" <?= $selected===''||str_ends_with($selected,'-all')?'selected':'' ?>>ทุกเดือน</option><?php endif; ?>
     <?php for ($i=1;$i<=12;$i++):
       $number=sprintf('%02d',$i);
       $label=explode(' ',workspaceThaiMonth('2000-'.$number))[0]; ?>
      <option value="<?= $number ?>" <?= $number===substr($selected,5)?'selected':'' ?>><?= esc($label) ?></option>
     <?php endfor; ?>
    </select></label>
    <?php
}

require __DIR__ . '/_private/icons.php';
$printReports=['reports'=>'รายงานจังหวัด','evaluation'=>'ผลประเมินโครงการ','activity'=>'สถิติการทำแบบประเมิน','programme-report'=>'ผลการเรียนรู้'];
$selectedVersion??='';
$activityMonth??='';
$activityEdition??='all';
$printReportUrl=static function(string $report) use ($view,$region,$evaluationMonth,$activityMonth,$evaluationAudience,$sampleMode,$selectedVersion,$activityEdition): string {
    $query=['view'=>$report,'format'=>'print','region'=>$region,'preview'=>$sampleMode?'sample':'live'];
    if ($view===$report && $report!=='programme-report') $query['month']=$report==='activity'?$activityMonth:$evaluationMonth;
    if (in_array($report,['activity','reports'],true)) $query['form_version']=$activityEdition;
    if ($view===$report && $report==='evaluation') $query+=['audience'=>$evaluationAudience,'version'=>$selectedVersion];
    return 'dashboard.php?'.http_build_query($query);
};
if (($_GET['format']??'')==='print' && isset($printReports[$view])) {
    require __DIR__.'/_private/report-print-view.php';
    exit;
}
$staffAvatar=staffAvatar($db,$staff);
function staffAvatar(PDO $db,string $staff): array
{
    $query=$db->prepare('SELECT photo IS NOT NULL AS has_photo,avatar_icon FROM anemia_staff_photo WHERE username=?');
    $query->execute([$staff]);
    $row=$query->fetch(PDO::FETCH_ASSOC);
    $icon=$row['avatar_icon']??null;
    return ['hasPhoto'=>(bool)($row['has_photo']??false),'icon'=>$icon!==null && isset(STAFF_AVATAR_ICONS[$icon])?$icon:null];
}
function workspaceAccountAvatar(array $avatar): void
{
    $showPhoto=$avatar['hasPhoto'] && $avatar['icon']===null;
    ?>
    <img data-staff-photo alt="" width="48" height="48" <?= $showPhoto?'src="dashboard.php?account_photo=1"':'hidden' ?>>
    <?php foreach (STAFF_AVATAR_ICONS as $key=>$_): ?>
    <span data-staff-avatar-icon="<?= esc($key) ?>" <?= !$showPhoto && ($avatar['icon']??'person')===$key?'':'hidden' ?>><?= workspaceIcon($key) ?></span>
    <?php endforeach; ?>
    <?php
}
if ($view==='schools') {
    ob_start();
    try {
        $renderSchools=require __DIR__.'/_private/school-view.php';
        $renderSchools($db,$identity);
        $schoolContent=ob_get_clean();
    } catch (Throwable $error) {
        ob_end_clean();
        http_response_code(503);
        error_log('Anemia schools unavailable: '.get_class($error));
        $schoolContent='<p class="notice" role="alert">ยังเปิดกิจกรรมโรงเรียนไม่ได้ กรุณาลองอีกครั้ง</p>';
    }
}


function workspaceInfo(string $page, ?array $release = null): void
{
    if ($page === 'about'): ?>
   <h2>Anemia Portal</h2>
   <?php if ($release): ?>
   <p class="status"><?= workspaceIcon('history') ?> <strong>เวอร์ชัน <?= esc($release['version']) ?></strong><?php if (isset($release['build'])): ?> · build <?= esc($release['build']) ?><?php endif; ?></p>
   <?php endif; ?>
   <p>เว็บแอปโครงการประเมินตนเองเกี่ยวกับภาวะโลหิตจางสำหรับหญิงวัยเจริญพันธุ์ มีคลังความรู้และแบบประเมินความพึงพอใจ</p>
   <p>หลังบ้านแสดงทะเบียนพื้นที่ครบ 13 เขตสุขภาพ และสรุปผลประเมินความพึงพอใจตามสิทธิ์ของบัญชี</p>
   <p>แบบประเมินสุขภาพและคำขอติดต่อกลับอยู่ในขั้นต้นแบบ</p>
   <a class="action" href="index.html" target="_blank" rel="noopener"><?= workspaceIcon('home') ?>เปิดหน้าบ้านในแท็บใหม่</a>
    <?php else: ?>
   <h2>ศูนย์อนามัยที่ ๑๐ จังหวัดอุบลราชธานี</h2><p>กรมอนามัย กระทรวงสาธารณสุข</p>
   <h3>ทีมพัฒนา</h3><p>ดูแลเว็บแอป แบบประเมินออนไลน์ และระบบรายงานสำหรับเจ้าหน้าที่</p>
   <h3>ทีมวิจัย</h3><p>ดูแลการออกแบบแบบประเมิน การเก็บข้อมูล และการวิเคราะห์ผลโครงการ</p>
    <?php endif;
}

?>
<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= esc($unitScanner?'สแกน QR ประจำหน่วย':$tabs[$view]) ?> · Anemia Portal</title><script src="theme.js?v=8"></script><script defer src="installed-update.js"></script><link rel="stylesheet" href="style.css?v=portal-ui-v259">
<?php if ($view==='voice-coach' && isset(anemiaVoiceProgrammeSlots()[$slot])): ?><link rel="stylesheet" href="participant-programme.css?v=13"><?php endif; ?>
<link rel="manifest" href="<?= $scannerApp?'staff-scanner.webmanifest':'staff.webmanifest' ?>"><link rel="apple-touch-icon" href="<?= $scannerApp?'staff-scanner-192.png':'staff-icon-192.png' ?>"><meta name="theme-color" content="#392656">
<script defer src="staff-install.js?v=7"></script>
<?php if ($showOverviewCharts): ?>
<script defer src="health-region-map.js"></script>
<script defer src="national-registry.js"></script>
<script defer src="admin.js?v=staff-details-v26"></script>
<script defer src="hosted-dashboard.js?v=scroll-v9"></script>
<?php endif; ?>
<?php if ($view === 'scan-request'): ?><script defer src="jsQR.js?v=1.4.0"></script><script defer src="request-scanner.js?v=3"></script><?php endif; ?>
<?php if ($view==='schools'): ?><script defer src="qrcode.js?v=2.0.4"></script><script defer src="school-qr.js?v=7"></script><?php endif; ?>
</head><body class="staff-dashboard-page<?= $staffAppView?' staff-app-page':'' ?><?= $view==='mobile'?' staff-app-home':'' ?><?= $scannerApp?' staff-scanner-page':'' ?>">
<main style="max-width:1220px">
<?php if (!$staffAppView) workspaceBack($view === 'overview' ? 'index.html' : 'dashboard.php?view=overview'); ?>
<section class="panel wide" style="padding:0;overflow:hidden">
<div class="admin-shell hosted-workspace">
 <?php if ($staffAppView): ?>
 <header class="staff-app-bar">
  <span class="staff-mobile-mark"><?= workspaceIcon($scannerApp?'scan':'drop') ?></span>
  <div><strong><?= $scannerApp?'สแกน QR ประจำหน่วย':'Anemia Staff' ?></strong><small><?= esc($canQueue?$scanUnit:$scopeName) ?></small></div>
  <?php if ($mobileQueue): $newCount=array_sum($pendingContactCounts); ?>
   <a class="staff-app-bell" href="dashboard.php?view=contact-queue&amp;app=staff&amp;tab=pending" aria-label="คำขอใหม่ <?= $newCount ?> รายการ" data-staff-bell><?= workspaceIcon('bell') ?><span class="contact-pending-badge" data-pending-count="live.total" <?= $newCount===0?'hidden':'' ?>><?= $newCount>99?'99+':$newCount ?></span></a>
  <?php elseif (!$unitScanner): ?>
  <form method="post" action="<?= $scannerApp?'login?next=unit-scan':'login?next=mobile' ?>"><input type="hidden" name="csrf" value="<?= esc($token) ?>"><button type="submit" name="action" value="logout" aria-label="ออกจากระบบ" title="ออกจากระบบ"><?= workspaceIcon('logout') ?></button></form>
  <?php endif; ?>
 </header>
 <?php else: ?>
 <header class="admin-top no-print">
  <div class="workspace-header-art" aria-hidden="true"></div>
  <div class="admin-top-main">
   <div class="admin-brand"><span class="workspace-brand-icon"><?= workspaceIcon('drop') ?></span><div><strong>Anemia Portal</strong><span class="workspace-brand-caption">ศูนย์จัดการสำหรับเจ้าหน้าที่</span></div></div>
   <div class="workspace-account">
    <button type="button" class="workspace-identity" data-workspace-dialog="account" aria-haspopup="dialog" aria-label="จัดการบัญชี <?= esc($staff) ?>" title="บัญชีเจ้าหน้าที่"><span class="workspace-account-icon"><?php workspaceAccountAvatar($staffAvatar); ?></span><span><strong><?= esc($staff) ?></strong><small><?= esc($roleLabel) ?></small></span><span class="hosted-menu-caret" aria-hidden="true"></span></button>
    <form class="hosted-logout" method="post" action="login"><input type="hidden" name="csrf" value="<?= esc($token) ?>"><button class="action hosted-logout-button" name="action" value="logout" aria-label="ออกจากระบบ" title="ออกจากระบบ"><?= workspaceIcon('logout') ?></button></form>
   </div>
  </div>
  <nav class="admin-top-tabs" aria-label="เมนูหลังบ้าน">
   <?php
    $groups = [
        ['ภาพรวม','chart',['overview']],
        ['นัดหมาย','calendar',['regional-queue','contact-queue','scan-request']],
        ['รายงาน','map',['reports','schools','programme-report','activity','evaluation']],
        ['ระบบ','users',['members','access','voice-coach','network','sample-settings','services','audit','usage-audit']],
        ['แบบประเมิน','ready',['assessment']],
        ['ช่วยเหลือ','book',['guide','staff-features','about','team','release']],
    ];
    $historyKeys=array_values(array_intersect(['audit','usage-audit'],array_keys($tabs)));
    foreach ($groups as [$groupLabel,$groupIcon,$keys]):
        $items = array_intersect_key(array_flip($keys), $tabs);
        if (!$items) continue;
        $keys = array_keys($items);
        $hasCurrent = in_array($view,$keys,true);
        if (count($keys) === 1 && !in_array($keys[0],$historyKeys,true)): $key = $keys[0];
   ?>
    <a class="admin-tab" href="dashboard.php?view=<?= esc($key) ?>" <?= $hasCurrent ? 'aria-current="page"' : '' ?>><?= workspaceIcon($groupIcon) ?><?= esc($groupLabel) ?></a>
   <?php else: ?>
    <details class="hosted-menu-group<?= in_array($keys[0],['contact-queue','access'],true)?' hosted-menu-align-end':'' ?>" name="hosted-navigation" <?= $hasCurrent ? 'data-current' : '' ?>>
     <summary class="admin-tab">
      <?= workspaceIcon($groupIcon) ?><?= esc($groupLabel) ?>
      <?php if ($keys[0] === 'contact-queue'): $pendingAppointments = $pendingContactCounts['appointment']; ?>
       <span class="contact-pending-badge" data-pending-count="live.appointment" aria-label="คำขอนัดรอประสาน <?= $pendingAppointments ?> รายการ" <?= $pendingAppointments < 1 ? 'hidden' : '' ?>><?= $pendingAppointments > 99 ? '99+' : $pendingAppointments ?></span>
      <?php endif; ?>
      <span class="hosted-menu-caret" aria-hidden="true"></span>
     </summary>
     <div class="hosted-menu-links">
      <?php foreach ($keys as $key): ?>
       <?php if ($key===($historyKeys[0]??null)): ?>
        <details class="hosted-history-menu" <?= in_array($view,$historyKeys,true)?'open':'' ?>>
         <summary><?= workspaceIcon('history') ?> ประวัติ <span class="hosted-history-caret" aria-hidden="true"></span></summary>
         <div class="hosted-history-links">
         <?php foreach ($historyKeys as $historyKey): ?>
          <a href="dashboard.php?view=<?= esc($historyKey) ?>" <?= $view===$historyKey?'aria-current="page"':'' ?>><?= workspaceIcon($tabIcons[$historyKey]) ?><?= esc($tabs[$historyKey]) ?></a>
         <?php endforeach; ?>
         </div>
        </details>
       <?php elseif (!in_array($key,$historyKeys,true)): ?>
       <a href="dashboard.php?view=<?= esc($key) ?>" <?= $view === $key ? 'aria-current="page"' : '' ?> <?php if (in_array($key,['about','team'],true)): ?>data-workspace-dialog="<?= esc($key) ?>" aria-haspopup="dialog"<?php endif; ?>><?= workspaceIcon($tabIcons[$key]) ?><?= esc($tabs[$key]) ?></a>
       <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($keys[0]==='guide'): ?>
       <a class="staff-install-action" href="staff-install.html" data-staff-install><?= workspaceIcon('download') ?>ติดตั้ง Anemia Staff</a>
      <?php endif; ?>
     </div>
    </details>
   <?php endif; endforeach; ?>
  </nav>
 </header>
 <?php endif; ?>
 <div class="admin-content" id="staff-report-content">
  <?php if (!$staffAppView): ?><div class="admin-heading"><div class="workspace-heading-row"><h1 class="title"><span class="workspace-heading-icon" aria-hidden="true"><?= workspaceIcon($tabIcons[$view] ?? 'info') ?></span><span><?= esc($view === 'overview' ? 'ภาพรวมการคัดกรองและติดตาม' : $tabs[$view]) ?></span></h1>
 <?php if ($canSwitchDataMode): ?>
  <form class="workspace-data-mode no-print" action="dashboard.php" method="get" aria-label="แหล่งข้อมูล">
   <input type="hidden" name="view" value="<?= esc($view) ?>">
   <input type="hidden" name="region" value="<?= $region ?>">
   <input type="hidden" name="month" value="<?= esc(match ($view) {'reports'=>$reportMonth,'activity'=>$activityMonth,default=>$evaluationMonth}) ?>">
   <?php if ($sampleMode && in_array($view,['activity','reports'],true)): ?><input type="hidden" name="form_version" value="<?= esc($activityEdition) ?>"><?php endif; ?>
   <?php if ($showOverviewCharts): ?>
    <input type="hidden" name="overview_year">
    <input type="hidden" name="overview_month">
   <?php endif; ?>
   <?php if ($view==='evaluation'): ?>
    <input type="hidden" name="audience" value="<?= esc($evaluationAudience) ?>">
    <input type="hidden" name="version" value="<?= esc($selectedVersion) ?>">
   <?php endif; ?>
   <button type="submit" role="switch" aria-label="ใช้ข้อมูลจำลอง" aria-checked="<?= $sampleMode?'true':'false' ?>" name="preview" value="<?= $sampleMode?'live':'sample' ?>">
    <span class="workspace-data-live" aria-hidden="true">ข้อมูลจริง</span>
    <span class="workspace-data-sample" aria-hidden="true">ข้อมูลจำลอง</span>
   </button>
  </form>
  <script>
  (() => {
   const form=document.currentScript.previousElementSibling;
   const toggle=form.querySelector('[role=switch]');
   const initial=toggle.getAttribute('aria-checked');
   const reduce=matchMedia('(prefers-reduced-motion: reduce)');
   let waiting=false, ready=false;
   form.addEventListener('submit',event=>{
    if(ready||reduce.matches)return;
    event.preventDefault();
    if(waiting)return;
    waiting=true;
    toggle.setAttribute('aria-checked',String(initial==='false'));
    setTimeout(()=>{ready=true;form.requestSubmit(toggle);},220);
   });
   window.addEventListener('pageshow',event=>{
    if(!event.persisted)return;
    waiting=ready=false;
    toggle.setAttribute('aria-checked',initial);
   });
  })();
  </script>
 <?php endif; ?>
   </div>
   <?php if ($view !== 'overview'): ?><p><?= esc($scopeName) ?></p><?php endif; ?>
   <?php if ($view==='scan-request'): ?><a class="action no-print" href="dashboard.php?view=mobile"><?= workspaceIcon('back') ?>งานเจ้าหน้าที่</a><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($showOverviewCharts): ?>
  <section class="hosted-sample" aria-label="แดชบอร์ดการคัดกรองและติดตาม">
   <script type="application/json" id="hosted-overview-data"><?= json_encode($overviewData,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR) ?></script>
   <div id="hosted-sample-dashboard"><noscript>เปิด JavaScript เพื่อดูกราฟ แผนที่ และตัวกรอง</noscript></div>
   <script>
   (() => {
    const report = document.getElementById('hosted-sample-dashboard');
    report.setAttribute('aria-busy','true');
    report.innerHTML = '<div class="report-loading-card sample-report-loading" role="status"><span class="report-spinner" aria-hidden="true"></span>กำลังเตรียมกราฟและรายงาน</div>';
    document.addEventListener('DOMContentLoaded', () => {
     if (report.getAttribute('aria-busy') !== 'true') return;
     report.setAttribute('aria-busy','false');
     report.textContent = 'ยังเปิดกราฟและรายงานไม่ได้ กรุณาโหลดหน้าใหม่';
    },{once:true});
   })();
   </script>
  </section>
  <?php endif; ?>
  <?php if ($view === 'overview'): ?>
  <?php $responseCount=(int)$evaluation['overall']['n']; ?>
  <section class="card admin-report hosted-live-summary staff-detail-card">
   <div class="hosted-registry-heading"><span class="iconbox"><?= workspaceIcon('ready') ?></span><div><h2>ประเมินการใช้งาน</h2><p><?= $sampleMode ? 'ตัวอย่างเดือน' : 'ข้อมูลที่ส่งจริงในเดือน' ?> <?= esc(date('m/Y')) ?></p></div></div>
   <dl><div><dt>แบบประเมินที่ได้รับ</dt><dd><?= number_format($responseCount) ?></dd></div>
   <div><dt>ความพึงพอใจเฉลี่ย เต็ม 5</dt><dd><?= $responseCount ? number_format((float)$evaluation['overall']['average'],2) : '—' ?></dd></div></dl>
   <a class="action staff-detail-link" href="dashboard.php?view=evaluation&amp;region=<?= $region ?>"><?= workspaceIcon('report') ?>เปิดรายงานประเมินโครงการ</a>
  </section>
  <section class="card admin-report hosted-live-summary staff-detail-card">
   <div><h2>การใช้งานแบบประเมินต้นแบบ</h2><p>จำนวนครั้งในเดือน <?= esc($activityPeriodLabel) ?></p></div>
   <dl><div><dt>เริ่มทดลอง</dt><dd><?= number_format($activity['counts']['start']) ?></dd></div>
   <div><dt>ทำรอบแรกครบ</dt><dd><?= number_format($activity['counts']['first']) ?></dd></div></dl>
   <a class="action staff-detail-link" href="dashboard.php?view=activity&amp;region=<?= $region ?>"><?= workspaceIcon('chart') ?>ดูสถิติแต่ละขั้นตอน</a>
  </section>
  <?php require __DIR__ . '/_private/school-summary-card.php'; ?>
  <section class="hosted-registry-section" aria-label="ทะเบียนพื้นที่จากฐานข้อมูลจริง">
  <h2><?= $sampleMode ? 'ทะเบียนพื้นที่ตัวอย่าง' : 'ทะเบียนจากฐานข้อมูลบนโฮสต์' ?></h2>
  <div class="admin-kpis hosted-kpis">
    <?php foreach ([
      ['map','เขตสุขภาพ','regions'],
      ['province','จังหวัดในทะเบียน','provinces'],
      ['ready','จังหวัดที่ตั้งสถานะเปิด','province_enabled'],
    ] as [$symbol,$label,$key]): ?>
      <a class="card staff-detail-card staff-kpi-link" href="dashboard.php?view=reports&amp;region=<?= $region ?>#province-register"><span class="iconbox"><?= workspaceIcon($symbol) ?></span><div class="admin-kpi-copy"><span><?= esc($label) ?></span><strong><?= number_format((int)$stats[$key]) ?></strong></div><?= workspaceIcon('next') ?></a>
    <?php endforeach; ?>
  </div>
  <section class="card admin-report hosted-registry staff-detail-card">
   <div class="hosted-registry-heading"><span class="iconbox"><?= workspaceIcon('report') ?></span><div><h2>ทะเบียนพื้นที่</h2><p>ดูรายชื่อจังหวัด เขตสุขภาพ และสถานะการเตรียมเปิดบริการ</p></div></div>
   <a class="action primary staff-detail-link" href="dashboard.php?view=reports&amp;region=<?= $region ?>#province-register"><?= workspaceIcon('map') ?>ดูรายงานจังหวัด</a>
  </section>
  <details class="card admin-report hosted-region-progress">
   <summary class="region-progress-summary">
    <span class="iconbox" aria-hidden="true"><?= workspaceIcon('map') ?></span>
    <strong>สถานะทะเบียนรายเขต</strong>
    <span class="region-progress-summary-count">เปิด <?= array_sum(array_column($regionTotals,'enabled')) ?> / <?= array_sum(array_column($regionTotals,'all')) ?> จังหวัด</span>
    <span class="region-progress-chevron" aria-hidden="true"></span>
   </summary>
   <div class="region-progress-grid">
   <?php foreach ($regionTotals as $zone=>$totals): ?>
    <a href="dashboard.php?view=reports&amp;region=<?= $zone ?>"<?= $totals['enabled']===$totals['all'] ? ' data-complete' : '' ?>>
     <span class="region-progress-icon" aria-hidden="true"><?= workspaceIcon('map') ?></span>
     <span class="region-progress-label"><?= esc(zoneLabel($zone)) ?></span>
     <strong class="region-progress-total"><?= $totals['enabled'] ?> / <?= $totals['all'] ?></strong>
     <span class="region-progress-arrow" aria-hidden="true"><?= workspaceIcon('next') ?></span>
     <meter min="0" max="<?= $totals['all'] ?>" value="<?= $totals['enabled'] ?>" aria-label="จังหวัดที่ตั้งสถานะเปิด"></meter>
    </a>
   <?php endforeach; ?>
   </div>
  </details></section>
  <?php elseif ($view === 'schools'): ?>
   <?= $schoolContent ?>
  <?php elseif ($view === 'activity'): ?>
  <div class="admin-report-toolbar activity-report-toolbar no-print">
  <form class="admin-filters hosted-scope-filter hosted-filter-row" method="get"><input type="hidden" name="view" value="activity">
   <?php if ($canChooseRegion): ?><label>เขตสุขภาพ<select name="region"><option value="0">ทุกเขต</option>
    <?php for ($i=1;$i<=13;$i++): ?><option value="<?= $i ?>" <?= $region === $i ? 'selected' : '' ?>><?= esc(zoneLabel($i)) ?></option><?php endfor; ?>
   </select></label><?php endif; ?>
   <?php workspaceMonthFilters($activityMonth,true,'เดือนที่เริ่มประเมิน'); ?>
   <label>รุ่นแบบประเมิน<select name="form_version">
   <?php foreach ($activityVersions as $v=>$label): ?><option value="<?= esc((string)$v) ?>" <?= (string)$v===$activityEdition?'selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
   </select></label>
   <button class="action" type="submit"><?= workspaceIcon('filter') ?>แสดงข้อมูล</button>
  </form>
  <div class="actions">
  <?php workspaceReportDownloadMenu(['view'=>'activity','region'=>$region,'month'=>$activityMonth,'form_version'=>$activityEdition,'preview'=>$sampleMode?'sample':'live']); ?>
  <a class="action primary" href="<?= esc($printReportUrl('activity')) ?>" target="_blank" rel="noopener" aria-label="พิมพ์รายงาน" title="พิมพ์รายงาน"><?= workspaceIcon('print') ?> พิมพ์รายงาน</a>
  </div>
  </div>
  <?php
   $activityCounts = $activity['counts'];
   $riskLabels = ['low'=>'ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','unknown'=>'ยังสรุปไม่ได้'];
   $riskTotals = array_map('array_sum',$activity['outcomes']);
  ?>
  <section class="knowledge-hero page-heading staff-data-hero">
   <span class="iconbox"><?= workspaceIcon('chart') ?></span>
   <div><h2>ภาพรวมการประเมิน</h2><p><?= esc($scopeName) ?> · <?= esc($activityPeriodLabel) ?> · <?= $sampleMode?'ข้อมูลจำลอง':'ข้อมูลจากระบบ' ?></p></div>
  </section>
  <?php require __DIR__.'/_private/activity-cards.php'; ?>
  <?php if ($comparison): ?><section class="card admin-report"><div class="tablewrap"><?php require __DIR__.'/_private/activity-comparison.php'; ?></div></section><?php endif; ?>
  <section class="card admin-report">
   <?php require __DIR__.'/_private/question-report.php'; ?>
  </section>
  <div class="staff-data-charts activity-risk-only">
   <section class="card admin-chart-card"><h2>ระดับผลก่อนและหลังทบทวน</h2><p>ร้อยละคิดจากยอดของแต่ละรอบ ใช้ดูการกระจายของผล</p>
    <?php foreach ($riskLabels as $levelKey=>$label): ?>
     <div class="staff-data-risk"><h3><?= esc($label) ?></h3>
      <?php foreach (['first'=>'ครั้งแรก','review_done'=>'หลังทบทวน'] as $roundKey=>$roundLabel):
       $count=$activity['outcomes'][$roundKey][$levelKey] ?? 0; $total=$riskTotals[$roundKey];
      ?>
       <div class="staff-data-bar"><span><?= esc($roundLabel) ?></span><meter min="0" max="<?= max(1,$total) ?>" value="<?= $count ?>" aria-label="<?= esc($label.' '.$roundLabel) ?>"></meter><strong><?= number_format($count) ?> · <?= $total?number_format(100*$count/$total,1).'%':'—' ?></strong></div>
      <?php endforeach; ?>
     </div>
    <?php endforeach; ?>
   </section>
  </div>
  <section class="card admin-report"><h2>การใช้งานแต่ละขั้นตอน</h2>
   <p>นับครั้งต่อรอบทดลอง ผู้ที่ไม่ระบุจังหวัดรวมอยู่ในรายงานทุกเขตของส่วนกลาง</p>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>ขั้นตอน</th><th>จำนวนครั้ง</th></tr></thead><tbody>
    <?php foreach (ANEMIA_ACTIVITY_LABELS as $key=>$label): if (str_starts_with($key,'step_')) continue; ?><tr><th scope="row"><?= esc($label) ?></th><td><?= number_format($activity['counts'][$key]) ?></td></tr><?php endforeach; ?>
   </tbody></table></div>
  </section>
  <section class="card admin-report"><h2>ระดับผลตัวอย่าง</h2>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>ระดับ</th><th>รอบแรก</th><th>หลังทบทวน</th></tr></thead><tbody>
    <?php foreach (['low'=>'ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','unknown'=>'ยังสรุปไม่ได้'] as $key=>$label): ?>
     <tr><th scope="row"><?= esc($label) ?></th><td><?= number_format($activity['outcomes']['first'][$key] ?? 0) ?></td><td><?= number_format($activity['outcomes']['review_done'][$key] ?? 0) ?></td></tr>
    <?php endforeach; ?>
   </tbody></table></div>
  </section>
  <?php elseif ($view === 'reports'): ?>
  <div class="admin-report-toolbar province-report-toolbar no-print">
   <form class="admin-filters hosted-filter-row" method="get"><input type="hidden" name="view" value="reports">
    <?php if ($canChooseRegion): ?><label>เขตสุขภาพ<select name="region"><option value="0">ทุกเขต</option>
     <?php for ($i=1;$i<=13;$i++): ?><option value="<?= $i ?>" <?= $region === $i ? 'selected' : '' ?>><?= esc(zoneLabel($i)) ?></option><?php endfor; ?>
    </select></label><?php endif; ?>
    <?php workspaceMonthFilters($reportMonth,true); ?>
   <label>รุ่นแบบประเมิน<select name="form_version">
   <?php foreach ($activityVersions as $v=>$label): ?><option value="<?= esc((string)$v) ?>" <?= (string)$v===$activityEdition?'selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
   </select></label>
    <button class="action" type="submit"><?= workspaceIcon('filter') ?>แสดง</button>
   </form>
   <div class="actions"><?php if (!$sampleMode): ?><?php workspaceReportDownloadMenu(['view'=>'reports','region'=>$region,'month'=>$reportMonth,'form_version'=>$activityEdition]); ?><?php endif; ?><a class="action primary" href="dashboard.php?<?= esc(http_build_query(['view'=>'reports','region'=>$region,'month'=>$reportMonth,'form_version'=>$activityEdition,'preview'=>$sampleMode?'sample':'live','format'=>'print'])) ?>" target="_blank" rel="noopener" aria-label="พิมพ์รายงาน" title="พิมพ์รายงาน"><?= workspaceIcon('print') ?></a></div>
  </div>
  <section class="card admin-report province-performance" aria-labelledby="province-performance-title">
   <h2 id="province-performance-title">ผลคัดกรองและการส่งต่อรายจังหวัด</h2>
   <p><?= esc(anemiaProvincePeriodLabel($reportMonth)) ?> · <?= esc($versionCaption) ?> · <?= $sampleMode?'ข้อมูลจำลอง':'ข้อมูลจากระบบ' ?></p>
   <?php if (!$sampleMode): ?><p class="report-note"><?= esc($provinceScoreNote) ?></p><?php endif; ?>
   <?php $shortMetrics=['started'=>'เริ่ม','completed'=>'ทำครบ','low'=>'ต่ำ','medium'=>'ปานกลาง',
       'high'=>'สูง','unknown'=>'ไม่สรุป','requested'=>'ส่งคำขอ','attended'=>'มารับบริการ',
       'tested'=>'ตรวจแล้ว','confirmed'=>'ผลยืนยัน']; ?>
   <div class="tablewrap"><table class="admin-table">
    <thead><tr><th scope="col" rowspan="2">จังหวัด</th><th scope="colgroup" colspan="6">การคัดกรอง (ครั้ง)</th><th scope="colgroup" colspan="4">การส่งต่อ (คำขอ)</th></tr>
    <tr><?php foreach (ANEMIA_PROVINCE_METRICS as $key=>$label): ?><th scope="col" title="<?= esc($label) ?>" aria-label="<?= esc($label) ?>"><?= esc($shortMetrics[$key] ?? $label) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($provinceReport as $row): ?>
     <tr><th scope="row"><?= esc($row['name']) ?></th><?php foreach (ANEMIA_PROVINCE_METRICS as $key=>$_): ?><td><?= number_format($row[$key]) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    <?php if (!$provinceReport): ?><tr><td colspan="11">ไม่มีจังหวัดในขอบเขตที่เลือก</td></tr><?php endif; ?>
    </tbody>
    <?php if ($provinceReport): ?><tfoot><tr><th scope="row">รวมพื้นที่ที่เลือก</th>
     <?php foreach (ANEMIA_PROVINCE_METRICS as $key=>$_): ?><td><strong><?= number_format(array_sum(array_column($provinceReport,$key))) ?></strong></td><?php endforeach; ?>
    </tr></tfoot><?php endif; ?>
   </table></div>
   <details class="province-report-notes">
    <summary>วิธีนับและขอบเขตข้อมูล</summary>
   <p class="notice"><?= esc($provinceEditionNote) ?></p>
   <p class="notice">ผลคัดกรองนับตามเดือนที่เริ่มและจังหวัดที่ผู้ใช้ระบุ ผลส่งต่อนับตามเดือนที่ส่งคำขอและจังหวัดของหน่วยบริการในทะเบียน โดยแสดงผลติดตามล่าสุดของคำขอในเดือนนั้น</p>
   <p class="notice">ยอดคัดกรองและยอดคำขอมาจากคนละชุดข้อมูล จึงยังคำนวณอัตราจากการคัดกรองไปถึงการตรวจรายคนไม่ได้ ข้อมูลการเรียนยังไม่แยกตามจังหวัด</p>
   </details>
  </section>
  <details class="card admin-report" id="province-register"><summary>ทะเบียนจังหวัด</summary>
  <div class="tablewrap"><table class="admin-table"><thead><tr><th>รหัส</th><th>จังหวัด</th><th>เขตสุขภาพ</th><th>สถานะจังหวัด</th></tr></thead><tbody>
  <?php foreach ($provinces as $p): ?><tr><td><?= esc($p['code']) ?></td><th scope="row"><?= esc($p['name']) ?></th><td><?= esc(zoneLabel((int)$p['region'])) ?></td><td><?= (int)$p['enabled'] ? 'ตั้งสถานะเปิด' : 'ปิด' ?></td></tr><?php endforeach; ?>
  </tbody></table></div></details>
  <?php elseif ($view === 'programme-report'): ?>
  <div class="actions no-print" style="justify-content:flex-end">
   <?php workspaceReportDownloadMenu(['view'=>'programme-report','region'=>$region]); ?>
  <a class="action primary" href="<?= esc($printReportUrl('programme-report')) ?>" target="_blank" rel="noopener" aria-label="พิมพ์รายงาน" title="พิมพ์รายงาน"><?= workspaceIcon('print') ?> พิมพ์รายงาน</a>
  </div>
  <?php require __DIR__ . '/_private/school-summary-card.php'; ?>
  <section class="card admin-report">
   <h2>กิจกรรม 12 สัปดาห์ · รุ่นทั่วไป</h2>
   <p>รายงานกิจกรรมรุ่นทั่วไปจากข้อมูลฉบับร่าง เปรียบเทียบคะแนนของผู้ที่ตอบครบทั้งก่อนและหลังในแบบประเมินรุ่นเดียวกัน</p>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>เริ่มทำแบบประเมิน</th><th>ตอบครบทั้งสองครั้ง</th><th>เฉลี่ยก่อนเรียน</th><th>เฉลี่ยหลังเรียน</th></tr></thead><tbody><tr>
    <td><?= number_format((int)$programmeStats['started']) ?> คน</td><td><?= number_format((int)$programmeStats['paired']) ?> คน</td>
    <td><?= $programmeStats['before_mean']===null?'—':number_format((float)$programmeStats['before_mean'],1).'%' ?></td>
    <td><?= $programmeStats['after_mean']===null?'—':number_format((float)$programmeStats['after_mean'],1).'%' ?></td>
   </tr></tbody></table></div>
     </section>
  <section class="card admin-report">
   <h2>ความคืบหน้ารายสัปดาห์</h2>
   <p>ยอดกิจกรรมโรงเรียนตาม <?= esc($scopeName) ?> นับผู้เรียนไม่ซ้ำในแต่ละสัปดาห์</p>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>สัปดาห์</th><th>กิจกรรม</th><th>รุ่นทั่วไป (คน)</th><th>กิจกรรมโรงเรียน (คน)</th></tr></thead><tbody>
    <?php foreach (anemiaProgrammeWeeks() as $week=>[$title]): ?><tr><th scope="row"><?= $week ?></th><td><?= esc($title) ?></td><td><?= number_format((int)($programmeProgress[$week] ?? 0)) ?></td><td data-school-week-metric="<?= $week ?>"><?= $schoolProgress===null?'—':number_format($schoolProgress[$week]??0) ?></td></tr><?php endforeach; ?>
   </tbody></table></div>
  </section>
  <?php elseif ($view === 'evaluation'):
     $total=(int)$evaluation['overall']['n'];
     $average=$total?number_format((float)$evaluation['overall']['average'],2):'—';
     $satisfied=$total?number_format((int)$evaluation['overall']['satisfied']*100/$total,1).'%':'—';
  ?>
  <div class="admin-report-toolbar no-print">
  <form class="admin-filters evaluation-filters hosted-filter-row" method="get"><input type="hidden" name="view" value="evaluation">
   <?php if($canChooseRegion): ?><label>พื้นที่<select name="region"><option value="0">ทุกเขต</option>
    <?php for($i=1;$i<=13;$i++): ?><option value="<?= $i ?>" <?= $region===$i?'selected':'' ?>><?= esc(zoneLabel($i)) ?></option><?php endfor; ?>
   </select></label><?php endif; ?>
   <label>กลุ่มผู้ตอบ<select name="audience"><option value="">ทุกกลุ่ม</option>
    <?php foreach(EVALUATION_AUDIENCES as $key=>$label): ?><option value="<?= esc($key) ?>" <?= $evaluationAudience===$key?'selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
   </select></label>
   <label>รุ่นแบบประเมิน<select name="version"><?php foreach ([EVALUATION_VERSION,EVALUATION_LEGACY_VERSION] as $version): ?><option <?= $version === $selectedVersion ? 'selected' : '' ?>><?= esc($version) ?></option><?php endforeach; ?></select></label>
   <?php workspaceMonthFilters($evaluationMonth,true); ?>
   <button class="action" type="submit"><?= workspaceIcon('filter') ?>แสดงผล</button>
  </form>
  <div class="actions">
   <a class="action" href="feedback.php"><?= workspaceIcon('ready') ?>เปิดแบบประเมิน</a>
   <?php if (!$sampleMode): ?><?php workspaceReportDownloadMenu(['view'=>'evaluation','region'=>$region,'audience'=>$evaluationAudience,'month'=>$evaluationMonth,'version'=>$selectedVersion]); ?><?php endif; ?>
   <a class="action primary" href="dashboard.php?<?= esc(http_build_query(['view'=>'evaluation','region'=>$region,'audience'=>$evaluationAudience,'month'=>$evaluationMonth,'version'=>$selectedVersion,'preview'=>$sampleMode?'sample':'live','format'=>'print'])) ?>" target="_blank" rel="noopener" aria-label="พิมพ์รายงาน" title="พิมพ์รายงาน"><?= workspaceIcon('print') ?> พิมพ์รายงาน</a>
  </div></div>
  <p class="notice"><?= esc($identity['role']==='provincial_report'?($provinces[0]['name']??'จังหวัดที่รับผิดชอบ'):($region?zoneLabel($region):'ทุกเขตและผู้ไม่ระบุจังหวัด')) ?> · <?= esc(EVALUATION_AUDIENCES[$evaluationAudience]??'ทุกกลุ่ม') ?> · <?= esc($evaluationMonth ? workspaceThaiMonth($evaluationMonth) : 'ทุกเดือน') ?> · <?= esc($selectedVersion) ?></p>
  <div class="admin-kpis hosted-kpis">
    <section class="card"><span>แบบประเมินที่ส่งแล้ว</span><strong><?= number_format($total) ?></strong></section>
    <a class="card domain-link" href="#domain-scores"><span>ความพึงพอใจเฉลี่ย (เต็ม 5)</span><strong><?= esc($average) ?></strong><small>ดูคะแนนรายด้าน ›</small></a>
    <a class="card domain-link" href="#domain-scores"><span>ส่วนเบี่ยงเบนมาตรฐาน (S.D.)</span><strong><?= isset($evaluation['overall']['sd']) ? number_format((float)$evaluation['overall']['sd'],2) : '—' ?></strong><small>ดูคะแนนรายด้าน ›</small></a>
    <section class="card"><span>ให้คะแนนรวมระดับมากขึ้นไป</span><strong><?= esc($satisfied) ?></strong></section>
  </div>
  <p class="notice">สำหรับตัวชี้วัดความพึงพอใจของงานวิจัย เลือกกลุ่ม “เจ้าหน้าที่” เพื่อดูผลตามประเด็นในร่างโครงการ</p>
  <p class="notice">นับจำนวนแบบประเมินที่ส่ง ผู้ตอบเลือกกลุ่มและจังหวัดเอง คะแนนรายด้านเฉลี่ยจากคะแนนของแต่ละแบบประเมิน โดยเว้นข้อที่เลือกว่ายังไม่ได้ใช้ หากมีคะแนนน้อยกว่า 2 แบบ จะเว้นค่า S.D.</p>
  <section class="card admin-report" id="domain-scores" tabindex="-1"><h2>คะแนนแยกตามด้าน</h2>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>ด้าน</th><th>แบบประเมินที่ให้คะแนน</th><th>จำนวนข้อที่ให้คะแนน</th><th>เฉลี่ย / 5</th><th>S.D.</th></tr></thead><tbody>
   <?php foreach(EVALUATION_DOMAINS as $key=>$label): $item=$evaluation['domains'][$key]??null; ?>
    <tr><th scope="row"><?= esc($label) ?></th><td><?= (int)($item['respondents']??0) ?></td><td><?= (int)($item['n']??0) ?></td><td><?= $item?number_format((float)$item['average'],2):'—' ?></td><td><?= isset($item['sd']) ? number_format((float)$item['sd'],2) : '—' ?></td></tr>
   <?php endforeach; ?>
   </tbody></table></div>
  </section>
  <section class="card admin-report evaluation-topics"><h2>เรื่องที่อยากให้ปรับ</h2><p>ผู้ตอบเลือกได้มากกว่าหนึ่งเรื่อง</p>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>เรื่อง</th><th>จำนวนแบบประเมินที่เลือก</th></tr></thead><tbody>
   <?php foreach(EVALUATION_TOPICS as $key=>$label): ?><tr><th scope="row"><?= esc($label) ?></th><td><?= (int)($evaluation['topics'][$key]??0) ?></td></tr><?php endforeach; ?>
   </tbody></table></div>
  </section>
  <section class="card admin-report"><h2>ข้อเสนอแนะเพิ่มเติม</h2>
   <?php $comments = $sampleMode ? ['อยากให้หน้าผลประเมินสรุปขั้นตอนถัดไปให้เห็นทันที','อยากให้ค้นหาบทความตามเรื่องที่สนใจได้ง่ายขึ้น'] : ($evaluation['comments'] ?? []); ?>
   <?php if ($comments): ?><p>แสดงสูงสุด 30 ข้อความล่าสุดตามตัวกรอง</p><ul>
    <?php foreach ($comments as $comment): ?><li><?= nl2br(esc($comment)) ?></li><?php endforeach; ?>
   </ul><?php else: ?><p>ยังไม่มีข้อเสนอแนะเพิ่มเติมในตัวกรองนี้</p><?php endif; ?>
  </section>
  <?php elseif ($view === 'access'): ?>
  <div class="booking-settings-heading">
   <p>ผู้ดูแลหลักจัดการบัญชีทุกพื้นที่ ผู้ดูแลเขตจัดการบัญชีจังหวัดในเขตของตน</p>
   <?php if (!$sampleMode): ?>
   <button type="button" class="action primary" id="access-create-trigger" aria-haspopup="dialog" aria-label="สร้างบัญชีเจ้าหน้าที่" title="สร้างบัญชีเจ้าหน้าที่"><?= workspaceIcon('plus') ?></button>
   <?php endif; ?>
  </div>
  <?php if (isset($accessNotice['error'])): ?><p class="status high" role="alert"><?= esc($accessNotice['error']) ?></p>
  <?php elseif (!empty($accessNotice['password'])): ?>
   <dialog class="booking-settings-dialog" id="access-password-result" aria-labelledby="access-password-result-title">
    <h3 id="access-password-result-title"><?= ($accessNotice['action']??'')==='reset'?'ออกรหัสชั่วคราวแล้ว':'สร้างบัญชีแล้ว' ?></h3>
    <div class="access-issued-credentials">
     <label for="access-issued-username">ชื่อผู้ใช้
      <input id="access-issued-username" type="text" value="<?= esc($accessNotice['username']) ?>" readonly autocomplete="off" spellcheck="false">
     </label>
     <label for="access-issued-password">รหัสผ่านชั่วคราว
      <input id="access-issued-password" type="text" value="<?= esc($accessNotice['password']) ?>" readonly autocomplete="off" spellcheck="false">
     </label>
    </div>
    <p id="access-password-copy-status" role="status" hidden></p>
    <p class="notice">รหัสนี้แสดงครั้งเดียว กรุณาส่งให้เจ้าของบัญชีโดยตรง</p>
    <form method="dialog" class="actions access-form-actions">
     <button type="button" class="action" id="access-copy-password">คัดลอกรหัสผ่าน</button>
     <button type="submit" class="action primary">เสร็จสิ้น</button>
    </form>
   </dialog>
  <?php elseif ($accessNotice): ?><p class="status" role="status">บันทึกสิทธิ์ของ <?= esc($accessNotice['username']) ?> แล้ว</p><?php endif; ?>
  <?php if (!$sampleMode): ?>
  <dialog id="access-create-dialog" class="booking-settings-dialog" aria-labelledby="access-create-title" closedby="any">
   <div class="booking-settings-heading">
    <h3 id="access-create-title">สร้างบัญชีเจ้าหน้าที่</h3>
    <form method="dialog"><button type="submit" class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
   </div>
   <form method="post" class="admin-access-form" id="access-create-form">
    <input type="hidden" name="csrf" value="<?= esc($token) ?>">
    <label>ชื่อผู้ใช้<input name="username" required maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,39}" autocomplete="off"></label>
    <?php accessFields([], $provinces,$isAdmin?null:(int)$identity['region']); ?>
    <div class="actions access-form-actions">
    <button class="action" type="button" id="access-username-template">เติมชื่อผู้ใช้จากพื้นที่</button>
    <button class="action primary" name="action" value="create"><?= workspaceIcon('users') ?>สร้างบัญชีและรหัสผ่าน</button>
    </div>
   </form>
  </dialog><?php else: ?><p>บัญชีตัวอย่างสำหรับดูรูปแบบการจัดสิทธิ์</p><?php endif; ?>
  <div class="access-region-groups" id="access-account-list">
  <?php
  $provinceByCode=array_column($provinces,null,'code');
  $accountGroups=[];
  $provincesByRegion=[];
  foreach ($provinces as $province) {
      $provincesByRegion[(int)$province['region']][$province['code']]=$province;
  }
  foreach ($accessAccounts as $account) {
      $key=$account['role']==='account_admin' ? 0 : (int)($account['region']??$provinceByCode[$account['province_code']??'']['region']??14);
      $accountGroups[$key][$account['province_code']??''][]=$account;
  }
  $keys=array_unique([...array_keys($accountGroups),...array_keys($provincesByRegion)]);
  sort($keys,SORT_NUMERIC);
  $renderAccount=static function(array $account) use ($provinceByCode,$sampleMode): void {
    $province=$provinceByCode[$account['province_code']??'']??null;
    $accountRegion=(int)($account['region']??$province['region']??0);
    $roleLabel=ANEMIA_REPORT_ROLES[$account['role']]??($account['username']==='anemia-admin'?'ผู้ดูแลระบบ · ทีมพัฒนา':'ผู้ดูแลระบบหลัก');
    $scopeLabelText=$province['name']??($accountRegion?zoneLabel($accountRegion):'');
    $editable=!$sampleMode && $account['role']!=='account_admin';
  ?>
   <button type="button" class="card admin-account access-account-tile" aria-haspopup="dialog"
    data-username="<?= esc($account['username']) ?>" data-role="<?= esc($account['role']) ?>"
    data-region="<?= $accountRegion?:'' ?>" data-province="<?= esc($province['code']??'') ?>"
    data-enabled="<?= (int)$account['enabled'] ?>" data-editable="<?= $editable?'1':'0' ?>">
    <span class="iconbox"><?= workspaceIcon($account['role']==='account_admin'?'lock':'person') ?></span>
    <span class="access-account-copy"><strong><?= esc($account['username']) ?></strong>
     <span class="access-account-state<?= $account['enabled']?' is-enabled':'' ?>" data-access-state><?= !$account['enabled']?'ปิดใช้งาน':(!empty($account['must_change_password'])?'รอเปลี่ยนรหัส':'เปิดใช้งาน') ?></span>
     <small data-access-description><?= esc($roleLabel) ?><?= $scopeLabelText!==''?' · '.esc($scopeLabelText):'' ?></small>
    </span>
   </button>
  <?php }; ?>
  <?php foreach ($keys as $key):
    $group=$accountGroups[$key]??[];
    $regionProvinces=$provincesByRegion[$key]??[];
    $groupTitle=match ($key) {0=>'ผู้ดูแลระบบ',14=>'บัญชีที่ไม่ได้กำหนดเขต',default=>zoneLabel($key)};
    $accountCount=array_sum(array_map('count',$group));
    $regionalAccounts=$regionProvinces?($group['']??[]):array_merge([], ...array_values($group));
  ?>
  <section class="<?= $regionProvinces?'access-region-tree':'' ?>" aria-labelledby="access-region-<?= $key ?>">
   <div class="access-region-root">
    <h2 id="access-region-<?= $key ?>">
     <?php if ($regionProvinces): ?>
     <button type="button" class="card access-region-toggle" aria-expanded="false" aria-controls="access-provinces-<?= $key ?>">
      <span class="iconbox access-region-icon"><?= workspaceIcon('map') ?></span><span class="access-region-label"><?= esc($groupTitle) ?><small><?= count($regionProvinces) ?> จังหวัด · <?= $accountCount-count($regionalAccounts) ?> บัญชีจังหวัด</small></span>
      <?= workspaceIcon('next') ?>
     </button>
     <?php else: ?><?= esc($groupTitle) ?> <small><?= $accountCount ?> บัญชี</small><?php endif; ?>
    </h2>
    <?php if ($regionalAccounts): ?>
     <div class="admin-accounts hosted-access-accounts">
      <?php foreach ($regionalAccounts as $account) $renderAccount($account); ?>
     </div>
    <?php endif; ?>
   </div>
   <?php if ($regionProvinces): ?>
   <ul class="access-province-branches" id="access-provinces-<?= $key ?>" hidden>
    <?php foreach ($regionProvinces as $code=>$province): $provinceAccounts=$group[$code]??[]; ?>
    <li>
     <div class="access-province-heading">
      <?php if ($provinceAccounts): ?>
       <details>
        <summary><?= workspaceIcon('person') ?> <strong><?= esc($province['name']) ?></strong> <small><?= count($provinceAccounts) ?> บัญชี</small></summary>
        <div class="admin-accounts hosted-access-accounts">
         <?php foreach ($provinceAccounts as $account) $renderAccount($account); ?>
        </div>
       </details>
      <?php else: ?>
       <span><?= workspaceIcon('person') ?> <strong><?= esc($province['name']) ?></strong> <small>ยังไม่มีบัญชี</small></span>
      <?php endif; ?>
      <?php if (!$sampleMode): ?>
       <button type="button" class="action" data-add-province="<?= esc((string)$code) ?>" data-add-region="<?= $key ?>"
        aria-haspopup="dialog" aria-label="เพิ่มบัญชีจังหวัด<?= esc($province['name']) ?>"><?= workspaceIcon('plus') ?></button>
      <?php endif; ?>
     </div>
    </li>
    <?php endforeach; ?>
   </ul>
   <?php endif; ?>
  </section>
  <?php endforeach; ?>
  </div>
  <dialog id="access-account-dialog" class="booking-settings-dialog" aria-labelledby="access-account-title" closedby="any">
   <div class="booking-settings-heading">
    <h3 id="access-account-title"></h3>
    <form method="dialog"><button class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
   </div>
   <p data-access-summary></p>
   <p data-access-readonly hidden></p>
   <?php if (!$sampleMode && $isAdmin && $staff==='admin'): ?>
    <button type="button" class="action" id="access-team-reset-trigger" aria-haspopup="dialog" hidden><?= workspaceIcon('lock') ?>ออกรหัสชั่วคราวให้ทีมพัฒนา</button>
   <?php endif; ?>
   <?php if (!$sampleMode): ?>
   <form method="post" class="admin-access-form" id="access-account-form" hidden>
    <input type="hidden" name="csrf" value="<?= esc($token) ?>">
    <input type="hidden" name="username">
    <?php accessFields([], $provinces,$isAdmin?null:(int)$identity['region']); ?>
    <div class="actions access-form-actions">
    <button class="action primary" name="action" value="update"><?= workspaceIcon('save') ?>บันทึกสิทธิ์</button>
    <button type="button" class="action" id="access-reset-trigger" aria-haspopup="dialog"><?= workspaceIcon('lock') ?>ออกรหัสชั่วคราวใหม่</button>
    </div>
   </form>
   <?php endif; ?>
  </dialog>
  <?php if (!$sampleMode): ?>
  <dialog class="booking-settings-dialog" id="access-reset-dialog" aria-labelledby="access-reset-title">
   <h3 id="access-reset-title">ยืนยันการออกรหัสชั่วคราวใหม่</h3>
   <p>บัญชี <strong data-reset-username></strong> จะต้องใช้รหัสชั่วคราวเพื่อเข้าสู่ระบบและตั้งรหัสผ่านใหม่ รหัสเดิมจะใช้ไม่ได้</p>
   <div class="actions access-form-actions">
    <form method="dialog"><button class="action" autofocus>ยกเลิก</button></form>
    <button type="submit" form="access-account-form" class="action primary" name="action" value="reset" formnovalidate>ยืนยันออกรหัส</button>
   </div>
  </dialog>
  <?php endif; ?>
  <script>
  const passwordResult=document.getElementById('access-password-result');
  if(passwordResult){
   const passwordField=document.getElementById('access-issued-password');
   const copyStatus=document.getElementById('access-password-copy-status');
   document.getElementById('access-copy-password').addEventListener('click',async()=>{
    try {
     await navigator.clipboard.writeText(passwordField.value);
     copyStatus.textContent='คัดลอกรหัสผ่านแล้ว';
    } catch {
     passwordField.focus();
     passwordField.select();
     copyStatus.textContent='เลือกรหัสไว้แล้ว ให้คัดลอกด้วยแป้นพิมพ์';
    }
    copyStatus.hidden=false;
   });
   passwordResult.addEventListener('close',()=>passwordResult.remove(),{once:true});
   passwordResult.showModal();
  }
  document.querySelectorAll('.admin-access-form').forEach(form=>{
   const {role,region,province}=form.elements;
   const updateProvinceVisibility=()=>{
    const regional=['regional_report','regional_admin'].includes(role.value);
    province.closest('[data-access-province]').hidden=regional;
    province.disabled=regional;
   };
   role.addEventListener('change',updateProvinceVisibility);
   updateProvinceVisibility();
   const filterProvinces=()=>{
    for(const option of province.options){
     const outside=Boolean(region.value&&option.dataset.region&&option.dataset.region!==region.value);
     if(outside&&option.selected)province.value='';
     option.hidden=option.disabled=outside;
    }
   };
   region.addEventListener('change',filterProvinces);
   filterProvinces();
  });
  document.getElementById('access-create-trigger')?.addEventListener('click',()=>{
   document.getElementById('access-create-dialog').showModal();
  });
  const createAccessForm=document.getElementById('access-create-form');
  document.getElementById('access-username-template')?.addEventListener('click',()=>{
   const {username,role,region,province}=createAccessForm.elements;
   const provincial=role.value==='provincial_report';
   const regional=['regional_admin','regional_report'].includes(role.value);
   if((provincial&&!province.value)||(regional&&!region.value)||(!provincial&&!regional)){
    (provincial?province:regional?region:role).focus();
    return;
   }
   const used=new Set(Array.from(document.querySelectorAll('#access-account-list [data-username]'),account=>account.dataset.username));
   const base=provincial?'anemia-p'+province.value:'anemia-zone-'+region.value.padStart(2,'0');
   let suffix=0;
   let candidate=base;
   while(used.has(candidate))candidate=base+'-'+String(++suffix).padStart(2,'0');
   username.value=candidate;
   username.focus();
  });
  const accessDialog=document.getElementById('access-account-dialog');
  const accessForm=document.getElementById('access-account-form');
  const openAccessReset=()=>{
   const resetDialog=document.getElementById('access-reset-dialog');
   resetDialog.querySelector('[data-reset-username]').textContent=accessForm.elements.username.value;
   resetDialog.showModal();
  };
  document.getElementById('access-reset-trigger')?.addEventListener('click',openAccessReset);
  const teamResetTrigger=document.getElementById('access-team-reset-trigger');
  teamResetTrigger?.addEventListener('click',openAccessReset);
  const accessList=document.getElementById('access-account-list');
  const setRegionExpanded=(button,expanded)=>{
   document.getElementById(button.getAttribute('aria-controls')).hidden=!expanded;
   button.setAttribute('aria-expanded',String(expanded));
  };
  accessList.addEventListener('click',event=>{
   const toggle=event.target.closest('.access-region-toggle');
   if(toggle){
    const expanded=accessList.querySelector('.access-region-toggle[aria-expanded="true"]');
    if(expanded)setRegionExpanded(expanded,false);
    if(expanded!==toggle)setRegionExpanded(toggle,true);
    return;
   }
   const add=event.target.closest('[data-add-province]');
   if(add&&createAccessForm){
    const fields=createAccessForm.elements;
    createAccessForm.reset();
    fields.role.value='provincial_report';
    fields.role.dispatchEvent(new Event('change'));
    fields.region.value=add.dataset.addRegion;
    fields.region.dispatchEvent(new Event('change'));
    fields.province.value=add.dataset.addProvince;
    document.getElementById('access-create-trigger').click();
    document.getElementById('access-username-template').click();
    return;
   }
   const account=event.target.closest('[data-username]');
   if(!account)return;
   const {username,role,region,province,enabled,editable}=account.dataset;
   accessDialog.querySelector('#access-account-title').textContent=username;
   accessDialog.querySelector('[data-access-summary]').textContent=account.querySelector('[data-access-description]').textContent+' · '+account.querySelector('[data-access-state]').textContent;
   const readonly=accessDialog.querySelector('[data-access-readonly]');
   readonly.hidden=editable==='1';
   readonly.textContent=role==='account_admin'?'บัญชีผู้ดูแลระบบ':'บัญชีตัวอย่าง';
   if(teamResetTrigger){
    teamResetTrigger.hidden=username!=='anemia-admin';
    teamResetTrigger.style.display=teamResetTrigger.hidden?'none':'';
   }
   if(accessForm){
    accessForm.elements.username.value=username;
    accessForm.hidden=editable!=='1';
    if(!accessForm.hidden){
     const fields=accessForm.elements;
     fields.role.value=role;
     fields.role.dispatchEvent(new Event('change'));
     if(region)fields.region.value=region;
     else fields.region.selectedIndex=0;
     fields.province.value='';
     fields.region.dispatchEvent(new Event('change'));
     fields.province.value=province;
     fields.enabled.checked=enabled==='1';
    }
   }
   accessDialog.showModal();
  });
  </script>
  <?php elseif ($view === 'usage-audit'): ?>
   <?php require __DIR__ . '/_private/usage-audit-view.php'; ?>
  <?php elseif ($view === 'voice-coach'): ?>
   <?php require __DIR__ . '/_private/voice-coach-view.php'; ?>
  <?php elseif ($view === 'audit'): ?>
  <section class="card admin-report"><h2>การเปลี่ยนสิทธิ์ล่าสุด</h2><p>แสดงสูงสุด 100 รายการ</p>
   <?php if (!$auditRows): ?><p>ยังไม่มีประวัติการเปลี่ยนสิทธิ์</p><?php else: ?>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>วันเวลา</th><th>ผู้ดำเนินการ</th><th>บัญชี</th><th>รายการ</th><th>บทบาทและพื้นที่</th><th>สถานะ</th></tr></thead><tbody>
   <?php foreach ($auditRows as $row): ?><tr>
    <td><?= esc($row['changed_at']) ?></td><td><?= esc($row['actor']) ?></td><th scope="row"><?= esc($row['target_username']) ?></th>
    <td><?= esc(match($row['action_name']) {'create'=>'สร้างบัญชี','update'=>'แก้ไขสิทธิ์','seed'=>'เตรียมบัญชี',default=>$row['action_name']}) ?></td>
    <td><?= esc(ANEMIA_REPORT_ROLES[$row['role_name']] ?? $row['role_name']) ?><?= $row['region'] ? ' · '.esc(zoneLabel((int)$row['region'])) : ($row['province_code'] ? ' · จังหวัดรหัส '.esc($row['province_code']) : '') ?></td>
    <td><?= (int)$row['enabled'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></td>
   </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <?php elseif ($view === 'staff-features'): require __DIR__.'/_private/staff-features-view.php'; ?>
  <?php elseif ($view === 'guide'): require __DIR__.'/_private/guide-view.php'; ?>
  <?php elseif ($view === 'about'): ?>
  <section class="card admin-report"><?php workspaceInfo($view, $localRelease); ?></section>
  <?php elseif ($view === 'members'): require __DIR__.'/_private/members-view.php'; ?>
  <?php elseif ($view === 'network'): require __DIR__.'/_private/network-view.php'; ?>
  <?php elseif ($view === 'mobile'): require __DIR__.'/_private/staff-mobile-view.php'; ?>
  <?php elseif ($view === 'scanner-install'): ?>
  <section class="card admin-report staff-scanner-install" data-install-other-app>
   <h1>ติดตั้งแอปสแกน QR</h1><p>เปิดจากหน้าจอหลักเพื่อสแกนใบรับคำขอของผู้มารับบริการ ระบบใช้หน่วยบริการตามสิทธิ์บัญชีของคุณ</p>
   <div class="actions">
    <a class="action primary" href="#scanner-install-help" data-staff-install><?= workspaceIcon('download') ?>ติดตั้งแอปสแกน QR</a>
    <a class="action" href="dashboard.php?view=scan-request&amp;app=unit"><?= workspaceIcon('scan') ?>เปิดหน้าสแกน</a>
    <a class="action" href="dashboard.php?view=mobile"><?= workspaceIcon('back') ?>งานเจ้าหน้าที่</a>
   </div>
   <p data-install-result data-app-name="สแกน QR ประจำหน่วย" role="status" hidden></p>
   <div id="scanner-install-help" data-install-help>
    <h2>ติดตั้งผ่านเมนูเบราว์เซอร์</h2>
    <p>หากเปิดจากแอป Anemia Staff อยู่ ให้เปิด<a href="dashboard.php?view=scan-request&amp;app=unit">หน้าสแกน QR ประจำหน่วย</a>ใน Safari หรือ Chrome ก่อนเพิ่มไปยังหน้าจอหลัก</p>
    <p><strong>iPhone / iPad</strong> ใน Safari เลือก แชร์ → เพิ่มไปยังหน้าจอโฮม</p>
    <p><strong>Android</strong> ใน Chrome เปิดเมนู ⋮ แล้วเลือก ติดตั้งแอป หรือ เพิ่มลงในหน้าจอหลัก</p>
   </div>
  </section>
  <?php elseif ($view === 'scan-request'): ?>
  <div class="request-scanner-layout">
   <?php if ($scannedRequest):
     $demoScan=str_starts_with($scannedRequest['receipt'],'DE-');
     $states=ANEMIA_REQUEST_STATES;
   ?>
   <section class="card admin-report request-scan-result" aria-labelledby="scan-result-heading">
    <div class="sample-section-heading"><span class="iconbox"><?= workspaceIcon('ready') ?></span><div><h2 id="scan-result-heading">พบคำขอ</h2><p><?= $demoScan?'คิวทดสอบ':'คิวจริง' ?> · <?= esc($scannedRequest['receipt']) ?></p></div></div>
    <div class="request-scan-state" data-state="<?= esc($scannedRequest['state']) ?>"><span><?= workspaceIcon('ready') ?><strong>สถานะล่าสุด · <?= esc($states[$scannedRequest['state']] ?? 'ยังไม่ทราบสถานะ') ?></strong></span><small>ตรวจเมื่อ <?= esc(date('d/m/Y H:i:s')) ?></small></div>
    <dl>
     <div><dt>หน่วยบริการ</dt><dd><?= esc($scannedRequest['facility']) ?></dd></div>
     <div><dt>ความประสงค์</dt><dd><?= $scannedRequest['request_kind']==='appointment'?'ขอนัดเข้าตรวจ':'ขอให้ติดต่อกลับ' ?></dd></div>
     <div><dt>ชื่อที่ใช้ติดต่อ</dt><dd><?= esc($scannedRequest['contact_name']) ?></dd></div>
     <div><dt>เบอร์โทร</dt><dd><a href="tel:<?= esc($scannedRequest['phone']) ?>"><?= esc($scannedRequest['phone']) ?></a></dd></div>
     <?php if (!$unitScanner): ?><div><dt>วันที่สะดวก</dt><dd><?= esc($scannedRequest['preferred_date'] ?? 'ไม่ระบุ') ?></dd></div>
     <div><dt>เวลาที่ส่งคำขอ</dt><dd><?= esc(workspaceThaiShortDate($scannedRequest['submitted_at']).' เวลา '.substr($scannedRequest['submitted_at'],11,5).' น.') ?></dd></div><?php endif; ?>
     <?php if ($scannedRequest['appointment_at']): ?><div><dt>วันนัด</dt><dd><?= esc(anemiaAppointmentLabel($scannedRequest['appointment_at'],$scannedRequest['appointment_slot'])) ?></dd></div><?php endif; ?>
     <?php if ($scannedRequest['checked_in_at']): ?><div><dt>เวลาเช็กอิน</dt><dd><?= esc($scannedRequest['checked_in_at']) ?></dd></div><?php endif; ?>
    </dl>
    <?php $screening = requestScreeningDetails($scannedRequest); ?>
    <section class="assessment-score-card" aria-label="ผลคัดกรองเบื้องต้น">
     <strong><?= esc($screening['summary']) ?></strong>
     <?php if ($screening['criteria'] !== ''): ?><div class="assessment-score-criteria"><?= esc($screening['criteria']) ?></div><?php endif; ?>
    </section>
    <div class="actions">
     <?php if (in_array($scannedRequest['state'],ANEMIA_REQUEST_ACTIONS['attended'][1],true)): ?>
      <form method="post">
       <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="receipt" value="<?= esc($scannedRequest['receipt']) ?>">
       <button class="action primary" name="scan_action" value="check_in"><?= workspaceIcon('ready') ?>ยืนยันเข้ารับบริการ</button>
      </form>
     <?php endif; ?>
     <a class="action" href="dashboard.php?view=contact-queue<?= $unitScanner?'&amp;app=staff':'' ?><?= $demoScan?'&amp;demo=1':'' ?>&amp;request=<?= esc($scannedRequest['receipt']) ?>"><?= workspaceIcon('next') ?>เปิดไทม์ไลน์</a>
     <?php if ($unitScanner): ?><a class="action" href="dashboard.php?view=scan-request&amp;app=unit"><?= workspaceIcon('scan') ?>สแกนรายการถัดไป</a><?php endif; ?>
    </div>
   </section>
   <?php endif; ?>
   <?php if (!$unitScanner || !$scannedRequest): ?>
   <section class="card admin-report<?= $unitScanner?' staff-app-capture':'' ?>">
    <?php if (!$unitScanner): ?><div class="sample-section-heading"><span class="iconbox"><?= workspaceIcon('scan') ?></span><div><h2>ตรวจใบรับคำขอ</h2><p>สแกน QR จากหน้าจอหรือจากใบที่บันทึกไว้</p></div></div><?php endif; ?>
    <?php if ($scanMessage !== ''): ?><p class="status" role="alert"><?= esc($scanMessage) ?></p><?php endif; ?>
    <?php if ($unitScanner): ?><div class="staff-scan-frame"><span aria-hidden="true"></span><?php endif; ?>
    <video id="request-scan-video" muted playsinline hidden aria-label="ภาพจากกล้องสำหรับสแกน QR"></video>
    <?php if ($unitScanner): ?></div><?php endif; ?>
    <div class="actions request-scan-controls">
     <button type="button" id="request-scan-start" class="action"><?= workspaceIcon('scan') ?>เปิดกล้อง</button>
     <button type="button" id="request-scan-stop" class="action" hidden><?= workspaceIcon('close') ?>ปิดกล้อง</button>
     <label id="request-scan-drop" class="request-scan-drop">
      <?php if ($unitScanner): ?><?= workspaceIcon('scan') ?>เลือกภาพ QR<?php else: ?><span class="iconbox"><?= workspaceIcon('scan') ?></span><span><strong>ใส่ภาพใบรับคำขอ</strong><small>แตะเลือกไฟล์ ลากภาพมาวาง หรือวางภาพที่คัดลอกไว้</small></span><?php endif; ?>
      <input type="file" id="request-scan-file" accept="image/*" aria-label="เลือกภาพ QR">
     </label>
    </div>
    <form id="request-scanner-form" method="post" class="request-scanner-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <label><?= $unitScanner?'เลขคำขอ':'เลขคำขอหรือลิงก์จากใบรับคำขอ' ?><input name="receipt" type="text" required maxlength="512" autocomplete="off" spellcheck="false" placeholder="เช่น AN-…"></label>
     <button type="submit" class="action primary"><?= workspaceIcon('ready') ?>ตรวจคำขอ</button>
    </form>
    <p id="request-scan-message" role="status"></p>
   </section>
   <?php endif; ?>
  </div>
  <?php elseif ($view === 'regional-queue'): require __DIR__.'/_private/regional-queue-view.php'; ?>
  <?php elseif ($view === 'contact-queue'): ?>
  <p id="queue-navigation-status" role="status" hidden></p>
  <section class="card admin-report" id="queue-content">
  <?php if ($mobileQueue): ?>
  <?php $mobileQueueUrl='dashboard.php?view=contact-queue&app=staff'.($demoQueue?'&demo=1':''); ?>
  <h1 class="staff-queue-title"><?= $focusReceipt!==''?'รายละเอียดคำขอ':($queueTab==='history'?'ประวัติ':'งานของฉัน') ?></h1>
  <?php if ($focusReceipt==='' && $queueTab!=='history'): ?>
  <nav class="staff-queue-tabs" aria-label="ประเภทงาน">
   <?php foreach (['pending','today','follow'] as $tab): ?>
   <a href="<?= esc($mobileQueueUrl.'&tab='.$tab) ?>" <?= $queueTab===$tab?'aria-current="page"':'' ?>><?= esc($mobileFilters[$tab][0]) ?> <strong<?= $tab==='pending'&&!$demoQueue?' data-pending-count="live.total"':'' ?>><?= number_format((int)$mobileTotals[$tab]) ?></strong></a>
   <?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <?php else: ?>
  <div class="queue-heading">
   <div class="queue-heading-bar">
    <nav class="queue-tabs" aria-label="ประเภทคิว">
     <a href="dashboard.php?view=contact-queue" <?= !$demoQueue?'aria-current="page"':'' ?>><?= workspaceIcon('phone') ?>คิวจริง</a>
     <a href="dashboard.php?view=contact-queue&amp;demo=1" <?= $demoQueue?'aria-current="page"':'' ?>><?= workspaceIcon('chart') ?>คิวทดสอบ</a>
    </nav>
   </div>
   <div class="queue-heading-bar">
    <h2><?= $demoQueue?'คำขอที่บันทึกในโหมดทดสอบ':'คำขอที่ยืนยันเบอร์แล้ว' ?></h2>
    <a class="queue-attention" <?= $attentionOnly?'aria-current="page"':'' ?> href="dashboard.php?view=contact-queue<?= $demoQueue?'&amp;demo=1':'' ?><?= $attentionOnly?'':'&amp;attention=1' ?>"><?= workspaceIcon('history') ?><?= $attentionOnly?'ดูคำขอทั้งหมด':'งานที่ต้องติดตาม' ?></a>
   </div>
  <?php
   $desktopQueueUrl='dashboard.php?'.http_build_query(['view'=>'contact-queue']
       + ($demoQueue?['demo'=>1]:[]) + ($attentionOnly?['attention'=>1]:[]));
   $stateTabLabels=[''=>'ทั้งหมด','pending'=>'รอรับเรื่อง','accepted'=>'รับเรื่องแล้ว',
       'contacted'=>'ติดต่อแล้ว','retry_contact'=>'รอติดต่อซ้ำ','scheduled'=>'ยืนยันนัด',
       'attended'=>'มารับบริการ','test_completed'=>'ตรวจแล้ว','follow_up'=>'ติดตามผล','closed'=>'ปิดคำขอ'];
   $stateIcons=[''=>'filter','pending'=>'bell','accepted'=>'ready','contacted'=>'phone',
       'retry_contact'=>'history','scheduled'=>'calendar','attended'=>'person','test_completed'=>'ready',
       'follow_up'=>'message','closed'=>'lock'];
  ?>
  <nav class="queue-tabs queue-status-tabs" aria-label="กรองคำขอตามสถานะ">
   <?php foreach ([''=>'ทุกสถานะ'] + ANEMIA_REQUEST_STATES as $state=>$label): ?>
    <a title="<?= esc($label) ?>" href="<?= esc($desktopQueueUrl.($state!==''?'&status='.rawurlencode($state):'')) ?>"
       <?= $queueState===$state && $queueKind===''?'aria-current="page"':'' ?>><?= workspaceIcon($stateIcons[$state] ?? 'info') ?><?= esc($stateTabLabels[$state] ?? $label) ?>
      <span class="queue-status-count"><?= number_format((int)($state===''?array_sum($queueStateTotals):($queueStateTotals[$state]??0))) ?></span>
    </a>
   <?php endforeach; ?>
  </nav>
  </div>
  <?php $pendingInQueue = $demoQueue ? $pendingDemoCounts : $pendingContactCounts; $counterScope = $demoQueue ? 'demo' : 'live'; ?>
  <div class="contact-pending-summary" aria-live="polite" aria-atomic="true">
   <?php foreach (['appointment'=>['calendar','ขอนัดรอประสาน'],'callback'=>['phone','ขอติดต่อกลับรอประสาน']] as $kind=>[$icon,$label]): ?>
    <a href="<?= esc('dashboard.php?view=contact-queue'.($demoQueue?'&demo=1':'').'&status=pending&kind='.$kind) ?>"
       <?= $queueKind===$kind && !$attentionOnly && $focusReceipt===''?'aria-current="page"':'' ?>>
     <?= workspaceIcon($icon) ?><?= esc($label) ?> <strong data-pending-count="<?= $counterScope ?>.<?= $kind ?>"><?= $pendingInQueue[$kind] ?></strong>
    </a>
   <?php endforeach; ?>
  </div>
  <p><?= $demoQueue?'แสดงข้อมูลติดต่อที่กรอกในโหมดทดสอบ คิวนี้แยกจากคิวจริงและไม่มีการส่ง SMS':'ผู้ดูแลประสานกับหน่วยบริการที่ผู้ขอเลือก' ?></p>
  <?php endif; ?>
  <?php if (!$mobileQueue): ?><div class="queue-list-viewport"><?php endif; ?>
  <?php if (!$contactQueue): ?><p class="queue-empty">ไม่พบคำขอในหน้านี้</p><?php else: ?>
  <?php if ($mobileQueue): ?>
  <div class="staff-queue-list">
   <?php foreach ($contactQueue as $item): ?>
   <button type="button" class="action queue-timeline-trigger staff-queue-item" data-queue-timeline="<?= esc($item['receipt']) ?>" <?= $focusReceipt!==''?'data-queue-open':'' ?> aria-haspopup="dialog"><strong><?= esc($item['receipt']) ?></strong><small><?= $item['request_kind']==='appointment'?'ขอนัดเข้าตรวจ':'ขอให้ติดต่อกลับ' ?><?= $queueTab==='today'&&$item['appointment_slot']?' · '.esc(ANEMIA_APPOINTMENT_SLOTS[$item['appointment_slot']] ?? ''):'' ?></small><span><?= esc(ANEMIA_REQUEST_STATES[$item['state']] ?? 'ดูสถานะ') ?></span>
    <?= queueScreeningBadge($item) ?>
   </button>
   <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="tablewrap"><table class="admin-table contact-queue-table"><thead><tr><th>เลขคำขอ / เวลาส่ง</th><th>หน่วยบริการ / ความประสงค์</th><th>ข้อมูลติดต่อ</th><th class="queue-risk-cell">คะแนนรวม / ความเสี่ยง</th><th>สถานะ</th></tr></thead><tbody>
  <?php foreach ($contactQueue as $item): ?><tr class="queue-clickable-row">
   <th scope="row"><?= esc($item['receipt']) ?><br><small><time datetime="<?= esc(str_replace(' ','T',$item['submitted_at']).'+07:00') ?>" title="<?= esc('ส่งเวลา '.substr($item['submitted_at'],11,5).' น.') ?>"><?= esc(workspaceThaiShortDate($item['submitted_at'])) ?></time></small></th>
   <td><?= esc($item['facility']) ?><br><small><?= $item['request_kind']==='appointment'?'ขอนัดเข้าตรวจ':'ให้ติดต่อกลับ' ?><?= $item['preferred_date']?' · '.esc(workspaceThaiShortDate($item['preferred_date'])):'' ?></small></td>
   <td><?= esc($item['contact_name']) ?><br><a href="tel:<?= esc($item['phone']) ?>"><?= esc($item['phone']) ?></a></td>
   <td class="queue-risk-cell"><?= queueScreeningBadge($item) ?></td>
   <td><button type="button" class="action queue-timeline-trigger" data-queue-timeline="<?= esc($item['receipt']) ?>" <?= $focusReceipt!==''?'data-queue-open':'' ?> aria-haspopup="dialog"><?= workspaceIcon('history') ?><span><?= $item['overdue']?'เลยวันนัด · รอตรวจสอบ':esc(ANEMIA_REQUEST_STATES[$item['state']] ?? 'ดูสถานะ') ?></span><?= workspaceIcon('next') ?></button></td>
  </tr><?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
  <?php endif; ?>
  <?php if (!$mobileQueue): ?></div><?php endif; ?>
  <?php if ($contactQueue): ?>
  <dialog class="signal-dialog workspace-dialog queue-timeline-dialog" id="queue-timeline" aria-labelledby="queue-timeline-title">
   <header class="workspace-dialog-heading queue-timeline-current" data-timeline-current>
    <span class="queue-current-icon" aria-hidden="true"><?= workspaceIcon('history') ?></span>
    <div><h2 id="queue-timeline-title" data-current-label aria-live="polite">กำลังโหลดสถานะ…</h2><small data-timeline-receipt></small><span data-current-detail hidden></span></div>
    <form method="dialog"><button class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
   </header>
   <?php if ($mobileQueue): ?><p data-timeline-contact hidden><span></span> <a></a></p><?php endif; ?>
   <section class="assessment-score-card" data-timeline-screening aria-label="ผลคัดกรองเบื้องต้น" hidden>
    <strong></strong>
    <div class="assessment-score-criteria"></div>
   </section>
   <details class="queue-timeline-history" hidden>
    <summary>ดูประวัติและขั้นถัดไป</summary>
    <ol class="queue-timeline-events"></ol>
   </details>
   <p data-timeline-message role="status"></p>
   <?php if ($isAdmin): ?>
    <button type="button" class="action" data-delete-queue><?= workspaceIcon('close') ?>ลบคำขอ</button>
    <dialog class="signal-dialog workspace-dialog" data-delete-dialog aria-labelledby="queue-delete-title">
     <h2 id="queue-delete-title" data-delete-title>ยืนยันการลบคำขอ</h2>
     <p><strong lang="en" data-delete-receipt></strong></p>
     <p data-delete-message role="status"></p>
     <form method="dialog" class="actions">
      <button class="action" data-delete-close>ยกเลิก</button>
      <button type="button" class="action primary" data-delete-confirm><?= workspaceIcon('close') ?>ยืนยันลบ</button>
     </form>
    </dialog>
   <?php endif; ?>
   <form method="post" id="queue-workflow-form" class="contact-queue-state" hidden>
    <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="receipt"><input type="hidden" name="previous">
    <select name="state" aria-label="เปลี่ยนสถานะคำขอ">
     <option value="">เลือกงานที่จะทำ</option>
     <?php foreach (ANEMIA_REQUEST_STATES as $key=>$label): ?>
      <option value="<?= $key ?>"><?= esc($label) ?></option>
     <?php endforeach; ?>
    </select><button type="submit" class="action"><?= workspaceIcon('save') ?>บันทึก</button>
   </form>
   <fieldset data-confirmation-fields hidden><legend>ผลตรวจจากหน่วยบริการ</legend>
    <label>ผลตรวจ <select form="queue-workflow-form" name="confirmation_result" disabled><option value="">เลือกผลตรวจ</option>
     <?php foreach (ANEMIA_CONFIRMATION_RESULTS as $code=>$label): ?><option value="<?= esc($code) ?>"><?= esc($label) ?></option><?php endforeach; ?>
    </select></label>
    <label>วันที่ตรวจ <input form="queue-workflow-form" type="date" name="examined_on" max="<?= esc(date('Y-m-d')) ?>" disabled></label>
   </fieldset>
   <section data-workflow-round hidden>
    <details class="request-calendar"><summary><?= workspaceIcon('calendar') ?> <span data-round-date-label>เลือกวันนัด</span></summary><div data-round-calendar></div></details>
    <input form="queue-workflow-form" name="appointment_day" type="hidden">
    <fieldset data-round-slots><legend>เลือกรอบเข้าตรวจ</legend>
     <?php foreach (ANEMIA_APPOINTMENT_SLOTS as $slot=>$label): ?>
      <label><input form="queue-workflow-form" type="radio" name="appointment_slot" value="<?= esc($slot) ?>"> <?= esc($label) ?> <small data-round-count="<?= esc($slot) ?>">จำนวน – คน</small></label>
     <?php endforeach; ?>
    </fieldset>
    <fieldset data-callback-times hidden data-closed-days="<?= esc(implode(',',$callbackClosedDays)) ?>"><legend>เวลาโทรกลับ</legend>
     <?php foreach ($callbackTimes as $time): ?>
      <label><input form="queue-workflow-form" name="callback_time" type="radio" value="<?= esc($time) ?>"> <?= esc($time) ?> น.</label>
     <?php endforeach; ?>
    </fieldset>
    <fieldset data-contact-time hidden><legend>เวลาติดตาม (เวลาไทย)</legend>
     <?php foreach (['hour'=>['ชั่วโมง',23],'minute'=>['นาที',59]] as $part=>[$label,$maximum]): ?>
      <label><?= $label ?><select form="queue-workflow-form" name="contact_<?= $part ?>"><option value="">เลือก<?= $label ?></option>
       <?php for ($number=0;$number<=$maximum;$number++): $value=sprintf('%02d',$number); ?><option value="<?= $value ?>"><?= $value ?></option><?php endfor; ?>
      </select></label>
     <?php endforeach; ?>
    </fieldset>
    <p role="status" data-round-message></p>
   </section>
  </dialog>
  <?php if ($isAdmin): ?>
   <dialog class="signal-dialog workspace-dialog" id="queue-delete-success" aria-labelledby="queue-delete-success-title" aria-describedby="queue-delete-success-message">
    <h2 id="queue-delete-success-title"><?= workspaceIcon('check') ?> ลบคำขอเรียบร้อยแล้ว</h2>
    <p id="queue-delete-success-message">รายการถูกนำออกจากคิวแล้ว</p>
    <form method="dialog" class="actions">
     <button type="submit" class="action primary" autofocus>เสร็จสิ้น</button>
    </form>
   </dialog>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($focusReceipt==='' && (!$mobileQueue || $queuePage>1 || $queueNext)): ?>
   <?php $pageUrl=($mobileQueue?$mobileQueueUrl.'&tab='.$queueTab:$desktopQueueUrl.($queueState!==''?'&status='.rawurlencode($queueState):'').($queueKind!==''?'&kind='.$queueKind:'')).'&page='; ?>
   <nav data-queue-pager class="<?= $mobileQueue?'staff-queue-pager':'actions queue-status-filters' ?>" aria-label="เปลี่ยนหน้าคำขอ">
    <?php if ($queuePage>1): ?><a class="action" href="<?= esc($pageUrl.($queuePage-1)) ?>">ก่อนหน้า</a><?php endif; ?>
    <span>หน้า <?= number_format($queuePage) ?></span>
    <?php if ($queueNext): ?><a class="action" href="<?= esc($pageUrl.($queuePage+1)) ?>">ถัดไป</a><?php endif; ?>
   </nav>
  <?php endif; ?>
  </section>
  <script defer src="queue-timeline.js?v=24"></script>
  <?php elseif ($view === 'services'):
   require_once __DIR__.'/_private/service-settings.php';
   require __DIR__.'/_private/service-view.php';
  ?>
  <?php elseif ($view === 'sample-settings'): ?>
  <div class="sample-settings-layout">
   <section class="card admin-report sample-setting-card">
    <div class="sample-section-heading">
     <span class="iconbox"><?= workspaceIcon('power') ?></span>
     <div><h2>ข้อมูลจำลองบนโฮสต์นี้</h2><p>ควบคุมการแสดงข้อมูลจำลองทั้งในหลังบ้านและ Open Data</p></div>
     <span class="sample-state<?= $sampleEnabled ? ' is-enabled' : '' ?>"><?= workspaceIcon($sampleEnabled ? 'ready' : 'power') ?><?= $sampleEnabled ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></span>
    </div>
    <?php if ($sampleSettingSaved): ?><p class="sample-saved" role="status"><?= workspaceIcon('ready') ?><?= match ($sampleSettingSaved) {'generate'=>'สร้างข้อมูลและเปิดโหมดจำลองแล้ว','clear'=>'ล้างข้อมูลจำลองและปิดโหมดจำลองแล้ว',default=>'บันทึกการตั้งค่าแล้ว'} ?></p><?php endif; ?>
    <dl class="sample-data-metrics">
     <div><dt>รายงานจำลอง</dt><dd><?= number_format($demoReportCount) ?> <small>ชุด</small></dd></div>
     <div><dt>คำขอในคิวทดสอบ</dt><dd><?= number_format($demoQueueCount) ?> <small>รายการ</small></dd></div>
    </dl>
    <form method="post" class="sample-setting-form sample-display-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <input type="hidden" name="sample_enabled" value="0">
     <label class="sample-option-switch">
      <span><strong>แสดงข้อมูลจำลอง</strong></span>
      <input type="checkbox" role="switch" name="sample_enabled" value="1" <?= $sampleEnabled?'checked':'' ?>>
      <span class="sample-option-track" aria-hidden="true"></span>
     </label>
     <label class="sample-option-switch">
      <span><strong>จำลองครบ 13 เขตสุขภาพ</strong><small>แสดงสถานะเปิดครบ 77 จังหวัดในทะเบียนตัวอย่าง</small></span>
      <input type="checkbox" role="switch" name="sample_all_regions" value="1" <?= $sampleAllRegions?'checked':'' ?>>
      <span class="sample-option-track" aria-hidden="true"></span>
     </label>
     <button class="action primary" type="submit"><?= workspaceIcon('save') ?>บันทึกการแสดงผล</button>
    </form>
    <div class="demo-data-actions">
    <form method="post">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <button class="action" name="demo_action" value="generate" type="submit"><?= workspaceIcon('chart') ?>สร้างข้อมูลจำลอง</button>
    </form>
    <details>
     <summary class="action"><?= workspaceIcon('history') ?>ล้างข้อมูลจำลอง</summary>
     <form method="post" class="demo-clear-form">
      <input type="hidden" name="csrf" value="<?= esc($token) ?>">
      <label><input type="checkbox" name="confirm_clear" value="1" required> ยืนยันล้างรายงานและคิวทดสอบทั้งหมด ใบรับคำขอทดสอบเดิมจะใช้ตรวจสถานะไม่ได้</label>
      <button class="action" name="demo_action" value="clear" type="submit"><?= workspaceIcon('close') ?>ยืนยันล้างข้อมูลจำลอง</button>
     </form>
    </details>
    </div>
    <?php if (!empty($sampleSetting['changed_at'])): ?><p class="sample-changed"><?= workspaceIcon('history') ?>แก้ไขล่าสุด <?= esc($sampleSetting['changed_at']) ?> โดย <?= esc($sampleSetting['changed_by'] ?? '') ?></p><?php endif; ?>
   </section>
   <?php if ($sampleEnabled): ?>
   <section class="card admin-report sample-setting-card">
    <div class="sample-section-heading"><span class="iconbox"><?= workspaceIcon('chart') ?></span><div><h2>เปิดดูข้อมูลตัวอย่าง</h2><p>เลือกหน้าที่ต้องการดูในโหมดข้อมูลจำลอง</p></div></div>
    <?php if ($sampleAllRegions): ?><p class="status"><?= workspaceIcon('map') ?>ข้อมูลจำลองเปิดครบ 13 เขตสุขภาพ · 77 จังหวัด</p><?php endif; ?>
    <div class="sample-shortcuts">
     <a href="dashboard.php?view=contact-queue&amp;demo=1"><span class="iconbox"><?= workspaceIcon('phone') ?></span><strong>คิวทดสอบ</strong><span class="sample-shortcut-arrow"><?= workspaceIcon('next') ?></span></a>
     <?php foreach ($sampleViews as $key): ?>
      <a href="dashboard.php?view=<?= esc($key) ?>&amp;preview=sample"><span class="iconbox"><?= workspaceIcon($tabIcons[$key]) ?></span><strong><?= esc($tabs[$key]) ?></strong><span class="sample-shortcut-arrow"><?= workspaceIcon('next') ?></span></a>
     <?php endforeach; ?>
    </div>
   </section>
   <?php endif; ?>
   <?php if ($canPrepareLaunch): require __DIR__.'/_private/project-launch-view.php'; endif; ?>
   <section class="card admin-report sample-setting-card" id="video-storage">
    <div class="sample-section-heading">
     <span class="iconbox"><?= workspaceIcon('file') ?></span>
     <div><h2>วิดีโอคลังความรู้</h2><p>ระบบสร้างโฟลเดอร์ให้เมื่อบันทึกการตั้งค่า วิดีโอเดิมยังเปิดจากตำแหน่งเดิมได้</p></div>
    </div>
    <?php if ($videoStorageNotice!==''): ?><p class="notice" role="status"><?= esc($videoStorageNotice) ?></p><?php endif; ?>
    <form method="post" class="sample-setting-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <input type="hidden" name="settings_action" value="video-storage">
     <label>ตำแหน่งสำหรับไฟล์อัปโหลดใหม่<select name="storage_key">
      <option value="inside" <?= $videoStorageInside?'selected':'' ?>>เก็บในโปรเจค</option>
      <option value="default" <?= !$videoStorageInside?'selected':'' ?>>เก็บนอกโปรเจค</option>
     </select></label>
     <button class="action primary" type="submit"><?= workspaceIcon('save') ?>บันทึกที่เก็บวิดีโอ</button>
    </form>
   </section>
  </div>
  <?php elseif ($view === 'release'): ?>
  <section class="card admin-report">
   <h2>เวอร์ชันชุดติดตั้ง</h2>
   <p>โฮสต์นี้ใช้รุ่น <?= esc($localRelease['version'] ?? 'อ่านข้อมูลรุ่นไม่ได้') ?>
    <?php if (isset($localRelease['build'])): ?> · build <?= esc($localRelease['build']) ?><?php endif; ?>
    <?php if ($centralRelease): ?> · รุ่นส่วนกลาง <?= esc($centralRelease['version']) ?><?php if (isset($centralRelease['build'])): ?> · build <?= esc($centralRelease['build']) ?><?php endif; ?><?php endif; ?></p>
   <?php if (!$releaseSource): ?><p>ยังไม่ได้ตั้งค่าแหล่งตรวจรุ่นส่วนกลาง</p>
   <?php else: ?><a class="action" href="dashboard.php?view=release&amp;check=1"><?= workspaceIcon('history') ?>ตรวจรุ่นส่วนกลาง</a><?php endif; ?>
   <?php if ($releaseChecked && !$centralRelease): ?><p role="status">อ่านข้อมูลรุ่นส่วนกลางไม่ได้ กรุณาลองอีกครั้ง</p><?php endif; ?>
   <div class="tablewrap"><table class="admin-table"><thead><tr><th>ส่วนของระบบ</th><th>รุ่นของโฮสต์นี้</th><th>รุ่นส่วนกลาง</th><th>สถานะ</th></tr></thead><tbody>
   <?php foreach (ANEMIA_RELEASE_COMPONENTS as $key=>$label):
     $installed=$localRelease['components'][$key] ?? null;
     $available=$centralRelease['components'][$key] ?? null;
     $status=$installed && $available ? match(version_compare($installed,$available)) {-1=>'มีรุ่นใหม่',0=>'ตรงกับส่วนกลาง',1=>'โฮสต์นี้ใหม่กว่า'} : 'รอข้อมูลเทียบรุ่น';
   ?>
    <tr><th scope="row"><?= esc($label) ?></th><td><?= esc($installed ?? '—') ?></td><td><?= esc($available ?? '—') ?></td><td><?= esc($status) ?></td></tr>
   <?php endforeach; ?>
   </tbody></table></div>
   <p>หน้านี้ใช้ตรวจรุ่น ผู้ดูแลติดตั้งแต่ละรุ่นผ่านชุดไฟล์สำหรับโฮสต์</p>
  </section>
  <?php elseif ($view === 'team'): ?>
  <section class="card admin-report"><?php workspaceInfo($view); ?></section>
  <?php elseif ($view === 'assessment'): ?>
  <?php require __DIR__.'/_private/screening-view.php'; ?>
  <?php endif; ?>
 </div>
</div>
</section>
</main>
  <?php if ($staffWorkDock): ?>
  <nav class="staff-app-dock staff-app-work-dock" aria-label="เมนูแอปเจ้าหน้าที่">
   <a href="dashboard.php?view=contact-queue&amp;app=staff" <?= $mobileQueue&&$queueTab!=='history'?'aria-current="page"':'' ?>><?= workspaceIcon('ready') ?>งานของฉัน</a>
   <a class="staff-dock-scan" href="dashboard.php?view=scan-request&amp;app=unit" <?= $unitScanner?'aria-current="page"':'' ?>><span class="staff-dock-scan-icon"><?= workspaceIcon('scan') ?></span><span>สแกน QR</span></a>
   <a href="dashboard.php?view=contact-queue&amp;app=staff&amp;tab=history" <?= $mobileQueue&&$queueTab==='history'?'aria-current="page"':'' ?>><?= workspaceIcon('history') ?>ประวัติ</a>
   <button type="button" data-workspace-dialog="account" aria-haspopup="dialog"><?= workspaceIcon('users') ?>บัญชี</button>
  </nav>
  <?php endif; ?>
<?php if (!$staffAppView) require __DIR__ . '/_private/staff-footer.php'; ?>
<dialog id="workspace-account" class="workspace-dialog no-print" aria-labelledby="workspace-account-title">
 <header class="workspace-dialog-heading">
  <h2 id="workspace-account-title"><?= workspaceIcon('users') ?> บัญชีเจ้าหน้าที่</h2>
  <form method="dialog"><button class="action"><?= workspaceIcon('close') ?>ปิด</button></form>
 </header>
 <section class="workspace-account-summary" aria-label="ข้อมูลบัญชี">
  <span class="workspace-account-avatar"><?php workspaceAccountAvatar($staffAvatar); ?></span>
  <div><strong><?= esc($staff) ?></strong><span><?= esc($roleLabel) ?></span></div>
  <span class="workspace-account-scope"><?= workspaceIcon('map') ?> <?= esc($canChooseRegion?'ทุกเขตสุขภาพ':$scopeName) ?></span>
 </section>
 <form id="staff-photo-form" class="workspace-photo-form" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= esc($token) ?>">
  <input type="hidden" name="account_action" value="save_photo">
  <label>รูปโปรไฟล์ <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG หรือ WebP ไม่เกิน 5 MB</small></label>
  <button type="submit" name="avatar_choice" value="upload" class="action"><?= workspaceIcon('save') ?>บันทึกรูป</button>
  <div class="workspace-avatar-controls">
   <div class="workspace-avatar-picker" role="group" aria-label="เลือกไอคอนโปรไฟล์">
    <?php foreach (STAFF_AVATAR_ICONS as $key=>$label): ?>
    <button type="button" name="avatar_choice" value="<?= esc($key) ?>" aria-label="<?= esc($label) ?>" title="<?= esc($label) ?>" aria-pressed="<?= ($staffAvatar['icon']??($staffAvatar['hasPhoto']?'':'person'))===$key?'true':'false' ?>"><?= workspaceIcon($key) ?></button>
    <?php endforeach; ?>
   </div>
   <button type="button" name="avatar_choice" value="restore" class="action" <?= $staffAvatar['hasPhoto'] && $staffAvatar['icon']!==null?'':'hidden' ?>>ใช้รูปเดิม</button>
   <button type="button" name="avatar_choice" value="remove" class="action" <?= $staffAvatar['hasPhoto']?'':'hidden' ?>>ลบรูป</button>
  </div>
  <p data-photo-message role="status"></p>
 </form>
 <?php if (!$staffWorkDock): ?>
 <nav class="workspace-account-links" aria-label="ทางลัดบัญชีเจ้าหน้าที่">
  <a href="index.html" target="_blank" rel="noopener"><?= workspaceIcon('home') ?><span>เปิดหน้าบ้านในแท็บใหม่</span><?= workspaceIcon('next') ?></a>
 </nav>
 <?php endif; ?>
 <?php if ($staffWorkDock): ?>
 <div class="actions staff-app-account-actions">
  <a class="action" href="dashboard.php?view=overview"><?= workspaceIcon('chart') ?>เปิดแดชบอร์ด</a>
  <form method="post" action="<?= $unitScanner?'login?next=unit-scan':'login?next=mobile' ?>"><input type="hidden" name="csrf" value="<?= esc($token) ?>"><button class="action" name="action" value="logout"><?= workspaceIcon('logout') ?>ออกจากระบบ</button></form>
 </div>
 <?php endif; ?>
 <details class="workspace-account-security">
  <summary><?= workspaceIcon('lock') ?><span><strong>ความปลอดภัย</strong><small>เปลี่ยนรหัสผ่าน</small></span><span class="hosted-menu-caret" aria-hidden="true"></span></summary>
 <form id="account-password-form" method="post">
  <input type="hidden" name="csrf" value="<?= esc($token) ?>">
  <input type="hidden" name="account_action" value="change_password">
  <input type="text" name="username" value="<?= esc($staff) ?>" autocomplete="username" hidden readonly>
  <label>รหัสผ่านปัจจุบัน<input type="password" name="current_password" autocomplete="current-password" maxlength="128" required></label>
  <label>รหัสผ่านใหม่ <small>อย่างน้อย <?= $isAdmin?12:8 ?> ตัวอักษร</small><input type="password" name="new_password" autocomplete="new-password" minlength="<?= $isAdmin?12:8 ?>" maxlength="128" required></label>
  <label>ยืนยันรหัสผ่านใหม่<input type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="128" required></label>
  <p role="status" data-password-message></p>
  <button type="submit" class="action primary"><?= workspaceIcon('save') ?>บันทึกรหัสผ่าน</button>
 </form>
 </details>
</dialog>
<?php foreach (['about','team'] as $infoPage): ?>
<dialog id="workspace-<?= esc($infoPage) ?>" class="workspace-dialog no-print" aria-labelledby="workspace-title-<?= esc($infoPage) ?>">
 <header class="workspace-dialog-heading">
  <h2 id="workspace-title-<?= esc($infoPage) ?>"><?= esc($tabs[$infoPage]) ?></h2>
  <form method="dialog"><button class="action" autofocus><?= workspaceIcon('close') ?>ปิด</button></form>
 </header>
 <?php workspaceInfo($infoPage, $localRelease); ?>
</dialog>
<?php endforeach; ?>
<?php if (!$staffAppView): ?>
<script>
for (const menu of document.querySelectorAll('.admin-top-tabs .hosted-menu-group')) {
 const summary = menu.querySelector('summary');
 const links = menu.querySelector('.hosted-menu-links');
 const historyMenu = links.querySelector('.hosted-history-menu');
 const motion = matchMedia('(prefers-reduced-motion: reduce)');
 let closeTimer;
 let mouseLeft = false;
 let animations = [];
 let fadingOut = false;

 function positionHistory() {
  if (!menu.open || !historyMenu?.open) return;
  historyMenu.removeAttribute('data-placement');
  const flyout = historyMenu.querySelector('.hosted-history-links');
  const anchor = historyMenu.getBoundingClientRect();
  const bounds = flyout.getBoundingClientRect();
  const placement = bounds.right <= document.documentElement.clientWidth - 8 ? 'right'
    : anchor.left >= bounds.width + 8 ? 'left' : 'inline';
  historyMenu.dataset.placement = placement;
 }
 if (historyMenu) {
  historyMenu.addEventListener('toggle', positionHistory);
  historyMenu.querySelector('summary').addEventListener('click',()=>{if(!fadingOut)cancelAnimations();});
  window.addEventListener('resize', positionHistory);
 }

 function cancelAnimations() {
  animations.forEach(animation => animation.cancel());
  animations = [];
  fadingOut = false;
 }

 function fadeItems(opening) {
  fadingOut = !opening;
  const items = [...links.children].filter(item => !item.hidden);
  animations = items.map((item, index) => item.animate(
   opening ? [{opacity: 0}, {opacity: 1}] : [{opacity: 1}, {opacity: 0}],
   {duration: 150, delay: (opening ? index : items.length - 1 - index) * 42, easing: 'ease-out', fill: 'both'}
  ));
  const rolled = {clipPath: 'inset(0 0 100% 0 round .7rem)'};
  const unrolled = {clipPath: 'inset(0 0 0 0 round .7rem)'};
  animations.push(links.animate(
   opening ? [rolled, unrolled] : [unrolled, rolled],
   {duration: 190 + Math.max(0, items.length - 1) * 42, easing: opening ? 'cubic-bezier(.22,.72,.25,1)' : 'ease-in-out', fill: 'both'}
  ));
  return Promise.all(animations.map(animation => animation.finished));
 }

 function scheduleClose() {
  clearTimeout(closeTimer);
  closeTimer = setTimeout(async () => {
   if (!menu.open || !mouseLeft || links.contains(document.activeElement)) return;
   cancelAnimations();
   if (!motion.matches && typeof links.animate === 'function') {
    try { await fadeItems(false); }
    catch { return; }
   }
   menu.open = false;
   cancelAnimations();
  }, 300);
 }

 menu.addEventListener('pointerenter', event => {
  if (event.pointerType !== 'mouse') return;
  mouseLeft = false;
  clearTimeout(closeTimer);
  if (menu.open) {
   if (fadingOut) cancelAnimations();
   return;
  }
  menu.open = true;
  positionHistory();
  if (!motion.matches && typeof links.animate === 'function') {
   fadeItems(true).then(cancelAnimations, () => {});
  }
 });
 menu.addEventListener('pointerleave', event => {
  if (event.pointerType !== 'mouse') return;
  mouseLeft = true;
  if (menu.open) scheduleClose();
 });
 links.addEventListener('focusin', cancelAnimations);
 links.addEventListener('focusout', () => {
  if (menu.open && mouseLeft) scheduleClose();
 });
 menu.addEventListener('toggle', () => {
  if (menu.open) positionHistory();
  if (!menu.open) {
   clearTimeout(closeTimer);
   cancelAnimations();
  }
 });
 menu.addEventListener('keydown', event => {
  if (event.key !== 'Escape' || !menu.open) return;
  event.preventDefault();
  if (historyMenu?.open && historyMenu.contains(event.target)) {
   historyMenu.open = false;
   historyMenu.querySelector('summary').focus();
   return;
  }
  menu.open = false;
  summary.focus();
 });
}
</script>
<?php endif; ?>
<script>
document.querySelectorAll('[data-workspace-dialog]').forEach(link => {
 const dialog = document.getElementById('workspace-' + link.dataset.workspaceDialog);
 if (typeof dialog?.showModal !== 'function') return;
 link.addEventListener('click', event => {
  if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  dialog.showModal();
 });
 dialog.addEventListener('close', () => link.focus());
});
</script>
<script>
(() => {
 const photoForm=document.querySelector('#staff-photo-form');
 const photoMessage=photoForm.querySelector('[data-photo-message]');
 const photoInput=photoForm.querySelector('[name=profile_photo]');
 const iconButtons=[...photoForm.querySelectorAll('.workspace-avatar-picker button')];
 let savedIcon=iconButtons.find(button=>button.getAttribute('aria-pressed')==='true')?.value;
 let pendingAvatar='upload', photoBusy=false;
 function markIcon(icon){
  iconButtons.forEach(button=>button.setAttribute('aria-pressed',String(button.value===icon)));
 }
 photoForm.addEventListener('click',event=>{
  const choice=event.target.closest('button[type=button][name=avatar_choice]')?.value;
  if(!choice||photoBusy)return;
  pendingAvatar=choice;
  photoInput.value='';
  markIcon(choice==='remove'?(savedIcon||'person'):choice);
  photoMessage.textContent=choice==='remove'?'กดบันทึกรูปเพื่อยืนยันการลบรูป':'กดบันทึกรูปเพื่อใช้ตัวเลือกนี้';
 });
 photoInput.addEventListener('change',()=>{
  if(!photoInput.files.length)return;
  pendingAvatar='upload';
  markIcon(null);
  photoMessage.textContent='กดบันทึกรูปเพื่อใช้รูปใหม่';
 });
 photoForm.closest('dialog').addEventListener('close',()=>{
  photoForm.reset();
  pendingAvatar='upload';
  markIcon(savedIcon);
  photoMessage.textContent='';
 });
 photoForm.addEventListener('submit',async event=>{
  event.preventDefault();
  if(photoBusy)return;
  const choice=pendingAvatar;
  const data=new FormData(photoForm);
  data.set('avatar_choice',choice);
  if(choice!=='upload')data.delete('profile_photo');
  photoBusy=true;
  photoForm.setAttribute('aria-busy','true');
  photoMessage.textContent='กำลังบันทึก';
  try{
   const response=await fetch('dashboard.php',{method:'POST',body:data,cache:'no-store'});
   if(response.redirected)throw new Error('กรุณาเข้าสู่ระบบใหม่');
   const result=await response.json();
   photoMessage.textContent=result.message;
   if(!response.ok)return;
   const {hasPhoto,icon}=result.avatar;
   const showPhoto=hasPhoto&&!icon;
   const activeIcon=icon||'person';
   const photoUrl='dashboard.php?account_photo=1&saved='+Date.now();
   document.querySelectorAll('[data-staff-photo]').forEach(image=>{
    if(showPhoto)image.src=photoUrl;
    else image.removeAttribute('src');
    image.hidden=!showPhoto;
   });
   document.querySelectorAll('[data-staff-avatar-icon]').forEach(node=>{node.hidden=showPhoto||node.dataset.staffAvatarIcon!==activeIcon;});
   savedIcon=showPhoto?null:activeIcon;
   markIcon(savedIcon);
   photoForm.querySelector('[value=remove]').hidden=!hasPhoto;
   photoForm.querySelector('[value=restore]').hidden=!hasPhoto||!icon;
   photoForm.reset();
   pendingAvatar='upload';
  }catch(error){
   photoMessage.textContent=error instanceof SyntaxError?'บันทึกรูปไม่ได้ กรุณาลองอีกครั้ง':error.message;
  }finally{
   photoBusy=false;
   photoForm.removeAttribute('aria-busy');
  }
 });
 const form=document.querySelector('#account-password-form');
 const message=form.querySelector('[data-password-message]');
 const submit=form.querySelector('button[type=submit]');
 form.addEventListener('submit',async event=>{
  event.preventDefault();
  if(submit.disabled)return;
  submit.disabled=true;
  message.textContent='กำลังบันทึก';
  try{
   const response=await fetch('dashboard.php',{method:'POST',body:new FormData(form),cache:'no-store'});
   if(response.redirected)throw new Error('กรุณาเข้าสู่ระบบใหม่');
   const result=await response.json();
   message.textContent=result.message;
   if(response.ok)form.reset();
  }catch(error){
   message.textContent=error instanceof SyntaxError?'บันทึกไม่ได้ กรุณาลองอีกครั้ง':error.message;
  }finally{
   submit.disabled=false;
  }
 });
 form.closest('dialog').addEventListener('close',()=>{
  form.reset();
  form.closest('details').open=false;
  message.textContent='';
 });
})();
</script>
<div id="report-loading" class="report-loading-overlay no-print" hidden>
 <div class="report-loading-card" role="status"><span class="report-spinner" aria-hidden="true"></span><div><strong>กำลังโหลดรายงาน</strong><span class="report-loading-detail">กำลังเตรียมข้อมูลตามตัวกรอง</span></div></div>
</div>
<script>
(() => {
 const overlay = document.getElementById('report-loading');
 const content = document.getElementById('staff-report-content');
 const reports = new Set(['overview','reports','activity','evaluation','programme-report','sample']);
 let timer;
 const start = () => {
  if (timer !== undefined) return;
  timer = setTimeout(() => {
   content.setAttribute('aria-busy','true');
   overlay.hidden = false;
  },140);
 };
 addEventListener('pageshow', () => {
  clearTimeout(timer);
  timer = undefined;
  overlay.hidden = true;
  content.removeAttribute('aria-busy');
 });
 document.addEventListener('submit', event => {
  if (!event.defaultPrevented && event.target.matches('form[method=get]') &&
      reports.has(event.target.elements.view?.value)) start();
 });
 document.addEventListener('click', event => {
  const link = event.target.closest('a[href]');
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || link.target || link.hasAttribute('download')) return;
  const url = new URL(link.href);
  if (url.origin !== location.origin || url.pathname !== location.pathname || url.searchParams.has('download')) return;
  if (url.href !== location.href && (url.pathname + url.search !== location.pathname + location.search) &&
      reports.has(url.searchParams.get('view') || 'overview')) start();
 });
})();
</script>
<?php if ($view==='overview' || $view==='programme-report'): ?>
<script>
(() => {
 const card = document.querySelector('[data-school-summary-url]');
 if (!card) return;
 const status = card.querySelector('[data-school-summary-status]');
 let running = false;
 async function updateSchoolSummary() {
  if (document.hidden || running) return;
  running = true;
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 8000);
  try {
   const response = await fetch(card.dataset.schoolSummaryUrl,{cache:'no-store',signal:controller.signal});
   if (!response.ok || !response.headers.get('Content-Type')?.includes('application/json')) throw new Error();
   const data = await response.json();
   const metrics = [...card.querySelectorAll('[data-school-summary-metric]')];
   if (!data || metrics.some(node => !Number.isSafeInteger(data[node.dataset.schoolSummaryMetric]) || data[node.dataset.schoolSummaryMetric] < 0)) throw new Error();
   const weeks = [...document.querySelectorAll('[data-school-week-metric]')];
   if (weeks.length && (!data.weekly || weeks.some(node => {
    const value = data.weekly[node.dataset.schoolWeekMetric] ?? 0;
    return !Number.isSafeInteger(value) || value < 0;
   }))) throw new Error();
   for (const node of metrics) node.textContent = data[node.dataset.schoolSummaryMetric].toLocaleString('th-TH');
   for (const node of weeks) node.textContent = (data.weekly[node.dataset.schoolWeekMetric] ?? 0).toLocaleString('th-TH');
   status.hidden = true;
  } catch {
   status.textContent = 'อัปเดตยอดโรงเรียนไม่ได้ชั่วคราว';
   status.hidden = false;
  } finally {
   clearTimeout(timeout);
   running = false;
  }
 }
 setInterval(updateSchoolSummary, 30000);
 document.addEventListener('visibilitychange', updateSchoolSummary);
 window.addEventListener('online', updateSchoolSummary);
 window.addEventListener('pageshow', event => { if (event.persisted) updateSchoolSummary(); });
})();
</script>
<?php endif; ?>
<?php if ($canQueue): ?>
<script>
(() => {
 if(!document.querySelector('[data-pending-count]'))return;
 let running=false;
 let queued=false;
 async function refreshPendingContacts(force=false){
  if(document.hidden)return;
  if(running){if(force)queued=true;return;}
  running=true;
  const controller=new AbortController();
  const timeout=setTimeout(()=>controller.abort(),8000);
  try{
   const response=await fetch('dashboard.php?view=contact-queue&counts=1',{cache:'no-store',signal:controller.signal});
   if(!response.ok||!response.headers.get('Content-Type')?.includes('application/json'))return;
   const counts=await response.json();
   document.querySelectorAll('[data-pending-count]').forEach(node=>{
    const [scope,kind]=node.dataset.pendingCount.split('.');
    const value=kind==='total' ? counts[scope]?.appointment+counts[scope]?.callback : counts[scope]?.[kind];
    if(!Number.isInteger(value)||value<0)return;
    const badge=node.classList.contains('contact-pending-badge');
    const label=badge&&value>99?'99+':value.toLocaleString('th-TH');
    if(node.textContent!==label)node.textContent=label;
    if(badge){
     node.hidden=value===0;
     if(node.closest('[data-staff-bell]'))node.closest('[data-staff-bell]').setAttribute('aria-label','คำขอใหม่ '+value+' รายการ');
     else node.setAttribute('aria-label','คำขอนัดรอประสาน '+value+' รายการ');
    }
   });
  }catch{}finally{
   clearTimeout(timeout);
   running=false;
   if(queued){queued=false;refreshPendingContacts();}
  }
 }
 setInterval(refreshPendingContacts,5000);
 document.addEventListener('anemia:queue-changed',()=>refreshPendingContacts(true));
 document.addEventListener('visibilitychange',()=>refreshPendingContacts());
 window.addEventListener('online',()=>refreshPendingContacts());
 window.addEventListener('pageshow',event=>{if(event.persisted)refreshPendingContacts();});
 refreshPendingContacts();
})();
</script>
<?php endif; ?>
<?php if (isset($printReports[$view])): ?>
<script>
document.querySelectorAll('.report-download-menu').forEach(menu=>{
 let dismissTimer;
 menu.addEventListener('pointerleave',event=>{
  if(event.pointerType!=='mouse'||!menu.open)return;
  dismissTimer=setTimeout(()=>{menu.open=false;},600);
 });
 menu.addEventListener('pointerenter',()=>clearTimeout(dismissTimer));
 menu.addEventListener('toggle',()=>{if(!menu.open)clearTimeout(dismissTimer);});
});
</script>
<?php endif; ?>
</body></html>
