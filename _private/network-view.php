<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
$canManageLine=$isAdmin || in_array($grant['scope_kind']??'',['region','province','district'],true);
if (($_GET['network_tab']??'')==='line' && $canManageLine) {
    require_once __DIR__.'/service-settings.php';
    $settings=anemiaServiceSettings('line-messaging',$db);
    ?>
    <div class="actions"><a class="action" href="dashboard.php?view=network&amp;network_tab=booking"><?= workspaceIcon('calendar') ?> การรับจองออนไลน์</a></div>
    <?php
    require __DIR__.'/line-hospitals-view.php';
    return;
}
[$networkScope,$networkParams]=anemiaManageNetworkScope($isAdmin,$grant);
$ownFacility=!$isAdmin && ($grant['scope_kind']??'')==='facility';
$bookingTab=$ownFacility || ($_GET['network_tab']??'')==='booking';
if ($ownFacility) {
    $networkScope="(f.code=? OR (f.kind='primary' AND ".anemiaEffectiveHub('f')."=?))";
    $networkParams=[$grant['scope_code'],$grant['scope_code']];
}
if ($bookingTab) { anemiaEnsureBooking($db); anemiaEnsureBookingVisibility($db); }
$districtFilter=filter_input(INPUT_GET,'district',FILTER_UNSAFE_RAW)??'';
if (!preg_match('/^\d{4}$/D',$districtFilter)) $districtFilter='';
$query=$db->prepare("SELECT DISTINCT district FROM anemia_network_facility f WHERE $networkScope ORDER BY district");
$query->execute($networkParams);
$districts=$query->fetchAll(PDO::FETCH_COLUMN);
$hasFacilities=(bool)$districts;
$provinceRows=require __DIR__.'/provinces.php';
$provinceNames=array_column($provinceRows,1,0);
$provinceRegions=array_column($provinceRows,2,0);
$districtNames=anemiaNetworkDistrictNames();
$facilityDisplayName=static fn(array $facility): string=>$facility['kind']==='primary'
    ?preg_replace('/^โรงพยาบาลส่งเสริมสุขภาพตำบล\s*/u','รพ.สต. ',$facility['name'])
    :$facility['name'];
$districtLabel=static fn(string $code): string=>$districtNames[$code]??('ไม่พบชื่ออำเภอหรือเขต ('.$code.')');
$provinceCodes=array_unique(array_map(static fn(string $district): string=>substr($district,0,2),$districts));
$areaProvinces=array_intersect_key($provinceNames,array_fill_keys($provinceCodes,true));
$areaRegions=array_values(array_unique(array_intersect_key($provinceRegions,$areaProvinces)));
sort($areaRegions,SORT_NUMERIC);
$requestedProvince=$_GET['booking_province']??substr($districtFilter,0,2);
$inferredRegion=is_string($requestedProvince) && isset($areaProvinces[$requestedProvince])?$provinceRegions[$requestedProvince]:0;
$requestedRegion=$_GET['network_region']??(string)$inferredRegion;
$regionFilter=is_string($requestedRegion) && preg_match('/^(?:[1-9]|1[0-3])$/D',$requestedRegion) && in_array((int)$requestedRegion,$areaRegions,true)
    ?(int)$requestedRegion:(count($areaRegions)===1?$areaRegions[0]:0);
$bookingProvinces=array_filter($areaProvinces,static fn($name,$code): bool=>$provinceRegions[$code]===$regionFilter,ARRAY_FILTER_USE_BOTH);
asort($bookingProvinces,SORT_STRING);
$provinceFilter=is_string($requestedProvince) && isset($bookingProvinces[$requestedProvince])?$requestedProvince
    :(count($bookingProvinces)===1?(string)array_key_first($bookingProvinces):'');
