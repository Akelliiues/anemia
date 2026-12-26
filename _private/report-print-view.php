<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
$provinceDocument=$view==='reports';
$reportTitle=match ($view) {
    'reports'=>'รายงานผลการคัดกรองและการส่งต่อรายจังหวัด',
    'activity'=>'รายงานสถิติการทำแบบประเมิน',
    'programme-report'=>'รายงานผลการเรียนรู้และกิจกรรม 12 สัปดาห์',
    default=>'รายงานผลการประเมินการใช้งาน',
};
$period=match ($view) {'reports'=>$reportMonth,'activity'=>$activityMonth,'programme-report'=>'',default=>$evaluationMonth};
$reportScope=$scopeName;
if (in_array($view,['evaluation','activity'],true) && !$region && $identity['role']!=='provincial_report') $reportScope='ทุกเขตและผู้ไม่ระบุจังหวัด';
?>
<!doctype html><html lang="th"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($reportTitle) ?> · Anemia Portal</title>
<link rel="stylesheet" href="report-print.css?v=7">
</head><body<?= $provinceDocument?' class="report-landscape"':'' ?>>
<div class="report-print-toolbar">
 <button type="button" aria-label="พิมพ์รายงาน" title="พิมพ์รายงาน" onclick="document.fonts.ready.then(()=>window.print())"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8V3h12v5M6 17H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6zM6 11h1"/></svg></button>
 <button type="button" aria-label="บันทึก PDF" title="บันทึก PDF" data-report-pdf><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM13 2v7h7M12 12v6m-3-3 3 3 3-3"/></svg></button>
 <p id="report-pdf-hint" role="status" hidden></p>
