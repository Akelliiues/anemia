<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
<?php
$pendingCodes=[];
foreach ($facilities as $unit) {
    if ((!$ownFacility || $unit['code']===$grant['scope_code']) &&
        $unit['facility_key']===anemiaUnmatchedFacilityKey($unit['code'])) {
        $pendingCodes[]=$unit['code'];
    }
}
$matchingUrl=static fn(string $code): string=>'dashboard.php?'.http_build_query($bookingFilters+['booking_page'=>$bookingPage,'booking_match'=>$code]).'#booking-match-heading';
?>
<?php if (!$bookingMatch && $pendingCodes): ?>
 <div class="booking-match-queue">
  <span><?= workspaceIcon('link') ?> รอจับคู่ในหน้านี้ <strong><?= count($pendingCodes) ?></strong> แห่ง</span>
  <a class="action" href="<?= esc($matchingUrl($pendingCodes[0])) ?>">เริ่มจับคู่ <?= workspaceIcon('next') ?></a>
 </div>
<?php endif; ?>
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
  $matchPosition=array_search($bookingMatch['code'],$pendingCodes,true);
  $nextMatch=$matchPosition!==false?($pendingCodes[$matchPosition+1]??null):null;
  $skipUrl=$nextMatch!==null?$matchingUrl($nextMatch):$matchReturn;

 ?>
 <section class="card booking-match-panel" aria-labelledby="booking-match-heading">
  <div class="booking-match-heading">
   <h3 id="booking-match-heading"><?= workspaceIcon('link') ?> จับคู่หน่วยบริการ
    <?php if ($matchPosition!==false): ?><small class="booking-match-position"><?= $matchPosition+1 ?> / <?= count($pendingCodes) ?> ในหน้านี้</small><?php endif; ?>
   </h3>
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
       <a class="action" href="<?= esc($skipUrl) ?>">ข้ามไว้ก่อน</a>
       <button class="action primary" type="submit" <?= $nextMatch!==null?'name="next_match" value="'.esc($nextMatch).'"':'' ?>><?= workspaceIcon('link') ?> <?= $nextMatch!==null?'บันทึกและไปต่อ':'ยืนยันการจับคู่' ?></button>
      </div>
     </form>
    <?php else: ?>
     <p class="notice">ไม่มีรายการที่เลือกได้ในพื้นที่นี้ ให้คงสถานะรอจับคู่ไว้และแจ้งผู้ดูแลทะเบียนตรวจข้อมูลหน้าค้นหา</p>
     <a class="action" href="<?= esc($skipUrl) ?>">ข้ามไว้ก่อน <?= workspaceIcon('next') ?></a>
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
<div class="booking-table-frame"><table class="admin-table booking-table">
 <thead><tr><th scope="col">หน่วยบริการ</th><th scope="col">จังหวัด / อำเภอ</th><th scope="col">แม่ข่าย</th><th scope="col">ช่องทาง</th><th scope="col">ตั้งค่าเพิ่มเติม</th><th scope="col">รับจองออนไลน์</th></tr></thead>
 <tbody><?php foreach ($facilities as $facility):
  $displayName=$facility['kind']==='primary'
      ?preg_replace('/^โรงพยาบาลส่งเสริมสุขภาพตำบล\s*/u','รพ.สต. ',$facility['name'])
      :$facility['name'];
  $flags=anemiaBookingFlags($facility,date('Y-m-d'));
  $channels=array_filter(['ขอนัดตรวจ'=>$flags['appointment'],'ติดต่อกลับ'=>$flags['callback']]);
  $enabled=!empty($facility['appointment']) || !empty($facility['callback']);
  $hidden=!empty($facility['hidden']);
  $bookingLabel=$hidden?'ซ่อนจากหน้าค้นหา':($flags['paused']?'พักรับชั่วคราว':($channels?'รับจองออนไลน์ได้':'รับจองออนไลน์ไม่ได้'));
  $unmatched=$facility['facility_key']===anemiaUnmatchedFacilityKey($facility['code']);
  $canEdit=!$ownFacility || $facility['code']===$grant['scope_code'];
 ?><tr>
  <th scope="row"><?= esc($displayName) ?><br><small><?= esc($facility['code']) ?></small></th>
  <td><?= esc($provinceNames[substr($facility['district'],0,2)]??'ไม่พบจังหวัด') ?><br><small><?= esc($districtLabel($facility['district'])) ?></small></td>
  <td data-booking-hub><?= $facility['kind']==='primary'?esc($facility['hub_name']??'รอกำหนดแม่ข่าย'):($facility['main_hospital']?'แม่ข่ายอำเภอ':'—') ?></td>
  <td data-booking-channels><?= $hidden?'ไม่แสดงในหน้าค้นหา':($unmatched?'รอเชื่อมกับหน้าค้นหา':($flags['paused']?'พักรับชั่วคราว':($channels?implode('',array_map(static fn(string $label): string=>'<span class="booking-channel">'.esc($label).'</span>',array_keys($channels))):'ติดต่อหน่วยบริการโดยตรง'))) ?></td>
  <td class="booking-settings-cell"><?php if ($canEdit): ?>
   <button type="button" class="action booking-settings-trigger" aria-haspopup="dialog"
    data-hidden="<?= $hidden?'1':'0' ?>" data-match-url="<?= $unmatched?esc($matchingUrl($facility['code'])):'' ?>"
    data-kind="<?= esc($facility['kind']) ?>" data-unmatched="<?= $unmatched?'1':'0' ?>"
    data-hub-role="<?= $ownFacility?'0':'1' ?>" data-district-hub="<?= $facility['main_hospital']?'1':'0' ?>" data-custom-hub="<?= $facility['hub']!==null?'1':'0' ?>"
    data-queue-url="<?= $canQueue && !$unmatched?'dashboard.php?view=contact-queue&amp;queue_facility='.esc($facility['code']):'' ?>"
    data-facility="<?= esc($facility['code']) ?>" data-name="<?= esc($facility['name']) ?>"
    data-appointment="<?= $facility['appointment']?'1':'0' ?>" data-callback="<?= $facility['callback']?'1':'0' ?>"
    data-resume="<?= $flags['paused']?esc($facility['paused_until']):'' ?>" data-requests="<?= number_format((int)$facility['open_requests']) ?>">
    <?= workspaceIcon('edit') ?> ตั้งค่า
   </button>
  <?php elseif (!$canEdit): ?>ดูสถานะ<?php endif; ?></td>
  <td class="booking-status-cell">
   <?php if ($canEdit && !$unmatched && !$hidden): ?>
    <form method="post" class="booking-toggle-form">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <input type="hidden" name="network_action" value="booking-toggle">
     <input type="hidden" name="facility" value="<?= esc($facility['code']) ?>">
     <button class="booking-toggle" type="submit" name="booking_enabled" value="<?= $enabled?'0':'1' ?>" role="switch" aria-checked="<?= $enabled?'true':'false' ?>" aria-label="รับจองออนไลน์ของ <?= esc($facility['name']) ?>">
      <span class="booking-toggle-track" aria-hidden="true"></span>
      <span data-booking-label><?= esc($bookingLabel) ?></span>
     </button>
     <small class="booking-toggle-feedback" role="status"></small>
    </form>
   <?php else: ?>
    <span><?= esc($bookingLabel) ?></span>
   <?php endif; ?>
  </td>
 </tr><?php endforeach; ?></tbody>
