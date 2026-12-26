<?php
declare(strict_types=1);

if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaServiceDefinitions(): array
{
    return [
        'otp'=>['OTP ทาง SMS','phone',[
            'ANEMIA_VERIFY_KEY'=>['API Key SID',false],
            'ANEMIA_VERIFY_SECRET'=>['API Key Secret',true],
            'ANEMIA_VERIFY_SERVICE'=>['Verify Service SID',false],
        ]],
        'line'=>['LINE Login','message',[
            'ANEMIA_LINE_CLIENT_ID'=>['Channel ID',false],
            'ANEMIA_LINE_CLIENT_SECRET'=>['Channel Secret',true],
        ]],
        'line-messaging'=>['LINE แจ้งเตือน','message',[
            'ANEMIA_LINE_MESSAGING_TOKEN'=>['Channel Access Token',true],
        ]],
        'google'=>['Google','login',[
            'ANEMIA_GOOGLE_CLIENT_ID'=>['OAuth Client ID',false],
            'ANEMIA_GOOGLE_CLIENT_SECRET'=>['Client Secret',true],
        ]],
        'facebook'=>['Facebook','login',[
            'ANEMIA_FACEBOOK_CLIENT_ID'=>['App ID',false],
            'ANEMIA_FACEBOOK_CLIENT_SECRET'=>['App Secret',true],
            'ANEMIA_FACEBOOK_GRAPH_VERSION'=>['Graph API Version',false],
        ]],
        'thaid'=>['ThaID','lock',[
            'THAID_REFERENCE'=>['เลขอ้างอิงการขอเชื่อมต่อ',false],
            'ANEMIA_THAID_CLIENT_ID'=>['Client ID',false],
            'ANEMIA_THAID_CLIENT_SECRET'=>['Client Secret',true],
        ]],
    ];
}

function anemiaServiceKey(?PDO $db=null, bool $create=false): ?string
{
    static $stored = null;
    $env = getenv('ANEMIA_SERVICE_SETTINGS_KEY');
    if ($env !== false && $env !== '') {
        $key = base64_decode($env,true);
        return is_string($key) && strlen($key)===32 ? $key : null;
    }
    if ($stored !== null) return $stored;
    try {
        if (!$db) {
            require_once __DIR__.'/database.php';
            $db = anemiaDatabase(require __DIR__.'/config.php');
        }
        $select = 'SELECT key_bytes FROM anemia_service_key WHERE id=1';
        $key = $db->query($select)->fetchColumn();
        // Never replace a missing key when this installation already has encrypted settings.
        if ($key===false && $create && glob(__DIR__.'/service-settings-*.bin')===[]) {
            $insert = $db->prepare('INSERT IGNORE INTO anemia_service_key (id,key_bytes) VALUES (1,?)');
            $insert->bindValue(1,random_bytes(32),PDO::PARAM_LOB);
            $insert->execute();
            $key = $db->query($select)->fetchColumn();
        }
        if (is_string($key) && strlen($key)===32) $stored=$key;
    } catch (Throwable $error) {
        error_log('Anemia service key unavailable: '.get_class($error));
    }
    return $stored;
}

function anemiaServiceStorageIssue(PDO $db,array $settings): string
{
    if (!empty($settings['locked'])) return 'เปิดค่าบริการเดิมไม่ได้ กรุณาตรวจคีย์เข้ารหัสและไฟล์ตั้งค่าเดิม';
    if (!function_exists('sodium_crypto_secretbox') && !function_exists('openssl_encrypt')) {
        return 'เปิด PHP Sodium หรือ OpenSSL เพื่อเข้ารหัสค่าบริการ';
    }
    if (!is_writable(__DIR__)) return 'PHP ต้องมีสิทธิ์เขียนไฟล์ตั้งค่าในโฟลเดอร์ _private';
    if (anemiaServiceKey($db)===null && ((string)getenv('ANEMIA_SERVICE_SETTINGS_KEY')!=='' || glob(__DIR__.'/service-settings-*.bin')!==[])) {
        return 'ตรวจ ANEMIA_SERVICE_SETTINGS_KEY บนโฮสต์ให้ตรงกับคีย์เดิม (Base64 ของคีย์ 32 ไบต์)';
    }
    return '';
}

