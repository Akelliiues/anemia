<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
        <?php if ($weekVideo!=='' && $videoPosition===$mediaPosition): ?>
 <div class="programme-media">
  <video class="programme-video" controls playsinline preload="none" src="<?= programmeEscape($weekVideo) ?>" aria-label="วิดีโอบทเรียน"></video>
  <?php if ($review===null && $voiceWeek===1): ?>
   <button type="button" class="programme-play" data-lesson-play hidden>
    <span class="programme-cells" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="programme-play-icon"><?= workspaceIcon('play') ?></span><strong>ดูคลิปบทเรียน</strong>
   </button>
  <?php endif; ?>
 </div>
 <?php if ($review===null && $voiceWeek===1): ?>
  <progress class="programme-watch" data-lesson-watch max="100" value="0" aria-label="สัดส่วนวิดีโอที่ดูแล้ว" hidden></progress>
 <?php endif; ?>
<?php endif; ?>
<?php if ($weekVoice && $audioPosition===$mediaPosition): ?>
         <section class="programme-reading">
          <h3 class="programme-voice-heading">
           <span class="programme-voice-icon<?= $weekVoice['has_audio']?' has-audio':'' ?>" aria-hidden="true"><?= workspaceIcon('sound') ?></span>
           Voice Coach ประจำสัปดาห์
          </h3>
          <p><?= programmeEscape($weekVoice['display_text']) ?></p>
          <?php if ($weekVoice['has_audio']): ?>
           <audio controls preload="none" src="<?= programmeEscape($audioUrl??("voice-coach.php?audio=week-".$voiceWeek)) ?>" aria-label="ฟังคำแนะนำประจำสัปดาห์"></audio>
          <?php endif; ?>
         </section>
        <?php endif; ?>
