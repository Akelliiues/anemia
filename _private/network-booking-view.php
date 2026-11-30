<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
<?php if ($bookingMatch): ?>
 <?php
  $linked=$db->query('SELECT facility_key,code FROM anemia_network_facility')->fetchAll(PDO::FETCH_KEY_PAIR);
  $available=[];
  $occupied=[];
  $normalized=anemiaDirectoryMatchName($bookingMatch['name'],$bookingMatch['kind']);
  foreach (anemiaFacilityDirectory() as $number=>$unit) {
      if (!anemiaDirectoryAreaMatch($unit,$bookingMatch['province'],$bookingMatch['district'],$bookingMatch['kind'])) continue;
      $owner=$linked[anemiaFacilityKey($unit)]??null;
      if ($owner!==null) {
          $occupied[]=[$unit,$owner];
      } else {
          $available[$number]=[$unit,anemiaDirectoryMatchName($unit[0],$bookingMatch['kind'])===$normalized];
      }
  }
  uasort($available,static fn(array $a,array $b): int=>($b[1]<=>$a[1]) ?: strcmp($a[0][0],$b[0][0]));
  $matchReturn='dashboard.php?'.http_build_query($bookingFilters+['booking_page'=>$bookingPage]);
 ?>
 <section class="card booking-match-panel" aria-labelledby="booking-match-heading">
  <div class="booking-match-heading">
   <h3 id="booking-match-heading"><?= workspaceIcon('link') ?> จับคู่หน่วยบริการ</h3>
   <a class="action" href="<?= esc($matchReturn) ?>"><?= workspaceIcon('back') ?> กลับรายการ</a>
  </div>
  <div class="booking-match-comparison">
   <section class="booking-match-reference" aria-label="ทะเบียน HCODE">
    <h4><?= workspaceIcon('map') ?> ทะเบียน HCODE</h4>
    <p><strong><?= esc($bookingMatch['name']) ?></strong></p>
    <dl>
     <dt>รหัสหน่วยบริการ</dt><dd><?= esc($bookingMatch['code']) ?></dd>
     <dt>จังหวัด</dt><dd><?= esc($bookingMatch['province']) ?></dd>
     <dt>อำเภอ / เขต</dt><dd><?= esc($districtLabel($bookingMatch['district'])) ?></dd>
     <dt>ประเภท</dt><dd><?= $bookingMatch['kind']==='primary'?'รพ.สต.':'โรงพยาบาล' ?></dd>
    </dl>
   </section>
   <section class="booking-match-candidates" aria-labelledby="booking-match-candidates">
    <h4 id="booking-match-candidates"><?= workspaceIcon('filter') ?> ตัวเลือกจากหน้าค้นหา</h4>
    <?php if ($available): ?>
     <p class="notice">ตรวจชื่อและที่อยู่ให้ตรงกับหน่วยบริการก่อนเลือก ระบบแสดงเฉพาะประเภทและพื้นที่เดียวกัน</p>
     <form method="post">
      <input type="hidden" name="csrf" value="<?= esc($token) ?>">
      <input type="hidden" name="network_action" value="directory-match">
      <input type="hidden" name="facility" value="<?= esc($bookingMatch['code']) ?>">
      <fieldset class="booking-match-options">
       <legend>เลือกรายการที่ตรงกัน (<?= number_format(count($available)) ?>)</legend>
       <?php foreach ($available as $number=>[$unit,$suggested]): ?>
        <label class="booking-match-option">
         <input type="radio" name="directory_index" value="<?= $number ?>" required>
         <span><strong><?= esc($unit[0]) ?></strong><?php if ($suggested): ?> <small class="booking-match-suggestion">ชื่อตรงกัน</small><?php endif; ?><span class="booking-match-address"><?= esc($unit[1]) ?></span></span>
        </label>
       <?php endforeach; ?>
      </fieldset>
      <div class="booking-match-actions">
       <a class="action" href="<?= esc($matchReturn) ?>">ข้ามไว้ก่อน</a>
       <button class="action primary" type="submit"><?= workspaceIcon('link') ?> ยืนยันการจับคู่</button>
      </div>
     </form>
    <?php else: ?>
     <p class="notice">ไม่มีรายการที่เลือกได้ในพื้นที่นี้ ให้คงสถานะรอจับคู่ไว้และแจ้งผู้ดูแลทะเบียนตรวจข้อมูลหน้าค้นหา</p>
    <?php endif; ?>
    <?php if ($occupied): ?>
     <details class="booking-match-occupied">
      <summary>ดูรายการที่ผูกกับ HCODE อื่นแล้ว (<?= number_format(count($occupied)) ?>)</summary>
      <ul><?php foreach ($occupied as [$unit,$owner]): ?>
       <li><strong><?= esc($unit[0]) ?></strong> · HCODE <?= esc($owner) ?><br><small><?= esc($unit[1]) ?></small></li>
      <?php endforeach; ?></ul>
     </details>
    <?php endif; ?>
   </section>
  </div>
 </section>
