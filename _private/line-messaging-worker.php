<?php
declare(strict_types=1);

if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
define('ANEMIA_STAFF_BOOT',true);
require __DIR__.'/database.php';
require __DIR__.'/network.php';
require __DIR__.'/service-settings.php';
require __DIR__.'/line-messaging.php';

try {
    $settings=anemiaServiceSettings('line-messaging');
    if (($settings['mode']??'off')!=='live') exit;
    if (!anemiaServiceReady('line-messaging',$settings)) throw new RuntimeException('LINE settings unavailable');
    $base=rtrim(getenv('ANEMIA_LINE_PORTAL_URL') ?: 'https://anemia.ssotansum.com','/');
    if (!filter_var($base,FILTER_VALIDATE_URL) || parse_url($base,PHP_URL_SCHEME)!=='https' ||
        array_intersect_key(parse_url($base),array_flip(['user','pass','query','fragment']))) {
        throw new RuntimeException('Invalid portal URL');
    }
    $config=require __DIR__.'/config.php';
    $db=anemiaDatabase($config);
    initializeAnemia($db,$config);
    if ((int)$db->query("SELECT GET_LOCK(CONCAT('anemia-line-',SHA1(DATABASE())),0)")->fetchColumn()!==1) exit;
    $jobs=$db->query("SELECT d.receipt,d.retry_key,d.attempts,
        TIMESTAMPDIFF(SECOND,d.created_at,NOW()) AS age,
        q.facility_key,q.facility,q.request_kind,q.state,q.submitted_at
        FROM anemia_line_delivery d LEFT JOIN anemia_contact_queue q ON q.receipt=d.receipt
        WHERE d.status='pending' AND d.next_at<=NOW() ORDER BY d.next_at,d.receipt LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    $route=$db->prepare("SELECT r.group_id,f.name,(p.hcode IS NOT NULL) AS paused FROM anemia_line_route r
        JOIN anemia_network_facility f ON f.code=r.hcode AND f.kind='hospital'
        LEFT JOIN anemia_line_pause p ON p.hcode=r.hcode WHERE r.hcode=?");
    $finish=$db->prepare('UPDATE anemia_line_delivery SET status=?,http_status=? WHERE receipt=?');
    $retry=$db->prepare('UPDATE anemia_line_delivery SET attempts=attempts+1,http_status=?,next_at=TIMESTAMPADD(SECOND,?,NOW()) WHERE receipt=?');
    $token=anemiaServiceValue($settings,'ANEMIA_LINE_MESSAGING_TOKEN');
    foreach ($jobs as $job) {
        $receipt=$job['receipt'];
        if ($job['state']!=='pending') {
            $finish->execute(['cancelled',null,$receipt]);
            continue;
        }
        if ((int)$job['age']>=82800) {
            $finish->execute(['failed',null,$receipt]);
            continue;
        }
        $facility=anemiaBookingFacility($db,$job['facility_key']??'');
        $code=$facility?anemiaLineDestination($facility):null;
        $route->execute([$code]);
        $destination=$route->fetch(PDO::FETCH_ASSOC);
        if (!$destination) {
            $finish->execute(['unrouted',null,$receipt]);
            continue;
        }
        if ($destination['paused']) {
            $finish->execute(['paused',null,$receipt]);
            continue;
        }
        $kind=$job['request_kind']==='appointment'?'ขอนัดตรวจ':'ขอติดต่อกลับ';
        $destinationName=$destination['name'];
        $selectedCode=$facility['code'];
        $selected=anemiaLineShortName($job['facility']);
        $receiver=anemiaLineShortName($destinationName);
        $body="$kind · {$job['submitted_at']}\nหน่วยที่เลือก $selectedCode $selected\nรับประสาน $code $receiver";
        $url=$base.'/dashboard.php?view=contact-queue&request='.rawurlencode($receipt);
        $message=['type'=>'template','altText'=>'มีคำขอใหม่ใน Anemia Portal','template'=>[
            'type'=>'buttons','text'=>$body,
            'actions'=>[['type'=>'uri','label'=>'เปิดคำขอ','uri'=>$url]],
        ]];
        $status=anemiaLinePush($token,$destination['group_id'],$message,$job['retry_key']);
        if ($status===200 || $status===409) {
            $finish->execute(['sent',$status,$receipt]);
        } elseif (($status===0 || $status===429 || $status>=500) && (int)$job['attempts']<3) {
            $retry->execute([$status,60*(2**(int)$job['attempts']),$receipt]);
        } else {
            $finish->execute(['failed',$status,$receipt]);
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR,'Anemia LINE worker failed ('.get_class($error).')'.PHP_EOL);
    exit(1);
}
