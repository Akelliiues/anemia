<?php
if (!defined('ANEMIA_STAFF_BOOT') || empty($canPrepareLaunch)) { http_response_code(403); exit; }
$startDate = $project['starts_on'];
$startLabel = $startDate ? workspaceThaiShortDate($startDate) : 'ยังไม่ได้กำหนดวันเริ่ม';
$canArchive = $startDate && $startDate<=date('Y-m-d') && array_sum($launchCounts)>0;
?>
<section class="card admin-report sample-setting-card" id="project-launch">
 <div class="sample-section-heading">
  <span class="iconbox"><?= workspaceIcon('calendar') ?></span>
  <div><h2>เตรียมเปิดใช้งานจริง</h2>
   <p><?= $startDate?'เริ่มนับสถิติ '.esc($startLabel):'นับสถิติทุกวันตั้งแต่เริ่มเก็บข้อมูล' ?> · ทุกเขตบนโฮสต์นี้</p>
  </div>
  <button class="action primary" type="button" data-workspace-dialog="launch-date" aria-haspopup="dialog"><?= workspaceIcon('calendar') ?>กำหนดวันเริ่ม</button>
 </div>
 <?php if ($launchNotice): ?>
 <p class="<?= $launchNotice['ok']?'sample-saved':'notice' ?>" role="status"><?= esc($launchNotice['text']) ?></p>
 <?php endif; ?>
 <p class="launch-period"><?= $startDate?'ข้อมูลก่อนวันเริ่มนับสถิติ':'ข้อมูลทั้งหมดในระบบ' ?></p>
 <dl class="sample-data-metrics">
  <?php foreach (LAUNCH_GROUPS as $key=>$label): ?>
  <div><dt><?= esc($label) ?></dt><dd><?= number_format($launchCounts[$key]) ?> <small><?= $key==='screening'?'รอบ':'รายการ' ?></small></dd></div>
  <?php endforeach; ?>
 </dl>
 <div class="launch-actions">
  <small>กำหนดวันเริ่มได้โดยเก็บข้อมูลเดิมไว้ครบ</small>
  <?php if ($canArchive && launchZipAvailable()): ?>
   <button type="button" class="action" data-workspace-dialog="launch-backup" aria-haspopup="dialog"><?= workspaceIcon('download') ?>สำรองและจัดการข้อมูลเดิม</button>
  <?php elseif (!$startDate): ?>
   <small>กำหนดวันเริ่มเพื่อดูยอดก่อนเปิดโครงการและสำรองข้อมูล</small>
  <?php elseif ($startDate>date('Y-m-d')): ?>
   <small>สำรองและล้างข้อมูลได้ตั้งแต่วันเริ่มโครงการ</small>
  <?php elseif (!$canArchive): ?>
   <small>ไม่มีข้อมูลก่อนวันเริ่มโครงการ</small>
  <?php else: ?>
   <small>ต้องเปิด PHP Zip ที่รองรับ AES-256 บนโฮสต์เพื่อสำรองและล้างข้อมูล</small>
  <?php endif; ?>
 </div>
 <dialog id="workspace-launch-date" class="workspace-dialog" aria-labelledby="launch-date-title">
  <header class="workspace-dialog-heading">
   <h2 id="launch-date-title">กำหนดวันเริ่มนับสถิติ</h2>
   <form method="dialog"><button class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
  </header>
  <form method="post" class="launch-form">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <input type="hidden" name="revision" value="<?= (int)$project['revision'] ?>">
   <input type="hidden" name="launch_action" value="date">
   <label>วันแรกที่นับรวม (เวลาไทย)
    <input type="date" name="starts_on" min="2000-01-01" max="2099-12-31" value="<?= esc($startDate??'') ?>">
   </label>
   <p>ใช้กับสถิติคัดกรองใน Open Data ภาพรวม สถิติแบบประเมิน และรายงานจังหวัด โดยนับตามวันที่เริ่มประเมินหรือวันที่ส่งคำขอ</p>
   <small>เว้นว่างเพื่อกลับไปนับทุกวัน การบันทึกจะเก็บข้อมูลเดิมไว้ครบ</small>
   <button class="action primary"><?= workspaceIcon('save') ?>บันทึกวันเริ่ม</button>
  </form>
 </dialog>
 <?php if ($canArchive && launchZipAvailable()): ?>
 <dialog id="workspace-launch-backup" class="workspace-dialog" aria-labelledby="launch-backup-title">
  <header class="workspace-dialog-heading">
   <h2 id="launch-backup-title">สำรองข้อมูลก่อนเปิดโครงการ</h2>
   <form method="dialog"><button class="action" aria-label="ปิด"><?= workspaceIcon('close') ?></button></form>
  </header>
  <p>เฉพาะข้อมูลก่อน<?= esc($startLabel) ?> ทุกเขตบนโฮสต์นี้</p>
  <form method="post" class="launch-form" id="launch-export">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <input type="hidden" name="revision" value="<?= (int)$project['revision'] ?>">
   <input type="hidden" name="launch_action" value="backup">
   <label>ประเภทข้อมูล
    <select name="group" required>
     <option value="">เลือกประเภทที่จะสำรอง</option>
     <?php foreach (LAUNCH_GROUPS as $key=>$label): if (!$launchCounts[$key]) continue; ?>
     <option value="<?= esc($key) ?>"><?= esc($label) ?> · <?= number_format($launchCounts[$key]) ?> <?= $key==='screening'?'รอบ':'รายการ' ?></option>
     <?php endforeach; ?>
    </select>
   </label>
   <div class="launch-passwords">
    <label>รหัสผ่านไฟล์ ZIP<input type="password" name="archive_password" required autocomplete="new-password" minlength="12"></label>
    <label>ยืนยันรหัสผ่าน<input type="password" name="repeat_password" required autocomplete="new-password" minlength="12"></label>
   </div>
   <small>ใช้รหัสผ่านอย่างน้อย 12 ตัวอักษร เก็บรหัสแยกจากไฟล์ ZIP ที่เข้ารหัส AES-256 ภายในเป็นข้อมูล JSON</small>
   <button class="action primary"><?= workspaceIcon('download') ?>ดาวน์โหลดไฟล์สำรอง</button>
  </form>
  <details class="launch-cleanup">
   <summary>ล้างข้อมูลที่สำรองแล้ว</summary>
   <p>ระบบแยกคำขอทดลองที่กรอกผ่านหน้าบ้านออกจากคำขอจริงไม่ได้ ตรวจว่าทุกรายการที่เลือกเป็นข้อมูลทดลอง การล้างคำขอจะลบประวัติ ผลตรวจ และสถานะแจ้งเตือนที่เกี่ยวข้องด้วย</p>
   <label>เลือกไฟล์ ZIP ล่าสุดภายใน 30 นาที<input type="file" accept=".zip" id="launch-file"></label>
   <p role="status" id="launch-status"></p>
   <button type="button" class="action" id="launch-review" disabled>ตรวจสอบก่อนล้าง</button>
  </details>
 </dialog>
 <dialog id="launch-confirm" class="workspace-dialog" aria-labelledby="launch-confirm-title">
  <header class="workspace-dialog-heading">
   <h2 id="launch-confirm-title">ยืนยันการล้างข้อมูล</h2>
   <form method="dialog"><button class="action" aria-label="ยกเลิก"><?= workspaceIcon('close') ?></button></form>
  </header>
  <form method="post" class="launch-form">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <input type="hidden" name="revision" value="<?= (int)$project['revision'] ?>">
   <input type="hidden" name="launch_action" value="clear">
   <input type="hidden" name="digest">
   <input type="hidden" name="group">
   <strong id="launch-selection"></strong>
   <p>ก่อน<?= esc($startLabel) ?> ทุกเขตบนโฮสต์นี้ รายการจริงที่อยู่ในช่วงเดียวกันจะถูกลบด้วย การล้างย้อนกลับจากหน้านี้ไม่ได้</p>
   <label>พิมพ์ “ล้างข้อมูล” เพื่อยืนยัน<input name="confirm_launch" required pattern="ล้างข้อมูล" autocomplete="off"></label>
   <div class="actions">
    <button type="button" class="action" id="launch-cancel">ยกเลิก</button>
    <button class="action launch-delete">ยืนยันล้างข้อมูล</button>
   </div>
  </form>
 </dialog>
 <script defer src="project-launch.js?v=1"></script>
 <?php endif; ?>
</section>
