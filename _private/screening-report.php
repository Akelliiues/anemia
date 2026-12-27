<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

// V1 is shipped with the portal. Only published definitions may identify a round.
function screeningRegistry(PDO $db): array
{
    $versions=[1=>'live'];
    $query=$db->query("SELECT version_key,state FROM anemia_form_version
        WHERE version_key LIKE 'screening-%' AND state IN ('live','archived')");
    foreach ($query as $row) {
        if (!preg_match('/^screening-([1-9][0-9]{0,2})$/D',$row['version_key'],$match)) continue;
        $id=(int)$match[1];
        if ($id<2 || $id>255) continue;
        $versions[$id]=$row['state'];
        if ($row['state']==='live') $versions[1]='archived';
    }
    ksort($versions);
    return $versions;
}

function screeningReportFilter(array $versions,mixed $requested): array
{
    $labels=['all'=>'ทุกเวอร์ชัน'];
    foreach ($versions as $id=>$state) $labels[$id]='V'.$id.($state==='live'?' · ใช้งานอยู่':'');
    $labels['legacy']='ไม่ระบุรุ่น';
    if (!is_string($requested) || !isset($labels[$requested])) {
        http_response_code(400);
        exit('กรุณาเลือกรุ่นแบบประเมินที่มีในรายงาน');
    }
    return [$requested,$labels];
}

// Column expressions are internal SQL, registry IDs are integers, user input is bound separately.
function screeningEditionCondition(string $column,string $edition,array $versions,array &$params): string
{
    if ($edition==='all') return '';
    if ($edition==='legacy') {
        $ids=implode(',',array_map('intval',array_keys($versions)));
        return " AND ($column IS NULL OR $column NOT IN ($ids))";
    }
    if (!isset($versions[$edition])) throw new InvalidArgumentException('Unknown assessment version');
    $params[]=(int)$edition;
    return " AND $column=CAST(? AS SIGNED)";
}

function screeningReportForms(PDO $db,array $ids): array
{
    $forms=[];
    $keys=[];
    foreach ($ids as $id) {
        if ((int)$id===1) $forms[1]=json_decode(file_get_contents(__DIR__.'/assessment-template.json'),true,32,JSON_THROW_ON_ERROR);
        elseif ((int)$id>1) $keys[]='screening-'.(int)$id;
    }
    if ($keys) {
        $marks=implode(',',array_fill(0,count($keys),'?'));
        $query=$db->prepare("SELECT version_key,definition FROM anemia_form_version
            WHERE version_key IN ($marks) AND state IN ('live','archived')");
        $query->execute($keys);
        foreach ($query as $row) $forms[(int)substr($row['version_key'],10)]=json_decode($row['definition'],true,32,JSON_THROW_ON_ERROR);
    }
    ksort($forms);
    return $forms;
}

function screeningCriteria(array $form): string
{
    $medium=$form['medium'];
    $high=$form['high'];
    return 'ต่ำ 0–'.($medium-1).' · ปานกลาง '.$medium.'–'.($high-1).' · สูงตั้งแต่ '.$high;
}

function screeningQuestionRows(array $activity,array $forms): array
{
    $rows=[];
    foreach ($forms as $version=>$form) {
        $position=0;
        foreach ($form['questions'] as $question) {
            if (!$question['enabled']) continue;
            $position++;
            $counts=$activity['items'][$version][$position]??[];
            $shown=$counts['shown']??0;
            $answered=$counts['answered']??0;
            $rows[]=['version'=>'V'.$version,'id'=>$question['id'],'order'=>$position,'prompt'=>$question['prompt'],
                'shown'=>$shown,'answered'=>$answered,'prior'=>$counts['prior']??0,
                'percent'=>$shown?number_format(100*$answered/$shown,2).'%':'—'];
        }
    }
    return $rows;
}
