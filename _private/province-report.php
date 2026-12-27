<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

require_once __DIR__.'/screening-report.php';

const ANEMIA_PROVINCE_METRICS=[
    'started'=>'เริ่มคัดกรอง','completed'=>'ทำรอบแรกครบ','low'=>'เสี่ยงต่ำ','medium'=>'เสี่ยงปานกลาง',
    'high'=>'เสี่ยงสูง','unknown'=>'ยังสรุปไม่ได้','requested'=>'ส่งคำขอ','attended'=>'มารับบริการ',
    'tested'=>'ตรวจแล้ว','confirmed'=>'ผลยืนยันโลหิตจาง',
];

function anemiaProvincePeriodLabel(string $period): string
{
    return str_ends_with($period,'-all')?'ทุกเดือน ปี '.((int)substr($period,0,4)+543):workspaceThaiMonth($period);
}

function anemiaProvinceReport(PDO $db,array $provinces,string $month,bool $sample,string $edition='all',?array $versions=null): array
{
    $rows=[];
    foreach ($provinces as $province) {
        $rows[$province['code']]=$province+array_fill_keys(array_keys(ANEMIA_PROVINCE_METRICS),0);
    }
    if (!$rows) return [];
    $annual=str_ends_with($month,'-all');
    if ($sample && $annual) {
        $year=substr($month,0,4);
        for ($number=1;$number<=12;$number++) {
            foreach (anemiaProvinceReport($db,$provinces,sprintf('%s-%02d',$year,$number),true) as $code=>$monthly) {
                foreach (ANEMIA_PROVINCE_METRICS as $key=>$_) $rows[$code][$key]+=$monthly[$key];
            }
        }
        return $rows;
    }
    if ($sample) {
        require_once __DIR__.'/activity.php';
        require_once __DIR__.'/sample-reports.php';
        foreach ($rows as &$row) {
            $activity=anemiaSampleActivity([$row],$month);
            $row=array_replace($row,$activity['outcomes']['first'],[
                'started'=>$activity['counts']['start'],'completed'=>$activity['counts']['first'],
            ]);
            $row['requested']=intdiv($row['high'],3);
            $row['attended']=intdiv($row['requested']*7,10);
            $row['tested']=intdiv($row['attended']*8,10);
            $row['confirmed']=intdiv($row['tested']*3,10);
        }
        unset($row);
        return $rows;
    }

    $begin=new DateTimeImmutable(($annual?substr($month,0,4).'-01':$month).'-01',new DateTimeZone('Asia/Bangkok'));
    $codes=array_keys($rows);
    $placeholders=implode(',',array_fill(0,count($codes),'?'));
    $params=[anemiaReportStart($db,$begin->format('Y-m-d')),$begin->modify($annual?'+1 year':'+1 month')->format('Y-m-d'),...$codes];
    $versions??=screeningRegistry($db);
    $activityParams=$params;
    $roundCondition=screeningEditionCondition('s.form_version',$edition,$versions,$activityParams);
    $activity=$db->prepare("SELECT s.province_code,e.event_name,e.outcome,COUNT(*) AS total
        FROM anemia_draft_activity s
        JOIN anemia_draft_activity e ON e.round_id=s.round_id AND e.event_name IN ('start','first')
        WHERE s.started_on>=? AND s.started_on<? AND s.event_name='start'
        AND s.province_code IN ($placeholders)$roundCondition
        GROUP BY s.province_code,e.event_name,e.outcome");
    $activity->execute($activityParams);
    foreach ($activity->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $row=&$rows[$item['province_code']];
        $total=(int)$item['total'];
        if ($item['event_name']==='start') {
            $row['started']+=$total;
        } else {
            $row['completed']+=$total;
            $band=in_array($item['outcome'],['low','medium','high','unknown'],true)?$item['outcome']:'unknown';
            $row[$band]+=$total;
        }
        unset($row);
    }
    $roundJoin='';
    $requestCondition='';
    if ($edition!=='all') {
        // Linked requests inherit their starting round. Unlinked snapshots use the attached version.
        $roundJoin="LEFT JOIN anemia_draft_activity r ON r.round_id=q.assessment_round AND r.event_name='start'";
        $requestCondition=screeningEditionCondition('(CASE WHEN r.round_id IS NULL THEN q.screening_version ELSE r.form_version END)',$edition,$versions,$params);
    }
    $queue=$db->prepare("SELECT LEFT(f.district,2) AS province_code, COUNT(*) AS requested,
        SUM(q.state IN ('attended','test_completed','follow_up') OR c.receipt IS NOT NULL OR EXISTS
            (SELECT 1 FROM anemia_request_history h WHERE h.receipt=q.receipt AND h.state IN ('attended','test_completed'))) AS attended,
        SUM(q.state IN ('test_completed','follow_up') OR c.receipt IS NOT NULL OR EXISTS
            (SELECT 1 FROM anemia_request_history h WHERE h.receipt=q.receipt AND h.state='test_completed')) AS tested,
        SUM(c.result_code='confirmed') AS confirmed
        FROM anemia_contact_queue q
        JOIN anemia_network_facility f ON f.facility_key=q.facility_key
        LEFT JOIN anemia_request_confirmation c ON c.receipt=q.receipt
        $roundJoin
        WHERE q.submitted_at>=? AND q.submitted_at<? AND LEFT(f.district,2) IN ($placeholders)$requestCondition
        GROUP BY LEFT(f.district,2)");
    $queue->execute($params);
    foreach ($queue->fetchAll(PDO::FETCH_ASSOC) as $item) {
        foreach (['requested','attended','tested','confirmed'] as $key) {
            $rows[$item['province_code']][$key]=(int)$item[$key];
        }
    }
    return $rows;
}
