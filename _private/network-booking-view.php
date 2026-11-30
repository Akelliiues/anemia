<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
<?php if ($facilities): ?>
<div class="tablewrap"><table class="admin-table booking-table">
 <thead><tr><th scope="col">หน่วยบริการ</th><th scope="col">แม่ข่าย</th><th scope="col">ช่องทาง</th><th scope="col">ตั้งค่าเพิ่มเติม</th><th scope="col">รับจองออนไลน์</th></tr></thead>
 <tbody><?php foreach ($facilities as $facility):
  $flags=anemiaBookingFlags($facility,date('Y-m-d'));
  $channels=array_filter(['ขอนัดตรวจ'=>$flags['appointment'],'ติดต่อกลับ'=>$flags['callback']]);
  $enabled=(bool)$channels;
  $unmatched=$facility['facility_key']===anemiaUnmatchedFacilityKey($facility['code']);
  $canEdit=!$ownFacility || $facility['code']===$grant['scope_code'];
 ?><tr>
  <th scope="row"><?= esc($facility['name']) ?><br><small><?= $facility['kind']==='primary'?'รพ.สต.':'โรงพยาบาล' ?> · <?= esc($facility['code']) ?></small></th>
  <td><?= $facility['kind']==='primary'?esc($facility['hub_name']??'รอกำหนดแม่ข่าย'):'—' ?></td>
  <td data-booking-channels><?= $unmatched?'รอจับคู่สารบบหน้าบ้าน':($flags['paused']?'พักรับชั่วคราว':($channels?esc(implode(' · ',array_keys($channels))):'ติดต่อหน่วยบริการโดยตรง')) ?></td>
  <td><?php if ($canEdit): ?>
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
   <?php if ($canEdit): ?>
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
 $filters=['view'=>'network','network_tab'=>'booking','booking_province'=>$provinceFilter,'district'=>$districtFilter,'booking_search'=>$bookingSearch,'booking_type'=>$bookingType,'booking_status'=>$bookingStatus];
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
