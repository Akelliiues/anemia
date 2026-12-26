<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
$cards=[
 'start'=>['เริ่มประเมิน','play','start','ของรอบที่เริ่ม'],
 'first'=>['ทำรอบแรกครบ','check','start','ของรอบที่เริ่ม'],
 'review_done'=>['ทบทวนแล้ว','history','first','เทียบกับรอบที่ทำครบ'],
 'directory'=>['เปิดค้นหาสถานบริการ','province','start','ของรอบที่เริ่ม'],
];
$percent=static fn(int $n,int $base):string=>$base?number_format(100*$n/$base,2).'%':'—';
$bar=static function(string $title,int $value,int $base) use ($percent):void { ?>
 <div class="activity-line"><span><?= esc($title) ?></span><strong><?= number_format($value) ?> · <?= $percent($value,$base) ?></strong>
 <meter min="0" max="<?= max(1,$base,$value) ?>" value="<?= $value ?>" aria-label="<?= esc($title) ?>"></meter></div>
<?php };
$areaNames=array_column(require __DIR__.'/provinces.php',1,0);
?>
<div class="public-live-metrics staff-data-metrics">
 <?php foreach ($cards as $key=>[$title,$icon,$baseKey,$basis]): ?>
 <div class="activity-tile">
  <button type="button" aria-haspopup="dialog" aria-controls="stats-<?= $key ?>">
   <span class="iconbox"><?= workspaceIcon($icon) ?></span>
   <span><?= esc($title) ?><strong><?= number_format($activityCounts[$key]) ?></strong>
    <small><?= $percent($activityCounts[$key],$activityCounts[$baseKey]) ?> <?= $basis ?></small>
   </span>
   <?= workspaceIcon('next') ?>
  </button>
 </div>
 <?php endforeach; ?>
</div>
<?php foreach ($cards as $key=>[$title,$icon,$baseKey,$basis]):
 $n=$activityCounts[$key]; $base=$activityCounts[$baseKey]; ?>
<dialog id="stats-<?= $key ?>" class="booking-settings-dialog activity-dialog" aria-labelledby="title-<?= $key ?>" closedby="any">
 <div class="booking-settings-heading">
  <h2 id="title-<?= $key ?>"><?= workspaceIcon($icon) ?> <?= esc($title) ?></h2>
  <form method="dialog"><button class="action" aria-label="ปิด" autofocus><?= workspaceIcon('close') ?></button></form>
 </div>
 <p><?= esc($scopeName) ?> · <?= esc($activityPeriodLabel) ?> · <?= $sampleMode?'ข้อมูลจำลอง':'ข้อมูลจากระบบ' ?></p>
 <div class="activity-result"><strong><?= number_format($n) ?> รอบ</strong> <?= $percent($n,$base) ?> <?= $basis ?> (<?= number_format($base) ?> รอบ)</div>
 <?php if (!$n): ?>
  <p>ไม่พบรอบที่<?= esc($title) ?>ในช่วงและพื้นที่ที่เลือก</p>
 <?php elseif ($key==='start'): ?>
  <?php $bar('ทำรอบแรกครบ',$activityCounts['first'],$n); $bar('ยังทำรอบแรกไม่ครบ',max(0,$n-$activityCounts['first']),$n); ?>
  <p>นับตามวันที่เริ่มประเมิน คนเดียวอาจเริ่มได้หลายรอบ</p>
 <?php elseif ($key==='first' || $key==='review_done'): ?>
  <h3><?= $key==='first'?'ระดับความเสี่ยงรอบแรก':'ระดับความเสี่ยงหลังทบทวน' ?></h3>
  <?php foreach ($riskLabels as $band=>$name) $bar($name,$activity['outcomes'][$key][$band]??0,$n); ?>
  <?php if ($key==='review_done'): ?>
   <h3>เปรียบเทียบในรอบเดียวกัน</h3>
   <?php $paired=$changed=0;
   foreach (($activity['pairs']??[]) as $before=>$levels) foreach ($levels as $after=>$qty) {
       $paired+=$qty;
       if ($before!==$after) $changed+=$qty;
   }
   if ($paired): ?>
    <p>ระดับเปลี่ยน <?= number_format($changed) ?> รอบ · ระดับเดิม <?= number_format($paired-$changed) ?> รอบ</p>
    <table><thead><tr><th>รอบแรก</th><th>หลังทบทวน</th><th>รอบ</th></tr></thead><tbody>
    <?php foreach ($activity['pairs'] as $before=>$levels): foreach ($levels as $after=>$qty): ?>
     <tr><td><?= esc($riskLabels[$before]??'ไม่ระบุ') ?></td><td><?= esc($riskLabels[$after]??'ไม่ระบุ') ?></td><td><?= number_format($qty) ?></td></tr>
    <?php endforeach; endforeach; ?>
    </tbody></table>
   <?php endif; if ($paired<$n): ?><p>ไม่มีข้อมูลจับคู่ก่อนและหลัง <?= number_format($n-$paired) ?> รอบ</p><?php endif; ?>
  <?php endif; ?>
 <?php else: ?>
  <p>นับการเปิดหน้าค้นหาครั้งเดียวต่อรอบ ยอดนี้ไม่ยืนยันว่ามีการจองหรือติดต่อกลับ</p>
  <?php if (!$sampleMode): ?>
   <p>พบการส่งคำขอติดต่อกลับในรอบที่เปิดค้นหา <strong><?= number_format(array_sum(array_column($activity['period']??[],'callbacks'))) ?> รอบ</strong> สถิตินี้ไม่ได้บันทึกยอดขอนัดตรวจแยกตามรอบ</p>
  <?php endif; ?>
  <?php $bar('เปิดค้นหาสถานบริการ',$n,$base); $bar('ไม่ได้เปิดค้นหา',max(0,$base-$n),$base); ?>
 <?php endif; ?>
 <?php if ($n && in_array($key,['start','directory'],true)):
  $field=$key==='start'?'total':'searched';
  if ($sampleMode): ?><p>ข้อมูลจำลองมีเฉพาะยอดรวมตามตัวกรอง</p>
  <?php else: foreach (['period'=>str_ends_with($activityMonth,'-all')?'เดือน':'วันที่','province'=>'จังหวัด'] as $group=>$heading): ?>
   <details <?= $group==='period'?'open':'' ?>><summary>แยกตาม<?= $heading ?>ที่เริ่มประเมิน</summary>
    <table><thead><tr><th><?= $heading ?></th><th>รอบ</th><th>สัดส่วน</th></tr></thead><tbody>
    <?php foreach ($activity[$group]??[] as $index=>$row):
     if (!$row[$field]) continue;
     $itemName=$group==='province'?($areaNames[$index]??'ไม่ระบุจังหวัด'):(strlen($index)===7?workspaceThaiMonth($index):workspaceThaiShortDate($index)); ?>
     <tr><td><?= esc($itemName) ?></td><td><?= number_format($row[$field]) ?></td><td><?= $percent($row[$field],$n) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
   </details>
  <?php endforeach; endif; endif; ?>
</dialog>
<?php endforeach; ?>
<script>
document.querySelectorAll('.activity-tile button').forEach(button=>{
 const dialog=document.getElementById(button.getAttribute('aria-controls'));
 button.addEventListener('click',()=>{dialog.showModal();dialog.scrollTop=0;});
 dialog.addEventListener('click',event=>{
  if(event.target!==dialog)return;
  const r=dialog.getBoundingClientRect();
  if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();
 });
});
</script>
