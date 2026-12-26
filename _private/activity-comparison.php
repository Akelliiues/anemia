<?php
if (!defined('ANEMIA_STAFF_BOOT')) exit;
?>
<h2>เปรียบเทียบรุ่นแบบประเมิน</h2>
<table class="admin-table version-summary">
 <thead><tr><th scope="col">รุ่น</th><?php foreach ($comparisonLabels as $caption): ?><th scope="col"><?= esc($caption) ?></th><?php endforeach; ?></tr></thead>
 <tbody><?php foreach ($comparison as $label=>$values): ?>
  <tr><th scope="row"><?= esc($label) ?></th><?php foreach ($values as $count): ?><td><?= number_format($count) ?></td><?php endforeach; ?></tr>
 <?php endforeach; ?></tbody>
</table>
<p class="report-note"><?= $sampleMode?'ข้อมูลจำลองมีเฉพาะยอดรวม ไม่ได้ระบุรุ่น':'นับเป็นรอบตามรุ่นเมื่อเริ่มประเมิน แต่ละรุ่นอาจใช้ข้อคำถามและเกณฑ์คะแนนต่างกัน' ?></p>
