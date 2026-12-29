<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/totp.php';

const SESSION_HOURS = 8;

security_headers();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
ini_set('session.use_strict_mode', '1');
session_name('vf_admin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => is_https(), 'path' => '/']);
session_start();

set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    http_response_code(500);
    $message = $error instanceof PDOException ? 'The database could not be reached. Check that the database is running and that its login details are correct.' : 'Something went wrong. Please try again.';
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        json_response(['error' => $message], 500);
    }
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Error</title><link rel="stylesheet" href="/admin/assets/admin.css"><body class="login"><main class="login-card"><h1>Sorry</h1><p>' . e($message) . '</p></main></body></html>';
});

function icon(string $name): string
{
    static $icons = null;
    $icons ??= json_decode((string) file_get_contents(__DIR__ . '/icons.json'), true);
    [$box, $body] = $icons[$name] ?? $icons['star'];
    return "<svg viewBox=\"$box\" width=\"20\" height=\"20\" fill=\"currentColor\" aria-hidden=\"true\">$body</svg>";
}

/** Icon names an editor can choose (names starting with _ are for the interface). */
/** Puts the show/hide eye button beside a password input. */
function password_box(string $input): string
{
    return '<div class="password">' . $input . '<button type="button" aria-label="Show password" hidden>' . icon('_eye') . '</button></div>';
}

function icon_choices(): array
{
    return array_values(array_filter(array_keys(json_decode((string) file_get_contents(__DIR__ . '/icons.json'), true)), fn($name) => $name[0] !== '_'));
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Message shown in the centre popup on the next page. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '')) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_response(['error' => 'Your session has expired. Refresh the page and try again.'], 403);
        }
        flash('The form expired, or the upload was too large. Please try again.', 'error');
        redirect('/admin/');
    }
}

/** Changes whenever the password changes, so older logins on other devices stop working. */
function password_stamp(array $admin): string
{
    return substr(hash('sha256', $admin['password_hash']), 0, 24);
}

function log_in(array $admin): never
{
    session_regenerate_id(true);
    $_SESSION = ['admin_id' => (int) $admin['id'], 'stamp' => password_stamp($admin), 'since' => time()];
    q('UPDATE admins SET last_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $admin['id']]);
    q('DELETE FROM login_attempts WHERE ip = ? OR attempted_at < ?', [$_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s', time() - 86400)]);
    redirect('/admin/');
}

function logged_in(): bool
{
    if (empty($_SESSION['admin_id']) || time() - ($_SESSION['since'] ?? 0) > SESSION_HOURS * 3600) {
        return false;
    }
    $admin = q('SELECT password_hash FROM admins WHERE id = ?', [$_SESSION['admin_id']])->fetch();
    return $admin && hash_equals(password_stamp($admin), $_SESSION['stamp'] ?? '');
}

function require_login(): void
{
    if (!logged_in()) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_response(['error' => 'Please log in again.'], 401);
        }
        redirect('/admin/login.php');
    }
}

/** Saves an uploaded picture and returns its path, or null when no file was chosen. */
function save_upload(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('The picture is too large. The limit is 5 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('The picture could not be uploaded. Please try again.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || !@getimagesize($file['tmp_name'])) {
        throw new InvalidArgumentException('Please choose a JPG, PNG, WebP, GIF or ICO picture.');
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new InvalidArgumentException('The picture could not be saved. Check that the uploads folder is writable.');
    }
    return 'uploads/' . $name;
}

/** Validates posted values against the schema. Returns [values, errors]. */
function read_fields(array $fields, array $current): array
{
    $values = [];
    $errors = [];
    foreach ($fields as $name => [$label, $type, $options]) {
        $value = is_string($_POST[$name] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$name])) : '';
        if ($type === 'switch') {
            $values[$name] = $value === '1' ? '1' : '0';
            continue;
        }
        if ($type === 'image') {
            try {
                $value = save_upload($name) ?? (string) ($current[$name] ?? '');
            } catch (InvalidArgumentException $error) {
                $errors[$name] = $error->getMessage();
                $value = (string) ($current[$name] ?? '');
            }
        }
        if ($type === 'password') {
            if ($value !== '') {
                $values[$name] = encrypt_secret($value);
            }
            continue;
        }
        $limit = $options['max'] ?? ($type === 'textarea' ? 5000 : 255);
        if (!empty($options['required']) && $value === '') {
            $errors[$name] ??= "$label is required.";
        } elseif (mb_strlen($value) > $limit) {
            $errors[$name] = "$label can have up to $limit characters.";
        } elseif ($value !== '') {
            $problem = match ($type) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? '' : 'Enter a valid email address.',
                'link' => is_safe_link($value) ? '' : 'Enter a link that starts with #, /, https://, mailto: or tel:',
                'color' => preg_match('/^#[0-9a-f]{6}$/i', $value) ? '' : 'Choose a valid colour.',
                'phone' => preg_match('/^\+?[\d ]{7,20}$/D', $value) ? '' : 'Use digits and spaces only, with an optional + at the start.',
                'number' => ctype_digit($value) && (int) $value >= $options['min'] && (int) $value <= $options['maxval'] ? '' : "Enter a number from {$options['min']} to {$options['maxval']}.",
                'select' => isset($options['options'][$value]) ? '' : 'Choose an option from the list.',
                'icon' => in_array($value, icon_choices(), true) ? '' : 'Choose an icon from the list.',
                default => '',
            };
            if ($problem !== '') {
                $errors[$name] = $problem;
            }
        } elseif (in_array($type, ['color', 'select', 'icon'], true)) {
            $errors[$name] = "$label is required.";
        }
        $values[$name] = $value;
    }
    return [$values, $errors];
}

