<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$schema = item_schema()[$type] ?? null;
if (!$schema) {
    redirect('/admin/');
}
$back = isset($schema['section']) ? '/admin/section.php?key=' . $schema['section'] : "/admin/list.php?type=$type";
$id = (int) ($_GET['id'] ?? 0);
$defaults = ['icon' => 'star', 'color' => setting('color_navy'), 'location' => 'header', 'button_text' => 'Learn More', 'button_link' => '#contact'];
$row = $id ? q("SELECT * FROM $type WHERE id = ?", [$id])->fetch() : $defaults + ['sort_order' => 1 + (int) q("SELECT COALESCE(MAX(sort_order), 0) FROM $type")->fetchColumn()];
if (!$row) {
    flash('That item no longer exists.', 'error');
    redirect($back);
}
$fields = $schema['fields'] + ['sort_order' => ['Position', 'number', ['required' => true, 'min' => 0, 'maxval' => 999, 'hint' => 'Smaller numbers come first.']]];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$values, $errors] = read_fields($fields, $row);
    if (!$errors) {
        if ($id) {
            q("UPDATE $type SET " . implode(', ', array_map(fn($column) => "$column = ?", array_keys($values))) . ' WHERE id = ?', [...array_values($values), $id]);
        } else {
            q("INSERT INTO $type (" . implode(', ', array_keys($values)) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')', array_values($values));
        }
        flash($schema['one'] . ($id ? ' saved.' : ' added.'));
        redirect($back);
    }
    $row = array_merge($row, $values);
}
$title = ($id ? 'Edit ' : 'Add ') . strtolower($schema['one']);
admin_header($title, isset($schema['section']) ? 'section-' . $schema['section'] : $type, isset($schema['section']) ? '#' . $schema['section'] : '');
?>
<section class="card">
  <div class="card-head"><h2><?= e($id ? (string) $row[$schema['label']] : 'New ' . strtolower($schema['one'])) ?></h2><a class="btn small" href="<?= $back ?>"><?= icon('_back') ?>Back</a></div>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => $field) {
        render_field($name, $field, (string) ($row[$name] ?? ''), $errors[$name] ?? '');
    } ?>
    <div class="form-actions"><button class="btn gold">Save</button><a class="btn outline" href="<?= $back ?>">Cancel</a></div>
  </form>
</section>
<?php admin_footer();
