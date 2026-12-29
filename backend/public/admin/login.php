<?php
require __DIR__ . '/../../src/admin.php';

if (logged_in()) {
    redirect('/admin/');
}
$error = '';
$username = '';
$post = fn(string $key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$failed = function (string $message) use ($ip): string {
    q('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)', [$ip, date('Y-m-d H:i:s')]);
    return $message;
};
// The password was right and the authenticator code is still needed (valid for 5 minutes).
if (isset($_GET['restart']) || time() - ($_SESSION['pending']['time'] ?? 0) > 300) {
    unset($_SESSION['pending']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $since = date('Y-m-d H:i:s', time() - 900);
    if (!hash_equals(csrf_token(), $post('csrf'))) {
        $error = 'The page expired. Please try again.';
    } elseif ((int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?', [$ip, $since])->fetchColumn() >= 5) {
        http_response_code(429);
        header('Retry-After: 900');
        $error = 'Too many wrong attempts. Please wait 15 minutes.';
    } elseif (isset($_SESSION['pending'])) {
        $admin = q('SELECT a.*, t.secret, t.last_step FROM admins a JOIN admin_totp t ON t.admin_id = a.id WHERE a.id = ?', [$_SESSION['pending']['id']])->fetch();
        $step = $admin ? totp_check(decrypt_secret($admin['secret']), $post('code'), (int) $admin['last_step']) : 0;
        if ($step) {
            q('UPDATE admin_totp SET last_step = ? WHERE admin_id = ?', [$step, $admin['id']]);
            log_in($admin);
        }
        $error = $failed('That code is not correct. Please enter the newest code.');
    } else {
        $username = trim($post('username'));
        $admin = q('SELECT * FROM admins WHERE username = ?', [$username])->fetch();
        // Checking a dummy hash keeps the timing the same when the username does not exist.
        $match = password_verify($post('password'), $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if ($admin && $match) {
            if (!q('SELECT 1 FROM admin_totp WHERE admin_id = ?', [$admin['id']])->fetchColumn()) {
                log_in($admin);
            }
            session_regenerate_id(true);
            $_SESSION['pending'] = ['id' => (int) $admin['id'], 'time' => time()];
        } else {
            $error = $failed('Wrong username or password.');
        }
    }
}
$pending = isset($_SESSION['pending']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Log in | Victory Flag Admin</title>
<link rel="icon" href="/<?= e(setting('favicon')) ?>">
<link rel="stylesheet" href="/admin/assets/admin.css">
<style>:root{--navy:<?= e(setting('color_navy')) ?>;--gold:<?= e(setting('color_gold')) ?>;--gold-light:<?= e(setting('color_gold_light')) ?>}</style>
</head>
<body class="login">
<main class="login-card">
  <img src="/<?= e(setting('logo')) ?>" alt="<?= e(setting('company_name')) ?>" width="110" height="94">
  <h1>Admin Panel</h1>
  <p><?= $pending ? 'Enter the 6-digit code from your authenticator app' : 'Log in to manage your website' ?></p>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post">
    <?= csrf_field() ?>
    <?php if ($pending): ?>
    <div class="field"><label for="code">Code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus></div>
    <button class="btn gold wide">Confirm</button>
    <p><a href="?restart=1">Use a different account</a></p>
    <?php else: ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" autocomplete="username" required autofocus value="<?= e($username) ?>"></div>
    <div class="field"><label for="password">Password</label><div class="password"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" aria-label="Show password" hidden><?= icon('_eye') ?></button></div></div>
    <button class="btn gold wide">Log in</button>
    <?php endif ?>
  </form>
</main>
<script src="/admin/assets/password.js" defer></script>
</body>
</html>