<?php endif; ?>
<?php if ($facilities): ?>
<div class="tablewrap"><table class="admin-table booking-table">
 <thead><tr><th scope="col">หน่วยบริการ</th><th scope="col">จังหวัด / อำเภอ</th><th scope="col">แม่ข่าย</th><th scope="col">ช่องทาง</th><th scope="col">ตั้งค่าเพิ่มเติม</th><th scope="col">รับจองออนไลน์</th></tr></thead>
 <tbody><?php foreach ($facilities as $facility):
  $flags=anemiaBookingFlags($facility,date('Y-m-d'));
  $channels=array_filter(['ขอนัดตรวจ'=>$flags['appointment'],'ติดต่อกลับ'=>$flags['callback']]);
  $enabled=(bool)$channels;
  $unmatched=$facility['facility_key']===anemiaUnmatchedFacilityKey($facility['code']);
  $canEdit=!$ownFacility || $facility['code']===$grant['scope_code'];
 ?><tr>
  <th scope="row"><?= esc($facility['name']) ?><br><small><?= $facility['kind']==='primary'?'รพ.สต.':'โรงพยาบาล' ?> · <?= esc($facility['code']) ?></small></th>
  <td><?= esc($provinceNames[substr($facility['district'],0,2)]??'ไม่พบจังหวัด') ?><br><small><?= esc($districtLabel($facility['district'])) ?></small></td>
  <td><?= $facility['kind']==='primary'?esc($facility['hub_name']??'รอกำหนดแม่ข่าย'):'—' ?></td>
  <td data-booking-channels><?= $unmatched?'รอจับคู่สารบบหน้าบ้าน':($flags['paused']?'พักรับชั่วคราว':($channels?esc(implode(' · ',array_keys($channels))):'ติดต่อหน่วยบริการโดยตรง')) ?></td>
  <td><?php if ($canEdit && $unmatched): ?>
   <a class="action" href="dashboard.php?<?= esc(http_build_query($bookingFilters+['booking_page'=>$bookingPage,'booking_match'=>$facility['code']])) ?>#booking-match-heading"><?= workspaceIcon('link') ?> จับคู่</a>
  <?php elseif ($canEdit): ?>
   <details><summary class="action"><?= workspaceIcon('edit') ?> ตั้งค่า</summary>
    <form method="post" class="network-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>"><input type="hidden" name="network_action" value="booking">
     <input type="hidden" name="facility" value="<?= esc($facility['code']) ?>">
     <label><span><input type="checkbox" name="appointment" value="1" <?= $facility['appointment']?'checked':'' ?>> รับขอนัดตรวจ</span></label>
     <label><span><input type="checkbox" name="callback" value="1" <?= $facility['callback']?'checked':'' ?>> รับคำขอติดต่อกลับ</span></label>
     <label>พักรับถึงวันที่เปิดอีกครั้ง<input type="date" name="resume" min="<?= date('Y-m-d',strtotime('+1 day')) ?>" value="<?= $flags['paused']?esc($facility['paused_until']):'' ?>"></label>
     <small>คำขอเดิมที่ยังเปิด <?= number_format((int)$facility['open_requests']) ?> รายการ</small>
     <button class="action primary"><?= workspaceIcon('save') ?> บันทึก</button>
    </form>
   </details>
  <?php else: ?>ดูสถานะ<?php endif; ?></td>
  <td>
   <?php if ($canEdit && !$unmatched): ?>
    <form method="post" class="booking-toggle-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <input type="hidden" name="network_action" value="booking-toggle">
     <input type="hidden" name="facility" value="<?= esc($facility['code']) ?>">
     <button class="booking-toggle" type="submit" name="booking_enabled" value="<?= $enabled?'0':'1' ?>" role="switch" aria-checked="<?= $enabled?'true':'false' ?>" aria-label="รับจองออนไลน์ของ <?= esc($facility['name']) ?>">
      <span class="booking-toggle-track" aria-hidden="true"></span>
      <span data-booking-label><?= $enabled?'รับจองออนไลน์ได้':'รับจองออนไลน์ไม่ได้' ?></span>
     </button>
     <small class="booking-toggle-feedback" role="status"></small>
    </form>
   <?php else: ?>
    <span><?= $enabled?'รับจองออนไลน์ได้':'รับจองออนไลน์ไม่ได้' ?></span>
   <?php endif; ?>
  </td>
 </tr><?php endforeach; ?></tbody>
