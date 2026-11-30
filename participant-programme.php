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
$intro='ลองนึกถึงวันที่เดินขึ้นบันไดแล้วเหนื่อยกว่าปกติ ความเหนื่อยเกิดได้จากหลายสาเหตุ ในเม็ดเลือดแดงมีตัวช่วยพาออกซิเจนชื่อ “ฮีโมโกลบิน” เมื่อมีภาวะโลหิตจาง เลือดจะพาออกซิเจนไปเลี้ยงร่างกายได้น้อยลง บางคนจึงเหนื่อยง่ายขึ้น แบบประเมินใช้คำตอบของคุณมาดูว่าควรไปตรวจเพิ่มเติมไหม หากยังเหนื่อยจนกระทบการเรียนหรืองาน คุณปรึกษาเจ้าหน้าที่ได้แม้คะแนนจะต่ำ';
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
$weekVoice=null;
if ($ready && $phase===null && $next!==null) {
    try {
        require_once __DIR__.'/_private/voice-coach.php';
        anemiaEnsureVoiceCoach($db);
        $query=$db->prepare("SELECT display_text,audio IS NOT NULL AS has_audio FROM anemia_voice_coach WHERE slot=? AND edition='published'");
        $query->execute(['week-'.$next]);
        $weekVoice=$query->fetch(PDO::FETCH_ASSOC);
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
<link rel="stylesheet" href="participant-programme.css?v=7">
<script defer src="participant-programme.js?v=2"></script>
</head>
<body class="participant-profile-page programme-page">
<?php $publicNavPage='programme'; require __DIR__.'/_private/public-subpage-header.php'; ?>
<main class="participant-account-main">
<article class="panel participant-account participant-programme">
  <header class="programme-heading">
    <div class="programme-orbits" aria-hidden="true"><i></i><i></i><i></i></div>
    <h1 class="title">กิจกรรมเรียนรู้ 12 สัปดาห์</h1>
    <p>ทำแบบประเมินก่อนเริ่ม บันทึกกิจกรรมตามลำดับ และตอบแบบประเมินหลังทำครบ คุณเลือกเวลาทำกิจกรรมแต่ละสัปดาห์ได้เอง</p>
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
    <section class="programme-card" aria-labelledby="programme-progress-label">
      <h2 id="programme-progress-label">ความคืบหน้าของฉัน</h2>
      <progress value="<?= count($completed) ?>" max="<?= count($weeks) ?>" aria-labelledby="programme-progress-label"></progress>
      <p>บันทึกแล้ว <?= count($completed) ?> จาก <?= count($weeks) ?> กิจกรรม</p>
      <?php if ($activeRoom && str_starts_with($programmeVersion,'school-')): ?><p>รับ 1 แต้มเมื่อผ่านแต่ละสัปดาห์ครั้งแรกในกิจกรรมโรงเรียน</p><?php endif; ?>
      <p>ก่อนเริ่ม · <?= isset($assessments['before'])?'ส่งแล้ว':'ยังไม่ได้ส่ง' ?> <span aria-hidden="true"> | </span> หลังจบ · <?= isset($assessments['after'])?'ส่งแล้ว':'ยังไม่ได้ส่ง' ?></p>
    </section>
    <?php if ($phase!==null): ?>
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
        <?php if ($next===1): ?><span class="programme-lesson-label">สัปดาห์ที่ 1 · คลิป 4 นาที</span><?php endif; ?>
        <h2 id="programme-next"><?= $next===1?'':'สัปดาห์ที่ '.$next.' · ' ?><?= programmeEscape($weeks[$next][0]) ?></h2>

        <?php if ($next===1): ?>
         <div class="programme-media">
          <video class="programme-video" controls playsinline preload="none" src="12weeks/week_01.mp4" aria-label="คลิปรู้จักโลหิตจาง"></video>
          <button type="button" class="programme-play" data-lesson-play hidden>
           <span class="programme-cells" aria-hidden="true"><i></i><i></i><i></i></span>
           <span class="programme-play-icon"><?= workspaceIcon('play') ?></span><strong>ดูคลิปบทเรียน</strong><small>3 นาที 53 วินาที</small>
          </button>
         </div>
         <progress class="programme-watch" data-lesson-watch max="100" value="0" aria-label="สัดส่วนวิดีโอที่ดูแล้ว" hidden></progress>
         <p data-lesson-progress role="status" class="programme-video-status">กดเล่นเพื่อเริ่มดูคลิป หรืออ่านสรุปด้านล่าง</p>
         <details class="programme-reading" data-lesson-reading><summary>อ่านสรุปบทเรียน</summary>
          <p><?= programmeEscape($intro) ?></p>
          <a class="programme-resource" href="index.html?view=learn" target="_blank" rel="noopener">อ่านต่อในคลังความรู้</a>
          <button class="action" type="button" data-lesson-read hidden>อ่านสรุปแล้ว</button>
         </details>
        <?php else: [$reading,$prompt,$right,$wrong,$explanation]=$readings[$next]; ?>
         <h3>อ่านแล้วลองนึกตาม</h3><p><?= programmeEscape($reading) ?></p>
         <?php if (in_array($next,[3,4],true)): ?><a class="programme-resource" href="https://www.fda.gov/food/nutrition-facts-label/serving-size-nutrition-facts-label">ดูตัวอย่างการอ่านฉลากจาก FDA (ภาษาอังกฤษ)</a>
         <?php elseif ($next===2): ?><a class="programme-resource" href="https://medlineplus.gov/evaluatinghealthinformation.html">อ่านวิธีเช็กข้อมูลสุขภาพ (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[5,7],true)): ?><a class="programme-resource" href="https://medlineplus.gov/talkingwithyourdoctor.html">อ่านวิธีเตรียมคำถามก่อนไปพบแพทย์ (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[8,11],true)): ?><a class="programme-resource" href="https://www.who.int/news-room/fact-sheets/detail/anaemia">อ่านเพิ่มเติมเรื่องโลหิตจางจาก WHO (ภาษาอังกฤษ)</a>
         <?php elseif (in_array($next,[4,9,10],true)): ?><a class="programme-resource" href="https://ods.od.nih.gov/factsheets/Iron-Consumer/">อ่านเพิ่มเติมเรื่องธาตุเหล็กจาก NIH (ภาษาอังกฤษ)</a><?php endif; ?>
         <?php if ($weeks[$next][2]!==''): ?><a class="programme-resource" href="<?= programmeEscape($weeks[$next][2]) ?>" target="_blank" rel="noopener">เปิดหน้าที่ใช้ทำกิจกรรม (แท็บใหม่)</a><?php endif; endif; ?>
        <?php if ($weekVoice): ?>
         <section class="programme-reading">
          <h3><?= workspaceIcon('play') ?> Voice Coach ประจำสัปดาห์</h3>
          <p><?= programmeEscape($weekVoice['display_text']) ?></p>
          <?php if ($weekVoice['has_audio']): ?>
           <audio controls preload="none" src="voice-coach.php?audio=week-<?= $next ?>" aria-label="ฟังคำแนะนำประจำสัปดาห์"></audio>
          <?php endif; ?>
         </section>
        <?php endif; ?>
        <p><strong>ลองทำ</strong> · <?= programmeEscape($weeks[$next][1]) ?></p>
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
  <section aria-labelledby="programme-plan">
   <details class="programme-roadmap">
    <summary id="programme-plan">เปิดอ่านบทเรียนทั้ง 12 สัปดาห์</summary>
    <ol class="programme-weeks">
      <?php foreach ($weeks as $week=>[$title,$activity,$link]): ?>
        <li <?= $ready && isset($assessments['before']) && $week===$next?'aria-current="step"':'' ?>>
          <details>
            <summary>
              <span>สัปดาห์ที่ <?= $week ?> · <?= programmeEscape($title) ?></span>
              <?php if (in_array($week,$completed,true)): ?><small>บันทึกแล้ว</small><?php endif; ?>
            </summary>
            <p><?= programmeEscape($week===1?$intro:$readings[$week][0]) ?></p>
            <p><strong>ลองทำ</strong> · <?= programmeEscape($activity) ?></p>
            <?php if ($week===1): ?>
             <?php foreach (anemiaWeekOneQuestions() as [$prompt,,,$feedback]): ?>
              <p><?= programmeEscape($prompt) ?></p><details><summary>ดูแนวคำตอบ</summary><p><?= programmeEscape($feedback) ?></p></details>
             <?php endforeach; ?>
            <?php else: ?>
             <p><strong>ลองตอบ</strong> · <?= programmeEscape($readings[$week][1]) ?></p>
             <details><summary>ดูแนวคำตอบ</summary><p><?= programmeEscape($readings[$week][4]) ?></p></details>
            <?php endif; ?>
          </details>
        </li>
      <?php endforeach; ?>
    </ol>
   </details>
  </section>
</article>
</main>
</body>
</html>