$districts=array_values(array_filter($districts,static fn(string $district): bool=>$ownFacility || ($provinceFilter!=='' && str_starts_with($district,$provinceFilter))));
usort($districts,static fn(string $a,string $b): int=>strcmp($districtLabel($a),$districtLabel($b)));
if (!in_array($districtFilter,$districts,true)) $districtFilter=count($districts)===1?$districts[0]:'';
$bookingSearch=is_string($_GET['booking_search']??null)?trim($_GET['booking_search']):'';
if (strlen($bookingSearch)>240) $bookingSearch='';
$bookingType=in_array($_GET['booking_type']??null,['hospital','primary'],true)?$_GET['booking_type']:'';
$bookingStatus=in_array($_GET['booking_status']??null,['on','off'],true)?$_GET['booking_status']:'';
$bookingPage=filter_input(INPUT_GET,'booking_page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$bookingHasNext=false;
$bookingMatchState=($_GET['booking_match_state']??'')==='pending'?'pending':'';
$bookingMatchCode=$_GET['booking_match']??'';
$bookingMatch=$bookingTab && is_string($bookingMatchCode) && preg_match('/^\d{5,12}$/D',$bookingMatchCode)
    ?anemiaNetworkMatchFacility($db,$isAdmin,$grant,$bookingMatchCode):null;
if ($bookingMatch && $bookingMatch['facility_key']!==anemiaUnmatchedFacilityKey($bookingMatch['code'])) $bookingMatch=null;
$bookingFilters=['view'=>'network','network_tab'=>'booking','network_region'=>$regionFilter?:'','booking_province'=>$provinceFilter,'district'=>$districtFilter,
    'booking_search'=>$bookingSearch,'booking_type'=>$bookingType,'booking_status'=>$bookingStatus,'booking_match_state'=>$bookingMatchState];
$facilities=[];
$networkListUnavailable=false;
if ($bookingTab?($ownFacility || $provinceFilter!==''):$districtFilter!=='') {
    $where=$networkScope;
    $params=$networkParams;
    if (!$bookingTab || $districtFilter!=='') {
        $where.=' AND f.district=?';
        $params[]=$districtFilter;
    }
    if ($bookingTab) {
        if ($provinceFilter!=='') {
            $where.=' AND f.district LIKE ?';
            $params[]=$provinceFilter.'%';
        }
        if ($bookingSearch!=='') {
            $where.=" AND (f.name LIKE ? ESCAPE '!' OR f.code LIKE ? ESCAPE '!')";
            $term='%'.strtr($bookingSearch,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            array_push($params,$term,$term);
        }
        if ($bookingType!=='') {
            $where.=' AND f.kind=?';
            $params[]=$bookingType;
        }
        if ($bookingMatchState==='pending') $where.=" AND CAST(f.facility_key AS BINARY)=CAST(SHA2(CONCAT('hcode-unmatched:',f.code),256) AS BINARY)";
        if ($bookingStatus!=='') {
            $online="(v.facility_code IS NULL AND (f.kind='hospital' OR ".anemiaEffectiveHub('f')." IS NOT NULL)
                AND (COALESCE(b.appointment,0)=1 OR COALESCE(b.callback,0)=1)
                AND (b.paused_until IS NULL OR b.paused_until<=?))";
            $where.=' AND '.($bookingStatus==='off'?'NOT ':'').$online;
            $params[]=date('Y-m-d');
        }
    }
    $bookingFields=$bookingTab?',b.appointment,b.callback,b.paused_until,b.updated_at,(v.facility_code IS NOT NULL) AS hidden':'';
    $bookingJoin=$bookingTab?' LEFT JOIN anemia_network_booking b ON b.facility_code=f.code LEFT JOIN anemia_network_hidden_facility v ON v.facility_code=f.code':'';
    $limit=$bookingTab?' LIMIT 51 OFFSET '.(($bookingPage-1)*50):'';
    try {
        $query=$db->prepare("SELECT f.code,f.facility_key,f.name,f.kind,f.district,f.hub,f.main_hospital,h.name AS hub_name,".anemiaEffectiveHub('f')." AS effective_hub$bookingFields,
          (SELECT COUNT(*) FROM anemia_contact_queue q WHERE q.facility_key=f.facility_key AND q.state<>'closed') AS open_requests
          FROM anemia_network_facility f LEFT JOIN anemia_network_facility h ON h.code=".anemiaEffectiveHub('f')."
          $bookingJoin WHERE $where ORDER BY f.name,f.code$limit");
        $query->execute($params);
        $facilities=$query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $error) {
        error_log('Anemia network list query failed (SQLSTATE '.$error->getCode().')');
        $networkListUnavailable=true;
    }
    $bookingHasNext=$bookingTab && count($facilities)>50;
    if ($bookingHasNext) array_pop($facilities);
}
$hospitals=array_column(array_filter($facilities,static fn($facility)=>$facility['kind']==='hospital'),'name','code');
?>
<section class="card admin-report stack network-panel">
 <h2><?= workspaceIcon('hospital') ?> เครือข่ายโรงพยาบาลและ รพ.สต.</h2>
 <div class="network-booking-toolbar">
 <?php if (!$ownFacility): ?><nav class="actions" aria-label="จัดการเครือข่าย">
  <a class="action<?= !$bookingTab?' primary':'' ?>" href="dashboard.php?<?= esc(http_build_query(array_diff_key($bookingFilters,['network_tab'=>true]))) ?>" <?= !$bookingTab?'aria-current="page"':'' ?>><?= workspaceIcon('map') ?> แม่ข่าย</a>
  <a class="action<?= $bookingTab?' primary':'' ?>" href="dashboard.php?<?= esc(http_build_query($bookingFilters)) ?>" <?= $bookingTab?'aria-current="page"':'' ?>><?= workspaceIcon('calendar') ?> การรับจองออนไลน์</a>
  <?php if ($canManageLine): ?>
   <a class="action" href="<?= esc('dashboard.php?'.http_build_query(['view'=>'network','network_tab'=>'line','line_region'=>$regionFilter?:'','line_province'=>$provinceFilter,'line_district'=>$districtFilter])) ?>"><?= workspaceIcon('message') ?> LINE แจ้งเตือน</a>
  <?php endif; ?>
 </nav><?php endif; ?>
 <?php if ($isAdmin && $bookingTab): $trialEnabled=anemiaBookingTrialEnabled($db); ?>
  <form method="post" class="actions network-trial-actions">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="network_action" value="booking-trial">
   <button class="action" name="trial_enabled" value="<?= $trialEnabled?'0':'1' ?>"><?= workspaceIcon('power') ?> <?= $trialEnabled?'ปิดทดลองจอง':'เปิดทดลองจอง' ?></button>
   <a class="action" href="dashboard.php?view=contact-queue&amp;demo=1"><?= workspaceIcon('history') ?> เปิดคิวทดสอบ</a>
  </form>
 <?php endif; ?>
 </div>
 <?php if ($networkNotice!==''): ?><p role="status" class="status"><?= esc($networkNotice) ?></p><?php endif; ?>
 <?php if ($isAdmin && !$bookingTab): ?>
 <div class="network-tools">
 <details class="network-tool" id="network-registry" <?= isset($_SESSION['network_registry'])?'open':'' ?>>
  <summary><?= workspaceIcon('upload') ?> <span>นำเข้าทะเบียนหน่วยบริการ</span></summary>
  <div class="network-tool-body">
   <p>ใช้ไฟล์ CSV แบบ UTF-8 ตามหัวตารางตัวอย่าง รหัสหน่วยบริการและรหัสอำเภอให้คงเลขศูนย์นำหน้า ประเภทใช้ hospital หรือ primary ช่องลำดับสารบบเว้นว่างได้</p>
   <p><a href="https://hcode.moph.go.th/" target="_blank" rel="noopener noreferrer">ทะเบียน HCODE กระทรวงสาธารณสุข</a></p>
   <form method="post" enctype="multipart/form-data" class="network-form">
    <input type="hidden" name="csrf" value="<?= esc($token) ?>">
    <label>ไฟล์ทะเบียน CSV<input type="file" name="registry_file" accept=".csv,text/csv" required></label>
    <div class="network-actions">
     <a class="action" href="dashboard.php?view=network&amp;registry_template=1"><?= workspaceIcon('download') ?> ดาวน์โหลดหัวตาราง CSV</a>
     <button type="submit" class="action" name="network_action" value="registry-preview"><?= workspaceIcon('eye') ?> ตรวจตัวอย่าง</button>
    </div>
   </form>
   <?php if ($pendingRegistry=$_SESSION['network_registry']??null): ?>
    <?php $counts=$pendingRegistry['counts']; ?>
    <p role="status">เพิ่ม <?= number_format($counts['new']) ?> · ปรับปรุง <?= number_format($counts['changed']) ?> · ตรงกับทะเบียน <?= number_format($counts['unchanged']) ?> · รอจับคู่หน้าบ้าน <?= number_format($counts['unmatched']) ?></p>
    <?php if ($pendingRegistry['samples']): ?>
     <p class="notice">แสดงตัวอย่างสูงสุด 20 รายการ รายการเดิมที่ไม่มีในไฟล์จะยังอยู่ในทะเบียน</p>
     <div class="tablewrap"><table class="admin-table">
      <thead><tr><th>รหัส</th><th>หน่วยบริการ</th><th>จังหวัด</th><th>อำเภอ / เขต</th><th>ผลตรวจ</th></tr></thead>
      <tbody><?php foreach ($pendingRegistry['samples'] as [$code,$name,$district,$status,$unmatched]): ?>
       <tr><td><?= esc($code) ?></td><td><?= esc($name) ?></td><td><?= esc($provinceNames[substr($district,0,2)]??'ไม่พบจังหวัด') ?></td><td><?= esc($districtLabel($district)) ?></td><td><?= ['new'=>'เพิ่ม','changed'=>'ปรับปรุง','unchanged'=>'ตรงกับทะเบียน'][$status] ?><?= $unmatched?' · รอจับคู่':'' ?></td></tr>
      <?php endforeach; ?></tbody>
     </table></div>
    <?php endif; ?>
    <form method="post" class="actions">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <input type="hidden" name="registry_digest" value="<?= esc($pendingRegistry['digest']) ?>">
     <button type="submit" class="action primary" name="network_action" value="registry-apply"><?= workspaceIcon('save') ?> ยืนยันนำเข้า</button>
    </form>
   <?php endif; ?>
  </div>
 </details>
 <details class="network-tool">
  <summary><?= workspaceIcon('hospital') ?> <span>เพิ่มหน่วยบริการ</span></summary>
  <div class="network-tool-body">
  <p>ใส่หนึ่งรายการต่อบรรทัด เรียงรหัสหน่วยบริการ รหัสอำเภอ ลำดับจากไฟล์อ้างอิง และค่าโรงพยาบาลประจำอำเภอ (1 หรือ 0)</p>
  <form method="post" class="network-form">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="network_action" value="register">
   <label>รายการหน่วยบริการ<textarea name="registry" rows="4" required></textarea></label>
   <div class="network-actions">
  <a class="action" href="dashboard.php?view=network&amp;directory=1"><?= workspaceIcon('download') ?>ดาวน์โหลดลำดับหน่วยบริการ</a>
    <button class="action primary" type="submit"><?= workspaceIcon('save') ?>เพิ่มเข้าทะเบียน</button>
   </div>
  </form>
  </div>
 </details>
 <details class="network-tool">
  <summary><?= workspaceIcon('users') ?> <span>กำหนดสิทธิ์เจ้าหน้าที่</span></summary>
  <form method="post" class="network-form network-tool-body">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="network_action" value="grant">
   <label>ชื่อบัญชี<input name="username" maxlength="40" required></label>
   <label>ขอบเขต<select name="scope_kind"><option value="region">จัดการในเขตสุขภาพ</option><option value="province">จัดการในจังหวัด</option><option value="district">จัดการในอำเภอ</option><option value="facility">คิวนัดของหน่วยบริการ</option><option value="remove">ถอนสิทธิ์เครือข่าย</option></select></label>
   <label>หมายเลขเขตสุขภาพ หรือรหัสจังหวัด อำเภอ หน่วยบริการ<input name="scope_code" maxlength="12" inputmode="numeric"></label>
   <div class="network-actions"><button type="submit" class="action primary"><?= workspaceIcon('save') ?>บันทึกสิทธิ์</button></div>
  </form>
 </details>
 </div>
 <?php endif; ?>
 <?php if (!$hasFacilities): ?>
  <p class="network-empty"><?= workspaceIcon('map') ?> ยังไม่มีหน่วยบริการในขอบเขตที่รับผิดชอบ</p>
 <?php else: ?>
 <form method="get" class="network-area-filters">
  <input type="hidden" name="view" value="network">
  <?php if ($bookingTab): ?><input type="hidden" name="network_tab" value="booking"><?php endif; ?>
  <div class="network-area-fields">
   <?php if (!$ownFacility): ?>
   <label>เขตสุขภาพ<select name="network_region" onchange="this.form.elements.booking_province.value='';this.form.elements.district.value='';this.form.submit()">
    <option value="">เลือกเขตสุขภาพ</option>
    <?php foreach ($areaRegions as $networkRegion): ?>
     <option value="<?= $networkRegion ?>" <?= $networkRegion===$regionFilter?'selected':'' ?>>เขตสุขภาพที่ <?= $networkRegion ?><?= $networkRegion===13?' · กรุงเทพมหานคร':'' ?></option>
    <?php endforeach; ?>
   </select></label>
   <label>จังหวัด<select name="booking_province" <?= !$regionFilter?'disabled':'' ?> onchange="this.form.elements.district.value='';this.form.submit()">
    <option value=""><?= $regionFilter?'เลือกจังหวัด':'เลือกเขตสุขภาพก่อน' ?></option>
    <?php foreach ($bookingProvinces as $code=>$name): ?><option value="<?= esc((string)$code) ?>" <?= (string)$code===$provinceFilter?'selected':'' ?>><?= esc($name) ?></option><?php endforeach; ?>
   </select></label>
   <?php endif; ?>
   <label>อำเภอ / เขต<select name="district" <?= !$ownFacility && $provinceFilter===''?'disabled':'' ?> >
    <option value=""><?= !$ownFacility && $provinceFilter===''?'เลือกจังหวัดก่อน':($bookingTab?'ทุกอำเภอ / เขต':'เลือกอำเภอ / เขต') ?></option>
    <?php foreach ($districts as $district): ?><option value="<?= esc($district) ?>" <?= $district===$districtFilter?'selected':'' ?>><?= esc($districtLabel($district)) ?></option><?php endforeach; ?>
   </select></label>
   <button type="submit" class="action primary"><?= workspaceIcon('filter') ?> แสดงหน่วยบริการ</button>
  </div>
  <?php if ($bookingTab && ($provinceFilter!=='' || $ownFacility)): ?>
  <div class="network-area-fields network-area-refinements">
   <label>ค้นหาหน่วยบริการ<input type="search" name="booking_search" maxlength="80" value="<?= esc($bookingSearch) ?>" placeholder="ชื่อหรือรหัสหน่วยบริการ"></label>
   <label>ประเภท<select name="booking_type">
    <?php foreach ([''=>'ทุกประเภท','hospital'=>'โรงพยาบาล','primary'=>'รพ.สต.'] as $key=>$label): ?><option value="<?= esc($key) ?>" <?= $bookingType===$key?'selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
   </select></label>
   <label>การจับคู่<select name="booking_match_state"><option value="">ทั้งหมด</option><option value="pending" <?= $bookingMatchState==='pending'?'selected':'' ?>>รอจับคู่</option></select></label>
   <label>สถานะ<select name="booking_status">
    <?php foreach ([''=>'ทุกสถานะ','on'=>'รับจองออนไลน์ได้','off'=>'รับจองออนไลน์ไม่ได้'] as $key=>$label): ?><option value="<?= esc($key) ?>" <?= $bookingStatus===$key?'selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?>
   </select></label>
  </div>
  <?php endif; ?>
 </form>
 <?php if (!$ownFacility && !$regionFilter): ?><p class="notice">เลือกเขตสุขภาพเพื่อเริ่มค้นหาหน่วยบริการ</p>
 <?php elseif (!$ownFacility && $provinceFilter===''): ?><p class="notice">เลือกจังหวัดเพื่อดูหน่วยบริการ</p>
 <?php elseif (!$bookingTab && $districtFilter===''): ?><p class="notice">เลือกอำเภอหรือเขตเพื่อดูเครือข่ายแม่ข่าย</p>
 <?php elseif ($networkListUnavailable): ?>
  <p class="notice" role="alert">โหลดรายการหน่วยบริการไม่ได้ กรุณาลองกดแสดงหน่วยบริการอีกครั้ง</p>
 <?php elseif ($bookingTab): ?>
 <?php require __DIR__.'/network-booking-view.php'; ?>
 <?php else: ?>
 <?php $districtHospitals=array_filter($facilities,static fn(array $unit): bool=>$unit['kind']==='hospital' && !empty($unit['main_hospital'])); ?>
 <?php if (count($districtHospitals)===1): ?>
  <p class="notice"><?= workspaceIcon('hospital') ?> แม่ข่ายเริ่มต้น · <strong><?= esc(reset($districtHospitals)['name']) ?></strong></p>
 <?php endif; ?>
 <?php if ($hospitals && (count($hospitals)>1 || !$districtHospitals)): ?>
  <form method="post" class="network-form">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <input type="hidden" name="network_action" value="district-hub">
   <input type="hidden" name="hub_district" value="<?= esc($districtFilter) ?>">
   <label>โรงพยาบาลประจำอำเภอ<select name="district_hospital" required>
    <option value="">เลือกโรงพยาบาลแม่ข่ายเริ่มต้น</option>
    <?php foreach ($hospitals as $code=>$name): ?><option value="<?= esc((string)$code) ?>"><?= esc($name) ?></option><?php endforeach; ?>
   </select></label>
   <button class="action" type="submit"><?= workspaceIcon('save') ?> <?= $districtHospitals?'เปลี่ยนแม่ข่ายเริ่มต้น':'กำหนดแม่ข่ายเริ่มต้น' ?></button>
  </form>
 <?php endif; ?>
 <div class="tablewrap"><table class="admin-table network-hub-table">
  <thead><tr><th>รพ.สต.</th><th>แม่ข่ายปัจจุบัน</th><th>คำขอที่ยังเปิด</th><th>เปลี่ยนแม่ข่าย</th></tr></thead>
  <tbody>
  <?php foreach ($facilities as $facility): if ($facility['kind']!=='primary') continue; ?>
   <tr><th scope="row"><?= esc($facilityDisplayName($facility)) ?><br><small><?= esc($facility['code']) ?></small></th>
   <td><?= esc($hospitals[$facility['effective_hub']]??'รอตรวจสอบ') ?></td><td><?= (int)$facility['open_requests'] ?></td>
   <td><form method="post" class="contact-queue-state">
    <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="network_action" value="link"><input type="hidden" name="facility" value="<?= esc($facility['code']) ?>">
    <select name="hub" aria-label="แม่ข่ายของ <?= esc($facility['name']) ?>">
     <option value="">ใช้ค่าเริ่มต้นของอำเภอ</option>
     <?php foreach ($hospitals as $code=>$name): ?><option value="<?= esc((string)$code) ?>" <?= (string)$code===$facility['hub']?'selected':'' ?>><?= esc($name) ?></option><?php endforeach; ?>
    </select>
    <button class="action" type="submit"><?= workspaceIcon('save') ?>บันทึก</button>
   </form></td></tr>
  <?php endforeach; ?>
  </tbody>
 </table></div>
 <?php endif; ?>
 <?php endif; ?>
</section>
