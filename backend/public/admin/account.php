<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$admin = q('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id']])->fetch();
$username = $admin['username'];
$errors = [];
$post = fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$twoStep = (bool) q('SELECT 1 FROM admin_totp WHERE admin_id = ?', [$admin['id']])->fetchColumn();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
}
if (in_array($post('do'), ['totp_on', 'totp_off'], true)) {
    if (!password_verify($post('totp_password'), $admin['password_hash'])) {
        $errors['totp_password'] = 'The current password is not correct.';
    }
    if ($post('do') === 'totp_on') {
        $secret = $_SESSION['new_totp'] ?? '';
        $step = $secret !== '' ? totp_check($secret, $post('totp_code')) : 0;
        if (!$step) {
            $errors['totp_code'] = 'That code is not correct. Please enter the newest code.';
        }
        if (!$errors) {
            q('DELETE FROM admin_totp WHERE admin_id = ?', [$admin['id']]);
            q('INSERT INTO admin_totp (admin_id, secret, last_step) VALUES (?, ?, ?)', [$admin['id'], encrypt_secret($secret), $step]);
        }
    } elseif (!$errors) {
        q('DELETE FROM admin_totp WHERE admin_id = ?', [$admin['id']]);
    }
    if (!$errors) {
        unset($_SESSION['new_totp']);
        flash($post('do') === 'totp_on' ? 'Two-step login is on. You will need a code the next time you log in.' : 'Two-step login is off.');
        redirect('/admin/account.php');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($post('username'));
    $new = $post('new_password');
    if (!preg_match('/^[\w.@-]{3,60}$/D', $username)) {
        $errors['username'] = 'Use 3 to 60 letters, numbers, dots, dashes or @.';
    } elseif (q('SELECT 1 FROM admins WHERE username = ? AND id <> ?', [$username, $admin['id']])->fetchColumn()) {
        $errors['username'] = 'That username is already used.';
    }
    if (!password_verify($post('current_password'), $admin['password_hash'])) {
        $errors['current_password'] = 'The current password is not correct.';
    }
    if ($new !== '' && (strlen($new) < 8 || strlen($new) > 72)) {
        $errors['new_password'] = 'Use 8 to 72 characters.';
    } elseif ($new !== $post('confirm_password')) {
        $errors['confirm_password'] = 'The two new passwords do not match.';
    }
    if (!$errors) {
        q('UPDATE admins SET username = ?, password_hash = ? WHERE id = ?', [$username, $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $admin['password_hash'], $admin['id']]);
        if ($new !== '') {
            session_regenerate_id(true);
            $_SESSION['stamp'] = password_stamp(q('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']])->fetch());
        }
        flash('Account saved.');
        redirect('/admin/account.php');
    }
}
admin_header('My account', 'account');
$field = function (string $name, string $label, string $type, string $complete, string $value = '', string $hint = '') use ($errors): void {
    $input = "<input id=\"$name\" name=\"$name\" type=\"$type\" autocomplete=\"$complete\" value=\"" . e($value) . '"' . (in_array($name, ['username', 'current_password', 'totp_password', 'totp_code'], true) ? ' required' : '') . '>';
    echo "<div class=\"field\"><label for=\"$name\">$label</label>" . ($type === 'password' ? password_box($input) : $input) . ($hint ? "<p class=\"hint\">$hint</p>" : '') . (isset($errors[$name]) ? '<p class="error">' . e($errors[$name]) . '</p>' : '') . '</div>';
};
?>
<section class="card">
  <div class="card-head"><h2>Login details</h2></div>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <?php
    $field('username', 'Username', 'text', 'username', $username);
    $field('current_password', 'Current password', 'password', 'current-password');
    $field('new_password', 'New password', 'password', 'new-password', '', 'Leave empty to keep your current password.');
    $field('confirm_password', 'Repeat new password', 'password', 'new-password');
    ?>
    <div class="form-actions"><button class="btn gold">Save changes</button></div>
  </form>
</section>
<section class="card">
  <div class="card-head"><h2>Two-step login <small class="tag">Optional</small></h2><p><?= $twoStep ? 'On' : 'Off' ?></p></div>
  <?php if ($twoStep): ?>
  <form method="post" class="form guide">
    <?= csrf_field() ?>
    <p>Two-step login is <strong>on</strong>. When you log in, enter your password first, then the 6-digit code that your phone app is showing.</p>
    <p>To go back to using only a password, enter your password below and click "Turn off".</p>
    <?php $field('totp_password', 'Current password', 'password', 'current-password') ?>
    <input type="hidden" name="do" value="totp_off">
    <div class="form-actions"><button class="btn danger">Turn off</button></div>
  </form>
  <?php else: $secret = $_SESSION['new_totp'] ??= totp_new_secret(); ?>
  <div class="form guide">
    <p><strong>What is it?</strong> An extra lock for this admin panel. After your password, you also enter a 6-digit code from an app on your phone. Someone who learns your password still cannot get in.</p>
    <p><strong>Do I need it?</strong> The admin panel works without it. We recommend it once the website is live.</p>
    <details<?= isset($errors['totp_code']) || isset($errors['totp_password']) ? ' open' : '' ?>>
      <summary class="btn outline">Show me how to set it up</summary>
      <form method="post">
        <?= csrf_field() ?>
        <ol class="steps">
          <li><strong>Get the app</strong><p>On your phone, install Google Authenticator or Microsoft Authenticator from the app store. Both are free.</p></li>
          <li><strong>Add this website to the app</strong>
            <p><b>Easiest way: scan this QR code.</b> In the app, tap +. In Microsoft Authenticator, then choose "Other account (Google, Facebook, etc.)". In Google Authenticator, choose "Scan a QR code". Point your phone at this picture:</p>
            <?= totp_qr_svg(totp_uri($secret, $admin['username'])) ?>

            <p><b>Cannot scan? Type the key instead.</b></p>
            <p>In Microsoft Authenticator:</p>
            <ol class="substeps">
              <li>Tap +, then "Other account (Google, Facebook, etc.)". Do not choose "Personal" or "Work or school". Those are for Microsoft accounts.</li>
              <li>When the QR scanner opens, tap "Or enter code manually", usually at the bottom of the screen. If the app asks to use the camera, you can say no.</li>
              <li>Type any account name, such as "Victory Flag Admin". Enter the key below as the secret key, then tap "Finish" or "Add".</li>
            </ol>
            <p>In Google Authenticator: tap +, then "Enter a setup key". Type any account name and the key below, choose "Time based", then tap "Add".</p>
            <p class="setup-key"><?= trim(chunk_split($secret, 4, ' ')) ?></p>
            <p class="hint">Do not share the QR code or this key with anyone, and do not send screenshots of them. To get a new key, log out and log in again.</p></li>
          <li><strong>Enter the code from the app</strong><p>The app now shows a 6-digit code that changes every 30 seconds. Type the newest one here.</p>
            <?php $field('totp_code', '6-digit code from the app', 'text', 'one-time-code') ?></li>
          <li><strong>Confirm with your admin password</strong><p>This is the password you use to log in here.</p>
            <?php $field('totp_password', 'Current password', 'password', 'current-password') ?></li>
        </ol>
        <input type="hidden" name="do" value="totp_on">
        <div class="form-actions"><button class="btn gold">Turn on</button></div>
      </form>
    </details>
  </div>
  <?php endif ?>
</section>
<?php admin_footer();
