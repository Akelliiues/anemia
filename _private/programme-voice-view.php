<?php if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; } ?>
        <?php if ($weekVoice): ?>
         <section class="programme-reading">
          <h3><?= workspaceIcon('play') ?> Voice Coach ประจำสัปดาห์</h3>
          <p><?= programmeEscape($weekVoice['display_text']) ?></p>
          <?php if ($weekVoice['has_audio']): ?>
           <audio controls preload="none" src="voice-coach.php?audio=week-<?= $voiceWeek ?>" aria-label="ฟังคำแนะนำประจำสัปดาห์"></audio>
          <?php endif; ?>
         </section>
        <?php endif; ?>