</div>
<main class="report-paper">
 <header class="report-paper-header">
  <h1><?= esc($reportTitle) ?></h1>
  <p>พื้นที่ <?= esc($reportScope) ?><?php if ($view!=='programme-report'): ?> · ช่วงเวลา <?= esc(match ($view) {'reports'=>anemiaProvincePeriodLabel($period),'activity'=>$activityPeriodLabel,default=>$period?workspaceThaiMonth($period):'ทุกเดือน'}) ?><?php endif; ?></p>
  <?php if ($view==='evaluation'): ?><p>กลุ่มผู้ตอบ <?= esc(EVALUATION_AUDIENCES[$evaluationAudience]??'ทุกกลุ่ม') ?> · รุ่นแบบประเมิน <?= esc($selectedVersion) ?></p><?php endif; ?>
  <p>แหล่งข้อมูล <?= $sampleMode?'ข้อมูลจำลอง':'ข้อมูลจากระบบ' ?> · จัดทำ <?= esc(workspaceThaiShortDate(date('c')).' เวลา '.date('H:i').' น.') ?></p>
 </header>
 <?php if ($provinceDocument): ?>
  <table class="report-province-table">
   <thead>
    <tr><th rowspan="2" scope="col">จังหวัด</th><th colspan="6" scope="colgroup">การคัดกรอง (ครั้ง)</th><th colspan="4" scope="colgroup">การส่งต่อ (คำขอ)</th></tr>
    <tr><?php foreach (ANEMIA_PROVINCE_METRICS as $label): ?><th scope="col"><?= esc($label) ?></th><?php endforeach; ?></tr>
   </thead>
   <tbody><?php foreach ($provinceReport as $row): ?>
    <tr><th scope="row"><?= esc($row['name']) ?></th><?php foreach (ANEMIA_PROVINCE_METRICS as $key=>$_): ?><td><?= number_format((int)$row[$key]) ?></td><?php endforeach; ?></tr>
   <?php endforeach; ?>
   <?php if (!$provinceReport): ?><tr><td colspan="11">ไม่มีจังหวัดในขอบเขตที่เลือก</td></tr><?php endif; ?></tbody>
   <?php if ($provinceReport): ?><tfoot><tr><th scope="row">รวมพื้นที่ที่เลือก</th>
    <?php foreach (ANEMIA_PROVINCE_METRICS as $key=>$_): ?><td><?= number_format(array_sum(array_column($provinceReport,$key))) ?></td><?php endforeach; ?>
   </tr></tfoot><?php endif; ?>
  </table>
  <p class="report-note">ผลคัดกรองนับตามเดือนที่เริ่มและจังหวัดที่ผู้ใช้ระบุ ผลส่งต่อนับตามเดือนที่ส่งคำขอและจังหวัดของหน่วยบริการในทะเบียน โดยแสดงผลติดตามล่าสุดของคำขอในเดือนนั้น ยอดทั้งสองส่วนมาจากคนละชุดข้อมูล</p>
 <?php elseif ($view==='activity'): ?>
  <h2>ภาพรวม · <?= esc($activityVersions[$activityEdition]) ?></h2>
  <?php if ($comparison) require __DIR__.'/activity-comparison.php'; ?>
  <?php if (!$sampleMode): ?>
   <table><thead><tr><th>หลังเปิดค้นหา</th><th>เบอร์ไม่ซ้ำ</th><th>รอบ</th><th>คำขอ</th></tr></thead><tbody>
   <?php foreach (['appointment'=>'ขอนัดตรวจ','callback'=>'ฝากเบอร์ติดต่อกลับ'] as $kind=>$name): ?>
    <tr><th><?= esc($name) ?></th><?php foreach (['phones','rounds','requests'] as $field): ?><td><?= number_format($activity['requests'][$kind][$field]??0) ?></td><?php endforeach; ?></tr>
   <?php endforeach; ?>
   </tbody></table>
  <?php endif; ?>
  <table><thead><tr><th>ขั้นตอน</th><th>จำนวนครั้ง</th></tr></thead><tbody>
   <?php foreach (['start'=>'เริ่มประเมิน','first'=>'ทำรอบแรกครบ','review_done'=>'ทบทวนแล้ว','directory'=>'เปิดค้นหาสถานบริการ'] as $key=>$label): ?>
    <tr><th scope="row"><?= esc($label) ?></th><td><?= number_format((int)$activity['counts'][$key]) ?></td></tr>
   <?php endforeach; ?>
  </tbody></table>
  <h2>จำนวนรอบที่ตอบถึงแต่ละข้อ</h2>
  <table><thead><tr><th>ข้อ</th><th>จำนวนรอบ</th></tr></thead><tbody>
   <?php for ($step=1;isset($activity['counts']['step_'.$step]);$step++): ?>
    <tr><th scope="row"><?= $step ?></th><td><?= number_format((int)$activity['counts']['step_'.$step]) ?></td></tr>
   <?php endfor; ?>
  </tbody></table>
  <h2>ระดับผลก่อนและหลังทบทวน</h2>
  <table><thead><tr><th>ระดับผล</th><th>ครั้งแรก</th><th>หลังทบทวน</th></tr></thead><tbody>
   <?php foreach (['low'=>'ต่ำ','medium'=>'ปานกลาง','high'=>'สูง','unknown'=>'ยังสรุปไม่ได้'] as $key=>$label): ?>
    <tr><th scope="row"><?= esc($label) ?></th>
    <?php foreach (['first','review_done'] as $round):
        $count=(int)($activity['outcomes'][$round][$key]??0);
        $roundTotal=array_sum($activity['outcomes'][$round]??[]);
    ?>
     <td><?= number_format($count) ?><?= $roundTotal?' ('.number_format(100*$count/$roundTotal,1).'%)':'' ?></td>
    <?php endforeach; ?></tr>
   <?php endforeach; ?>
  </tbody></table>
 <?php elseif ($view==='programme-report'): ?>
  <h2>กิจกรรม 12 สัปดาห์ · รุ่นทั่วไป</h2>
  <table><thead><tr><th>เริ่มทำแบบประเมิน</th><th>ตอบครบทั้งสองครั้ง</th><th>เฉลี่ยก่อนเรียน</th><th>เฉลี่ยหลังเรียน</th></tr></thead><tbody><tr>
   <td><?= number_format((int)$programmeStats['started']) ?> คน</td><td><?= number_format((int)$programmeStats['paired']) ?> คน</td>
   <td><?= $programmeStats['before_mean']===null?'—':number_format((float)$programmeStats['before_mean'],1).'%' ?></td>
   <td><?= $programmeStats['after_mean']===null?'—':number_format((float)$programmeStats['after_mean'],1).'%' ?></td>
  </tr></tbody></table>
  <h2>ความคืบหน้ารายสัปดาห์</h2>
  <table><thead><tr><th>สัปดาห์</th><th>กิจกรรม</th><th>รุ่นทั่วไป (คน)</th><th>กิจกรรมโรงเรียน (คน)</th></tr></thead><tbody>
   <?php foreach (anemiaProgrammeWeeks() as $week=>[$title]): ?>
    <tr><th scope="row"><?= $week ?></th><td><?= esc($title) ?></td><td><?= number_format((int)($programmeProgress[$week]??0)) ?></td><td><?= $schoolProgress===null?'—':number_format($schoolProgress[$week]??0) ?></td></tr>
   <?php endforeach; ?>
  </tbody></table>
  <p class="report-note">ยอดกิจกรรมโรงเรียนนับผู้เรียนไม่ซ้ำในแต่ละสัปดาห์ ส่วนยอดรุ่นทั่วไปเป็นยอดรวมจากระบบ</p>
 <?php else:
  $total=(int)$evaluation['overall']['n'];
  $average=$total?number_format((float)$evaluation['overall']['average'],2):'—';
  $satisfied=$total?number_format((int)$evaluation['overall']['satisfied']*100/$total,1).'%':'—';
 ?>
  <h2>ภาพรวม</h2>
  <table><thead><tr><th>แบบประเมินที่ส่งแล้ว</th><th>เฉลี่ย / 5</th><th>S.D.</th><th>คะแนนระดับมากขึ้นไป</th></tr></thead>
   <tbody><tr><td><?= number_format($total) ?></td><td><?= esc($average) ?></td><td><?= isset($evaluation['overall']['sd'])?number_format((float)$evaluation['overall']['sd'],2):'—' ?></td><td><?= esc($satisfied) ?></td></tr></tbody>
  </table>
  <h2>คะแนนแยกตามด้าน</h2>
  <table><thead><tr><th>ด้าน</th><th>แบบประเมินที่ให้คะแนน</th><th>จำนวนข้อที่ให้คะแนน</th><th>เฉลี่ย / 5</th><th>S.D.</th></tr></thead>
   <tbody><?php foreach (EVALUATION_DOMAINS as $key=>$label): $item=$evaluation['domains'][$key]??null; ?>
    <tr><th scope="row"><?= esc($label) ?></th><td><?= (int)($item['respondents']??0) ?></td><td><?= (int)($item['n']??0) ?></td><td><?= $item?number_format((float)$item['average'],2):'—' ?></td><td><?= isset($item['sd'])?number_format((float)$item['sd'],2):'—' ?></td></tr>
   <?php endforeach; ?></tbody>
  </table>
  <p class="report-note">คะแนนรายด้านเว้นข้อที่ผู้ตอบเลือกว่ายังไม่ได้ใช้ และเว้นค่า S.D. เมื่อมีคะแนนน้อยกว่า 2 แบบ</p>
  <h2>เรื่องที่อยากให้ปรับ</h2>
  <table><thead><tr><th>เรื่อง (เลือกได้มากกว่าหนึ่งเรื่อง)</th><th>จำนวนแบบประเมินที่เลือก</th></tr></thead>
   <tbody><?php foreach(EVALUATION_TOPICS as $key=>$label): ?><tr><th scope="row"><?= esc($label) ?></th><td><?= (int)($evaluation['topics'][$key]??0) ?></td></tr><?php endforeach; ?></tbody>
  </table>
  <h2>ข้อเสนอแนะเพิ่มเติม</h2>
  <?php $comments=$sampleMode?['อยากให้หน้าผลประเมินสรุปขั้นตอนถัดไปให้เห็นทันที','อยากให้ค้นหาบทความตามเรื่องที่สนใจได้ง่ายขึ้น']:($evaluation['comments']??[]); ?>
  <?php if ($comments): ?><ul><?php foreach ($comments as $comment): ?><li><?= esc($comment) ?></li><?php endforeach; ?></ul>
  <?php else: ?><p>ยังไม่มีข้อเสนอแนะเพิ่มเติมในตัวกรองนี้</p><?php endif; ?>
 <?php endif; ?>
<footer class="report-paper-footer">
  <img src="portal-heart-clear.png" alt="" width="29" height="29">
  <div><p>Anemia Portal</p><p>ศูนย์อนามัยที่ ๑๐ จังหวัดอุบลราชธานี</p></div>
 </footer>
 </main><script src="report-pdf/download.js?v=4"></script></body></html>
