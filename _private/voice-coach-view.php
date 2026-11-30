<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
$query=$db->prepare('SELECT v.edition,v.display_text,v.audio IS NOT NULL AS has_audio,v.updated_by,v.updated_at,m.video_url,m.video_position,m.audio_position FROM anemia_voice_coach v LEFT JOIN anemia_knowledge_media m ON m.slot=v.slot AND m.edition=v.edition WHERE v.slot=?');
$query->execute([$slot]);
$editions=array_column($query->fetchAll(PDO::FETCH_ASSOC),null,'edition');
$draft=$editions['draft']??null;
$published=$editions['published']??null;
$example=anemiaVoiceExamples()[$slot];
$articles=anemiaVoiceArticles();
$slots=anemiaVoiceSlots();
$group=$slot==='home'?'home':(isset($articles[$slot])?'knowledge':'results');
$mediaPositions=['start'=>'ก่อนเนื้อหา','middle'=>'ระหว่างเนื้อหากับข้อแนะนำ','end'=>'ท้ายบทความ'];
$resultLabels=['low'=>'ดูแลต่อเนื่อง','medium'=>'มีบางเรื่องให้ดูเพิ่ม','high'=>'แนะนำให้ตรวจเพิ่ม','unknown'=>'ข้อมูลยังไม่พอสรุป'];
?>
<section class="card voice-coach-admin">
 <nav class="voice-coach-tabs" aria-label="หมวด Voice Coach">
  <?php foreach (['home'=>['หน้าหลัก','home','home'],'results'=>['ผลประเมิน','low','ready'],'knowledge'=>['คลังความรู้',array_key_first($articles),'book']] as $key=>[$label,$first,$icon]): ?>
   <a href="dashboard.php?view=voice-coach&amp;slot=<?= esc($group===$key?$slot:$first) ?>" <?= $group===$key?'aria-current="page"':'' ?>><?= workspaceIcon($icon) ?> <?= esc($label) ?></a>
  <?php endforeach; ?>
 </nav>
 <?php if ($group==='results'): ?>
 <nav class="voice-coach-topics" aria-label="เลือกผลประเมิน">
  <?php foreach ($resultLabels as $key=>$label): ?>
   <a href="dashboard.php?view=voice-coach&amp;slot=<?= esc($key) ?>" <?= $slot===$key?'aria-current="page"':'' ?>><?= esc($label) ?></a>
  <?php endforeach; ?>
 </nav>
 <?php elseif ($group==='knowledge'):
  $categories=[];
  foreach ($articles as $key=>[$title,,$category]) $categories[$category][$key]=$title;
 ?>
 <form method="get" class="network-form voice-article-picker">
  <input type="hidden" name="view" value="voice-coach">
  <label>บทความ<select name="slot">
   <?php foreach ($categories as $category=>$topics): ?><optgroup label="<?= esc($category) ?>">
    <?php foreach ($topics as $key=>$title): ?><option value="<?= esc($key) ?>" <?= $slot===$key?'selected':'' ?>><?= esc($title) ?></option><?php endforeach; ?>
   </optgroup><?php endforeach; ?>
  </select></label>
  <button type="submit" class="action"><?= workspaceIcon('book') ?> เปิดบทความ</button>
 </form>
 <?php endif; ?>
 <h2 class="voice-coach-slot-heading"><?= esc($slots[$slot]) ?></h2>
 <?php if ($voiceNotice!==''): ?><p class="notice" role="status"><?= esc($voiceNotice) ?></p><?php endif; ?>
 <div class="voice-coach-editor">
  <section>
   <h2><?= workspaceIcon('edit') ?> ฉบับร่าง</h2>
   <form method="post" enctype="multipart/form-data" class="network-form">
    <input type="hidden" name="csrf" value="<?= esc($token) ?>">
    <label>ข้อความที่แสดง<textarea name="display_text" rows="5" maxlength="1500" required><?= esc($draft['display_text']??$published['display_text']??$example) ?></textarea></label>
    <label>ไฟล์เสียง MP3 (ไม่เกิน 2 MB)<input type="file" name="audio" accept="audio/mpeg,.mp3"></label>
    <?php if (!empty($draft['has_audio'])): ?>
     <audio controls preload="none" src="dashboard.php?view=voice-coach&amp;slot=<?= esc($slot) ?>&amp;draft_audio=1" aria-label="ฟังไฟล์ฉบับร่าง"></audio>
     <label><span><input type="checkbox" name="remove_audio" value="1"> นำเสียงออกจากฉบับร่าง</span></label>
    <?php endif; ?>
    <?php if ($group==='knowledge'): ?>
    <fieldset class="voice-knowledge-media">
     <legend>สื่อประกอบบทความ</legend>
     <label>ลิงก์วิดีโอ MP4<input type="text" name="video_url" maxlength="2048" value="<?= esc($draft['video_url']??$published['video_url']??'') ?>" placeholder="12weeks/week_01.mp4"><small>ใช้ลิงก์ HTTPS หรือพาธไฟล์ในระบบ เว้นว่างเพื่อนำวิดีโอออก</small></label>
     <?php foreach (['video_position'=>['ตำแหน่งวิดีโอ','middle'],'audio_position'=>['ตำแหน่งเสียง','end']] as $field=>[$label,$default]): ?>
     <label><?= esc($label) ?><select name="<?= esc($field) ?>">
      <?php foreach ($mediaPositions as $position=>$caption): ?><option value="<?= esc($position) ?>" <?= ($draft[$field]??$published[$field]??$default)===$position?'selected':'' ?>><?= esc($caption) ?></option><?php endforeach; ?>
     </select></label>
     <?php endforeach; ?>
     <?php if (!empty($draft['video_url'])): ?><video controls preload="none" playsinline src="<?= esc($draft['video_url']) ?>" aria-label="ตัวอย่างวิดีโอฉบับร่าง"></video><?php endif; ?>
    </fieldset>
    <?php endif; ?>
    <button class="action" name="voice_action" value="save"><?= workspaceIcon('save') ?> บันทึกฉบับร่าง</button>
   </form>
   <?php if ($draft): ?>
    <form method="post" class="actions">
     <input type="hidden" name="csrf" value="<?= esc($token) ?>">
     <button class="action primary" name="voice_action" value="publish"><?= workspaceIcon('send') ?> เผยแพร่ฉบับร่างที่บันทึกแล้ว</button>
    </form>
   <?php endif; ?>
  </section>
  <section>
   <h2><?= workspaceIcon('ready') ?> ฉบับเผยแพร่</h2>
   <?php if ($published): ?>
    <p class="voice-coach-copy"><?= esc($published['display_text']) ?></p>
    <?php if ($published['has_audio']): ?><audio controls preload="none" src="voice-coach.php?audio=<?= esc($slot) ?>" aria-label="ฟังเสียงที่เผยแพร่"></audio>
    <?php else: ?><p class="notice">แสดงข้อความอย่างเดียว</p><?php endif; ?>
    <?php if (!empty($published['video_url'])): ?>
     <p class="notice">ตำแหน่งวิดีโอ <?= esc($mediaPositions[$published['video_position']]??$mediaPositions['middle']) ?></p>
     <video class="knowledge-article-video" controls preload="none" playsinline src="<?= esc($published['video_url']) ?>" aria-label="วิดีโอที่เผยแพร่"></video>
    <?php endif; ?>
    <p class="notice">เผยแพร่ <?= esc(workspaceThaiShortDate($published['updated_at'])) ?> โดย <?= esc($published['updated_by']) ?></p>
    <details><summary>ดูข้อความตัวอย่างเดิม</summary><p class="voice-coach-copy"><?= esc($example) ?></p></details>
   <?php else: ?>
    <p class="notice">หน้าบ้านใช้ข้อความเดิมจนกว่าจะมีฉบับเผยแพร่</p>
    <p class="voice-coach-copy"><?= esc($example) ?></p>
   <?php endif; ?>
  </section>
 </div>
</section>