function render_field(string $name, array $field, string $value, string $error = ''): void
{
    [$label, $type, $options] = $field;
    $required = !empty($options['required']);
    $describedBy = trim(($error ? "$name-error " : '') . (isset($options['hint']) ? "$name-hint" : ''));
    $attributes = "id=\"$name\" name=\"$name\"" . ($required && $type !== 'image' ? ' required' : '') . ($error ? ' aria-invalid="true"' : '') . ($describedBy ? " aria-describedby=\"$describedBy\"" : '');

    echo '<div class="field field-' . $type . ($error ? ' has-error' : '') . '">';
    if ($type === 'switch') {
        echo "<label class=\"switch-row\"><input type=\"checkbox\" class=\"switch\" $attributes value=\"1\"" . ($value === '1' ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
    } elseif ($type === 'icon') {
        echo '<fieldset><legend>' . e($label) . '</legend><div class="icon-grid">';
        foreach (icon_choices() as $choice) {
            echo '<label title="' . e($choice) . '"><input type="radio" name="' . $name . '" value="' . e($choice) . '"' . ($choice === $value ? ' checked' : '') . ' aria-label="' . e(str_replace('-', ' ', $choice)) . '"><span>' . icon($choice) . '</span></label>';
        }
        echo '</div></fieldset>';
    } else {
        echo "<label for=\"$name\">" . e($label) . ($required ? ' <span class="req">*</span>' : '') . '</label>';
        if ($type === 'textarea') {
            echo "<textarea $attributes rows=\"" . ($options['rows'] ?? 4) . '" maxlength="' . ($options['max'] ?? 5000) . '">' . e($value) . '</textarea>';
        } elseif ($type === 'select') {
            echo "<select $attributes>";
            foreach ($options['options'] as $key => $text) {
                echo '<option value="' . e((string) $key) . '"' . ((string) $key === $value ? ' selected' : '') . '>' . e($text) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'image') {
            echo '<div class="image-field"><img alt="" src="' . ($value !== '' ? '/' . e($value) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=') . '" data-preview="' . $name . '">';
            echo "<input type=\"file\" accept=\"image/png,image/jpeg,image/webp,image/gif,.ico\" $attributes></div>";
        } elseif ($type === 'number') {
            echo "<input type=\"number\" $attributes min=\"{$options['min']}\" max=\"{$options['maxval']}\" value=\"" . e($value) . '">';
        } elseif ($type === 'password') {
            echo password_box("<input type=\"password\" $attributes autocomplete=\"new-password\" placeholder=\"" . ($value !== '' ? 'Saved - type to replace' : '') . '">');
        } else {
            $htmlType = ['email' => 'email', 'color' => 'color'][$type] ?? 'text';
            echo "<input type=\"$htmlType\" $attributes" . ' maxlength="' . ($options['max'] ?? 255) . '" value="' . e($value) . '">';
        }
    }
    if (isset($options['hint'])) {
        echo "<p class=\"hint\" id=\"$name-hint\">" . e($options['hint']) . '</p>';
    }
    if ($error) {
        echo "<p class=\"error\" id=\"$name-error\">" . e($error) . '</p>';
    }
    echo '</div>';
}

/** Show/hide switch. It saves straight away and confirms in the centre popup. */
function toggle(string $type, array $row, string $label): string
{
    return '<label class="toggle"><input type="checkbox" class="switch" data-toggle="' . e($type) . '" data-id="' . (int) $row['id'] . '"' . ($row['is_active'] ? ' checked' : '') . ' aria-label="Show ' . e($label) . ' on website"><span class="toggle-text">' . ($row['is_active'] ? 'Visible' : 'Hidden') . '</span></label>';
}

function site_url(string $anchor = ''): string
{
    return e(rtrim(env('SITE_URL', '/'), '/') . '/' . $anchor);
}

function render_items(string $type): void
{
    $schema = item_schema()[$type];
    $rows = q("SELECT * FROM $type ORDER BY " . ($type === 'nav_links' ? 'location, ' : '') . 'sort_order, id')->fetchAll();
    echo '<section class="card"><div class="card-head"><h2>' . e($schema['name']) . '</h2><a class="btn gold" href="/admin/item.php?type=' . $type . '">' . icon('_add') . 'Add ' . e(strtolower($schema['one'])) . '</a></div>';
    if (!$rows) {
        echo '<p class="empty">Nothing here yet.</p></section>';
        return;
    }
    echo '<ul class="items">';
    foreach ($rows as $row) {
        $label = $row[$schema['label']];
        $extra = isset($schema['extra']) ? $row[$schema['extra']] : '';
        if ($type === 'nav_links') {
            $extra = ($row['location'] === 'header' ? 'Top menu' : 'Footer') . ' - ' . $row['url'];
        }
        $thumb = !empty($row['image']) ? '<img src="/' . e($row['image']) . '" alt="" width="56" height="44">' : (isset($row['icon']) ? '<span class="chip">' . icon($row['icon']) . '</span>' : '<span class="chip">' . (int) $row['sort_order'] . '</span>');
        echo '<li>' . $thumb . '<div class="item-text"><strong>' . e($label) . '</strong>' . ($extra !== '' ? '<small>' . e($extra) . '</small>' : '') . '</div>' . toggle($type, $row, $label)
            . '<div class="actions"><a class="btn small" href="/admin/item.php?type=' . $type . '&amp;id=' . $row['id'] . '">' . icon('_edit') . 'Edit<span class="sr"> ' . e($label) . '</span></a>'
            . '<form method="post" action="/admin/action.php" data-confirm="Delete &quot;' . e($label) . '&quot;? This cannot be undone.">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="type" value="' . $type . '"><input type="hidden" name="id" value="' . $row['id'] . '"><button class="btn small danger">' . icon('_delete') . 'Delete<span class="sr"> ' . e($label) . '</span></button></form></div></li>';
    }
    echo '</ul></section>';
}

function admin_header(string $title, string $active, string $anchor = ''): void
{
    $unread = (int) q('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $sections = q('SELECT section_key, name, is_active FROM sections ORDER BY sort_order, id')->fetchAll();
    $schema = section_schema();
    $link = function (string $url, string $icon, string $text, string $key, string $after = '') use ($active): string {
        return '<a href="' . e($url) . '"' . ($key === $active ? ' class="active" aria-current="page"' : '') . '>' . icon($icon) . '<span>' . e($text) . '</span>' . $after . '</a>';
    };
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= csrf_token() ?>">
<title><?= e($title) ?> | Victory Flag Admin</title>
<link rel="icon" href="/<?= e(setting('favicon')) ?>">
<link rel="stylesheet" href="/admin/assets/admin.css">
<style>:root{--navy:<?= e(setting('color_navy')) ?>;--gold:<?= e(setting('color_gold')) ?>;--gold-light:<?= e(setting('color_gold_light')) ?>}</style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="/admin/"><span class="brand-logo"><img src="/<?= e(setting('logo')) ?>" alt="" width="46" height="39"></span><span><b><?= e(setting('company_name')) ?></b><small>Admin Panel</small></span></a>
  <nav aria-label="Admin menu">
    <?= $link('/admin/', '_dashboard', 'Dashboard', 'dashboard') ?>
    <?= $link('/admin/messages.php', '_inbox', 'Messages', 'messages', $unread ? "<em>$unread<span class=\"sr\"> unread</span></em>" : '') ?>
    <h2>Page sections</h2>
    <?php foreach ($sections as $row) {
        echo $link('/admin/section.php?key=' . $row['section_key'], $schema[$row['section_key']]['icon'] ?? 'star', $row['name'], 'section-' . $row['section_key'], $row['is_active'] ? '' : '<small class="hidden-tag">Hidden</small>');
    } ?>
    <h2>Links &amp; icons</h2>
    <?php foreach (['nav_links', 'social_links', 'floating_buttons'] as $type) {
        echo $link("/admin/list.php?type=$type", item_schema()[$type]['icon'], item_schema()[$type]['name'], $type);
    } ?>
    <h2>Settings</h2>
    <?php foreach (settings_schema() as $key => $tab) {
        echo $link("/admin/settings.php?tab=$key", $tab['icon'], $tab['name'], "settings-$key");
    } ?>
    <?= $link('/admin/account.php', '_lock', 'My account', 'account') ?>
  </nav>
</aside>
<div class="scrim" data-menu-close></div>
<div class="page">
  <header class="topbar">
    <button class="icon-btn menu-btn" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Open menu"><?= icon('_menu') ?></button>
    <h1><?= e($title) ?></h1>
    <a class="btn outline" href="<?= site_url($anchor) ?>" target="_blank" rel="noopener"><?= icon('_open') ?><span>View Website</span></a>
    <form method="post" action="/admin/logout.php"><?= csrf_field() ?><button class="btn"><?= icon('_logout') ?><span>Log out</span></button></form>
  </header>
  <main>
<?php
}

function admin_footer(): void
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?>
  </main>
</div>
<dialog class="popup" id="popup" aria-labelledby="popup-text">
  <div class="popup-icon ok"><?= icon('_check') ?></div><div class="popup-icon bad"><?= icon('_error') ?></div>
  <p id="popup-text"></p>
  <div class="popup-buttons"><button type="button" class="btn outline" data-cancel>Cancel</button><button type="button" class="btn gold" data-ok>OK</button></div>
</dialog>
<?php if ($flash): ?><div id="flash" hidden data-type="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif ?>
<script src="/admin/assets/admin.js"></script>
<script src="/admin/assets/password.js"></script>
</body>
</html>
<?php
}
