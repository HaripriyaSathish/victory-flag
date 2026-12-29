<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$schema = item_schema()[$type] ?? null;
if (!$schema || isset($schema['section'])) {
    redirect($schema ? '/admin/section.php?key=' . $schema['section'] : '/admin/');
}
admin_header($schema['name'], $type);
render_items($type);
admin_footer();
