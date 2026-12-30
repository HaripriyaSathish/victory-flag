<?php
require __DIR__ . '/../../src/admin.php';
require __DIR__ . '/../../src/mailer.php';
require_login();

$tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'brand';
$schema = settings_schema()[$tab] ?? null;
if (!$schema) {
    redirect('/admin/settings.php?tab=brand');
}
$brevo = $tab === 'smtp' && uses_brevo();
if ($brevo) {
    $schema['fields'] = array_diff_key($schema['fields'], array_flip(['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password']));
    $schema['fields']['smtp_from_email'] = ['Email address you send from', 'email', ['hint' => 'It must be a verified sender in Brevo.']];
}
$current = settings();
$errors = [];
// Well-known email services: the server details are filled in automatically.
$mailPresets = [
    'hostinger' => ['smtp_host' => 'smtp.hostinger.com', 'smtp_port' => '465', 'smtp_encryption' => 'ssl'],
    'gmail' => ['smtp_host' => 'smtp.gmail.com', 'smtp_port' => '587', 'smtp_encryption' => 'tls'],
    'microsoft' => ['smtp_host' => 'smtp.office365.com', 'smtp_port' => '587', 'smtp_encryption' => 'tls'],
];
$provider = match (setting('smtp_host')) {
    '' => '',
    'smtp.hostinger.com' => 'hostinger',
    'smtp.gmail.com' => 'gmail',
    'smtp.office365.com' => 'microsoft',
    default => 'other',
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['do'] ?? '') === 'test' && $tab === 'smtp') {
        $to = is_string($_POST['test_to'] ?? null) ? trim($_POST['test_to']) : '';
        try {
            if (!mail_server_ready()) {
                throw new RuntimeException('Complete the steps above and save them first.');
            }
            send_mail($to, 'Test email from your website', 'Your email settings are working.', mail_html('Test email', 'Your email settings are working.'));
            flash("Test email sent to $to. Check the inbox, and the spam folder too.");
        } catch (Throwable $error) {
            $help = match (true) {
                $brevo && str_contains($error->getMessage(), '(401)') => ' Check BREVO_API_KEY in Render. If the message mentions an IP address, turn off "Block unknown IP addresses" in Brevo under Security, Authorized IPs.',
                $brevo => '',
                str_contains($error->getMessage(), 'Login was refused') => match ($provider) {
                    'hostinger' => ' Use the password of the mailbox itself, not your Hostinger account password.',
                    'gmail' => ' For Gmail, use the 16-letter App password, not your normal password.',
                    'microsoft' => ' Ask your Microsoft 365 administrator to allow "Authenticated SMTP" for this mailbox.',
                    default => '',
                },
                str_contains($error->getMessage(), 'Could not connect') => ' Check the mail server, port and security in step 1, and your internet connection.',
                default => '',
            };
            flash('The test email was not sent. ' . $error->getMessage() . $help, 'error');
        }
        redirect('/admin/settings.php?tab=smtp');
    }
    if ($tab === 'smtp' && !$brevo) {
        $provider = in_array($_POST['smtp_provider'] ?? '', ['hostinger', 'gmail', 'microsoft', 'other'], true) ? $_POST['smtp_provider'] : '';
        $sender = is_string($_POST['smtp_username'] ?? null) ? trim($_POST['smtp_username']) : '';
        if (isset($mailPresets[$provider])) {
            $_POST = [...$_POST, ...$mailPresets[$provider], 'smtp_from_email' => $sender];
        } elseif ($provider === '') {
            $_POST = [...$_POST, ...array_intersect_key($current, array_flip(['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_from_email']))];
        } elseif (($_POST['smtp_from_email'] ?? '') === '' && filter_var($sender, FILTER_VALIDATE_EMAIL)) {
            $_POST['smtp_from_email'] = $sender;
        }
        // Google shows App passwords with spaces between the letters.
        if ($provider === 'gmail' && is_string($_POST['smtp_password'] ?? null)) {
            $_POST['smtp_password'] = preg_replace('/\s+/', '', $_POST['smtp_password']);
        }
    }
    [$values, $errors] = read_fields($schema['fields'], $current);
    if ($tab === 'form' && !$errors && (int) $values['phone_min_digits'] > (int) $values['phone_max_digits']) {
        $errors['phone_max_digits'] = 'The maximum must be the same as or more than the minimum.';
    }
    if ($brevo && $values['smtp_enabled'] === '1') {
        foreach (['smtp_from_email' => 'Enter the email address to send from.', 'smtp_to_email' => 'Enter the address that should receive enquiries.'] as $name => $message) {
            if ($values[$name] === '') {
                $errors[$name] ??= $message;
            }
        }
    }
    if ($tab === 'smtp' && !$brevo) {
        if (isset($mailPresets[$provider]) && $values['smtp_username'] !== '' && !filter_var($values['smtp_username'], FILTER_VALIDATE_EMAIL)) {
            $errors['smtp_username'] = 'Enter the full email address, for example name@your-domain.com.';
        }
        if (isset($mailPresets[$provider])) {
            unset($errors['smtp_from_email']);
        }
        if ($values['smtp_enabled'] === '1') {
            $needed = $provider === 'other'
                ? ['smtp_host' => 'Enter the mail server.', 'smtp_from_email' => 'Enter the address to send from.']
                : ['smtp_username' => 'Enter the email address to send from.'];
            foreach ($needed + ['smtp_to_email' => 'Enter the address that should receive enquiries.'] as $name => $message) {
                if ($values[$name] === '') {
                    $errors[$name] ??= $message;
                }
            }
            if ($values['smtp_username'] !== '' && ($values['smtp_password'] ?? $current['smtp_password'] ?? '') === '') {
                $errors['smtp_password'] = 'Enter the password.';
            }
            if ($provider === '') {
                $errors['smtp_provider'] = 'Choose your email service first.';
            }
        }
    }
    if (!$errors) {
        db()->beginTransaction();
        foreach ($values as $name => $value) {
            save_setting($name, $value);
        }
        db()->commit();
        flash($schema['name'] . ' settings saved.');
        redirect("/admin/settings.php?tab=$tab");
    }
    unset($values['smtp_password']); // It was not saved, so it has to be typed again.
    $current = array_merge($current, $values);
}
admin_header($schema['name'], "settings-$tab");
?>
<?php if ($tab !== 'smtp'): ?>
<section class="card">
  <div class="card-head"><h2><?= e($schema['name']) ?> settings</h2></div>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <?php foreach ($schema['fields'] as $name => $field) {
        render_field($name, $field, (string) ($current[$name] ?? ''), $errors[$name] ?? '');
    } ?>
    <div class="form-actions"><button class="btn gold">Save changes</button></div>
  </form>
