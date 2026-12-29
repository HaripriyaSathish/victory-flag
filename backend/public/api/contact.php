<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/validation.php';
require __DIR__ . '/../../src/mailer.php';
security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_response(['error' => 'Method not allowed.'], 405);
}
if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    json_response(['error' => 'Please send the form as JSON.'], 415);
}

try {
    $input = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true);
    if (!is_array($input)) {
        json_response(['error' => 'The form could not be read. Please try again.'], 400);
    }
    // Hidden field that only bots fill in.
    if (!empty($input['website'])) {
        json_response(['message' => setting('form_success')]);
    }
    [$data, $errors] = validate_contact($input);
    if ($errors) {
        json_response(['error' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $since = date('Y-m-d H:i:s', time() - 3600);
    if ((int) q('SELECT COUNT(*) FROM contact_messages WHERE ip = ? AND created_at > ?', [$ip, $since])->fetchColumn() >= 5) {
        json_response(['error' => 'You have sent several messages already. Please try again in an hour, or call us.'], 429);
    }

    q('INSERT INTO contact_messages (name, email, phone, service, message, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$data['name'], $data['email'], $data['phone'], $data['service'], $data['message'], $ip, date('Y-m-d H:i:s')]);
    $id = (int) db()->lastInsertId();
} catch (Throwable $error) {
    error_log((string) $error);
    json_response(['error' => 'Your message could not be saved. Please try again, or call us.'], 500);
}

// The enquiry is already saved, so an email problem is recorded for the admin instead of failing the visitor.
if (smtp_ready()) {
    $tokens = ['{name}' => $data['name'], '{service}' => $data['service']];
    try {
        $rows = ['Name' => $data['name'], 'Email' => $data['email'], 'Phone' => $data['phone'], 'Service' => $data['service'], 'Message' => $data['message']];
        $text = '';
        foreach ($rows as $label => $value) {
            $text .= "$label: $value\n";
        }
        send_mail(setting('smtp_to_email'), strtr(setting('smtp_subject'), $tokens), $text, mail_html('New website enquiry', 'A visitor sent this message from the website contact form.', $rows), $data['email']);
        q("UPDATE contact_messages SET email_status = 'sent' WHERE id = ?", [$id]);
        if (setting('autoreply_enabled') === '1') {
            $body = strtr(setting('autoreply_body'), $tokens);
            send_mail($data['email'], strtr(setting('autoreply_subject'), $tokens), $body, mail_html(setting('company_name'), $body));
        }
    } catch (Throwable $error) {
        error_log('Contact email: ' . $error->getMessage());
        q("UPDATE contact_messages SET email_status = CASE WHEN email_status = 'sent' THEN 'sent' ELSE 'failed' END, email_error = ? WHERE id = ?", [mb_substr($error->getMessage(), 0, 255), $id]);
    }
}
json_response(['message' => setting('form_success')]);
