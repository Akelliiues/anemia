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
 <div class="activity-sections" role="group" aria-label="เลือกข้อมูล"></div>
 <section data-part="ภาพรวม">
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
   </section><section data-part="ก่อนและหลัง">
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
  <?php if (!$sampleMode): ?>
   <?php foreach (['appointment'=>'ขอนัดตรวจ','callback'=>'ฝากเบอร์ติดต่อกลับ'] as $kind=>$label):
       $item=$activity['requests'][$kind]??[];
       $rounds=(int)($item['rounds']??0); ?>
    <div class="request-conversion">
     <strong><?= $label ?></strong><b><?= number_format($item['phones']??0) ?> เบอร์ไม่ซ้ำ</b>
     <small><?= number_format($item['requests']??0) ?> คำขอ · <?= number_format($rounds) ?> รอบ · <?= $percent($rounds,$n) ?> ของรอบที่เปิดค้นหา</small>
    </div>
   <?php endforeach; ?>
   <p>นับเบอร์ที่ยืนยัน OTP แยกแต่ละประเภท เบอร์เดียวอาจอยู่ทั้งสองกลุ่ม คำขอเดิมที่ไม่มีรหัสรอบจะไม่ถูกรวม</p>
  <?php else: ?>
   <p>ข้อมูลจำลองไม่มีคำขอที่เชื่อมกับรอบประเมิน</p>
  <?php endif; ?>
 <?php endif; ?>
 </section>
 <?php if ($n && !$sampleMode && in_array($key,['start','directory'],true)):
  $field=$key==='start'?'total':'searched';
  foreach (['period'=>str_ends_with($activityMonth,'-all')?'เดือน':'วันที่','province'=>'จังหวัด'] as $group=>$heading): ?>
   <section data-part="ราย<?= $heading==='วันที่'?'วัน':$heading ?>">
    <table><thead><tr><th><?= $heading ?></th><th>รอบ</th><th>สัดส่วน</th></tr></thead><tbody>
    <?php foreach ($activity[$group]??[] as $index=>$row):
     if (!$row[$field]) continue;
     $itemName=$group==='province'?($areaNames[$index]??'ไม่ระบุจังหวัด'):(strlen($index)===7?workspaceThaiMonth($index):workspaceThaiShortDate($index)); ?>
     <tr><td><?= esc($itemName) ?></td><td><?= number_format($row[$field]) ?></td><td><?= $percent($row[$field],$n) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
   </section>
  <?php endforeach; endif; ?>
 <div class="activity-pages">
  <button type="button" class="action" aria-label="หน้าก่อน">‹</button>
  <span aria-live="polite"></span>
  <button type="button" class="action" aria-label="หน้าถัดไป">›</button>
 </div>
</dialog>
<?php endforeach; ?>
<script>
document.querySelectorAll('.activity-tile button').forEach(button=>{
 const dialog=document.getElementById(button.getAttribute('aria-controls'));
 const parts=[...dialog.querySelectorAll('[data-part]')];
 const tabs=dialog.querySelector('.activity-sections'),pager=dialog.querySelector('.activity-pages');
 const [prev,next]=pager.querySelectorAll('button');
 let current=0,page=0,pages=[];
 function render(){
  const part=parts[current];
  const items=part.querySelectorAll('tbody tr');
  const visible=pages[page];
  if(items.length)items.forEach(row=>row.hidden=!visible.includes(row));
  else [...part.children].forEach(node=>node.hidden=!visible.includes(node));
  pager.hidden=pages.length===1;
  prev.disabled=page===0;
  next.disabled=page===pages.length-1;
  pager.querySelector('span').textContent='หน้า '+(page+1)+' / '+pages.length;
 }
 function layout(index){
  current=index;
  page=0;
  parts.forEach((part,i)=>part.hidden=i!==index);
  [...tabs.children].forEach((tab,i)=>tab.setAttribute('aria-pressed',String(i===index)));
  const part=parts[index],rows=[...part.querySelectorAll('tbody tr')];
  const items=rows.length?rows:[...part.children];
  items.forEach(node=>node.hidden=false);
  pager.hidden=true;
  pages=[[]];
  // Measure in the current font and viewport, reserving the footer only when needed.
  if(dialog.scrollHeight>dialog.clientHeight+1){
   pager.hidden=false;
   const heights=items.map(node=>{
    const style=getComputedStyle(node);
    return node.getBoundingClientRect().height+parseFloat(style.marginTop)+parseFloat(style.marginBottom);
   });
   items.forEach(node=>node.hidden=true);
   const available=parseFloat(getComputedStyle(dialog).maxHeight)-dialog.getBoundingClientRect().height-6;
   let used=0;
   items.forEach((node,i)=>{
    if(used && used+heights[i]>available){pages.push([]);used=0;}
    pages[pages.length-1].push(node);
    used+=heights[i];
   });
  }else pages=[items];
  render();
 }
 if(parts.length>1)parts.forEach((part,i)=>{
  const tab=document.createElement('button');
  tab.type='button';
  tab.textContent=part.dataset.part;
  tab.addEventListener('click',()=>layout(i));
  tabs.append(tab);
 });
 prev.onclick=()=>{if(page>0){page--;render();}};
 next.onclick=()=>{if(page+1<pages.length){page++;render();}};
 button.addEventListener('click',()=>{dialog.showModal();layout(0);});
 window.addEventListener('resize',()=>{if(dialog.open)layout(current);});
 document.fonts.ready.then(()=>{if(dialog.open)layout(current);});
 dialog.addEventListener('click',event=>{
  if(event.target!==dialog)return;
  const r=dialog.getBoundingClientRect();
  if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();
 });
});
</script>
