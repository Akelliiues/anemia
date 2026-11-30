<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
$secure=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
if (!$secure && PHP_SAPI!=='cli-server') { http_response_code(403); exit('เปิดหน้านี้ผ่าน HTTPS'); }
define('ANEMIA_STAFF_BOOT',true);
require __DIR__.'/_private/participant-account.php';
require __DIR__.'/_private/participant-programme.php';
require __DIR__.'/_private/icons.php';
require __DIR__.'/_private/schools.php';
anemiaParticipantSession($secure);
$account=$_SESSION['account']??null;
$epoch=(int)($_SESSION['epoch']??0);
$csrf=$_SESSION['csrf']??'';
if (($_SESSION['until']??0)<time()) $account=null;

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

function programmeFormFields(string $csrf,string $action,string $programmeVersion): void
{
    ?>
    <input type="hidden" name="csrf" value="<?= programmeEscape($csrf) ?>">
    <input type="hidden" name="programme_version" value="<?= programmeEscape($programmeVersion) ?>">
    <input type="hidden" name="instrument_version" value="<?= programmeEscape(ANEMIA_PROGRAMME_INSTRUMENT_VERSION) ?>">
    <input type="hidden" name="action" value="<?= programmeEscape($action) ?>">
    <?php
}

$db=null;
$ready=false;
$notice='';
$success=false;
$completed=[];
$assessments=[];
$programmeVersion=ANEMIA_PROGRAMME_VERSION;
$programmeUrl='participant-programme.php';
$schoolRooms=[];
$activeRoom=null;
$weeks=anemiaProgrammeWeeks();
$readings=anemiaReadingLessons();
$intro=anemiaProgrammeIntro();
if ($account!==null) {
    try {
        require_once __DIR__.'/_private/database.php';
        $config=require __DIR__.'/_private/config.php';
        $db=anemiaDatabase($config);
        initializeAnemia($db,$config);
        if (anemiaParticipantEpoch($db,$account)!==$epoch) {
            unset($_SESSION['account'],$_SESSION['epoch'],$_SESSION['until'],$_SESSION['oauth']);
            $account=null;
            throw new DomainException('เซสชันสิ้นสุดแล้ว กรุณาเข้าสู่ระบบใหม่');
        }
        anemiaEnsureSchools($db);
        $query=$db->prepare("SELECT c.id,c.programme_version,c.classroom,c.title,s.name,r.academic_year
            FROM anemia_school_member m JOIN anemia_school_cohort c ON c.id=m.cohort_id
            JOIN anemia_school s ON s.id=c.school_id LEFT JOIN anemia_school_room r ON r.cohort_id=c.id
            WHERE m.account_id=? ORDER BY r.academic_year DESC,m.joined_at DESC,c.id DESC");
        $query->execute([$account]);
        $schoolRooms=array_column($query->fetchAll(PDO::FETCH_ASSOC),null,'id');
        $requestedRoom=$_GET['room']??null;
        if ($requestedRoom===null && $_SERVER['REQUEST_METHOD']==='GET') $requestedRoom=array_key_first($schoolRooms);
        if ($requestedRoom!==null && $requestedRoom!=='general') {
            $roomId=filter_var($requestedRoom,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $activeRoom=$schoolRooms[$roomId]??null;
            if (!$activeRoom) throw new DomainException('ไม่พบห้องกิจกรรมในบัญชีนี้');
            $programmeVersion=$activeRoom['programme_version'];
            $programmeUrl.='?room='.(int)$activeRoom['id'];
        } elseif ($requestedRoom==='general' || $schoolRooms) {
            $programmeUrl.='?room=general';
        }
        ['completed'=>$completed,'assessments'=>$assessments]=anemiaProgrammeState($db,$account,$programmeVersion);
        $ready=true;
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if ($csrf==='' || !is_string($_POST['csrf']??null) || !hash_equals($csrf,$_POST['csrf'])) {
                http_response_code(403);
                throw new DomainException('กรุณาเปิดหน้านี้ใหม่ก่อนบันทึก');
            }
            anemiaSaveProgrammeAction($db,$account,$epoch,$_POST,$programmeVersion);
            $savedWeek=$_POST['action']==='week'?(int)$_POST['week']:0;
            $_SESSION['programme_saved']=$readings[$savedWeek][4]??true;
            header('Location: '.$programmeUrl.'#programme-next',true,303);
            exit;
        }
        if (!empty($_SESSION['programme_saved'])) {
            $feedback=$_SESSION['programme_saved'];
            unset($_SESSION['programme_saved']);
            $notice='บันทึกเรียบร้อย'.(is_string($feedback)?' · '.$feedback:'');
            $success=true;
        }
    } catch (DomainException $error) {
        $notice=$error->getMessage();
    } catch (Throwable $error) {
        error_log('Anemia participant programme: '.get_class($error));
        $notice='โหลดหรือบันทึกกิจกรรมไม่สำเร็จ กรุณาลองอีกครั้ง';
    }
} elseif ($_SERVER['REQUEST_METHOD']==='POST') {
    http_response_code(401);
    $notice='เซสชันสิ้นสุดแล้ว กรุณาเข้าสู่ระบบใหม่';
}
$next=anemiaProgrammeNextWeek($completed);
$phase=!isset($assessments['before'])?'before':($next===null && !isset($assessments['after'])?'after':null);
$requestedWeek=filter_input(INPUT_GET,'review',FILTER_VALIDATE_INT);
$review=$ready && in_array($requestedWeek,$completed,true)?$requestedWeek:null;
$voiceWeek=$review??($phase===null?$next:null);
$weekVoice=null;
$weekVideo='';
$videoPosition=$voiceWeek===1?'start':'middle';
$audioPosition='middle';
if ($ready && $voiceWeek!==null) {
    try {
        require_once __DIR__.'/_private/voice-coach.php';
        anemiaEnsureVoiceCoach($db);
        $query=$db->prepare("SELECT v.display_text,v.audio IS NOT NULL AS has_audio,w.title,w.summary,w.activity,m.video_url,m.video_position,m.audio_position FROM anemia_voice_coach v LEFT JOIN anemia_programme_copy w ON w.slot=v.slot AND w.edition=v.edition LEFT JOIN anemia_knowledge_media m ON m.slot=v.slot AND m.edition=v.edition WHERE v.slot=? AND v.edition='published'");
        $query->execute(['week-'.$voiceWeek]);
        $weekVoice=$query->fetch(PDO::FETCH_ASSOC);
        $weekVideo=$weekVoice['video_url']??anemiaVoiceDefaultVideo('week-'.$voiceWeek);
        if (anemiaKnowledgeVideoPath($weekVideo)!==null) $weekVideo='voice-coach.php?video=week-'.$voiceWeek;
        $videoPosition=$weekVoice['video_position']??$videoPosition;
        $audioPosition=$weekVoice['audio_position']??$audioPosition;
    } catch (Throwable $error) {
        error_log('Anemia programme Voice Coach: '.get_class($error));
    }
}

?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>กิจกรรม 12 สัปดาห์ · Anemia Portal</title>
<script src="theme.js?v=5"></script>
<link rel="stylesheet" href="style.css?v=portal-ui-v136">
<script defer src="installed-update.js"></script><script defer src="public-navigation.js?v=3"></script>
<link rel="stylesheet" href="participant-programme.css?v=10">
<script defer src="participant-programme.js?v=4"></script>
</head>
<body class="participant-profile-page programme-page">
<?php $publicNavPage='programme'; require __DIR__.'/_private/public-subpage-header.php'; ?>
<main class="participant-account-main">
<article class="panel participant-account participant-programme">
  <header class="programme-heading">
    <div class="programme-orbits" aria-hidden="true"><i></i><i></i><i></i></div>
    <h1 class="title">กิจกรรมเรียนรู้ 12 สัปดาห์</h1>
    <p>เรียนตามลำดับสัปดาห์ ในเวลาที่คุณสะดวก</p>
    <p class="programme-draft"><strong>ฉบับทดลอง</strong> กิจกรรมและแบบประเมินนี้จัดทำเพื่อทดลองระบบ อยู่ระหว่างรอเครื่องมือที่โครงการอนุมัติ คะแนนใช้ทบทวนความรู้และไม่ใช้วินิจฉัยภาวะโลหิตจาง</p>
  </header>
  <?php if ($schoolRooms): ?>
    <form method="get" class="network-form">
      <label>กิจกรรมที่เข้าร่วม<select name="room">
        <?php foreach ($schoolRooms as $room): ?>
          <option value="<?= (int)$room['id'] ?>" <?= $activeRoom && $activeRoom['id']===$room['id']?'selected':'' ?>><?= programmeEscape($room['name'].' · '.$room['classroom'].($room['academic_year']?' · '.$room['academic_year']:'')) ?></option>
        <?php endforeach; ?>
        <option value="general" <?= !$activeRoom?'selected':'' ?>>กิจกรรมทั่วไป</option>
      </select></label>
      <button class="action">เปิดกิจกรรม</button>
    </form>
  <?php endif; ?>
  <?php if ($notice!==''): ?><p class="programme-notice" role="<?= $success?'status':'alert' ?>"><?= programmeEscape($notice) ?></p><?php endif; ?>
  <?php if ($account===null): ?>
    <section class="programme-card" aria-labelledby="programme-next">
      <h2 id="programme-next">เริ่มกิจกรรม</h2>
      <p>เข้าสู่ระบบเพื่อบันทึกความคืบหน้าไว้ในบัญชีของคุณ</p>
      <a class="action primary" href="participant-account.php?return=programme">เข้าสู่ระบบหรือสมัครบัญชี</a>
    </section>
  <?php elseif ($ready): ?>
    <section class="programme-card programme-navigation" aria-labelledby="programme-progress-label">
      <div class="programme-progress-line">
       <h2 id="programme-progress-label">ความคืบหน้าของฉัน</h2>
       <strong><?= count($completed) ?> / <?= count($weeks) ?> สัปดาห์</strong>
      </div>
      <progress value="<?= count($completed) ?>" max="<?= count($weeks) ?>" aria-labelledby="programme-progress-label"></progress>
      <nav class="programme-step-list" aria-label="เลือกสัปดาห์">
       <?php foreach ($weeks as $week=>[$title]):
        $done=in_array($week,$completed,true);
        $current=$phase===null && $week===$next;
        $selected=$week===($review??($phase===null?$next:null));
        $label='สัปดาห์ที่ '.$week.' · '.$title.' · '.($done?'ทำแล้ว':($current?'ทำต่อ':'ยังไม่เปิด'));
        $href=$current?($review?$programmeUrl.'#programme-next':'#programme-next'):$programmeUrl.(str_contains($programmeUrl,'?')?'&':'?').'review='.$week.'#programme-next';
       ?>
        <?php if ($done || $current): ?>
         <a class="programme-step <?= $done?'is-done':'is-current' ?>" href="<?= programmeEscape($href) ?>" <?= $selected?'aria-current="step"':'' ?> aria-label="<?= programmeEscape($label) ?>" title="<?= programmeEscape($label) ?>"><?= $week ?> <?= workspaceIcon($done?'check':'play') ?></a>
        <?php else: ?>
         <span class="programme-step is-locked" title="<?= programmeEscape($label) ?>"><span class="sr-only"><?= programmeEscape($label) ?></span><span aria-hidden="true"><?= $week ?> <?= workspaceIcon('lock') ?></span></span>
        <?php endif; ?>
       <?php endforeach; ?>
      </nav>
      <?php if ($activeRoom && str_starts_with($programmeVersion,'school-')): ?><small>รับ 1 แต้มเมื่อผ่านแต่ละสัปดาห์ครั้งแรก</small><?php endif; ?>
    </section>
    <?php if ($review!==null): ?>
      <section class="programme-card" aria-labelledby="programme-next">
       <div class="programme-lesson-heading">
        <div>
         <span class="programme-lesson-label">ทบทวน · สัปดาห์ที่ <?= $review ?></span>
         <h2 id="programme-next"><?= programmeEscape($weekVoice['title']??$weeks[$review][0]) ?></h2>
         <a href="<?= programmeEscape($programmeUrl) ?>#programme-next">กลับไปทำต่อ</a>
        </div>
        <?php programmeIllustration($review); ?>
       </div>
       <?php $mediaPosition='start'; require __DIR__.'/_private/programme-voice-view.php'; ?>
       <p><?= nl2br(programmeEscape($weekVoice['summary']??($review===1?$intro:$readings[$review][0]))) ?></p>
       <?php $mediaPosition='middle'; require __DIR__.'/_private/programme-voice-view.php'; ?>
       <p><strong>ลองทำ</strong> · <?= programmeEscape($weekVoice['activity']??$weeks[$review][1]) ?></p>
       <?php $mediaPosition='end'; require __DIR__.'/_private/programme-voice-view.php'; ?>
      </section>
    <?php elseif ($phase!==null): ?>
      <section class="programme-card" aria-labelledby="programme-next">
        <h2 id="programme-next"><?= $phase==='before'?'แบบประเมินก่อนเริ่ม':'แบบประเมินหลังจบ' ?></h2>
        <p>เลือกคำตอบหนึ่งข้อในแต่ละคำถาม ระบบจะแสดงคะแนนทั้งสองครั้งหลังส่งแบบประเมินหลังจบ</p>
        <form method="post" action="<?= programmeEscape($programmeUrl) ?>#programme-next">
          <?php programmeFormFields($csrf,$phase,$programmeVersion); ?>
          <?php foreach (anemiaProgrammeQuestions() as $number=>$question): ?>
            <fieldset class="programme-question">
              <legend><?= $number+1 ?>. <?= programmeEscape($question['text']) ?></legend>
              <?php foreach ($question['choices'] as $choice=>$label): ?>
                <label><input required type="radio" name="answers[<?= $number ?>]" value="<?= $choice ?>" <?= ($_POST['answers'][$number]??null)===$choice?'checked':'' ?>> <?= programmeEscape($label) ?></label>
              <?php endforeach; ?>
            </fieldset>
          <?php endforeach; ?>
          <?php if ($phase==='before'): ?>
            <label class="programme-acknowledge"><input required type="checkbox" name="acknowledge" value="1" <?= ($_POST['acknowledge']??null)==='1'?'checked':'' ?>> ฉันรับทราบว่าเป็นฉบับทดลอง และระบบจะบันทึกคำตอบและความคืบหน้าไว้กับบัญชีของฉัน</label>
          <?php endif; ?>
          <button class="action primary" type="submit"><?= $phase==='before'?'ส่งแบบประเมินก่อนเริ่ม':'ส่งแบบประเมินหลังจบ' ?></button>
        </form>
      </section>
    <?php elseif ($next!==null): ?>
      <section class="programme-card<?= $next===1?' programme-lesson':'' ?>" aria-labelledby="programme-next">
        <div class="programme-lesson-heading">
         <div>
          <span class="programme-lesson-label">สัปดาห์ที่ <?= $next ?></span>
          <h2 id="programme-next"><?= programmeEscape($weekVoice['title']??$weeks[$next][0]) ?></h2>
         </div>
         <?php programmeIllustration($next); ?>
        </div>

        <?php $mediaPosition='start'; require __DIR__.'/_private/programme-voice-view.php'; ?>
        <?php if ($next===1): ?>
         <p data-lesson-progress role="status" class="programme-video-status"><?= $weekVideo!==''?'ดูคลิปหรืออ่านสรุปบทเรียน':'อ่านสรุปก่อนตอบคำถามท้ายบท' ?></p>
         <details class="programme-reading" data-lesson-reading><summary>อ่านสรุปบทเรียน</summary>
          <p><?= programmeEscape($weekVoice['summary']??$intro) ?></p>
          <a class="programme-resource" href="index.html?view=learn" target="_blank" rel="noopener">อ่านต่อในคลังความรู้</a>
          <button class="action" type="button" data-lesson-read hidden>อ่านสรุปแล้ว</button>
         </details>
        <?php else: [$reading,$prompt,$right,$wrong,$explanation]=$readings[$next]; ?>
         <details class="programme-reading"><summary>อ่านบทเรียนและแหล่งข้อมูล</summary><p><?= nl2br(programmeEscape($weekVoice['summary']??$reading)) ?></p>
         <?php if (in_array($next,[3,4],true)): ?><a class="programme-resource" href="https://www.fda.gov/food/nutrition-facts-label/serving-size-nutrition-facts-label">ดูตัวอย่างการอ่านฉลากจาก FDA (ภาษาอังกฤษ)</a>
         <?php elseif ($next===2): ?><a class="programme-resource" href="https://medlineplus.gov/evaluatinghealthinformation.html">อ่านวิธีเช็กข้อมูลสุขภาพ (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[5,7],true)): ?><a class="programme-resource" href="https://medlineplus.gov/talkingwithyourdoctor.html">อ่านวิธีเตรียมคำถามก่อนไปพบแพทย์ (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[8,11],true)): ?><a class="programme-resource" href="https://www.who.int/news-room/fact-sheets/detail/anaemia">อ่านเพิ่มเติมเรื่องโลหิตจางจาก WHO (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[4,9,10],true)): ?><a class="programme-resource" href="https://ods.od.nih.gov/factsheets/Iron-Consumer/">อ่านเพิ่มเติมเรื่องธาตุเหล็กจาก NIH (ภาษาอังกฤษ)</a><?php endif; ?>
         <?php if ($weeks[$next][2]!==''): ?><a class="programme-resource" href="<?= programmeEscape($weeks[$next][2]) ?>" target="_blank" rel="noopener">เปิดหน้าที่ใช้ทำกิจกรรม (แท็บใหม่)</a><?php endif; ?></details><?php endif; ?>
        <?php $mediaPosition='middle'; require __DIR__.'/_private/programme-voice-view.php'; ?>
        <p><strong>ลองทำ</strong> · <?= programmeEscape($weekVoice['activity']??$weeks[$next][1]) ?></p>
        <?php $mediaPosition='end'; require __DIR__.'/_private/programme-voice-view.php'; ?>
        <form method="post" action="<?= programmeEscape($programmeUrl) ?>#programme-next">
          <?php programmeFormFields($csrf,'week',$programmeVersion); ?>
          <input type="hidden" name="week" value="<?= $next ?>">
          <?php if ($next===1): ?>
           <h3>ทบทวนหลังเรียน <small data-lesson-count></small></h3>
           <?php foreach (anemiaWeekOneQuestions() as $id=>[$question,$choices,$correct,$feedback]): ?>
            <fieldset class="programme-question" data-lesson-question data-correct="<?= programmeEscape($correct) ?>">
             <legend><?= programmeEscape($question) ?></legend>
             <?php foreach ($choices as $value=>$label): ?>
              <label><input type="radio" name="lesson_answers[<?= programmeEscape($id) ?>]" value="<?= programmeEscape($value) ?>" required> <?= programmeEscape($label) ?></label>
             <?php endforeach; ?>
             <p class="programme-answer" data-lesson-answer role="status" hidden><?= programmeEscape($feedback) ?></p>
            </fieldset>
           <?php endforeach; ?>
           <button class="action programme-next-question" type="button" data-lesson-next hidden>ข้อถัดไป</button>
          <?php else: ?>
           <fieldset class="programme-question"><legend><?= programmeEscape($prompt) ?></legend>
           <?php $choices=['week-'.$next.'-apply'=>$right,'week-'.$next.'-other'=>$wrong];
           foreach (($next%2 ? array_reverse($choices,true) : $choices) as $value=>$label): ?>
             <label><input required type="radio" name="reading_answer" value="<?= programmeEscape($value) ?>"> <?= programmeEscape($label) ?></label>
           <?php endforeach; ?></fieldset>
          <?php endif; ?>
          <button class="action primary" type="submit"><?= $next===1?'บันทึกและไปสัปดาห์ถัดไป':'บันทึกว่าทำกิจกรรมแล้ว' ?></button>
        </form>
      </section>
    <?php else:
        $before=(int)$assessments['before']['score'];
        $after=(int)$assessments['after']['score'];
        $change=$after-$before; ?>
      <section class="programme-card" aria-labelledby="programme-next">
        <h2 id="programme-next">คะแนนแบบประเมินฉบับทดลอง</h2>
        <p>ก่อนเริ่ม <strong><?= $before ?> / <?= (int)$assessments['before']['max_score'] ?></strong></p>
        <p>หลังจบ <strong><?= $after ?> / <?= (int)$assessments['after']['max_score'] ?></strong></p>
        <p>ผลต่าง (หลังจบ − ก่อนเริ่ม) <strong><?= $change>0?'+':'' ?><?= $change ?> คะแนน</strong></p>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</article>
</main>
</body>
</html>