</section>
<?php else:
    $show = function (string $name) use ($schema, $current, $errors): void {
        render_field($name, $schema['fields'][$name], (string) ($current[$name] ?? ''), $errors[$name] ?? '');
    };
    if (!$brevo && ($current['smtp_from_email'] ?? '') === ($current['smtp_username'] ?? '')) {
        $current['smtp_from_email'] = ''; // Only shown when it differs from the sign-in address.
    }
    $saved = mail_server_ready();
    ?>
<section class="card">
  <div class="card-head"><h2>Get enquiries by email</h2><p><?= smtp_ready() ? 'On' : ($saved ? 'Off' : 'Not set up') ?></p></div>
  <form method="post" class="form guide mail" data-mail>
    <?= csrf_field() ?>
    <p>Every message from the contact form is always saved under <a href="/admin/messages.php">Messages</a>. Follow these steps to also receive them in your inbox.</p>
    <ol class="steps">
      <?php if ($brevo): ?>
      <li><strong>Connect Brevo</strong>
        <?php if (trim(env('BREVO_API_KEY')) !== ''): ?><p>The Brevo API key is added. This website sends its email with Brevo.</p>
        <?php else: ?><div class="tip"><p><b>The Brevo API key is missing.</b> This website sends its email with Brevo:</p>
          <ol><li>In Brevo, open <a href="https://app.brevo.com/settings/keys/api" target="_blank" rel="noopener">API keys</a> and create a key.</li><li>In Render, open this website, then Environment.</li><li>Add a variable named BREVO_API_KEY, paste the key as its value and save.</li></ol></div><?php endif ?></li>
      <li><strong>Choose the sender</strong><p>In Brevo, add this address under Senders and verify it first.</p>
        <?php $show('smtp_from_email') ?></li>
      <?php else: ?>
      <li><strong>Choose your email service</strong><p>Which service do you use to send email?</p>
        <fieldset class="field<?= isset($errors['smtp_provider']) ? ' has-error' : '' ?>"><legend class="sr">Email service</legend>
          <div class="choices">
          <?php foreach (['hostinger' => ['Hostinger', 'Email from Hostinger'], 'gmail' => ['Gmail', 'Gmail or Google Workspace'], 'microsoft' => ['Microsoft 365', 'Outlook for business'], 'other' => ['Other', 'Any other email company']] as $key => [$label, $note]): ?>
            <label><input type="radio" name="smtp_provider" value="<?= $key ?>"<?= $provider === $key ? ' checked' : '' ?>><span><b><?= $label ?></b><small><?= $note ?></small></span></label>
          <?php endforeach ?>
          </div>
          <?php if (isset($errors['smtp_provider'])): ?><p class="error"><?= e($errors['smtp_provider']) ?></p><?php endif ?>
        </fieldset>
        <fieldset class="server" data-for="other"><legend class="sr">Mail server details</legend>
          <p>Your hosting or email company can give you these details.</p>
          <?php $show('smtp_host') ?>
          <?php $show('smtp_port') ?>
          <?php $show('smtp_encryption') ?>
          <?php $show('smtp_from_email') ?>
        </fieldset></li>
      <li><strong>Sign in to that email</strong>
        <div class="tip" data-for="hostinger"><p><b>Use the mailbox password</b>, the one you use to open this email. It is not your Hostinger account password. You can reset it in Hostinger under Emails.</p></div>
        <div class="tip" data-for="gmail"><p><b>Gmail needs an App password</b>, not your normal password:</p>
          <ol><li>Turn on 2-Step Verification in your Google Account.</li><li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">Google App passwords</a>, type any name and click Create.</li><li>Copy the 16 letters into the Password box below.</li></ol></div>
        <div class="tip" data-for="microsoft"><p><b>Ask your Microsoft 365 administrator</b> to allow "Authenticated SMTP" for this mailbox. Microsoft is phasing out this way of signing in, so ask them how long it will stay available for you.</p></div>
        <?php $show('smtp_username') ?>
        <?php $show('smtp_password') ?></li>
      <?php endif ?>
      <li><strong>Choose where enquiries go</strong>
        <?php $show('smtp_to_email') ?>
        <?php $show('smtp_from_name') ?>
        <?php $show('smtp_subject') ?></li>
      <li><strong>Thank the visitor (optional)</strong><p>The visitor can get an automatic email after sending the form.</p>
        <?php $show('autoreply_enabled') ?>
        <div class="server" data-reply>
          <?php $show('autoreply_subject') ?>
          <?php $show('autoreply_body') ?>
        </div></li>
      <li><strong>Turn it on and save</strong>
        <?php $show('smtp_enabled') ?>
        <div class="form-actions"><button class="btn gold">Save changes</button></div></li>
    </ol>
  </form>
</section>
<section class="card">
  <div class="card-head"><h2>Check that it works</h2></div>
  <?php if ($saved): ?>
  <form method="post" class="form inline">
    <?= csrf_field() ?><input type="hidden" name="do" value="test">
    <div class="field"><label for="test_to">Send a test email to</label><input type="email" id="test_to" name="test_to" required value="<?= e(setting('smtp_to_email')) ?>"></div>
    <button class="btn"><?= icon('send') ?>Send test</button>
  </form>
  <?php else: ?><p class="empty">Save the steps above first. Then you can send a test email from here.</p><?php endif ?>
</section>
<?php endif;
admin_footer();
