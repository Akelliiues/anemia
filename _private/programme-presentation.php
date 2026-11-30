<?php
if (!defined('ANEMIA_STAFF_BOOT')) { http_response_code(404); exit; }

function programmeEscape(string $value): string
{
    return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}

function programmeIllustration(int $week): void
{
    $descriptions=[
        1=>'นักเรียนเดินขึ้นบันไดข้างภาพประกอบเม็ดเลือดแดง',
        2=>'โทรศัพท์และแว่นขยายสำหรับตรวจที่มาของข้อความ',
        3=>'ขนมหนึ่งถุงแบ่งเป็นสองส่วน',
        4=>'อาหารสองกล่องกับช้อนตวงเพื่อเทียบปริมาณ',
        5=>'นักเรียนเล่าอาการให้เจ้าหน้าที่ฟัง',
        6=>'แผนที่บนโทรศัพท์แสดงตำแหน่งหน่วยบริการ',
        7=>'ปฏิทินและนาฬิกาสำหรับดูวันเวลานัด',
        8=>'แบบประเมินข้างหลอดเก็บตัวอย่างเลือด',
        9=>'ข้อความที่เพื่อนส่งมาและขวดอาหารเสริม',
        10=>'มื้อกลางวันพร้อมผัก โปรตีน และผลไม้',
        11=>'นักเรียนสองคนนั่งคุยกัน',
        12=>'สมุดวางแผนและดินสอ',
    ];
    ?>
    <img class="programme-illustration" src="programme-art/week-<?= $week ?>.webp?v=2"
         srcset="programme-art/week-<?= $week ?>.webp?v=2 416w, programme-art/week-<?= $week ?>-large.webp 716w"
         sizes="(max-width: 540px) calc(100vw - 4rem), (max-width: 960px) 48vw, 490px" alt="<?= programmeEscape($descriptions[$week]) ?>" width="416" height="312" decoding="async">
    <?php
}

function programmeReviewCard(int $review,?array $weekVoice,string $weekVideo,string $videoPosition,string $audioPosition,?string $backUrl=null,?string $audioUrl=null,string $badge='ทบทวน',string $backLabel='กลับไปทำต่อ'): void
{
    $voiceWeek=$review;
    [$title,$activity]=anemiaProgrammeWeeks()[$review];
    $summary=$review===1?anemiaProgrammeIntro():anemiaReadingLessons()[$review][0];
    ?>
    <section class="programme-card" <?php if ($backUrl!==null): ?>aria-labelledby="programme-next"<?php endif; ?>>
     <div class="programme-lesson-heading">
      <div>
       <span class="programme-lesson-label"><?= programmeEscape($badge) ?> · สัปดาห์ที่ <?= $review ?></span>
       <h2 <?= $backUrl!==null?'id="programme-next"':'' ?>><?= programmeEscape($weekVoice['title']??$title) ?></h2>
       <?php if ($backUrl!==null): ?><a href="<?= programmeEscape($backUrl) ?>"><?= programmeEscape($backLabel) ?></a><?php endif; ?>
      </div>
      <?php programmeIllustration($review); ?>
     </div>
     <?php $mediaPosition='start'; require __DIR__.'/programme-voice-view.php'; ?>
     <p><?= nl2br(programmeEscape($weekVoice['summary']??$summary)) ?></p>
     <?php $mediaPosition='middle'; require __DIR__.'/programme-voice-view.php'; ?>
     <p><strong>ลองทำ</strong> · <?= programmeEscape($weekVoice['activity']??$activity) ?></p>
     <?php $mediaPosition='end'; require __DIR__.'/programme-voice-view.php'; ?>
    </section>
    <?php
}
