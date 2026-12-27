<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

require_once __DIR__.'/screening-report.php';

const ANEMIA_ACTIVITY_LABELS = [
    'start'=>'เริ่มรอบทดลอง', 'first'=>'ทำแบบประเมินรอบแรกครบ', 'review_open'=>'เปิดคำถามทบทวน',
    'review_done'=>'ตอบคำถามทบทวน', 'review_skip'=>'ข้ามคำถามทบทวน',
    'signal'=>'เห็นคำเตือนตัวอย่าง', 'directory'=>'เปิดค้นหาสถานบริการ',
    'callback_open'=>'เปิดแบบฟอร์มติดต่อกลับ', 'callback_sent'=>'ส่งคำขอติดต่อกลับ',
    'step_1'=>'ตอบถึงเรื่องที่ 1', 'step_2'=>'ตอบถึงเรื่องที่ 2', 'step_3'=>'ตอบถึงเรื่องที่ 3',
    'step_4'=>'ตอบถึงเรื่องที่ 4', 'step_5'=>'ตอบถึงเรื่องที่ 5', 'step_6'=>'ตอบถึงเรื่องที่ 6',
    'step_7'=>'ตอบถึงเรื่องที่ 7', 'step_8'=>'ตอบถึงเรื่องที่ 8', 'step_9'=>'ตอบถึงเรื่องที่ 9', 'step_10'=>'ตอบถึงเรื่องที่ 10',
];

