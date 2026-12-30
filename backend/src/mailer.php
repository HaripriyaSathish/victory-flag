<?php
declare(strict_types=1);

require_once __DIR__ . '/Smtp.php';
require_once __DIR__ . '/Brevo.php';

/** The Render site (where DATABASE_URL is set) sends with Brevo. Everywhere else uses the SMTP settings. */
function uses_brevo(): bool
{
    return env('DATABASE_URL') !== '';
}

function mail_server_ready(): bool
{
    return setting('smtp_from_email') !== '' && (uses_brevo() ? trim(env('BREVO_API_KEY')) : setting('smtp_host')) !== '';
}

function smtp_ready(): bool
{
    return setting('smtp_enabled') === '1' && mail_server_ready() && setting('smtp_to_email') !== '';
}

function send_mail(string $to, string $subject, string $text, string $html, string $replyTo = ''): void
{
    if (uses_brevo()) {
        (new Brevo(trim(env('BREVO_API_KEY'))))->send(setting('smtp_from_email'), setting('smtp_from_name'), $to, $subject, $html, $replyTo);
        return;
    }
    $smtp = new Smtp(
        setting('smtp_host'),
        (int) setting('smtp_port', '587'),
        setting('smtp_encryption', 'tls'),
        setting('smtp_username'),
        decrypt_secret(setting('smtp_password'))
    );
    $smtp->send(setting('smtp_from_email'), setting('smtp_from_name'), $to, $subject, $text, $html, $replyTo);
}

/** Simple branded email layout. $rows is a list of label => value. */
function mail_html(string $heading, string $intro, array $rows = []): string
{
    $navy = e(setting('color_navy', '#0A2240'));
    $gold = e(setting('color_gold_light', '#D8A23A'));
    $table = '';
    foreach ($rows as $label => $value) {
        $table .= '<tr><td style="padding:10px 12px;border-bottom:1px solid #eee;color:#666;width:110px;vertical-align:top">' . e($label) . '</td><td style="padding:10px 12px;border-bottom:1px solid #eee;color:#222">' . nl2br(e($value)) . '</td></tr>';
    }
    return '<div style="background:#f4f5f8;padding:24px;font-family:PT Sans,Arial,sans-serif;font-size:15px;line-height:1.6"><div style="max-width:600px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">'
        . "<div style=\"background:$navy;border-bottom:4px solid $gold;color:#fff;padding:20px 24px;font:bold 20px Georgia,serif\">" . e($heading) . '</div>'
        . '<div style="padding:24px;color:#222">' . nl2br(e($intro)) . ($table ? "<table style=\"width:100%;border-collapse:collapse;margin-top:16px\">$table</table>" : '') . '</div></div></div>';
}