</table></div>
<?php if ($bookingPage>1 || $bookingHasNext):
 $filters=$bookingFilters;
?>
<nav class="actions" aria-label="หน้ารายชื่อหน่วยบริการ">
 <?php if ($bookingPage>1): ?><a class="action" href="dashboard.php?<?= esc(http_build_query($filters+['booking_page'=>$bookingPage-1])) ?>">ก่อนหน้า</a><?php endif; ?>
 <span>หน้า <?= $bookingPage ?></span>
 <?php if ($bookingHasNext): ?><a class="action" href="dashboard.php?<?= esc(http_build_query($filters+['booking_page'=>$bookingPage+1])) ?>">ถัดไป</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php else: ?>
 <p class="notice"><?= !$ownFacility && $provinceFilter===''?'เลือกจังหวัดเพื่อดูหน่วยบริการ':'ไม่พบหน่วยบริการตามตัวกรอง' ?></p>
 <?php if ($bookingPage>1): ?><a class="action" href="dashboard.php?<?= esc(http_build_query(array_diff_key($_GET,['booking_page'=>true]))) ?>">กลับหน้าแรก</a><?php endif; ?>
<?php endif; ?>
<script>
 document.addEventListener('submit',async event=>{
  const form=event.target;
  if(!form.matches('.booking-toggle-form'))return;
  event.preventDefault();
  const button=form.querySelector('.booking-toggle');
  if(button.disabled)return;
  const input=new FormData(form);
  input.set('booking_enabled',button.value);
  const feedback=form.querySelector('.booking-toggle-feedback');
  button.disabled=true;
  feedback.textContent='กำลังบันทึก…';
  try{
   const response=await fetch(location.href,{method:'POST',headers:{Accept:'application/json'},body:input});
   if(!response.headers.get('Content-Type')?.includes('application/json'))throw new Error('บันทึกไม่ได้ กรุณาเปิดหน้าใหม่แล้วลองอีกครั้ง');
   const data=await response.json();
   if(!response.ok)throw new Error(data.message);
   const enabled=data.enabled;
   button.setAttribute('aria-checked',String(enabled));
   button.value=enabled?'0':'1';
   button.querySelector('[data-booking-label]').textContent=enabled?'รับจองออนไลน์ได้':'รับจองออนไลน์ไม่ได้';
   const row=form.closest('tr');
   const settings=row.querySelector('.network-form');
   settings.elements.appointment.checked=enabled;
   settings.elements.callback.checked=data.callback;
   settings.elements.resume.value='';
   row.querySelector('[data-booking-channels]').textContent=enabled?(data.callback?'ขอนัดตรวจ · ติดต่อกลับ':'ขอนัดตรวจ'):'ติดต่อหน่วยบริการโดยตรง';
   feedback.textContent=data.message;
  }catch(error){
   feedback.textContent=error.message;
  }finally{
   button.disabled=false;
  }
 });
</script>
