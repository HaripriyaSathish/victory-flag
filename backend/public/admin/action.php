<?php
/** Small changes: show/hide switches and deleting. */
require __DIR__ . '/../../src/admin.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/');
}
check_csrf();

$do = $_POST['do'] ?? '';
$type = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
$id = (int) ($_POST['id'] ?? 0);
$items = item_schema();

if ($do === 'toggle' && ($type === 'sections' || isset($items[$type]))) {
    $label = $type === 'sections' ? 'name' : $items[$type]['label'];
    $row = q("SELECT $label AS label FROM $type WHERE id = ?", [$id])->fetch();
    if (!$row) {
        json_response(['error' => 'That item no longer exists. Refresh the page.'], 404);
    }
    $active = ($_POST['active'] ?? '') === '1' ? 1 : 0;
    q("UPDATE $type SET is_active = ? WHERE id = ?", [$active, $id]);
    json_response(['message' => '"' . $row['label'] . '" is now ' . ($active ? 'visible' : 'hidden') . ' on the website.']);
}

if ($do === 'delete' && isset($items[$type])) {
    q("DELETE FROM $type WHERE id = ?", [$id]);
    flash($items[$type]['one'] . ' deleted.');
    redirect(isset($items[$type]['section']) ? '/admin/section.php?key=' . $items[$type]['section'] : "/admin/list.php?type=$type");
}

if ($do === 'delete' && $type === 'contact_messages') {
    q('DELETE FROM contact_messages WHERE id = ?', [$id]);
    flash('Message deleted.');
    redirect('/admin/messages.php');
}
flash('That action is not available.', 'error');
redirect('/admin/');