function anemiaActivitySummary(PDO $db, string $month, string $scope = '', array $params = [], bool $details = false, string $edition = 'all', ?array $versions = null): array
{
    $annual=str_ends_with($month,'-all');
    $begin = new DateTimeImmutable(($annual?substr($month,0,4).'-01':$month) . '-01', new DateTimeZone('Asia/Bangkok'));
    // Filter the starting event once per round. Child events use the (round_id,event_name) key.
    $source=' FROM anemia_draft_activity e';
    if ($scope!=='') $source.=' JOIN anemia_province p ON p.code=e.province_code';
    $where=" WHERE e.event_name='start' AND e.started_on>=? AND e.started_on<?";
    if ($scope!=='') $where.=' AND p.'.$scope;
    $bounds=[anemiaReportStart($db,$begin->format('Y-m-d')),$begin->modify($annual?'+1 year':'+1 month')->format('Y-m-d'),...$params];
    if ($details || $edition!=='all') {
        $versions??=screeningRegistry($db);
        $where.=screeningEditionCondition('e.form_version',$edition,$versions,$bounds);
    }
    $group=$details?',e.form_version':'';
    $compare=[];
    $items=[];
    $query=$db->prepare("SELECT a.event_name,a.outcome,COUNT(*) AS total$group
        $source JOIN anemia_draft_activity a ON a.round_id=e.round_id
        $where GROUP BY a.event_name,a.outcome$group");
    $query->execute($bounds);
    $counts = array_fill_keys(array_keys(ANEMIA_ACTIVITY_LABELS),0);
    $outcomes = ['first'=>[], 'review_done'=>[]];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = $row['event_name'];
        $version=$row['form_version']??null;
        $v=isset($versions[$version])?$version:'legacy';
        if (preg_match('/^(item|step)_([1-9]|[12][0-9]|30)$/D',$key,$match)) {
            $position=(int)$match[2];
            $total=(int)$row['total'];
            if ($details && $v!=='legacy') {
                $item=&$items[$v][$position];
                if ($match[1]==='step') $item['prior']=$total;
                else {
                    $item['shown']=($item['shown']??0)+$total;
                    if ($row['outcome']==='answered') $item['answered']=$total;
                }
                unset($item);
            }
            if ($match[1]==='item') {
                if ($row['outcome']!=='answered') continue;
                $key='step_'.$position;
            }
        }
        if (!isset($counts[$key]) && !preg_match('/^step_(1[1-9]|2[0-9]|30)$/D',$key)) continue;
        $counts[$key]??=0;
        $counts[$key] += (int)$row['total'];
        $level=$row['outcome'];
        if (isset($outcomes[$key]) && $level !== null) $outcomes[$key][$level]=($outcomes[$key][$level]??0)+(int)$row['total'];
        if ($details && $edition==='all') {
            $compare[$v][$key]=($compare[$v][$key]??0)+(int)$row['total'];
            if ($key==='first' && $level==='high') $compare[$v]['high']=($compare[$v]['high']??0)+(int)$row['total'];
        }
    }
    for ($i=30;$i>10;$i--) if (isset($counts['step_'.$i])) {
        for ($j=11;$j<$i;$j++) $counts['step_'.$j]??=0;
        break;
    }
    $summary=['counts'=>$counts, 'outcomes'=>$outcomes,'compare'=>$compare,'items'=>$items];
    if (!$details || !$counts['start']) return $summary;

    // The same period and province restrictions apply to every breakdown.
    $period=$annual?'SUBSTR(e.started_on,1,7)':'e.started_on';
    $query=$db->prepare("SELECT $period AS bucket,e.province_code,COUNT(*) AS total,
        COUNT(d.round_id) AS searched
        $source
        LEFT JOIN anemia_draft_activity d ON d.round_id=e.round_id AND d.event_name='directory'
        $where
        GROUP BY $period,e.province_code ORDER BY bucket");
    $query->execute($bounds);
    while ($row=$query->fetch(PDO::FETCH_ASSOC)) {
        foreach (['period'=>$row['bucket'],'province'=>$row['province_code']??''] as $group=>$index) {
            foreach (['total','searched'] as $field) {
                $summary[$group][$index][$field]=($summary[$group][$index][$field]??0)+(int)$row[$field];
            }
        }
    }
    if ($counts['directory']) {
        // Deduplicate verified phone numbers only within this filtered cohort and request type.
        $query=$db->prepare("SELECT q.request_kind,COUNT(DISTINCT q.phone) AS phones,
            COUNT(DISTINCT q.assessment_round) AS rounds,COUNT(*) AS requests
            $source
            JOIN anemia_draft_activity d ON d.round_id=e.round_id AND d.event_name='directory'
            JOIN anemia_contact_queue q ON q.assessment_round=d.round_id
            $where
            GROUP BY q.request_kind");
        $query->execute($bounds);
        while ($row=$query->fetch(PDO::FETCH_ASSOC)) $summary['requests'][$row['request_kind']]=$row;
    }
    if ($counts['review_done']) {
        $query=$db->prepare("SELECT f.outcome AS before_level,r.outcome AS after_level,COUNT(*) AS total
            $source
            JOIN anemia_draft_activity r ON r.round_id=e.round_id AND r.event_name='review_done'
            JOIN anemia_draft_activity f ON f.round_id=e.round_id AND f.event_name='first'
            $where
            GROUP BY f.outcome,r.outcome");
        $query->execute($bounds);
        foreach ($query as $row) $summary['pairs'][$row['before_level']][$row['after_level']]=(int)$row['total'];
    }
    return $summary;
}

function anemiaActivityInput(mixed $input): ?array
{
    if (!is_array($input)) return null;
    $id = $input['id'] ?? null;
    $event = $input['event'] ?? null;
    $outcome = $input['outcome'] ?? null;
    $province = $input['province'] ?? null;
    if (!is_string($id) || !preg_match('/^[0-9a-f]{32}$/D',$id)) return null;
    if (is_string($event) && preg_match('/^item_([1-9]|[12][0-9]|30)$/D',$event)) {
        if ($outcome!==null && $outcome!=='answered') return null;
        return [$id,$event,$outcome,null];
    }
    if (!is_string($event) || (!isset(ANEMIA_ACTIVITY_LABELS[$event]) && $event!=='area' && !preg_match('/^step_(1[1-9]|2[0-9]|30)$/D',$event))) return null;
    if ($province !== null && (!is_string($province) || !preg_match('/^[0-9]{2}$/D',$province))) return null;
    if (in_array($event,['first','review_done'],true)) {
        if (!in_array($outcome,['low','medium','high','unknown'],true)) return null;
    } elseif ($event==='area') {
        if ($province===null || !in_array($outcome,['same','different'],true)) return null;
    } elseif ($outcome !== null) return null;
    return [$id,$event,$outcome,$province];
}
