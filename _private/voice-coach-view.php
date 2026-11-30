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
 <?php if ($group==='knowledge'):
  $storageKey=anemiaKnowledgeVideoStorageKey($db);
 ?>
 <details class="card">
  <summary><?= workspaceIcon('file') ?> ตั้งค่าที่เก็บวิดีโอ MP4</summary>
  <p>เลือกพื้นที่สำหรับไฟล์ที่อัปโหลดใหม่ ไฟล์เดิมยังเปิดได้จากพื้นที่เดิมที่โฮสต์ลงทะเบียนไว้</p>
  <form method="post" class="network-form">
   <input type="hidden" name="csrf" value="<?= esc($token) ?>">
   <label>พื้นที่จัดเก็บ<select name="storage_key" required>
    <?php if (!isset(anemiaKnowledgeVideoRoots()[$storageKey])): ?><option value="" selected disabled>พื้นที่เดิมไม่อยู่ในรายการของโฮสต์</option><?php endif; ?>
    <?php foreach (anemiaKnowledgeVideoRoots() as $key=>$path): ?>
     <option value="<?= esc($key) ?>" <?= $storageKey===$key?'selected':'' ?>><?= esc(($key==='default'?'ค่าเริ่มต้น':$key).' · '.$path) ?></option>
    <?php endforeach; ?>
   </select></label>
   <small>ผู้ดูแลโฮสต์เพิ่มพื้นที่นอกโฟลเดอร์เว็บผ่าน ANEMIA_KNOWLEDGE_VIDEO_ROOTS</small>
   <button class="action" name="voice_action" value="video-storage"><?= workspaceIcon('save') ?> บันทึกที่เก็บวิดีโอ</button>
  </form>
 </details>
 <?php endif; ?>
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
     <?php
      $draftVideo=$draft['video_url']??$published['video_url']??'';
      $uploadedVideo=anemiaKnowledgeVideoPath($draftVideo)!==null;
      $videoSource=$uploadedVideo?'upload':($draftVideo!==''?'link':'none');
     ?>
     <fieldset class="voice-video-source">
      <legend>แหล่งวิดีโอ</legend>
      <?php foreach (['none'=>'ไม่มีวิดีโอ','link'=>'แนบลิงก์','upload'=>'อัปโหลด MP4'] as $source=>$label): ?>
       <label><input type="radio" name="video_source" value="<?= esc($source) ?>" <?= $videoSource===$source?'checked':'' ?>><?= esc($label) ?></label>
      <?php endforeach; ?>
     </fieldset>
     <label class="voice-video-link">ลิงก์วิดีโอ MP4<input type="text" name="video_url" maxlength="2048" value="<?= esc($uploadedVideo?'':$draftVideo) ?>" placeholder="12weeks/week_01.mp4"><small>ใช้ลิงก์ HTTPS โดยตรงหรือพาธไฟล์ในระบบ</small></label>
     <label class="voice-video-upload">ไฟล์ MP4<input type="file" name="video_file" accept="video/mp4,.mp4"><small><?= $uploadedVideo?'มีไฟล์อยู่แล้ว เลือกไฟล์ใหม่เพื่อแทนที่':'ขนาดไม่เกิน 50 MB หรือตามข้อจำกัดของโฮสต์' ?></small></label>
     <?php foreach (['video_position'=>['ตำแหน่งวิดีโอ','middle','play'],'audio_position'=>['ตำแหน่งเสียง','end','sound']] as $field=>[$label,$default,$symbol]): ?>
     <fieldset class="voice-position-picker <?= $field==='video_position'?'voice-video-position':'' ?>">
      <legend><?= esc($label) ?></legend>
      <div class="voice-position-grid">
      <?php foreach ($mediaPositions as $position=>$caption): ?>
       <label class="voice-position-choice">
        <input type="radio" name="<?= esc($field) ?>" value="<?= esc($position) ?>" <?= ($draft[$field]??$published[$field]??$default)===$position?'checked':'' ?>>
        <span class="voice-position-card">
         <span class="voice-position-diagram" aria-hidden="true">
          <?php foreach (['start','middle','end'] as $block): ?>
           <?php if ($block===$position): ?><span class="voice-position-media"><?= workspaceIcon($symbol) ?></span><?php endif; ?>
           <?php if ($block!=='end'): ?><span class="voice-position-text"></span><?php endif; ?>
          <?php endforeach; ?>
         </span>
         <span><?= esc($caption) ?></span>
        </span>
       </label>
      <?php endforeach; ?>
      </div>
     </fieldset>
     <?php endforeach; ?>
     <?php if (!empty($draft['video_url'])): ?>
      <video controls preload="none" playsinline src="<?= esc($uploadedVideo?'dashboard.php?view=voice-coach&slot='.$slot.'&draft_video=1':$draft['video_url']) ?>" aria-label="ตัวอย่างวิดีโอฉบับร่าง"></video>
     <?php endif; ?>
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
     <video class="knowledge-article-video" controls preload="none" playsinline src="<?= esc(anemiaKnowledgeVideoPath($published['video_url'])?'voice-coach.php?video='.$slot:$published['video_url']) ?>" aria-label="วิดีโอที่เผยแพร่"></video>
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
