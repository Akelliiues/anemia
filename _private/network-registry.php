<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaRegistryPlan(PDO $db,string $csv,bool $lock=false): array
{
    if ($csv==='' || strlen($csv)>3*1024*1024 || !preg_match('//u',$csv)) {
        throw new DomainException('กรุณาเลือกไฟล์ CSV แบบ UTF-8 ขนาดไม่เกิน 3 MB');
    }
    $provinces=$db->query('SELECT code,name FROM anemia_province')->fetchAll(PDO::FETCH_KEY_PAIR);
    $old=array_column($db->query('SELECT code,facility_key,name,district,kind FROM anemia_network_facility'.($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_ASSOC),null,'code');
    $keys=array_column($old,'code','facility_key');
    $directory=anemiaFacilityDirectory();
    $index=[];
    foreach ($directory as $number=>$unit) {
        $kind=(int)$unit[4]===1?'primary':'hospital';
        $nameKey=anemiaDirectoryMatchName($unit[0],$kind);
        if ($nameKey!=='') $index[$kind][$nameKey][]=$number;
    }
    $lines=preg_split('/\R/u',trim(preg_replace('/^\xEF\xBB\xBF/','',$csv)));
    if (count($lines)>20001) throw new DomainException('กรุณาแบ่งไฟล์ให้มีไม่เกิน 20,000 รายการ');
    $header=str_getcsv(array_shift($lines),',','"','');
    $columns=['code','district','kind','name','directory_index'];
    if ($header!==$columns && $header!==[...$columns,'จังหวัด','อำเภอ / เขต']) {
        throw new DomainException('หัวตารางไม่ตรงกับไฟล์ตัวอย่าง');
    }
    $rows=[];
    $counts=['new'=>0,'changed'=>0,'unchanged'=>0,'unmatched'=>0];
    $samples=[];
    $automatic=[];
    $claims=[];
    foreach ($lines as $line=>$record) {
        if (trim($record)==='') continue;
        $fields=str_getcsv($record,',','"','');
        [$code,$district,$kind,$name,$directoryIndex]=array_pad(array_map('trim',$fields),5,'');
        $province=$provinces[substr($district,0,2)]??null;
        if (count($fields)!==count($header) || !preg_match('/^[0-9]{5,12}$/D',$code) || isset($rows[$code]) ||
            !preg_match('/^[0-9]{4}$/D',$district) || !$province || !in_array($kind,['hospital','primary'],true) ||
            !preg_match('/^.{1,255}$/usD',$name)) {
            throw new DomainException('ข้อมูลไม่ถูกต้องหรือรหัสซ้ำที่บรรทัด '.($line+2));
        }
        if (count($header)===7 && (trim($fields[5])!==$province || trim($fields[6])!==(anemiaNetworkDistrictNames()[$district]??null))) {
            throw new DomainException('ชื่อจังหวัดหรืออำเภอไม่ตรงกับรหัสที่บรรทัด '.($line+2));
        }
        $previous=$old[$code]??null;
        $pending=anemiaUnmatchedFacilityKey($code);
        $key=$previous['facility_key']??$pending;
        $matches=$index[$kind][anemiaDirectoryMatchName($name,$kind)]??[];
        if ($directoryIndex!=='') {
            if (!ctype_digit($directoryIndex) || !isset($directory[(int)$directoryIndex])) throw new DomainException('ลำดับสารบบไม่ถูกต้องที่บรรทัด '.($line+2));
            $matches=[(int)$directoryIndex];
        }
        $candidates=[];
        foreach ($matches as $number) {
            $item=$directory[$number];
            if (anemiaDirectoryAreaMatch($item,$province,$district,$kind)) {
                $candidates[]=anemiaFacilityKey($item);
            }
        }
        if ($directoryIndex!=='' && count($candidates)!==1) throw new DomainException('จังหวัดหรือประเภทในสารบบไม่ตรงที่บรรทัด '.($line+2));
        if ($directoryIndex==='' && count($candidates)===1 && $key===$pending) {
            $automatic[$code]=$candidates[0];
            $claims[$candidates[0]]=($claims[$candidates[0]]??0)+1;
        }
        if ($directoryIndex!=='' && count($candidates)===1) {
            if ($directoryIndex!=='' && $key!==$pending && $key!==$candidates[0]) throw new DomainException('รายการนี้เชื่อมกับหน่วยบริการเดิมแล้วที่บรรทัด '.($line+2));
            if ($key===$pending && (!isset($keys[$candidates[0]]) || (string)$keys[$candidates[0]]===$code)) $key=$candidates[0];
            elseif ($key===$pending && $directoryIndex!=='') throw new DomainException('ลำดับสารบบนี้ใช้กับรหัสอื่นแล้วที่บรรทัด '.($line+2));
        }
        $keys[$key]=$code;
        if ($previous && ($previous['district']!==$district || $previous['kind']!==$kind)) {
            throw new DomainException('พื้นที่หรือประเภทของรหัส '.$code.' ต่างจากทะเบียนเดิม กรุณาตรวจรายการนี้ก่อนนำเข้าซ้ำ');
        }
        $rows[$code]=[$code,$key,$name,$district,$kind];
    }
    foreach ($rows as $code=>&$row) {
        [$displayCode,$key,$name,$district]=$row;
        $pending=anemiaUnmatchedFacilityKey($displayCode);
        $candidate=$automatic[$code]??null;
        if ($candidate!==null && $claims[$candidate]===1 && !isset($keys[$candidate])) {
            $key=$row[1]=$candidate;
        }
        $previous=$old[$code]??null;
        $status=$previous===null?'new':($previous['name']!==$name || $previous['facility_key']!==$key?'changed':'unchanged');
        $counts[$status]++;
        if ($key===$pending) $counts['unmatched']++;
        if (($status!=='unchanged' || $key===$pending) && count($samples)<20) $samples[]=[$displayCode,$name,$district,$status,$key===$pending];
        $row[]=$status;
    }
    unset($row);
    if (!$rows) throw new DomainException('ไฟล์ไม่มีรายการหน่วยบริการ');
    return ['rows'=>$rows,'counts'=>$counts,'samples'=>$samples];
}

function anemiaRegistryApply(PDO $db,array $plan): void
{
    $insert=$db->prepare('INSERT INTO anemia_network_facility(code,facility_key,name,district,kind) VALUES (?,?,?,?,?)');
    $update=$db->prepare('UPDATE anemia_network_facility SET facility_key=?,name=? WHERE code=?');
    foreach ($plan['rows'] as [$code,$key,$name,$district,$kind,$status]) {
        if ($status==='new') $insert->execute([$code,$key,$name,$district,$kind]);
        if ($status==='changed') $update->execute([$key,$name,$code]);
    }
}
