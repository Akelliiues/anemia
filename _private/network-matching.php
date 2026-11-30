<?php
declare(strict_types=1);
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function anemiaNetworkDistrictNames(): array
{
    static $districts;
    return $districts??=json_decode(file_get_contents(__DIR__.'/network-districts.json'),true,512,JSON_THROW_ON_ERROR)['districts'];
}

function anemiaDirectoryMatchName(string $name,string $kind): string
{
    $name=preg_replace('/\s+(?:จ\.|จังหวัด|อ\.|อำเภอ|เขต|ต\.|ตำบล|แขวง)\s*\S.*$/u','',trim($name));
    $name=preg_replace('/[\s.]+/u','',str_replace('ํา','ำ',$name));
    if ($kind==='primary') $name=preg_replace('/^(?:โรงพยาบาลส่งเสริมสุขภาพตำบล|รพสต|สถานีอนามัย)/u','',$name);
    return $name;
}

function anemiaDirectoryAreaMatch(array $unit,string $province,string $district,string $kind): bool
{
    if (((int)$unit[4]===1?'primary':'hospital')!==$kind) return false;
    $address=preg_replace('/\s+/u',' ',trim($unit[1]));
    if ($province==='กรุงเทพมหานคร') {
        if (!preg_match('/(?:กรุงเทพมหานคร|กรุงเทพฯ|กทม\.?)(?=\s|$)/u',$address)) return false;
    } elseif (!preg_match('/(?:จังหวัด|จ\.)\s*'.preg_quote($province,'/').'(?=\s|$)/u',$address)) {
        return false;
    }
    $districtName=anemiaNetworkDistrictNames()[$district]??'';
    if ($districtName==='') return false;
    $districtName=preg_replace('/^เขต/u','',$districtName);
    return (bool)preg_match('/(?:^|\s)(?:อำเภอ|อ\.|เขต)\s*'.preg_quote($districtName,'/').'(?=\s|$)/u',$address);
}

function anemiaNetworkMatchFacility(PDO $db,bool $admin,?array $grant,string $code,bool $lock=false): ?array
{
    [$scope,$params]=!$admin && ($grant['scope_kind']??'')==='facility'
        ? ['f.code=?',[$grant['scope_code']]]:anemiaManageNetworkScope($admin,$grant);
    $query=$db->prepare("SELECT f.code,f.name,f.kind,f.district,f.facility_key,p.name AS province
        FROM anemia_network_facility f JOIN anemia_province p ON p.code=LEFT(f.district,2)
        WHERE f.code=? AND $scope".($lock?' FOR UPDATE':''));
    $query->execute([$code,...$params]);
    return $query->fetch(PDO::FETCH_ASSOC)?:null;
}

function anemiaSaveDirectoryMatch(PDO $db,bool $admin,?array $grant,string $staff,array $input): string
{
    $code=$input['facility']??null;
    $index=$input['directory_index']??null;
    if (!is_string($code) || !preg_match('/^\d{5,12}$/D',$code) || !is_string($index) || !ctype_digit($index)) {
        throw new DomainException('กรุณาเลือกหน่วยบริการจากสารบบหน้าค้นหา');
    }
    $facility=anemiaNetworkMatchFacility($db,$admin,$grant,$code,true);
    if (!$facility) throw new DomainException('ไม่มีสิทธิ์จับคู่หน่วยบริการนี้');
    if ($facility['facility_key']!==anemiaUnmatchedFacilityKey($code)) throw new DomainException('หน่วยบริการนี้จับคู่แล้ว');
    $unit=anemiaFacilityDirectory()[(int)$index]??null;
    if (!$unit || !anemiaDirectoryAreaMatch($unit,$facility['province'],$facility['district'],$facility['kind'])) {
        throw new DomainException('ประเภท จังหวัด หรืออำเภอของหน่วยบริการไม่ตรงกัน');
    }
    $key=anemiaFacilityKey($unit);
    $owner=$db->prepare('SELECT code FROM anemia_network_facility WHERE facility_key=?');
    $owner->execute([$key]);
    if ($owner->fetchColumn()!==false) throw new DomainException('รายการในหน้าค้นหานี้ผูกกับรหัสหน่วยบริการอื่นแล้ว');
    $db->prepare('UPDATE anemia_network_facility SET facility_key=? WHERE code=?')->execute([$key,$code]);
    $db->prepare("INSERT INTO anemia_network_audit(actor,action_name,target,old_value,new_value,changed_at) VALUES (?,'match',?,NULL,?,NOW())")
        ->execute([$staff,$code,(string)$index]);
    return 'จับคู่กับหน้าค้นหาแล้ว';
}