function anemiaEncryptService(array $settings,string $key): string
{
    $plain=json_encode($settings,JSON_THROW_ON_ERROR);
    if (function_exists('sodium_crypto_secretbox')) {
        $nonce=random_bytes(24);
        return $nonce.sodium_crypto_secretbox($plain,$nonce,$key);
    }
    $iv=random_bytes(12);
    $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);
    if ($cipher===false) throw new DomainException('เข้ารหัสค่าบริการไม่สำเร็จ');
    return 'ASG1'.$iv.$tag.$cipher;
}

function anemiaServiceSettings(string $provider, ?PDO $db=null): array
{
    $path=__DIR__.'/service-settings-'.$provider.'.bin';
    if (!isset(anemiaServiceDefinitions()[$provider]) || !is_file($path)) return [];
    $key=anemiaServiceKey($db);
    $data=@file_get_contents($path);
    $locked=['mode'=>'off','locked'=>true];
    if ($key===null || !is_string($data) || strlen($data)<40) return $locked;
    if (str_starts_with($data,'ASG1') && function_exists('openssl_decrypt')) {
        $plain=openssl_decrypt(substr($data,32),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($data,4,12),substr($data,16,16));
    } elseif (function_exists('sodium_crypto_secretbox_open')) {
        $plain=sodium_crypto_secretbox_open(substr($data,24),substr($data,0,24),$key);
    } else return $locked;
    $settings=$plain===false?null:json_decode($plain,true);
    return is_array($settings) && isset($settings['mode']) && ($settings['provider']??$provider)===$provider ? $settings : $locked;
}

function anemiaServiceValue(array $settings,string $key): string
{
    return $settings['values'][$key] ?? (getenv($key) ?: '');
}

function anemiaServiceLiveValue(array $settings,string $key): string
{
    return isset($settings['mode']) && $settings['mode']!=='live' ? '' : anemiaServiceValue($settings,$key);
}

function anemiaServicePortal(): string
{
    $host=$_SERVER['HTTP_HOST']??'';
    $dir=str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/dashboard.php'));
    return 'https://'.$host.rtrim($dir,'/');
}

function anemiaServiceUrlValid(string $url): bool
{
    return filter_var($url,FILTER_VALIDATE_URL)!==false && parse_url($url,PHP_URL_SCHEME)==='https' &&
        !array_intersect_key(parse_url($url),array_flip(['user','pass','query','fragment']));
}

function anemiaServiceCallback(array $settings=[]): string
{
    return getenv('ANEMIA_ACCOUNT_CALLBACK') ?: ($settings['portal']??'https://anemia.ssotansum.com').'/participant-account.php';
}

function anemiaServiceMode(string $provider,array $settings): string
{
    return $settings['mode']??(in_array($provider,['thaid','line-messaging'],true) || !anemiaServiceReady($provider,$settings)?'off':'live');
}

