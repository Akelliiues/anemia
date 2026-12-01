<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
<section class="card admin-report">
 <h2><?= esc($regionalProvince!==''?'คำขอจังหวัด'.$regionalProvinces[$regionalProvince]:'ภาพรวมคำขอ · '.zoneLabel($regionalRegion)) ?></h2>
 <?php if ($regionalProvince===''): ?>
 <div class="tablewrap"><table class="admin-table regional-queue-summary">
  <thead><tr><th>จังหวัด</th><th>รอรับเรื่อง</th><th>เข้ารับบริการแล้ว</th><th>รอรับเรื่องที่ส่ง LINE ไม่สำเร็จ</th><th>รายการ</th></tr></thead>
  <tbody><?php foreach ($regionalProvinces as $code=>$name):
   $url='dashboard.php?'.http_build_query(['view'=>'regional-queue','province'=>$code]);
   $totals=$regionalSummary[$code]??[];
  ?>
   <tr><th scope="row"><?= esc($name) ?></th>
    <td><a href="<?= esc($url.'&status=pending') ?>" aria-label="<?= esc('ดูคำขอรอรับเรื่อง จังหวัด'.$name) ?>"><?= number_format((int)($totals['pending']??0)) ?></a></td>
    <td><a href="<?= esc($url.'&status=served') ?>" aria-label="<?= esc('ดูคำขอที่เข้ารับบริการแล้ว จังหวัด'.$name) ?>"><?= number_format((int)($totals['served']??0)) ?></a></td>
    <td><?php if ($regionalHasLine): ?><a href="<?= esc($url.'&status=pending&line=failed') ?>" aria-label="<?= esc('ดูคำขอที่ส่ง LINE ไม่สำเร็จ จังหวัด'.$name) ?>"><?= number_format((int)($totals['line_failed']??0)) ?></a><?php else: ?>—<?php endif; ?></td>
    <td><a class="action" href="<?= esc($url) ?>"><?= workspaceIcon('next') ?> ดูคำขอ</a></td>
   </tr>
  <?php endforeach; ?></tbody>
 </table></div>
 <?php else: ?>
 <form method="get" class="admin-filters hosted-filter-row">
  <input type="hidden" name="view" value="regional-queue">
  <?php if (!$regionalIsProvince): ?>
   <label>จังหวัด<select name="province">
    <?php foreach ($regionalProvinces as $code=>$name): ?><option value="<?= esc((string)$code) ?>" <?= (string)$code===$regionalProvince?'selected':'' ?>><?= esc($name) ?></option><?php endforeach; ?>
   </select></label>
  <?php endif; ?>
  <label>ประเภทคำขอ<select name="kind">
   <?php foreach ([''=>'ทุกประเภท','appointment'=>'ขอนัดตรวจ','callback'=>'ขอติดต่อกลับ'] as $value=>$label): ?>
    <option value="<?= esc($value) ?>" <?= $value===$regionalKind?'selected':'' ?>><?= esc($label) ?></option>
   <?php endforeach; ?>
  </select></label>
  <label>สถานะคำขอ<select name="status">
   <?php foreach ([''=>'ทุกสถานะ','served'=>'เคยเข้ารับบริการแล้ว']+ANEMIA_REQUEST_STATES as $value=>$label): ?>
    <option value="<?= esc($value) ?>" <?= $value===$regionalState?'selected':'' ?>><?= esc($label) ?></option>
   <?php endforeach; ?>
  </select></label>
  <?php if ($regionalHasLine): ?>
   <label>สถานะ LINE<select name="line">
    <option value="">ทุกสถานะ</option><option value="failed" <?= $regionalFailed?'selected':'' ?>>ส่งไม่สำเร็จ</option>
   </select></label>
  <?php endif; ?>
  <button class="action" type="submit"><?= workspaceIcon('filter') ?> แสดงรายการ</button>
  <?php if (!$regionalIsProvince): ?><a class="action" href="dashboard.php?view=regional-queue">ภาพรวมจังหวัด</a><?php endif; ?>
 </form>
 <div class="tablewrap"><table class="admin-table">
  <thead><tr><th>เวลาส่ง / เลขคำขอ</th><th>ประเภท</th><th>หน่วยที่เลือก</th><th>โรงพยาบาลประสาน</th><th>สถานะคำขอ</th><th>สถานะ LINE</th></tr></thead>
  <tbody>
   <?php foreach ($regionalQueue as $item): ?>
    <tr>
     <th scope="row"><?= esc(workspaceThaiShortDate($item['submitted_at'])) ?> <?= esc(substr($item['submitted_at'],11,5)) ?> น.<br><small><?= esc($item['receipt']) ?></small></th>
     <td><?= $item['request_kind']==='appointment'?'ขอนัดตรวจ':'ขอติดต่อกลับ' ?></td>
     <td><?= esc($item['facility']) ?><br><small><?= esc($item['code']) ?></small></td>
     <td><?= esc($item['hospital']??'ยังไม่พบแม่ข่าย') ?><?php if ($item['hospital_code']): ?><br><small><?= esc($item['hospital_code']) ?></small><?php endif; ?></td>
     <td><?= esc(ANEMIA_REQUEST_STATES[$item['state']]??'—') ?></td>
     <td><?= esc(['pending'=>'รอส่ง','sent'=>'LINE รับข้อความแล้ว','unrouted'=>'ยังไม่มีปลายทาง','failed'=>'ส่งไม่สำเร็จ','cancelled'=>'ยกเลิกการส่ง','paused'=>'พักแจ้งเตือน'][$item['line_status']??'']??'—') ?></td>
    </tr>
   <?php endforeach; ?>
   <?php if (!$regionalQueue): ?><tr><td colspan="6">ไม่พบคำขอในจังหวัดตามตัวกรองนี้</td></tr><?php endif; ?>
  </tbody>
 </table></div>
 <?php if ($regionalPage>1 || $regionalNext): ?>
 <nav class="actions" aria-label="หน้าในคิวคำขอ">
  <?php $pageUrl=static fn(int $page): string=>'dashboard.php?'.http_build_query(['view'=>'regional-queue','province'=>$regionalProvince,'kind'=>$regionalKind,'status'=>$regionalState,'line'=>$regionalFailed?'failed':'','page'=>$page]); ?>
  <?php if ($regionalPage>1): ?><a class="action" href="<?= esc($pageUrl($regionalPage-1)) ?>">ก่อนหน้า</a><?php endif; ?>
  <span>หน้า <?= $regionalPage ?></span>
  <?php if ($regionalNext): ?><a class="action" href="<?= esc($pageUrl($regionalPage+1)) ?>">ถัดไป</a><?php endif; ?>
 </nav>
 <?php endif; ?>
 <?php endif; ?>
</section>
