<?php
if (!defined('ANEMIA_STAFF_BOOT')) exit;
?>
<h2>การตอบรายคำถาม</h2>
<?php if ($questionRows): ?>
 <p class="report-note">นับข้อที่แสดงตามเงื่อนไขรอบแรกครั้งเดียวต่อรอบ · ร้อยละ = รอบที่ตอบ ÷ รอบที่แสดง × 100</p>
 <div class="question-breakdown">
 <?php foreach ($criteria as $versionLabel=>$ranges): ?>
  <section>
   <h3><?= esc($versionLabel) ?> <small><?= esc($ranges) ?></small></h3>
   <table class="admin-table">
    <thead><tr><th scope="col">ข้อ / รหัส</th><th scope="col">คำถาม</th><th scope="col">แสดง</th><th scope="col">ตอบ</th><th scope="col">ตอบ (%)</th><th scope="col">ตอบเดิม</th></tr></thead>
    <tbody>
    <?php foreach ($questionRows as $item): if ($item['version']!==$versionLabel) continue; ?>
     <tr>
      <th scope="row"><?= $item['order'] ?> · <?= esc($item['id']) ?></th>
      <td><?= esc($item['prompt']) ?></td>
      <td data-caption="แสดง"><?= number_format($item['shown']) ?></td>
      <td data-caption="ตอบ"><?= number_format($item['answered']) ?></td>
      <td data-caption="ตอบ (%)"><div class="answer-share"><meter aria-label="<?= esc($item['id']) ?>" min="0" max="<?= max(1,$item['shown']) ?>" value="<?= $item['answered'] ?>"></meter><?= $item['percent'] ?></div></td>
      <td data-caption="ตอบเดิม"><?= number_format($item['prior']) ?></td>
     </tr>
    <?php endforeach; ?>
    </tbody>
   </table>
  </section>
 <?php endforeach; ?>
 </div>
 <?php if ($priorAnswers): ?><p class="report-note">ตอบเดิม คือรอบที่บันทึกคำตอบก่อนเริ่มเก็บยอดแสดง แยกออกจากฐานคำนวณร้อยละ · — หมายถึงไม่มีรอบที่แสดง</p><?php endif; ?>
<?php elseif ($sampleMode): ?>
 <p>ข้อมูลจำลองแสดงยอดตอบตามลำดับข้อ</p>
 <?php foreach ($activity['counts'] as $key=>$count): if (!str_starts_with($key,'step_')) continue; ?>
  <p>ข้อ <?= (int)substr($key,5) ?> · <?= number_format($count) ?> รอบ</p>
 <?php endforeach; ?>
<?php else: ?>
 <p>ไม่พบรอบที่ระบุรุ่นได้ในช่วงเวลาและพื้นที่ที่เลือก</p>
<?php endif; ?>