function anemiaServiceIssue(string $provider,array $settings): string
{
    if (!empty($settings['locked'])) return 'อ่านค่าบริการที่เข้ารหัสไว้ไม่ได้';
    if (!function_exists('curl_init')) return 'เปิด PHP cURL บนโฮสต์ก่อนเชื่อมต่อบริการ';
    foreach (anemiaServiceDefinitions()[$provider][2] as $key=>[$label]) {
        if ($key==='THAID_REFERENCE') continue;
        $value=anemiaServiceValue($settings,$key);
        if (trim($value)==='' || preg_match('/[\x00-\x1f\x7f]/',$value)) return 'กรุณาตรวจช่อง '.$label;
    }
    if ($provider==='otp') {
        if (!preg_match('/^SK[a-f0-9]{32}$/iD',anemiaServiceValue($settings,'ANEMIA_VERIFY_KEY'))) return 'API Key SID ต้องขึ้นต้นด้วย SK ตามด้วยอักขระฐานสิบหก 32 ตัว';
        if (!preg_match('/^VA[a-f0-9]{32}$/iD',anemiaServiceValue($settings,'ANEMIA_VERIFY_SERVICE'))) return 'Verify Service SID ต้องขึ้นต้นด้วย VA ตามด้วยอักขระฐานสิบหก 32 ตัว';
        return '';
    }
    if ($provider==='line-messaging') {
        $url=getenv('ANEMIA_LINE_PORTAL_URL') ?: ($settings['portal']??'https://anemia.ssotansum.com');
        if (!anemiaServiceUrlValid($url)) return 'ตรวจ URL ของระบบในข้อความ LINE ให้เป็น HTTPS';
        return preg_match('/\s/',anemiaServiceValue($settings,'ANEMIA_LINE_MESSAGING_TOKEN'))?'กรอกเฉพาะ Channel Access Token โดยไม่มีช่องว่าง':'';
    }
    if (!anemiaServiceUrlValid(anemiaServiceCallback($settings))) return 'กรุณาตรวจ Callback URL ให้เป็น HTTPS';
    if ($provider==='thaid' && !function_exists('openssl_verify')) return 'เปิด PHP OpenSSL บนโฮสต์สำหรับ ThaID';
    if ($provider==='facebook') {
        if (!ctype_digit(anemiaServiceValue($settings,'ANEMIA_FACEBOOK_CLIENT_ID'))) return 'App ID ของ Facebook ต้องเป็นตัวเลข';
        if (!preg_match('/^v[0-9]+\.[0-9]+$/D',anemiaServiceValue($settings,'ANEMIA_FACEBOOK_GRAPH_VERSION'))) return 'กรอก Graph API Version ในรูปแบบ v ตามด้วยเลขรุ่น เช่น v23.0';
    }
    return '';
}

function anemiaServiceReady(string $provider,array $settings): bool
{
    return anemiaServiceIssue($provider,$settings)==='';
}

function anemiaTestLineBot(): string
{
    $settings=anemiaServiceSettings('line-messaging');
    if (!anemiaServiceReady('line-messaging',$settings) || !in_array($settings['mode']??'off',['test','live'],true)) {
        throw new DomainException('บันทึก Channel Access Token ในโหมดทดสอบหรือเปิดใช้จริงก่อน');
    }
    $client=curl_init('https://api.line.me/v2/bot/info');
    curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.anemiaServiceValue($settings,'ANEMIA_LINE_MESSAGING_TOKEN')]]);
    $response=curl_exec($client);
    $status=curl_getinfo($client,CURLINFO_RESPONSE_CODE);
    if ($status===401 || $status===403) throw new DomainException('LINE ปฏิเสธ Token กรุณาตรวจ Channel Access Token และสิทธิ์');
    $bot=is_string($response)?json_decode($response,true):null;
    if ($status!==200 || empty($bot['userId'])) throw new DomainException('ตรวจบัญชี LINE ไม่สำเร็จ กรุณาตรวจการเชื่อมต่อบนโฮสต์');
    return 'LINE ยืนยันบัญชี '.($bot['displayName']??$bot['basicId']??'บอต').' แล้ว เลือกโรงพยาบาลเพื่อทดสอบส่งเข้ากลุ่ม';
}

function anemiaTestFacebook(): string
{
    $settings=anemiaServiceSettings('facebook');
    if (!empty($settings['locked']) || !anemiaServiceReady('facebook',$settings)) {
        throw new DomainException('กรุณาบันทึกค่าตั้งค่า Facebook ให้ครบก่อนตรวจ');
    }
    if (!function_exists('curl_init')) {
        throw new DomainException('โฮสต์ยังไม่พร้อมตรวจการเชื่อมต่อกับ Meta');
    }
    $id=anemiaServiceValue($settings,'ANEMIA_FACEBOOK_CLIENT_ID');
    $secret=anemiaServiceValue($settings,'ANEMIA_FACEBOOK_CLIENT_SECRET');
    $version=anemiaServiceValue($settings,'ANEMIA_FACEBOOK_GRAPH_VERSION');
    $token=$id.'|'.$secret;
    $query=http_build_query(['fields'=>'id','appsecret_proof'=>hash_hmac('sha256',$token,$secret)]);
    $curl=curl_init("https://graph.facebook.com/$version/$id?$query");
    curl_setopt_array($curl,[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>4,
        CURLOPT_TIMEOUT=>8,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token],
    ]);
    $body=curl_exec($curl);
    $status=curl_getinfo($curl,CURLINFO_HTTP_CODE);
    if ($body===false || $status===429 || $status>=500) {
        throw new DomainException('ติดต่อ Meta ไม่สำเร็จ กรุณาลองใหม่ภายหลัง');
    }
    $response=json_decode($body,true);
    if ($status!==200 || ($response['id']??null)!==$id) {
        throw new DomainException('Meta ไม่ยืนยันข้อมูลแอป กรุณาตรวจ App ID, App Secret และเวอร์ชัน Graph API');
    }
    return 'Meta ยืนยันข้อมูลแอปแล้ว ขั้นต่อไปให้ตรวจ Callback URL และทดสอบเข้าสู่ระบบด้วยบัญชี Facebook';
}

