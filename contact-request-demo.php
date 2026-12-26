<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function demoContactReply(int $status,array $body): never
{
    http_response_code($status);
    echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    exit;
}

$secure=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
if ((!$secure && PHP_SAPI!=='cli-server') || ($_SERVER['REQUEST_METHOD']??'')!=='POST' ||
    ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin' ||
    strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json') {
    demoContactReply(403,['error'=>'คำขอทดสอบไม่ถูกต้อง']);
}
$bookingTrial=($_GET['booking']??'')==='1';
$publicDemo=$bookingTrial || ($_GET['public']??'')==='1';
define('ANEMIA_STAFF_BOOT',true);
require_once __DIR__.'/_private/request-screening.php';
require_once __DIR__.'/_private/service-settings.php';
$otp=anemiaServiceSettings('otp');
if ($publicDemo && !$bookingTrial && (($otp['mode']??null)!=='test') && (isset($otp['mode']) || anemiaServiceValue($otp,'ANEMIA_VERIFY_KEY') || anemiaServiceValue($otp,'ANEMIA_VERIFY_SECRET') || anemiaServiceValue($otp,'ANEMIA_VERIFY_SERVICE'))) {
    demoContactReply(403,['error'=>'โฮสต์นี้ใช้การยืนยันเบอร์ทาง SMS']);
}
ini_set('session.use_strict_mode','1');
session_name($bookingTrial?'anemia_booking_trial':($publicDemo?'anemia_public_demo':'anemia_staff_session'));
session_set_cookie_params(['secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
session_start();
if (!$publicDemo && (empty($_SESSION['username']) || (int)($_SESSION['until']??0)<=time())) demoContactReply(403,['error'=>'กรุณาเข้าสู่ระบบผู้ดูแลก่อนทดสอบ']);
date_default_timezone_set('Asia/Bangkok');

try {
    $config=require __DIR__.'/_private/config.php';
    require_once __DIR__.'/_private/database.php';
    require __DIR__.'/_private/access.php';
    require __DIR__.'/_private/network.php';
    $db=anemiaDatabase($config);
    initializeAnemia($db,$config);
    $sampleEnabled=$bookingTrial?anemiaBookingTrialEnabled($db):(int)$db->query("SELECT enabled FROM anemia_host_setting WHERE setting_key='staff_sample'")->fetchColumn()===1;
    if (!$sampleEnabled) demoContactReply(503,['error'=>'โฮสต์นี้ปิดโหมดทดสอบแล้ว']);
    if ($bookingTrial) anemiaEnsureBooking($db);
    if ($bookingTrial) anemiaEnsureBookingVisibility($db);
    if (!$publicDemo) {
        $identity=anemiaStaffIdentity($db,(string)$_SESSION['username']);
        if (($identity['role']??null)!=='account_admin') demoContactReply(403,['error'=>'บัญชีนี้ไม่มีสิทธิ์ทดสอบ OTP']);
    }
    $data=json_decode((string)file_get_contents('php://input',false,null,0,4097),true,6);
    if (!is_array($data)) demoContactReply(400,['error'=>'คำขอไม่ถูกต้อง']);
    if (($data['action']??null)==='start') {
        try {
            $screening=requestScreeningSnapshot($data);
        } catch (InvalidArgumentException $error) {
            demoContactReply(422,['error'=>'ข้อมูลผลคัดกรองไม่ถูกต้อง กรุณาเปิดแบบฟอร์มใหม่']);
        }
        $index=$data['facility']??null;
        $kind=$data['kind']??null;
        $date=$data['date']??'';
        $prefix=$data['prefix']??null; $firstName=$data['firstName']??null; $lastName=$data['lastName']??null;
        $phone=$data['phone']??null;
        if ($bookingTrial) {
            if ($kind!=='appointment') demoContactReply(422,['error'=>'โหมดนี้ใช้ทดลองขอนัดตรวจ']);
            [$prefix,$firstName,$lastName,$phone]=['น.ส.','ผู้ทดสอบ','ระบบจอง','0800000000'];
        }
        if (!is_int($index) || $index<0 || !in_array($kind,['appointment','callback'],true) ||
            ($data['consent']??null)!==true || !is_string($date) ||
            !in_array($prefix,['น.ส.','นาง'],true) || !is_string($firstName) || !preg_match('/^.{1,35}$/uD',trim($firstName)) ||
            !is_string($lastName) || !preg_match('/^.{1,35}$/uD',trim($lastName)) || !is_string($phone) || !preg_match('/^0[0-9]{9}$/D',$phone)) demoContactReply(422,['error'=>'กรุณาตรวจข้อมูลการทดสอบอีกครั้ง']);
        if ($kind==='callback') $date='';
        if ($date!=='') {
            $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if (!$day || $day->format('Y-m-d')!==$date || $date<date('Y-m-d') || $date>date('Y-m-d',strtotime('+6 months'))) {
                demoContactReply(422,['error'=>'กรุณาเลือกวันที่ภายใน 6 เดือนข้างหน้า']);
            }
        }
        $facility=anemiaFacilityDirectory()[$index]??null;
        if (!$facility) demoContactReply(422,['error'=>'ไม่พบหน่วยบริการ']);
        $facilityKey=anemiaFacilityKey($facility);
        if ($bookingTrial) {
            $booking=anemiaBookingFacility($db,$facilityKey);
            if (!anemiaBookingTrialEligible($booking) || anemiaBookingFlags($booking,date('Y-m-d'))['paused']) {
                demoContactReply(409,['error'=>'โรงพยาบาลนี้ไม่เปิดทดลองจอง']);
            }
        }
        if ($publicDemo) {
            if (time()-(int)($_SESSION['demo_otp_started']??0)<15) demoContactReply(429,['error'=>'กรุณารอ 15 วินาทีก่อนลองใหม่']);
            $bucket=hash('sha256','public-demo:'.($_SERVER['REMOTE_ADDR']??''));
            $window=intdiv(time(),3600);
            $limit=$db->prepare('INSERT INTO anemia_otp_throttle (bucket,window_slot,attempts) VALUES (?,?,1) ON DUPLICATE KEY UPDATE attempts=LEAST(attempts+1,10000)');
            $limit->execute([$bucket,$window]);
            $count=$db->prepare('SELECT attempts FROM anemia_otp_throttle WHERE bucket=? AND window_slot=?');
            $count->execute([$bucket,$window]);
            if ((int)$count->fetchColumn()>12) demoContactReply(429,['error'=>'ทดสอบหลายครั้งเกินไป กรุณาลองใหม่ภายหลัง']);
            $_SESSION['demo_otp_started']=time();
        }
        $token=bin2hex(random_bytes(16));
        $_SESSION['demo_otp']=['token'=>$token,'screening'=>$screening,'facility'=>$facility[0],'facility_key'=>$facilityKey,'kind'=>$kind,'date'=>$date?:null,'contact'=>$prefix.' '.trim($firstName).' '.trim($lastName),'phone'=>$phone,'until'=>time()+600];
        demoContactReply(200,['token'=>$token,'last4'=>substr($phone,-4),'demoCode'=>'482731']);
    }
    if (($data['action']??null)!=='confirm') demoContactReply(400,['error'=>'คำขอไม่ถูกต้อง']);
    $pending=$_SESSION['demo_otp']??null;
    $token=$data['token']??null;
    if (!$pending || $pending['until']<time() || !is_string($token) || !hash_equals($pending['token'],$token)) {
        demoContactReply(422,['error'=>'คำขอทดสอบหมดอายุ กรุณาขอรหัสใหม่']);
    }
    if (($data['code']??'')!=='482731') demoContactReply(422,['error'=>'รหัสตัวอย่างไม่ตรง']);
    if (isset($pending['receipt'])) demoContactReply(200,['receipt'=>$pending['receipt']]);
    $db->beginTransaction();
    $stillEnabled=$bookingTrial?anemiaBookingTrialEnabled($db,true):(int)$db->query("SELECT enabled FROM anemia_host_setting WHERE setting_key='staff_sample' FOR UPDATE")->fetchColumn()===1;
    if (!$stillEnabled) {
        $db->rollBack();
        demoContactReply(503,['error'=>'โฮสต์นี้ปิดโหมดทดสอบแล้ว']);
    }
    if ($bookingTrial) {
        $booking=anemiaBookingFacility($db,$pending['facility_key'],true);
        if (!anemiaBookingTrialEligible($booking) || anemiaBookingFlags($booking,date('Y-m-d'))['paused']) {
            $db->rollBack();
            demoContactReply(409,['error'=>'โรงพยาบาลนี้ไม่เปิดทดลองจองแล้ว']);
        }
    }
    $receipt='DE-'.strtoupper(substr($token,0,16));
    $save=$db->prepare("INSERT INTO anemia_contact_demo_queue (receipt,facility,facility_key,request_kind,contact_name,phone,preferred_date,submitted_at,screening_version,screening_score)
        VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE receipt=receipt");
    $save->execute([$receipt,$pending['facility'],$pending['facility_key']??null,$pending['kind'],$pending['contact'],$pending['phone'],$pending['date'],date('Y-m-d H:i:s'),
        $pending['screening']['version']??null,$pending['screening']['score']??null]);
    $db->commit();
    $_SESSION['demo_otp']=['token'=>$token,'receipt'=>$receipt,'until'=>time()+600];
    demoContactReply(200,['receipt'=>$receipt]);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Anemia demo contact request failed ('.get_class($error).')');
    demoContactReply(503,['error'=>'ยังบันทึกข้อมูลทดสอบไม่ได้ กรุณาลองอีกครั้ง']);
}