</table></div>
<dialog class="booking-settings-dialog" id="booking-settings-dialog" aria-labelledby="booking-settings-title">
 <form method="post" class="booking-settings-form">
  <input type="hidden" name="csrf" value="<?= esc($token) ?>">
  <input type="hidden" name="facility">
  <div class="booking-settings-heading">
   <h3 id="booking-settings-title"><?= workspaceIcon('calendar') ?> ตั้งค่ารับจองออนไลน์</h3>
   <button type="button" class="action" data-close-booking aria-label="ปิดหน้าต่าง"><?= workspaceIcon('close') ?></button>
  </div>
  <p data-booking-name></p>
  <label class="booking-settings-date">แสดงในหน้าค้นหาสถานที่ตรวจ
   <select name="directory_visibility">
    <option value="visible">แสดงในหน้าค้นหา</option>
    <option value="hidden">ซ่อนจากหน้าค้นหา</option>
   </select>
  </label>
  <div class="booking-match-actions" data-booking-match-tools hidden>
   <small>เชื่อมรายการครั้งเดียว เพื่อให้ระบบรู้ว่าต้องเปิดจองหรือซ่อนหน่วยใด</small>
   <a class="action" data-booking-match-link><?= workspaceIcon('link') ?> เชื่อมกับหน้าค้นหา</a>
  </div>
  <fieldset class="booking-settings-channels" data-booking-hub-options hidden disabled>
   <legend>แม่ข่าย</legend>
   <label data-hospital-hub><input type="checkbox" name="district_hub" value="1"> ใช้หน่วยนี้เป็นแม่ข่ายเริ่มต้นของอำเภอ</label>
   <small data-hospital-hub-hint>หากอำเภอมีแม่ข่ายเดิม รพ.สต. ที่ใช้ค่าเริ่มต้นจะเปลี่ยนตาม</small>
   <label data-primary-hub><input type="checkbox" name="hub_choice" value="default"> ใช้โรงพยาบาลประจำอำเภอเป็นแม่ข่าย</label>
  </fieldset>
  <fieldset class="booking-settings-channels" data-booking-channels-options>
   <legend>ช่องทางรับคำขอ</legend>
   <label><input type="checkbox" name="appointment" value="1"> รับขอนัดตรวจ</label>
   <label><input type="checkbox" name="callback" value="1"> รับคำขอติดต่อกลับ</label>
  </fieldset>
  <fieldset class="booking-settings-date" data-earliest="<?= date('Y-m-d',strtotime('+1 day')) ?>">
   <legend>วันที่เปิดรับอีกครั้ง (ถ้าพักรับ)</legend>
   <input type="hidden" name="resume">
   <div class="booking-thai-date">
    <label>วัน<select name="resume_day">
     <option value="">วัน</option>
     <?php foreach (range(1,31) as $day): ?><option value="<?= $day ?>"><?= $day ?></option><?php endforeach; ?>
    </select></label>
    <label>เดือน<select name="resume_month">
     <option value="">เดือน</option>
     <?php foreach (range(1,12) as $month): ?><option value="<?= $month ?>"><?= esc(explode(' ',workspaceThaiMonth(sprintf('2000-%02d',$month)))[0]) ?></option><?php endforeach; ?>
    </select></label>
    <label>ปี พ.ศ.<select name="resume_year">
     <option value="">ปี พ.ศ.</option>
     <?php $year=(int)date('Y'); foreach (range($year,$year+10) as $calendarYear): ?><option value="<?= $calendarYear ?>"><?= $calendarYear+543 ?></option><?php endforeach; ?>
    </select></label>
   </div>
  </fieldset>
  <div><a class="action" data-booking-open-queue hidden><?= workspaceIcon('next') ?> เปิดคิวของหน่วยนี้</a></div>
  <div class="booking-settings-footer">
   <small>คำขอเดิมที่ยังเปิด <span data-booking-requests></span> รายการ</small>
   <button class="action primary" type="submit" name="network_action" value="booking"><?= workspaceIcon('save') ?> บันทึก</button>
  </div>
 </form>