function anemiaSaveService(string $provider,array $input,string $actor,PDO $db): void
{
    $definition=anemiaServiceDefinitions()[$provider]??null;
    if (!$definition) throw new DomainException('ไม่พบบริการ');
    $path=__DIR__.'/service-settings-'.$provider.'.bin';
    $lock=@fopen($path.'.lock','c');
    if (!$lock) throw new DomainException('ไม่สามารถบันทึกค่าบริการบนโฮสต์ได้');
    try {
        if (!flock($lock,LOCK_EX)) throw new DomainException('กำลังบันทึกค่าบริการ กรุณาลองอีกครั้ง');
        $settings=anemiaServiceSettings($provider,$db);
        $issue=anemiaServiceStorageIssue($db,$settings);
        if ($issue!=='') throw new DomainException($issue);
        if (isset($input['revision']) && $input['revision']!==($settings['revision']??'')) {
            throw new DomainException('มีการแก้ไขบริการนี้แล้ว กรุณาตรวจค่าล่าสุดก่อนบันทึกอีกครั้ง');
        }
        $mode=$input['mode']??'';
        if (!in_array($mode,$provider==='thaid'?['off','pending','test','live']:['off','test','live'],true)) {
            throw new DomainException('กรุณาเลือกสถานะบริการ');
        }
        foreach ($definition[2] as $field=>[$label,$secret]) {
            $value=$input[$field]??'';
            if (!is_string($value) || strlen($value)>($provider==='line-messaging'?4096:512) || preg_match('/[\x00-\x1f\x7f]/',$value)) {
                throw new DomainException('ค่าที่กรอกไม่ถูกต้อง');
            }
            if (isset($input[$field]) && (!$secret || trim($value)!=='')) $settings['values'][$field]=trim($value);
        }
        if ($provider!=='otp') {
            $portal=anemiaServicePortal();
            if (!anemiaServiceUrlValid($portal)) throw new DomainException('ตรวจสอบชื่อโดเมนและที่อยู่ของเว็บไซต์');
            $settings['portal']=$portal;
        }
        if (in_array($mode,['test','live'],true)) {
            $issue=anemiaServiceIssue($provider,$settings);
            if ($issue!=='') throw new DomainException($issue);
        }
        $key=anemiaServiceKey($db,true);
        if (!$key) throw new DomainException('เตรียมคีย์เข้ารหัสไม่ได้ กรุณาตรวจฐานข้อมูลและคีย์เดิมบนโฮสต์');
        $settings['provider']=$provider;
        $settings['revision']=bin2hex(random_bytes(12));
        $settings['mode']=$mode;
        $settings['updated_at']=date('c');
        $settings['updated_by']=$actor;
        $temporary=@tempnam(__DIR__,'service-settings-');
        if ($temporary===false) throw new DomainException('เขียนไฟล์ตั้งค่าบนโฮสต์ไม่ได้');
        try {
            if (!@chmod($temporary,0600)) throw new DomainException('กำหนดสิทธิ์ไฟล์ตั้งค่าไม่ได้');
            $encrypted=anemiaEncryptService($settings,$key);
            if (@file_put_contents($temporary,$encrypted)!==strlen($encrypted) || !@rename($temporary,$path)) {
                throw new DomainException('เขียนไฟล์ตั้งค่าบนโฮสต์ไม่ได้');
            }
            clearstatcache(true,$path);
            if ((anemiaServiceSettings($provider,$db)['revision']??null)!==$settings['revision']) {
                throw new DomainException('อ่านค่าที่บันทึกกลับไม่ได้ กรุณาตรวจสิทธิ์ไฟล์บนโฮสต์');
            }
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
    } finally {
        fclose($lock);
    }
}
function anemiaTestServiceOtp(string $action,array $input): string
{
    $settings=anemiaServiceSettings('otp');
    if (!in_array($settings['mode']??'live',['test','live'],true) ||
        !anemiaServiceReady('otp',$settings) || !function_exists('curl_init')) {
        throw new DomainException('ยังไม่พร้อมทดสอบ SMS กรุณาตรวจค่าบริการบนโฮสต์');
    }

    $check=$action==='otp-check';
    $test=$_SESSION['service_otp_test']??[];
    if ($check) {
        $code=$input['code']??null;
        if (($test['revision']??'')!==($settings['revision']??'') || ($test['until']??0)<time() || ($test['attempts']??0)>=5 ||
            !is_string($code) || !preg_match('/^[0-9]{4,10}$/D',$code)) {
            unset($_SESSION['service_otp_test']);
            throw new DomainException('รหัสทดสอบหมดอายุหรือไม่ถูกต้อง กรุณาขอรหัสใหม่');
        }
        $_SESSION['service_otp_test']['attempts']++;
        $fields=['VerificationSid'=>$test['sid'],'Code'=>$code];
    } else {
        $phone=$input['phone']??null;
        if (!is_string($phone) || !preg_match('/^0[689][0-9]{8}$/D',$phone)) {
            throw new DomainException('กรุณากรอกเบอร์มือถือไทย 10 หลัก');
        }
        if (($_SESSION['service_otp_sent_at']??0)>time()-60) throw new DomainException('กรุณารอ 60 วินาทีก่อนส่งอีกครั้ง');
        $_SESSION['service_otp_sent_at']=time();
        $fields=['To'=>'+66'.substr($phone,1),'Channel'=>'sms'];
    }

    $sid=anemiaServiceValue($settings,'ANEMIA_VERIFY_SERVICE');
    $client=curl_init('https://verify.twilio.com/v2/Services/'.$sid.'/'.($check?'VerificationCheck':'Verifications'));
    curl_setopt_array($client,[
        CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_POSTFIELDS=>http_build_query($fields),
        CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,
        CURLOPT_USERPWD=>anemiaServiceValue($settings,'ANEMIA_VERIFY_KEY').':'.anemiaServiceValue($settings,'ANEMIA_VERIFY_SECRET'),
        CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>12,
    ]);
    $body=curl_exec($client);
    $status=curl_getinfo($client,CURLINFO_RESPONSE_CODE);
    $result=is_string($body)?json_decode($body,true):null;
    if ($status<200 || $status>=300 || ($result['status']??null)!==($check?'approved':'pending')) {
        throw new DomainException($check?'ตรวจรหัสไม่สำเร็จ กรุณาตรวจรหัสที่ได้รับหรือขอรหัสใหม่':'ส่ง SMS ทดสอบไม่สำเร็จ กรุณาตรวจค่าบริการและสิทธิ์ของบัญชี Twilio');
    }
    if ($check) {
        unset($_SESSION['service_otp_test']);
        $_SESSION['service_otp_verified_at']=time();
        return 'ยืนยันรหัส SMS ทดสอบสำเร็จ';
    }
    $verificationSid=$result['sid']??'';
    if (!is_string($verificationSid) || !preg_match('/^VE[a-f0-9]{32}$/iD',$verificationSid)) {
        throw new DomainException('ผู้ให้บริการไม่ส่งเลขอ้างอิงการทดสอบกลับมา');
    }
    $_SESSION['service_otp_test']=['revision'=>$settings['revision']??'','sid'=>$verificationSid,'until'=>time()+300,'attempts'=>0];
    return 'ส่ง OTP ทดสอบแล้ว กรุณากรอกรหัสจาก SMS';
}
