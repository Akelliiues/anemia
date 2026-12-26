<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
[$scope,$params]=anemiaManageNetworkScope($isAdmin,$lineGrant??$grant);
$provinces=require __DIR__.'/provinces.php';
$provinceNames=array_column($provinces,1,0);
$provinceRegions=array_column($provinces,2,0);
$districtNames=anemiaNetworkDistrictNames();
$filter=static fn(string $key): string=>is_string($_GET[$key]??null)?$_GET[$key]:'';
$conditions="f.kind='hospital' AND f.code REGEXP '^[0-9]{5}$' AND ($scope)";
$areas=$db->prepare("SELECT DISTINCT f.district FROM anemia_network_facility f WHERE $conditions");
$areas->execute($params);
$districts=$areas->fetchAll(PDO::FETCH_COLUMN);
$areas->closeCursor();
$allowedProvinces=array_intersect_key($provinceRegions,array_fill_keys(array_map(static fn($d)=>substr($d,0,2),$districts),true));
$regions=array_values(array_unique($allowedProvinces));
sort($regions,SORT_NUMERIC);
$region=(int)$filter('line_region');
if (!in_array($region,$regions,true)) $region=count($regions)===1?$regions[0]:0;
$byRegion=array_filter($allowedProvinces,static fn($value)=>$region===0||$value===$region);
$province=$filter('line_province');
if (!isset($byRegion[$province])) $province=count($byRegion)===1?(string)array_key_first($byRegion):'';
$districts=array_values(array_filter($districts,static fn($d)=>$province!==''&&str_starts_with($d,$province)));
$district=$filter('line_district');
if (!in_array($district,$districts,true)) $district='';
$search=substr(trim($filter('line_search')),0,120);
if ($district!=='') {
    $conditions.=' AND f.district=?';
    $params[]=$district;
} elseif ($province!=='') {
    $conditions.=' AND f.district LIKE ?';
    $params[]=$province.'%';
} elseif ($region!==0 && $byRegion) {
    $conditions.=' AND LEFT(f.district,2) IN ('.implode(',',array_fill(0,count($byRegion),'?')).')';
    array_push($params,...array_keys($byRegion));
}
if ($search!=='') {
    $conditions.=" AND (f.code LIKE ? ESCAPE '!' OR f.name LIKE ? ESCAPE '!')";
    $term='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    array_push($params,$term,$term);
}
$configured=isset($settings['updated_at']) && empty($settings['locked']);
$canTestGroup=$configured && in_array($settings['mode']??'off',['test','live'],true) && anemiaServiceReady('line-messaging',$settings);
$join=$configured?'LEFT JOIN anemia_line_route r ON r.hcode=f.code LEFT JOIN anemia_line_pause lp ON lp.hcode=r.hcode':'';
$paused=$configured?'lp.hcode IS NOT NULL':'0';
$linked=$configured?'r.hcode IS NOT NULL':'0';
$status=$filter('line_status');
if ($status==='linked') $conditions.=" AND ($linked)";
if ($status==='unlinked') $conditions.=" AND NOT ($linked)";
$page=max(1,min(1000,(int)$filter('line_page')));
$offset=($page-1)*20;
$showHospitals=$filter('line_show')==='1';
$rows=[];
$hasNext=false;
if ($showHospitals) {
    $query=$db->prepare("SELECT f.code,f.name,f.district,$linked AS linked,$paused AS paused FROM anemia_network_facility f $join WHERE $conditions
        ORDER BY f.district,f.name,f.code LIMIT 21 OFFSET $offset");
    $query->execute($params);
    $rows=$query->fetchAll(PDO::FETCH_ASSOC);
    $hasNext=count($rows)>20;
    if ($hasNext) array_pop($rows);
}
$context=$view==='services'?['view'=>'services','service'=>'line-messaging']:['view'=>'network','network_tab'=>'line'];
$filters=$context+['line_show'=>'1','line_region'=>$region?:'','line_province'=>$province,'line_district'=>$district,'line_search'=>$search,'line_status'=>$status];
$url=static fn(array $extra=[]): string=>'dashboard.php?'.http_build_query($filters+$extra);
$lineNotice=$_SESSION['line_notice']??'';
unset($_SESSION['line_notice']);
?>
<section class="card" id="line-hospitals">
 <h3><?= workspaceIcon('hospital') ?> กลุ่ม LINE ของโรงพยาบาล</h3>
 <?php if (!$canTestGroup): ?><p class="notice">เปิด LINE แจ้งเตือนในโหมดทดสอบหรือเปิดใช้จริงที่เมนูการเชื่อมต่อบริการก่อนผูกกลุ่ม</p><?php endif; ?>
 <p>รพ.สต. ใช้กลุ่มของโรงพยาบาลแม่ข่ายตามทะเบียนโดยอัตโนมัติ</p>
 <form class="network-form line-hospital-filters" method="get">
  <?php foreach ($context as $key=>$value): ?><input type="hidden" name="<?= esc($key) ?>" value="<?= esc($value) ?>"><?php endforeach; ?>
  <label>เขตสุขภาพ<select name="line_region" onchange="this.form.elements.line_province.value='';this.form.elements.line_district.value='';this.form.requestSubmit()">
   <?php if (count($regions)!==1): ?><option value="">ทุกเขตในสิทธิ์</option><?php endif; ?>
   <?php foreach ($regions as $id): ?><option value="<?= $id ?>" <?= $id===$region?'selected':'' ?>>เขตสุขภาพที่ <?= $id ?></option><?php endforeach; ?>
  </select></label>
  <label>จังหวัด<select name="line_province" onchange="this.form.elements.line_district.value='';this.form.requestSubmit()">
   <option value="">ทุกจังหวัดในพื้นที่</option>
   <?php foreach ($byRegion as $code=>$_): ?><option value="<?= esc((string)$code) ?>" <?= (string)$code===$province?'selected':'' ?>><?= esc($provinceNames[$code]) ?></option><?php endforeach; ?>
  </select></label>
  <label>อำเภอ / เขต<select name="line_district">
   <option value="">ทุกอำเภอ / เขต</option>
   <?php foreach ($districts as $code): ?><option value="<?= esc($code) ?>" <?= $code===$district?'selected':'' ?>><?= esc($districtNames[$code]??$code) ?></option><?php endforeach; ?>
  </select></label>
  <label>ชื่อโรงพยาบาลหรือ HCODE <input type="search" name="line_search" maxlength="120" value="<?= esc($search) ?>"></label>
  <label>สถานะกลุ่ม LINE<select name="line_status">
   <option value="">ทั้งหมด</option><option value="linked" <?= $status==='linked'?'selected':'' ?>>ผูกกลุ่มแล้ว</option><option value="unlinked" <?= $status==='unlinked'?'selected':'' ?>>ยังไม่ผูกกลุ่ม</option>
  </select></label>
  <div class="network-actions"><button class="action primary" type="submit" name="line_show" value="1"><?= workspaceIcon('filter') ?> แสดงโรงพยาบาล</button></div>
 </form>
 <?php if ($lineNotice!==''): ?><p class="notice" role="status"><?= esc($lineNotice) ?></p><?php endif; ?>
 <?php if ($showHospitals && !$rows): ?><p>ไม่พบโรงพยาบาลตามตัวกรองนี้</p><?php elseif ($rows): ?>
 <div class="tablewrap"><table class="admin-table">
  <thead><tr><th>โรงพยาบาล / HCODE</th><th>จังหวัด / อำเภอ</th><th>กลุ่ม LINE</th><th>จัดการ</th></tr></thead>
  <tbody><?php foreach ($rows as $row): $code=$row['code']; ?>
   <tr>
    <th scope="row"><?= esc($row['name']) ?><br><small><?= esc($code) ?></small></th>
    <td><?= esc($provinceNames[substr($row['district'],0,2)]??'—') ?><br><small><?= esc($districtNames[$row['district']]??$row['district']) ?></small></td>
    <td><?= $row['linked']?($row['paused']?'พักแจ้งเตือน':'ผูกกลุ่มแล้ว'):'ยังไม่ผูกกลุ่ม' ?></td>
    <td><button type="button" class="action" aria-haspopup="dialog" data-line-settings
      data-code="<?= esc($code) ?>" data-name="<?= esc($row['name']) ?>" data-linked="<?= $row['linked']?'1':'0' ?>" data-paused="<?= $row['paused']?'1':'0' ?>">ตั้งค่า LINE</button></td>
   </tr>
  <?php endforeach; ?></tbody>
 </table></div>
 <dialog id="line-group-dialog" class="booking-settings-dialog" aria-labelledby="line-group-title" closedby="any">
  <div class="booking-settings-heading">
   <h3 id="line-group-title"><?= workspaceIcon('message') ?> ตั้งค่ากลุ่ม LINE</h3>
   <form method="dialog"><button class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
  </div>
  <form id="line-group-form" class="network-form service-form booking-settings-form" method="post" action="<?= esc($url(['line_page'=>$page])) ?>#line-hospitals">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <input type="hidden" name="line_hcode">
   <p><strong data-line-hospital></strong><br><small data-line-group-status></small></p>
   <label>Group ID ของ LINE <input name="line_group" maxlength="33" pattern="[Cc][0-9A-Fa-f]{32}" autocomplete="off" required></label>
   <p class="notice">ระบบส่งข้อความทดสอบเข้ากลุ่มก่อนบันทึก HCODE มาจากทะเบียนโรงพยาบาลที่เลือก</p>
   <div class="network-actions">
    <button class="action primary" name="line_action" value="line-link" <?= !$canTestGroup?'disabled':'' ?>>ทดสอบและบันทึกกลุ่ม</button>
    <button class="action" name="line_action" value="line-pause" formnovalidate hidden disabled>พักแจ้งเตือน</button>
    <button class="action" name="line_action" value="line-resume" formnovalidate hidden disabled>เปิดแจ้งเตือน</button>
    <button class="action" name="line_action" value="line-unlink" formnovalidate hidden disabled>ยกเลิกการผูกกลุ่ม</button>
   </div>
  </form>
 </dialog>
 <script>
 (() => {
  const section=document.getElementById('line-hospitals');
  const dialog=section.querySelector('#line-group-dialog');
  const form=section.querySelector('#line-group-form');
  const unlink=form.querySelector('[value="line-unlink"]');
  const pause=form.querySelector('[value="line-pause"]');
  const resume=form.querySelector('[value="line-resume"]');
  section.addEventListener('click',event=>{
   const button=event.target.closest('[data-line-settings]');
   if(!button)return;
   const {code,name,linked,paused}=button.dataset;
   form.reset();
   form.elements.line_hcode.value=code;
   dialog.querySelector('[data-line-hospital]').textContent=name+' · HCODE '+code;
   dialog.querySelector('[data-line-group-status]').textContent=linked==='1'?(paused==='1'?'พักแจ้งเตือน':'ผูกกลุ่มแล้ว'):'ยังไม่ผูกกลุ่ม';
   unlink.hidden=unlink.disabled=linked!=='1';
   pause.hidden=pause.disabled=linked!=='1'||paused==='1';
   resume.hidden=resume.disabled=linked!=='1'||paused!=='1';
   dialog.showModal();
  });
 })();
 </script>
 <?php if ($page>1 || $hasNext): ?><nav class="actions" aria-label="หน้าโรงพยาบาล">
  <?php if ($page>1): ?><a class="action" href="<?= esc($url(['line_page'=>$page-1])) ?>#line-hospitals">ก่อนหน้า</a><?php endif; ?>
  <span>หน้า <?= $page ?></span>
  <?php if ($hasNext): ?><a class="action" href="<?= esc($url(['line_page'=>$page+1])) ?>#line-hospitals">ถัดไป</a><?php endif; ?>
 </nav><?php endif; ?>
 <?php endif; ?>
</section>
