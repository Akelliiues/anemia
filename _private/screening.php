<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function screeningVersions(PDO $db,bool $drafts=false): array
{
    $versions=[1=>['state'=>'live','definition'=>json_decode(file_get_contents(__DIR__.'/assessment-template.json'),true,32,JSON_THROW_ON_ERROR)]];
    $filter=$drafts?'':" AND state IN ('live','archived')";
    foreach ($db->query("SELECT version_key,state,definition FROM anemia_form_version WHERE version_key LIKE 'screening-%'".$filter) as $row) {
        if (!preg_match('/^screening-([0-9]+)$/D',$row['version_key'],$m)) continue;
        $id=(int)$m[1];
        if ($id<2) continue;
        if ($row['state']==='live') $versions[1]['state']='archived';
        $versions[$id]=['state'=>$row['state'],'definition'=>json_decode($row['definition'],true,32,JSON_THROW_ON_ERROR)];
    }
    krsort($versions);
    return $versions;
}

function screeningDefinition(array $input): array
{
    $text=static function($s,int $length=450,bool $optional=false):string {
        if (!is_string($s)||(!$optional&&trim($s)==='')||strlen($s)>$length*4||preg_match('/[<>\x00-\x1f]/',$s)) throw new DomainException('ตรวจข้อความให้ครบ ห้ามใช้เครื่องหมาย < และ >');
        return trim($s);
    };
    $medium=$input['medium']??null; $high=$input['high']??null;
    if (!is_int($medium)||!is_int($high)||$medium<1||$high<=$medium) throw new DomainException('คะแนนปานกลางต้องมากกว่า 0 และต่ำกว่าเกณฑ์สูง');
    $rows=$input['questions']??null;
    if (!is_array($rows)||count($rows)>30) throw new DomainException('รองรับไม่เกิน 30 ข้อ');
    $questions=[]; $seen=[]; $max=0; $active=0;
    foreach ($rows as $i=>$q) {
        $id=$q['id']??'';
        if (!is_string($id)||!preg_match('/^q[a-z0-9-]{1,40}$/D',$id)||isset($seen[$id])) throw new DomainException('รหัสข้อคำถามซ้ำหรือไม่ถูกต้อง');
        $enabled=($q['enabled']??false)===true;
        $multi=($q['multi']??false)===true;
        $options=$q['options']??null; $points=$q['points']??null;
        if (!is_array($options)||!array_is_list($options)||count($options)<2||count($options)>12||!is_array($points)||!array_is_list($points)||count($points)!==count($options)) throw new DomainException('ต้องมี 2–12 ตัวเลือกต่อข้อ');
        if (($i===0&&$id!=='q0')||($id==='q0'&&(!$enabled||count($options)!==4||$multi||empty($q['required'])))||($id==='q1'&&($multi||count($options)!==3))) throw new DomainException('โปรดคงโครงสร้างข้ออายุและ BMI');
        if ($id==='q0'||$id==='q1') {
            $template=json_decode(file_get_contents(__DIR__.'/assessment-template.json'),true,32,JSON_THROW_ON_ERROR);
            if ($options!==$template['questions'][$id==='q0'?0:1]['options']) throw new DomainException('กรุณาคงตัวเลือกช่วงอายุและ BMI ตามต้นฉบับ');
        }
        $exclusive=$multi?($q['exclusive']??[]):[];
        if (!is_array($exclusive)||!array_is_list($exclusive)) throw new DomainException('ตรวจตัวเลือกเดี่ยว');
        foreach ($exclusive as $k) if (!is_int($k)||!isset($options[$k])) throw new DomainException('ตรวจตัวเลือกเดี่ยว');
        $sum=0;$single=0;
        foreach ($options as $k=>$option) {
            $options[$k]=$text($option,160);
            $v=$points[$k]??null;
            if ($v!==null&&(!is_int($v)||$v<0||$v>99)) throw new DomainException('คะแนนต้องเป็นจำนวนเต็ม 0–99 หรือเว้นว่าง');
            if ($multi&&!in_array($k,$exclusive,true)) $sum+=$v??0;
            elseif ($id!=='q0'||$k!==3) $single=max($single,$v??0);
        }
        $when=$q['when']??null;
        if ($when!==null&&(!is_array($when)||!is_string($when['id']??null)||!is_int($when['answer']??null)||!isset($seen[$when['id']]['options'][$when['answer']])||!$seen[$when['id']]['enabled']||$active<3)) throw new DomainException('เงื่อนไขต้องอ้างถึงข้อก่อนหน้าที่เปิดใช้งาน และกำหนดได้หลังสามข้อแรก');
        if (!in_array($q['symbol']??null,['history','pulse','calendar','food','cup'],true)) throw new DomainException('เลือกภาพประกอบ');
        if ($enabled) { $active++; $max+=max($sum,$single); }
        $questions[]=$seen[$id]=['id'=>$id,'topic'=>$text($q['topic'],100),'prompt'=>$text($q['prompt']),'cue'=>$text($q['cue']??'',450,true),'symbol'=>$q['symbol'],'enabled'=>$enabled,'required'=>($q['required']??true)===true,'multi'=>$multi,'measurements'=>$id==='q1','options'=>$options,'points'=>array_values($points),'exclusive'=>$exclusive,'when'=>$when===null?null:['id'=>$when['id'],'answer'=>$when['answer']]];
    }
    if ($active<4||$max>255||$high>$max) throw new DomainException('ต้องเปิดอย่างน้อย 4 ข้อ และคะแนนเต็มต้องถึงเกณฑ์สูงโดยไม่เกิน 255');
    $messages=[];
    foreach (['low','medium','high','unknown'] as $band) $messages[$band]=$text($input['messages'][$band]??'',700,true);
    return compact('questions','medium','high','max','messages');
}

