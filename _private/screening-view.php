<?php
if (!defined('ANEMIA_STAFF_BOOT')) exit;
$liveEdition=array_key_first(array_filter($editions,static fn($v)=>$v['state']==='live'));
$edition=(int)($_GET['edition']??$liveEdition);
if (!isset($editions[$edition])) $edition=$liveEdition;
$currentEdition=$editions[$edition];
$editing=$isAdmin&&!$sampleMode&&$currentEdition['state']==='draft';
$states=['live'=>'ใช้งานอยู่','draft'=>'ฉบับร่าง','archived'=>'เก็บประวัติ'];
?>
<section class="card admin-report form-studio" id="screening-studio">
 <div class="studio-row"><h2>จัดการแบบประเมิน</h2><span>ใช้งานทั่วประเทศ · V<?= $liveEdition ?></span></div>
 <?php if (isset($_SESSION['screening_notice'])): ?><p role="status"><?= esc($_SESSION['screening_notice']) ?></p><?php unset($_SESSION['screening_notice']); endif; ?>
 <p class="notice"><?= $sampleMode?'โหมดข้อมูลจำลองดูได้อย่างเดียว สลับเป็นข้อมูลจริงเพื่อจัดการชุดส่วนกลาง · ':'' ?>ใช้ Voice Coach เดิมตามระดับความเสี่ยง · การทดลองไม่บันทึกคำตอบหรือส่งคำขอ</p>
 <form method="post" id="studio-form">
  <input type="hidden" name="csrf" value="<?= esc($token) ?>">
  <input type="hidden" name="version" value="<?= $edition ?>">
  <input type="hidden" name="revision" value="<?= hash('sha256',json_encode($currentEdition)) ?>">
  <div class="studio-row">
   <label>เลือกชุด <select id="studio-version"><?php foreach ($editions as $v=>$row): ?>
    <option value="<?= $v ?>" <?= $edition===$v?'selected':'' ?>>V<?= $v ?> · <?= $states[$row['state']] ?><?= $v===1?' · แม่แบบเดิม':'' ?></option>
   <?php endforeach; ?></select></label>
   <div class="actions">
    <?php if ($editing): ?>
     <button class="action primary" name="operation" value="save"><?= workspaceIcon('save') ?>บันทึกฉบับร่าง</button>
     <?php if ($staff==='admin'): ?><button type="button" class="action" id="studio-publish"><?= workspaceIcon('check') ?>อนุมัติเผยแพร่</button><?php endif; ?>
    <?php elseif ($isAdmin&&!$sampleMode): ?>
     <button class="action primary" name="operation" value="copy"><?= workspaceIcon('plus') ?>คัดลอกเป็นฉบับร่าง</button>
    <?php endif; ?>
   </div>
  </div>
  <dialog class="booking-settings-dialog" id="studio-confirm" closedby="any">
   <h3>เผยแพร่ V<?= $edition ?> ทั้ง 13 เขตสุขภาพ</h3>
   <p>รอบใหม่จะใช้รุ่นนี้เมื่อเปิดหน้าเว็บใหม่ รุ่นเดิมจะเก็บไว้ในประวัติ</p>
   <label><input type="checkbox" name="approved"> ตรวจทานคำถาม เกณฑ์คะแนน และความสอดคล้องกับเสียงแล้ว และได้รับอนุมัติให้ใช้รุ่นนี้</label>
   <div class="actions"><button type="button" class="action" data-close>ยกเลิก</button><button class="action primary" name="operation" value="publish" disabled>ยืนยันเผยแพร่</button></div>
  </dialog>
 </form>
 <p role="alert" id="studio-notice"></p>
 <nav class="studio-nav" aria-label="จัดการแบบประเมิน">
 <?php foreach (['ชุดแบบประเมิน','ข้อคำถาม','เกณฑ์คะแนน','ทดลองทำ'] as $i=>$caption): ?>
  <button class="action" type="button" data-pane="<?= $i ?>" aria-controls="studio-panel-<?= $i ?>"><?= workspaceIcon(['history','book','chart','play'][$i]) ?><?= $caption ?></button>
 <?php endforeach; ?>
 </nav>
 <section id="studio-panel-0" data-content="0">
  <p>V1 ใช้คำถามเดิม 10 ข้อ และถามจังหวัดหลังข้อ 3 ทุกชุด ระบบยังไม่เก็บคำตอบสุขภาพรายข้อ</p>
  <div class="tablewrap"><table class="admin-table"><thead><tr><th>รุ่น</th><th>สถานะ</th><th>ข้อที่เปิด</th><th>ปรับปรุงล่าสุด</th></tr></thead><tbody>
   <?php foreach ($editions as $v=>$row): $def=$row['definition']; ?>
   <tr><th><a href="dashboard.php?view=assessment&amp;edition=<?= $v ?>">V<?= $v ?></a></th><td><?= $states[$row['state']] ?></td><td><?= count(array_filter($def['questions'],static fn($q)=>$q['enabled'])) ?></td><td><?= isset($def['updatedAt'])?esc(workspaceThaiShortDate($def['updatedAt']).($isAdmin?' · '.$def['updatedBy']:'')):'แม่แบบเริ่มต้น' ?></td></tr>
   <?php endforeach; ?>
  </tbody></table></div>
 </section>
 <section id="studio-panel-1" data-content="1" hidden>
  <div class="studio-row"><p>ข้ออายุอยู่ลำดับแรกเสมอ · คำถามจังหวัดแทรกอัตโนมัติหลังข้อที่เปิดใช้งาน 3 ข้อแรก</p>
  <?php if ($editing): ?><button class="action" id="studio-add">+ เพิ่มข้อคำถาม</button><?php endif; ?></div>
  <div id="studio-list"></div>
 </section>
 <section id="studio-panel-2" data-content="2" hidden>
  <fieldset <?= $editing?'':'disabled' ?>><legend>คะแนนขั้นต่ำของแต่ละระดับ</legend>
   <div class="studio-row"><label>ปานกลาง<input type="number" min="1" max="254" id="band-medium"></label><label>สูง<input type="number" min="2" max="255" id="band-high"></label></div>
   <p id="studio-range"></p>
   <p>เว้นข้อความว่างเพื่อใช้คำแนะนำเดิม เสียงประกอบแก้ได้ในเมนู Voice Coach</p>
   <?php foreach (['low'=>'ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','unknown'=>'ข้อมูลไม่ครบ'] as $band=>$caption): ?>
   <label><?= $caption ?><textarea rows="2" data-band="<?= $band ?>" placeholder="ใช้ข้อความเดิม"></textarea></label>
   <?php endforeach; ?>
  </fieldset>
 </section>
 <section id="studio-panel-3" data-content="3" hidden><button class="action" id="studio-retry">เริ่มใหม่</button><iframe title="ทดลองทำแบบประเมิน" id="studio-frame"></iframe></section>
 <dialog id="studio-editor" class="booking-settings-dialog" closedby="any">
  <form id="studio-question">
   <div class="studio-row"><h3>รายละเอียดคำถาม</h3><button class="action" type="button" data-close aria-label="ปิด">×</button></div>
   <fieldset <?= $editing?'':'disabled' ?>>
    <div class="studio-row"><label>หัวข้อ<input name="topic" required maxlength="100"></label>
     <label>ภาพประกอบ<select name="symbol"><?php foreach (['history'=>'ประวัติ','pulse'=>'หัวใจ','calendar'=>'ปฏิทิน','food'=>'อาหาร','cup'=>'เครื่องดื่ม'] as $id=>$str): ?><option value="<?= $id ?>"><?= $str ?></option><?php endforeach; ?></select></label></div>
    <label>คำถาม<input name="prompt" required maxlength="450"></label>
    <label>คำอธิบาย<input name="cue" maxlength="450"></label>
    <div class="actions"><label><input name="multi" type="checkbox"> เลือกได้หลายข้อ</label><label><input name="required" type="checkbox"> บังคับตอบ</label></div>
    <label>แสดงเมื่อ<select name="when"></select></label>
    <p id="studio-help"></p><p>เว้นคะแนนว่างเมื่อคำตอบนั้นทำให้สรุปผลไม่ได้</p>
    <div id="studio-options"></div>
    <button class="action" id="studio-option" type="button">+ ตัวเลือก</button>
   </fieldset>
   <?php if ($editing): ?><div class="studio-row"><button type="button" class="action" id="studio-delete">ลบคำถาม</button><button class="action primary">ใช้การแก้ไข</button></div><?php endif; ?>
  </form>
 </dialog>
 <script type="application/json" id="studio-data"><?= json_encode([$currentEdition['definition'],$editing,$edition],JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?></script>
 <script>
 <?php readfile(__DIR__.'/../screening-studio.js'); ?>
 </script>
</section>