<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

define('ANEMIA_STAFF_BOOT', true);
require __DIR__ . '/_private/icons.php';

$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== '';
$staff = null;
$inlineLogin = ($_GET['entry'] ?? '') === 'inline';
$afterLogin = match ($_GET['next'] ?? '') {
    'schools'=>'dashboard.php?view=schools',
    'scan'=>'dashboard.php?view=scan-request',
    'unit-scan'=>'dashboard.php?view=scan-request&app=unit',
    'unit-launch'=>'dashboard.php?view=scan-request&app=unit&launch=scanner',
    'unit-install'=>'dashboard.php?view=scanner-install',
    'mobile'=>'dashboard.php?view=mobile',
    default=>'dashboard.php',
};
$receipt=$_GET['request']??null;
if (($_GET['next']??'')==='request' && is_string($receipt) && preg_match('/^AN-[0-9A-F]{16}$/D',$receipt)) {
    $afterLogin='dashboard.php?view=contact-queue&request='.$receipt;
}
$fault = '';
$message = '';
$token = '';
$sendInlineLogin = static function(array $data): never {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
};
if (!$secure && PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    $fault = 'เปิดหน้าเจ้าหน้าที่ผ่าน HTTPS';
} else {
    ini_set('session.use_strict_mode', '1');
    session_name('anemia_staff_session');
    session_set_cookie_params(['secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (isset($_SESSION['until']) && (int)$_SESSION['until'] < time()) $_SESSION = [];
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $token = $_SESSION['csrf'];
    if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='logout' &&
        is_string($_POST['csrf']??null) && hash_equals($token,$_POST['csrf'])) {
        $previousUser=$_SESSION['username']??null;
        $_SESSION=[];
        session_regenerate_id(true);
        if (is_string($previousUser)) {
            try {
                $config=require __DIR__.'/_private/config.php';
                require_once __DIR__.'/_private/database.php';
                require_once __DIR__.'/_private/usage-audit.php';
                $db=anemiaDatabase($config);
                initializeAnemia($db,$config);
                usageAuditStaffSession($db,$previousUser,'logout');
            } catch (Throwable $error) {
                error_log('Anemia logout audit failed: '.get_class($error));
            }
        }
        $next=$_GET['next']??'';
        $return='participant-account.php?return=portal&method=staff';
        if (in_array($next,['scan','unit-scan','unit-launch','unit-install','mobile'],true)) $return.='&next='.$next;
        header('Location: '.$return,true,303);
        exit;
    }
    try {
        $config = require __DIR__ . '/_private/config.php';
        require __DIR__ . '/_private/database.php';
        $db = anemiaDatabase($config);
        initializeAnemia($db, $config);
        if (isset($_SESSION['username'])) {
            $lookup = $db->prepare('SELECT username,role FROM anemia_staff WHERE username=? AND credential_epoch=? AND enabled=1 AND must_change_password=0');
            $lookup->execute([$_SESSION['username'],(int)($_SESSION['credential_epoch']??0)]);
            $staff = $lookup->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf'])) {
                http_response_code(403);
                $message = 'คำขอหมดอายุ กรุณาเปิดหน้าใหม่แล้วลองอีกครั้ง';
            } elseif (($_POST['action']??'')==='first-password' && isset($_SESSION['first_password'])) {
                $setup=$_SESSION['first_password'];
                $minimum=$setup['username']==='admin'?12:8;
                $new=$_POST['new_password']??null;
                if (!is_string($new) || strlen($new)>128 || !preg_match('/^.{'.$minimum.',}$/usD',$new) || $new!==($_POST['confirm_password']??null)) {
                    $message='ใช้รหัสผ่านอย่างน้อย '.$minimum.' ตัวอักษร และกรอกให้ตรงกันทั้งสองช่อง';
                } elseif ($setup['username']==='admin' && $new===getenv('ANEMIA_STAFF_INITIAL_PASSWORD')) {
                    $message='รหัสผู้ดูแลหลักต้องต่างจากรหัสชั่วคราวกลาง';
                } elseif (hash_equals($setup['hash'],hash_pbkdf2('sha256',$new,$setup['salt'],600000,64))) {
                    $message='กรุณาตั้งรหัสผ่านใหม่ที่ต่างจากรหัสชั่วคราว';
                } else {
                    $salt=bin2hex(random_bytes(24));
                    $hash=hash_pbkdf2('sha256',$new,$salt,600000,64);
                    $change=$db->prepare('UPDATE anemia_staff SET salt=?,password_hash=?,must_change_password=0 WHERE username=? AND password_hash=? AND enabled=1 AND must_change_password=1');
                    $change->execute([$salt,$hash,$setup['username'],$setup['hash']]);
                    unset($_SESSION['first_password']);
                    if ($change->rowCount()===1) {
                        session_regenerate_id(true);
                        $_SESSION=['username'=>$setup['username'],'credential_epoch'=>$setup['epoch'],'csrf'=>bin2hex(random_bytes(32)),'until'=>time()+28800];
                        require_once __DIR__.'/_private/usage-audit.php';
                        usageAuditStaffSession($db,$setup['username'],'login');
                        header('Location: '.$setup['destination'],true,303);
                        exit;
                    }
                    $message='รหัสชั่วคราวใช้ไม่ได้แล้ว กรุณาเข้าสู่ระบบอีกครั้ง';
                }
            } elseif (($_POST['action'] ?? '') === 'login') {
                $user = is_string($_POST['username'] ?? null) ? strtolower(trim($_POST['username'])) : '';
                $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if (!consumeAnemiaAttempt($db, $_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
                    http_response_code(429);
                    $message = 'ลองเข้าสู่ระบบใหม่ในอีกสักครู่';
                } elseif (strlen($user) <= 40 && strlen($pass) <= 128 && $pass !== '') {
                    $lookup = $db->prepare('SELECT username,salt,password_hash,enabled,role,must_change_password,credential_epoch FROM anemia_staff WHERE username=?');
                    $lookup->execute([$user]);
                    $account = $lookup->fetch(PDO::FETCH_ASSOC);
                    if (!$account && $user==='admin') {
                        $initial=getenv('ANEMIA_OWNER_INITIAL_PASSWORD');
                        $shared=getenv('ANEMIA_STAFF_INITIAL_PASSWORD');
                        if (is_string($initial) && strlen($initial)<=128 && preg_match('/^.{12,}$/uD',$initial) &&
                            $initial!==$shared && hash_equals($initial,$pass)) {
                            $salt=bin2hex(random_bytes(24));
                            $hash=hash_pbkdf2('sha256',$initial,$salt,600000,64);
                            $create=$db->prepare("INSERT IGNORE INTO anemia_staff
                                (username,salt,password_hash,role,enabled,must_change_password)
                                VALUES ('admin',?,?,'account_admin',1,1)");
                            $create->execute([$salt,$hash]);
                            $lookup->execute([$user]);
                            $account=$lookup->fetch(PDO::FETCH_ASSOC);
                        }
                    }
                    $hash = hash_pbkdf2('sha256', $pass, $account['salt'] ?? str_repeat('0', 48), 600000, 64);
                    if (hash_equals($account['password_hash'] ?? str_repeat('0', 64), $hash) && $account && (int)$account['enabled'] === 1) {
                        $destination=$account['role']==='school_teacher'?'school-workspace.php':$afterLogin;
                        if ((int)$account['must_change_password']===1) {
                            session_regenerate_id(true);
                            $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'until'=>time()+600,'first_password'=>[
                                'username'=>$account['username'],'hash'=>$account['password_hash'],'salt'=>$account['salt'],'epoch'=>(int)$account['credential_epoch'],'destination'=>$destination,
                            ]];
                            if ($inlineLogin) $sendInlineLogin(['destination'=>'login.php']);
                            header('Location: login.php',true,303);
                            exit;
                        }
                        require_once __DIR__.'/_private/usage-audit.php';
                        usageAuditStaffSession($db,$account['username'],'login');
                        session_regenerate_id(true);
                        $_SESSION = ['username' => $account['username'], 'credential_epoch'=>(int)$account['credential_epoch'], 'csrf' => bin2hex(random_bytes(32)), 'until' => time() + 28800];
                        if ($inlineLogin) $sendInlineLogin(['destination'=>$destination]);
                        header('Location: '.$destination, true, 303);
                        exit;
                    }
                    $message = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
                } else {
                    $message = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
                }
            }
        }
        if ($staff && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $destination=$staff['role']==='school_teacher'?'school-workspace.php':$afterLogin;
            if ($inlineLogin) $sendInlineLogin(['destination'=>$destination]);
            header('Location: '.$destination, true, 303);
            exit;
        }
    } catch (Throwable $error) {
        http_response_code(503);
        $fault = 'ระบบยังเชื่อมต่อหรือเตรียมฐานข้อมูลไม่ได้ ติดต่อผู้ดูแลโฮสต์เพื่อตรวจสอบสิทธิ์ของบัญชีฐานข้อมูล';
        error_log('Anemia staff startup failed (' . get_class($error) . ')');
    }
}
if ($inlineLogin) $sendInlineLogin(['csrf'=>$fault===''?$token:'','message'=>$fault!==''?$fault:$message]);
function esc(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>เจ้าหน้าที่ · Anemia Portal</title>
<script src="theme.js?v=5"></script><script defer src="installed-update.js"></script><link rel="stylesheet" href="style.css?v=portal-ui-v106">
</head>
<body class="staff-access">
<main class="staff-access-main">
  <a class="back floating-back" href="index.html" aria-label="กลับหน้าหลัก" title="กลับหน้าหลัก"><?= workspaceIcon('back') ?></a>
  <div class="staff-access-shell">
    <aside class="staff-access-cover" aria-label="Anemia Portal">
      <div class="staff-cover-copy">
        <span class="staff-cover-mark" aria-hidden="true"><img class="portal-heart-mark" src="portal-heart-clear.png" width="40" height="40" alt=""></span>
        <strong>Anemia Portal</strong>
        <p>ระบบประเมินและติดตามภาวะโลหิตจาง</p>
      </div>
      <div class="staff-cover-visual" aria-hidden="true"><i></i><i></i><img src="hero-women.webp" alt="" width="520" height="337"></div>
      <p class="staff-cover-agency">ศูนย์อนามัยที่ ๑๐ จังหวัดอุบลราชธานี</p>
    </aside>

    <section class="staff-access-panel">
        <p class="staff-access-label">สำหรับเจ้าหน้าที่</p>
        <h1><?= isset($_SESSION['first_password'])?'ตั้งรหัสผ่านใหม่':'เข้าสู่ระบบ' ?></h1>
        <p class="staff-access-description">ใช้บัญชีเจ้าหน้าที่เพื่อเข้าใช้งาน Anemia Portal</p>
        <?php if (($_GET['entry'] ?? '') === 'portal'): ?>
          <nav class="participant-account-tabs" aria-label="เลือกวิธีเข้าสู่ระบบ">
            <a href="participant-account.php?return=portal">PIN สมาชิก</a>
            <a href="login.php?entry=portal" aria-current="page">รหัสผ่าน</a>
          </nav>
        <?php endif; ?>
        <?php if ($fault !== ''): ?>
          <p class="staff-access-alert" role="status"><?= esc($fault) ?></p>
        <?php else: ?>
          <?php if ($message !== ''): ?><p class="staff-access-alert" role="alert"><?= esc($message) ?></p><?php endif; ?>
          <?php if (isset($_SESSION['first_password'])): $minimum=$_SESSION['first_password']['username']==='admin'?12:8; ?>
          <form method="post" class="staff-access-form">
           <input type="hidden" name="csrf" value="<?= esc($token) ?>">
           <label for="first-password">รหัสผ่านใหม่ (อย่างน้อย <?= $minimum ?> ตัวอักษร)</label>
           <div class="staff-access-field"><input id="first-password" name="new_password" type="password" autocomplete="new-password" minlength="<?= $minimum ?>" maxlength="128" required></div>
           <label for="confirm-first-password">ยืนยันรหัสผ่านใหม่</label>
           <div class="staff-access-field"><input id="confirm-first-password" name="confirm_password" type="password" autocomplete="new-password" minlength="<?= $minimum ?>" maxlength="128" required></div>
           <button class="staff-access-submit" name="action" value="first-password">บันทึกรหัสผ่านและเข้าใช้งาน</button>
          </form>
          <?php else: ?>
          <form method="post" class="staff-access-form">
            <input type="hidden" name="csrf" value="<?= esc($token) ?>">
            <label for="staff-user">ชื่อผู้ใช้</label>
            <div class="staff-access-field">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 21v-2a5 5 0 0 1 5-5h5a5 5 0 0 1 5 5v2"/></svg>
              <input id="staff-user" name="username" required maxlength="40" autocomplete="username" autocapitalize="off" spellcheck="false" placeholder="กรอกชื่อผู้ใช้">
            </div>
            <label for="staff-pass">รหัสผ่าน</label>
            <div class="staff-access-field">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
              <input id="staff-pass" name="password" type="password" required maxlength="128" autocomplete="current-password" placeholder="กรอกรหัสผ่าน">
            </div>
            <button class="staff-access-submit" name="action" value="login">เข้าสู่ระบบ <span aria-hidden="true">→</span></button>
          </form>
          <?php endif; ?>
        <?php endif; ?>
    </section>
  </div>
</main>
<div id="staff-login-loading" class="report-loading-overlay staff-login-loading no-print" hidden>
 <div class="report-loading-card staff-loading-card" role="status">
  <span class="report-spinner" aria-hidden="true"></span>
  <div><strong>กำลังเข้าสู่ระบบ</strong><span>กำลังตรวจบัญชีและเตรียมเปิดแดชบอร์ด</span></div>
 </div>
</div>
<script>
(() => {
 const form = document.querySelector('.staff-access-form');
 if (!form) return;
 const overlay = document.getElementById('staff-login-loading');
 const button = form.querySelector('button[name="action"]');
 let submitting = false;
 form.addEventListener('submit', event => {
  if (submitting || event.defaultPrevented) { event.preventDefault(); return; }
  submitting = true;
  form.setAttribute('aria-busy','true');
  button.setAttribute('aria-disabled','true');
  overlay.hidden = false;
 });
 window.addEventListener('pageshow', () => {
  submitting = false;
  overlay.hidden = true;
  form.removeAttribute('aria-busy');
  button.removeAttribute('aria-disabled');
 });
})();
</script>
</body></html>
