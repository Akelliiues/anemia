<?php
declare(strict_types=1);

if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaLineEnsure(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS anemia_line_route (
        hcode CHAR(5) PRIMARY KEY, group_id CHAR(33) NOT NULL
    ) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS anemia_line_delivery (
        receipt VARCHAR(19) PRIMARY KEY, retry_key CHAR(36) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        next_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        attempts INT NOT NULL DEFAULT 0, status VARCHAR(16) NOT NULL DEFAULT 'pending',
        http_status SMALLINT NULL, KEY work (status,next_at)
    ) ENGINE=InnoDB");
}

function anemiaLineGroup(string $group): bool
{
    return preg_match('/^C[0-9a-f]{32}$/iD',$group)===1;
}

function anemiaLineRetryKey(): string
{
    $bytes=random_bytes(16);
    $bytes[6]=chr((ord($bytes[6])&15)|64);
    $bytes[8]=chr((ord($bytes[8])&63)|128);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($bytes),4));
}

function anemiaLineDestination(array $facility): ?string
{
    $code=$facility['kind']==='hospital'?$facility['code']:($facility['effective_hub']??null);
    return is_string($code) && preg_match('/^[0-9]{5}$/D',$code) ? $code : null;
}

function anemiaLineShortName(string $name): string
{
    return preg_match('/^.{37}/us',$name,$match) ? $match[0].'…' : $name;
}

function anemiaLinePush(string $token,string $group,array $message,string $retryKey): int
{
    $curl=curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt_array($curl,[
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>json_encode(['to'=>$group,'messages'=>[$message]],JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$token,'X-Line-Retry-Key: '.$retryKey],
        CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>6,
    ]);
    curl_exec($curl);
    return curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
}

function anemiaLineSaveRoute(PDO $db,bool $isAdmin,?array $grant,array $input): string
{
    $code=$input['line_hcode']??'';
    $group=$input['line_group']??'';
    if (!is_string($code) || !preg_match('/^[0-9]{5}$/D',$code) || !is_string($group)) {
        throw new DomainException('กรุณาระบุ HCODE 5 หลัก');
    }
    [$scope,$params]=anemiaManageNetworkScope($isAdmin,$grant);
    $facility=$db->prepare("SELECT f.name FROM anemia_network_facility f WHERE f.code=? AND f.kind='hospital' AND ($scope)");
    $facility->execute([$code,...$params]);
    $name=$facility->fetchColumn();
    if (!$name) throw new DomainException('ไม่พบโรงพยาบาลตาม HCODE นี้ในทะเบียน');
    anemiaLineEnsure($db);
    $action=$input['line_action']??'';
    if ($action==='line-pause' || $action==='line-resume') {
        $update=$action==='line-pause'
            ?'INSERT IGNORE INTO anemia_line_pause (hcode) SELECT hcode FROM anemia_line_route WHERE hcode=?'
            :'DELETE FROM anemia_line_pause WHERE hcode=?';
        $db->prepare($update)->execute([$code]);
        return $action==='line-pause'?'บันทึกการพักแจ้งเตือนแล้ว':'เปิดแจ้งเตือนของ '.$name.' แล้ว';
    }
    if ($action==='line-unlink') {
        $db->prepare('DELETE FROM anemia_line_route WHERE hcode=?')->execute([$code]);
        return 'ยกเลิกกลุ่ม LINE ของ '.$name.' แล้ว';
    }
    if (!anemiaLineGroup($group)) throw new DomainException('กรุณาระบุ Group ID ของ LINE');
    $settings=anemiaServiceSettings('line-messaging');
    if (!anemiaServiceReady('line-messaging',$settings) || !in_array($settings['mode']??'off',['test','live'],true)) {
        throw new DomainException('บันทึก Channel Access Token และเลือกโหมดทดสอบหรือเปิดใช้จริงก่อน');
    }
    $status=anemiaLinePush(anemiaServiceValue($settings,'ANEMIA_LINE_MESSAGING_TOKEN'),$group,
        ['type'=>'text','text'=>"ทดสอบแจ้งเตือน Anemia Portal\n$name ($code)"],anemiaLineRetryKey());
    if ($status!==200) throw new DomainException('LINE ไม่รับข้อความทดสอบ กรุณาตรวจ Token และสมาชิกบอตในกลุ่ม (HTTP '.$status.')');
    $db->prepare('INSERT INTO anemia_line_route (hcode,group_id) VALUES (?,?) ON DUPLICATE KEY UPDATE group_id=VALUES(group_id)')
        ->execute([$code,$group]);
    return 'LINE รับข้อความทดสอบแล้วและบันทึกกลุ่มของ '.$name.' เรียบร้อย';
}