</dialog>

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
  <div class="booking-match-queue" role="status">
  <span><?= workspaceIcon('info') ?> <?= $bookingMatchState==='pending'?'ไม่มีหน่วยบริการรอจับคู่ตามตัวกรอง':'ไม่พบหน่วยบริการตามตัวกรอง' ?></span>
  <?php if ($bookingMatchState==='pending'): ?>
   <a class="action" href="dashboard.php?<?= esc(http_build_query(array_replace($bookingFilters,['booking_match_state'=>'']))) ?>">ดูทุกสถานะการจับคู่</a>
  <?php endif; ?>
 </div>
 <?php if ($bookingPage>1): ?><a class="action" href="dashboard.php?<?= esc(http_build_query(array_diff_key($_GET,['booking_page'=>true]))) ?>">กลับหน้าแรก</a><?php endif; ?>
<?php endif; ?>
<script>
 const bookingSettingsDialog=document.querySelector('#booking-settings-dialog');
 if(bookingSettingsDialog){
  const form=bookingSettingsDialog.querySelector('form');
  const dateField=form.querySelector('fieldset.booking-settings-date');
  const {resume,resume_day:day,resume_month:month,resume_year:year}=form.elements;
  for(const field of [day,month,year])field.addEventListener('change',()=>day.setCustomValidity(''));
  form.addEventListener('submit',event=>{
   day.setCustomValidity('');
   const parts=[year.value,month.value,day.value];
   if(parts.every(value=>!value)){resume.value='';return;}
   const [y,m,d]=parts.map(Number);
   const date=new Date(Date.UTC(y,m-1,d));
   const value=parts[0]+'-'+parts[1].padStart(2,'0')+'-'+parts[2].padStart(2,'0');
   if(parts.some(value=>!value)||date.getUTCMonth()!==m-1||date.getUTCDate()!==d||value<dateField.dataset.earliest){
    event.preventDefault();
    day.setCustomValidity('กรุณาเลือกวัน เดือน และปีให้ครบ โดยเลือกวันที่หลังวันนี้');
    day.reportValidity();
    return;
   }
   resume.value=value;
  });
  document.querySelector('.booking-table').addEventListener('click',event=>{
   const button=event.target.closest('.booking-settings-trigger');
   if(!button)return;
   form.elements.facility.value=button.dataset.facility;
   form.elements.appointment.checked=button.dataset.appointment==='1';
   form.elements.callback.checked=button.dataset.callback==='1';
   const canSetHub=button.dataset.hubRole==='1';
   const isHospital=button.dataset.kind==='hospital';
   const usesDefault=button.dataset.customHub==='0';
   const hubOptions=form.querySelector('[data-booking-hub-options]');
   hubOptions.hidden=hubOptions.disabled=!canSetHub;
   form.querySelector('[data-hospital-hub]').hidden=!isHospital;
   form.querySelector('[data-hospital-hub-hint]').hidden=!isHospital||button.dataset.districtHub==='1';
   form.elements.district_hub.checked=button.dataset.districtHub==='1';
   form.elements.district_hub.disabled=!isHospital||form.elements.district_hub.checked;
   form.querySelector('[data-primary-hub]').hidden=isHospital;
   form.elements.hub_choice.checked=usesDefault;
   form.elements.hub_choice.disabled=isHospital||usesDefault;
   form.elements.directory_visibility.value=button.dataset.hidden==='1'?'hidden':'visible';
   const matchTools=form.querySelector('[data-booking-match-tools]');
   matchTools.hidden=!button.dataset.matchUrl;
   if(button.dataset.matchUrl)matchTools.querySelector('a').href=button.dataset.matchUrl;
   const unmatched=button.dataset.unmatched==='1';
   form.querySelector('[data-booking-channels-options]').hidden=form.querySelector('[data-booking-channels-options]').disabled=unmatched;
   dateField.hidden=dateField.disabled=unmatched;
   resume.value=button.dataset.resume;
   const [savedYear,savedMonth,savedDay]=resume.value.split('-');
   if(savedYear && !Array.from(year.options).some(option=>option.value===savedYear)){
    year.add(new Option(String(Number(savedYear)+543),savedYear));
   }
   year.value=savedYear||'';
   month.value=savedMonth?String(Number(savedMonth)):'';
   day.value=savedDay?String(Number(savedDay)):'';
   day.setCustomValidity('');
   form.querySelector('[data-booking-name]').textContent=button.dataset.name;
   const queueLink=form.querySelector('[data-booking-open-queue]');
   queueLink.hidden=!button.dataset.queueUrl;
   if(button.dataset.queueUrl)queueLink.href=button.dataset.queueUrl;
   form.querySelector('[data-booking-requests]').textContent=button.dataset.requests;
   bookingSettingsDialog.showModal();
  });
  bookingSettingsDialog.addEventListener('click',event=>{
   if(event.target!==bookingSettingsDialog)return;
   const bounds=bookingSettingsDialog.getBoundingClientRect();
   if(event.clientX<bounds.left||event.clientX>bounds.right||event.clientY<bounds.top||event.clientY>bounds.bottom)bookingSettingsDialog.close();
  });
  bookingSettingsDialog.querySelector('[data-close-booking]').addEventListener('click',()=>bookingSettingsDialog.close());
 }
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
   const settings=row.querySelector('.booking-settings-trigger');
   settings.dataset.appointment=enabled?'1':'0';
   settings.dataset.callback=data.callback?'1':'0';
   settings.dataset.resume='';
   const channels=row.querySelector('[data-booking-channels]');
   channels.textContent=enabled?'':'ติดต่อหน่วยบริการโดยตรง';
   if(enabled){
    for(const label of data.callback?['ขอนัดตรวจ','ติดต่อกลับ']:['ขอนัดตรวจ']){
     const line=document.createElement('span');
     line.className='booking-channel';
     line.textContent=label;
     channels.append(line);
    }
   }
   feedback.textContent=data.message;
  }catch(error){
   feedback.textContent=error.message;
  }finally{
   button.disabled=false;
  }
 });
</script>
