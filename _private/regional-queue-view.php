<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
<section class="card admin-report">
 <h2>คำขอใน<?= esc(zoneLabel((int)$identity['region'])) ?></h2>
 <form method="get" class="admin-filters hosted-filter-row">
  <input type="hidden" name="view" value="regional-queue">
  <label>ประเภทคำขอ<select name="kind">
   <?php foreach ([''=>'ทุกประเภท','appointment'=>'ขอนัดตรวจ','callback'=>'ขอติดต่อกลับ'] as $value=>$label): ?>
    <option value="<?= esc($value) ?>" <?= $value===$regionalKind?'selected':'' ?>><?= esc($label) ?></option>
   <?php endforeach; ?>
  </select></label>
  <label>สถานะคำขอ<select name="status">
   <?php foreach ([''=>'ทุกสถานะ']+ANEMIA_REQUEST_STATES as $value=>$label): ?>
    <option value="<?= esc($value) ?>" <?= $value===$regionalState?'selected':'' ?>><?= esc($label) ?></option>
   <?php endforeach; ?>
  </select></label>
  <button class="action" type="submit"><?= workspaceIcon('filter') ?> แสดงรายการ</button>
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
   <?php if (!$regionalQueue): ?><tr><td colspan="6">ไม่พบคำขอในเขตตามตัวกรองนี้</td></tr><?php endif; ?>
  </tbody>
 </table></div>
 <?php if ($regionalPage>1 || $regionalNext): ?>
 <nav class="actions" aria-label="หน้าในคิวคำขอ">
  <?php $pageUrl=static fn(int $page): string=>'dashboard.php?'.http_build_query(['view'=>'regional-queue','kind'=>$regionalKind,'status'=>$regionalState,'page'=>$page]); ?>
  <?php if ($regionalPage>1): ?><a class="action" href="<?= esc($pageUrl($regionalPage-1)) ?>">ก่อนหน้า</a><?php endif; ?>
  <span>หน้า <?= $regionalPage ?></span>
  <?php if ($regionalNext): ?><a class="action" href="<?= esc($pageUrl($regionalPage+1)) ?>">ถัดไป</a><?php endif; ?>
 </nav>
 <?php endif; ?>
</section>
