<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }
$query=$db->prepare('SELECT v.edition,v.display_text,v.audio IS NOT NULL AS has_audio,v.updated_by,v.updated_at,m.video_url,m.video_position,m.audio_position,w.title,w.summary,w.activity FROM anemia_voice_coach v LEFT JOIN anemia_knowledge_media m ON m.slot=v.slot AND m.edition=v.edition LEFT JOIN anemia_programme_copy w ON w.slot=v.slot AND w.edition=v.edition WHERE v.slot=?');
$query->execute([$slot]);
$editions=array_column($query->fetchAll(PDO::FETCH_ASSOC),null,'edition');
$draft=$editions['draft']??null;
$published=$editions['published']??null;
$example=anemiaVoiceExamples()[$slot];
$articles=anemiaVoiceArticles();
$slots=anemiaVoiceSlots();
$programmeSlots=anemiaVoiceProgrammeSlots();
$group=$slot==='home'?'home':(isset($articles[$slot])?'knowledge':(isset($programmeSlots[$slot])?'programme':'results'));
if ($group==='programme') {
    $programmeCopy=anemiaVoiceProgrammeDefaults($slot);
    $programmeFields=['title'=>'หัวข้อบทเรียน','summary'=>'สรุปบทเรียน','activity'=>'ลองทำ'];
}
$mediaPositions=$group==='programme'?['start'=>'ก่อนสรุปบทเรียน','middle'=>'ระหว่างสรุปกับลองทำ','end'=>'หลังลองทำ']:['start'=>'ก่อนเนื้อหา','middle'=>'ระหว่างเนื้อหากับข้อแนะนำ','end'=>'ท้ายบทความ'];
$resultLabels=['low'=>'ดูแลต่อเนื่อง','medium'=>'มีบางเรื่องให้ดูเพิ่ม','high'=>'แนะนำให้ตรวจเพิ่ม','unknown'=>'ข้อมูลยังไม่พอสรุป'];
?>
<section class="card voice-coach-admin">
 <nav class="voice-coach-tabs" aria-label="หมวด Voice Coach">
  <?php foreach (['home'=>['หน้าหลัก','home','home'],'results'=>['ผลประเมิน','low','ready'],'knowledge'=>['คลังความรู้',array_key_first($articles),'book'],'programme'=>['กิจกรรม 12 สัปดาห์',array_key_first($programmeSlots),'calendar']] as $key=>[$label,$first,$icon]): ?>
   <a href="dashboard.php?view=voice-coach&amp;slot=<?= esc($group===$key?$slot:$first) ?>" <?= $group===$key?'aria-current="page"':'' ?>><?= workspaceIcon($icon) ?> <?= esc($label) ?></a>
  <?php endforeach; ?>
 </nav>
 <?php if ($group==='results'): ?>
 <nav class="voice-coach-topics" aria-label="เลือกผลประเมิน">
  <?php foreach ($resultLabels as $key=>$label): ?>
   <a href="dashboard.php?view=voice-coach&amp;slot=<?= esc($key) ?>" <?= $slot===$key?'aria-current="page"':'' ?>><?= esc($label) ?></a>
  <?php endforeach; ?>
 </nav>
 <?php elseif ($group==='programme'): ?>
 <form method="get" class="network-form voice-article-picker">
  <input type="hidden" name="view" value="voice-coach">
  <label>หัวข้อประจำสัปดาห์<select name="slot">
   <?php foreach ($programmeSlots as $key=>[$label]): ?>
    <option value="<?= esc($key) ?>" <?= $slot===$key?'selected':'' ?>><?= esc($label) ?></option>
   <?php endforeach; ?>
  </select></label>
  <button type="submit" class="action"><?= workspaceIcon('book') ?> เปิดหัวข้อ</button>
 </form>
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
   <form id="voice-draft-form" method="post" enctype="multipart/form-data" class="network-form">
    <input type="hidden" name="csrf" value="<?= esc($token) ?>">
    <?php if ($group==='programme'): ?>
     <?php foreach ($programmeFields as $field=>$label):
      $value=$draft[$field]??$published[$field]??$programmeCopy[$field]; ?>
      <label><?= esc($label) ?>
       <?php if ($field==='title'): ?>
        <input name="programme_title" value="<?= esc($value) ?>" maxlength="160" required>
       <?php else: ?>
        <textarea name="programme_<?= esc($field) ?>" rows="<?= $field==='summary'?5:2 ?>" maxlength="<?= $field==='summary'?3000:1500 ?>" required><?= esc($value) ?></textarea>
       <?php endif; ?>
      </label>
     <?php endforeach; ?>
    <?php endif; ?>
    <label><?= $group==='programme'?'ข้อความประกอบ Voice Coach':'ข้อความที่แสดง' ?><textarea name="display_text" rows="5" maxlength="1500" required><?= esc($draft['display_text']??$published['display_text']??$example) ?></textarea></label>
    <label><span class="voice-field-title"><?= workspaceIcon('sound') ?> ไฟล์เสียง MP3 (ไม่เกิน 2 MB)</span><input type="file" name="audio" accept="audio/mpeg,.mp3"></label>
    <?php if (!empty($draft['has_audio'])): ?>
     <div class="voice-draft-audio">
      <audio controls preload="none" src="dashboard.php?view=voice-coach&amp;slot=<?= esc($slot) ?>&amp;draft_audio=1" aria-label="ฟังไฟล์ฉบับร่าง"></audio>
      <label class="voice-media-choice" title="นำเสียงออกจากฉบับร่างเมื่อบันทึก">
       <input type="checkbox" name="remove_audio" value="1" aria-label="นำเสียงออกจากฉบับร่างเมื่อบันทึก">
       <span class="voice-media-button voice-remove-audio" aria-hidden="true"><?= workspaceIcon('trash') ?></span>
      </label>
     </div>
     <small class="voice-audio-pending">เสียงเดิมยังใช้ได้จนกว่าจะบันทึกฉบับร่าง</small>
    <?php endif; ?>
    <?php if (anemiaVoiceSupportsVideo($slot)): ?>
    <fieldset class="voice-knowledge-media">
     <legend><?= $group==='programme'?'สื่อประกอบบทเรียน':'สื่อประกอบบทความ' ?></legend>
     <?php
      $draftVideo=$draft['video_url']??$published['video_url']??anemiaVoiceDefaultVideo($slot);
      $uploadedVideo=anemiaKnowledgeVideoPath($draftVideo)!==null;
      $videoSource=$uploadedVideo?'upload':($draftVideo!==''?'link':'none');
     ?>
     <fieldset class="voice-video-source">
      <legend><span class="voice-field-title"><?= workspaceIcon('video') ?> แหล่งวิดีโอ</span></legend>
      <div class="voice-video-options">
       <?php foreach (['none'=>['ไม่มีวิดีโอ','close'],'link'=>['แนบลิงก์','link'],'upload'=>['อัปโหลด MP4','upload']] as $source=>[$label,$icon]): ?>
        <label class="voice-media-choice">
         <input type="radio" name="video_source" value="<?= esc($source) ?>" <?= $videoSource===$source?'checked':'' ?>>
         <span class="voice-media-button"><?= workspaceIcon($icon) ?> <span><?= esc($label) ?></span></span>
        </label>
       <?php endforeach; ?>
      </div>
     </fieldset>
     <label class="voice-video-link"><span class="voice-field-title"><?= workspaceIcon('video') ?> ลิงก์วิดีโอ MP4</span><input type="text" name="video_url" maxlength="2048" value="<?= esc($uploadedVideo?'':$draftVideo) ?>" placeholder="12weeks/week_01.mp4"><small>ใช้ลิงก์ HTTPS โดยตรงหรือพาธไฟล์ในระบบ</small></label>
     <label class="voice-video-upload"><span class="voice-field-title"><?= workspaceIcon('video') ?> ไฟล์วิดีโอ MP4</span><input type="file" name="video_file" accept="video/mp4,.mp4"><small>ขนาดไม่เกิน 50 MB หรือตามข้อจำกัดของโฮสต์</small></label>
     <?php foreach (['video_position'=>['ตำแหน่งวิดีโอ',($slot==='week-1'?'start':'middle'),'video'],'audio_position'=>['ตำแหน่งเสียง',($group==='programme'?'middle':'end'),'sound']] as $field=>[$label,$default,$symbol]): ?>
     <fieldset class="voice-position-picker <?= $field==='video_position'?'voice-video-position':'' ?>">
      <legend><span class="voice-field-title"><?= workspaceIcon($symbol) ?> <?= esc($label) ?></span></legend>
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
     <?php if ($draftVideo!==''):
      $savedVideoUrl=$uploadedVideo
       ? (isset($draft['video_url'])?'dashboard.php?view=voice-coach&slot='.$slot.'&draft_video=1':'voice-coach.php?video='.$slot)
       : $draftVideo;
     ?>
      <video controls preload="none" playsinline src="<?= esc($savedVideoUrl) ?>" aria-label="วิดีโอที่บันทึกไว้"></video>
      <small class="voice-video-pending">วิดีโอเดิมยังใช้ได้จนกว่าจะบันทึกฉบับร่าง</small>
     <?php endif; ?>
    </fieldset>
    <?php endif; ?>
   </form>
   <div class="voice-editor-actions">
    <button type="submit" form="voice-draft-form" class="action" name="voice_action" value="save"><?= workspaceIcon('save') ?> บันทึกฉบับร่าง</button>
    <?php if ($draft): ?>
     <form method="post">
      <input type="hidden" name="csrf" value="<?= esc($token) ?>">
      <button type="submit" class="action primary" name="voice_action" value="publish" title="เผยแพร่ฉบับร่างที่บันทึกแล้ว"><?= workspaceIcon('send') ?> เผยแพร่</button>
     </form>
    <?php endif; ?>
   </div>
  </section>
  <section>
   <h2><?= workspaceIcon('ready') ?> ฉบับเผยแพร่</h2>
   <?php if ($group==='programme'):
    require_once __DIR__.'/programme-presentation.php';
    $week=(int)substr($slot,5);
    $renderPreview=static function(?array $edition,bool $isDraft)use($week,$slot): void {
        $video=$edition['video_url']??anemiaVoiceDefaultVideo($slot);
        $dashboardUrl='dashboard.php?view=voice-coach&slot='.$slot;
        if (anemiaKnowledgeVideoPath($video)!==null) {
            $video=$isDraft?$dashboardUrl.'&draft_video=1':'voice-coach.php?video='.$slot;
        }
        $audio=$isDraft?$dashboardUrl.'&draft_audio=1':null;
        programmeReviewCard($week,$edition,$video,$edition['video_position']??($week===1?'start':'middle'),$edition['audio_position']??'middle',null,$audio);
    };
   ?>
    <?php if ($draft): ?>
     <details class="notice">
      <summary>ดูตัวอย่างฉบับร่างที่บันทึกแล้ว</summary>
      <div class="participant-programme voice-programme-preview"><?php $renderPreview($draft,true); ?></div>
     </details>
    <?php endif; ?>
    <p class="notice">ตัวอย่างหน้าทบทวน · <?= $published?'ฉบับที่เผยแพร่':'เนื้อหาเริ่มต้น' ?></p>
    <div class="participant-programme voice-programme-preview"><?php $renderPreview($published,false); ?></div>
    <?php if ($published): ?><p class="notice">เผยแพร่ <?= esc(workspaceThaiShortDate($published['updated_at'])) ?> โดย <?= esc($published['updated_by']) ?></p><?php endif; ?>
   <?php elseif (in_array($group,['results','knowledge'],true)):
    $previewUrl='index.html?preview_voice='.rawurlencode($slot);
   ?>
    <p class="notice">ตัวอย่างหน้าบ้าน · <?= $published?'ฉบับที่เผยแพร่':'เนื้อหาเริ่มต้น' ?></p>
    <iframe class="voice-public-preview" src="<?= esc($previewUrl.'&edition=published') ?>" title="ตัวอย่างหน้าเว็บฉบับเผยแพร่" loading="lazy"></iframe>
    <?php if ($draft): ?>
     <details class="notice">
      <summary>ดูตัวอย่างฉบับร่างที่บันทึกแล้ว</summary>
      <iframe class="voice-public-preview" src="<?= esc($previewUrl.'&edition=draft') ?>" title="ตัวอย่างหน้าเว็บฉบับร่าง" loading="lazy"></iframe>
     </details>
    <?php endif; ?>
    <?php if ($published): ?><p class="notice">เผยแพร่ <?= esc(workspaceThaiShortDate($published['updated_at'])) ?> โดย <?= esc($published['updated_by']) ?></p><?php endif; ?>
   <?php elseif ($published): ?>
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
    <?php if ($group!=='programme'): ?><p class="voice-coach-copy"><?= esc($example) ?></p><?php endif; ?>
   <?php endif; ?>
  </section>
 </div>
</section>

<script>
 window.addEventListener('pageshow',event=>{
  if (!event.persisted) return;
  const form=document.getElementById('voice-draft-form');
  for (const input of form.querySelectorAll('[name="remove_audio"],[name="video_source"]')) {
   input.checked=input.defaultChecked;
  }
 });
</script>