function screeningManage(PDO $db,string $staff,array $input): void
{
    $db->beginTransaction();
    try {
        $db->query("SELECT version_key FROM anemia_form_version WHERE version_key='draft-10q-v1' FOR UPDATE")->fetchColumn();
        $versions=screeningVersions($db,true);
        $id=(int)($input['version']??0);
        $current=$versions[$id]??null;
        $action=$input['operation']??'';
        if (!$current||!hash_equals(hash('sha256',json_encode($current)),(string)($input['revision']??''))) throw new DomainException('ข้อมูลเปลี่ยนแล้ว กรุณาเปิดหน้าจัดการใหม่');
        if ($action==='copy') {
            $id=max(array_keys($versions))+1;
            if ($id>255) throw new DomainException('จำนวนรุ่นถึงขีดจำกัดแล้ว');
            $def=$current['definition'];
            $db->prepare("INSERT INTO anemia_form_version(version_key,state,definition) VALUES (?,'draft','{}')")->execute(["screening-$id"]);
        } else {
            if ($current['state']!=='draft') throw new DomainException('กรุณาคัดลอกเป็นฉบับร่างก่อนแก้ไข');
            if ($action==='publish'&&$staff==='admin'&&($input['approved']??null)==='on') {
                $def=screeningDefinition($current['definition']);
                $db->exec("UPDATE anemia_form_version SET state='archived' WHERE version_key LIKE 'screening-%' AND state='live'");
            } elseif ($action==='save') {
                $data=json_decode((string)($input['definition']??''),true,32);
                if (!is_array($data)) throw new DomainException('อ่านฉบับร่างไม่ได้');
                $def=screeningDefinition($data);
            } else throw new DomainException('ผู้ดูแลหลักต้องยืนยันการอนุมัติก่อนเผยแพร่');
        }
        $def['updatedBy']=$staff; $def['updatedAt']=date('c');
        $db->prepare("UPDATE anemia_form_version SET state=?,definition=? WHERE version_key=?")->execute([$action==='publish'?'live':'draft',json_encode($def,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),"screening-$id"]);
        $db->commit();
        $_SESSION['screening_notice']=$action==='publish'?"เผยแพร่ V$id แล้ว":"บันทึกฉบับร่าง V$id แล้ว";
        header("Location: dashboard.php?view=assessment&edition=$id",true,303);exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
