<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$key = is_string($_GET['key'] ?? null) ? $_GET['key'] : '';
$schema = section_schema()[$key] ?? null;
$row = $schema ? q('SELECT * FROM sections WHERE section_key = ?', [$key])->fetch() : null;
if (!$row) {
    flash('That section was not found.', 'error');
    redirect('/admin/');
}
$fields = $schema['fields'] + ['sort_order' => ['Position on page', 'number', ['required' => true, 'min' => 0, 'maxval' => 999, 'hint' => 'Smaller numbers come first.']]];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$values, $errors] = read_fields($fields, $row);
    if (!$errors) {
        $set = implode(', ', array_map(fn($column) => "$column = ?", array_keys($values)));
        q("UPDATE sections SET $set WHERE id = ?", [...array_values($values), $row['id']]);
        flash($row['name'] . ' section saved.');
        redirect("/admin/section.php?key=$key");
    }
    $row = array_merge($row, $values);
}
admin_header($row['name'], "section-$key", "#$key");
?>
<section class="card">
  <div class="card-head"><h2>Section content</h2><?= toggle('sections', $row, $row['name'] . ' section') ?></div>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => $field) {
        render_field($name, $field, (string) $row[$name], $errors[$name] ?? '');
    } ?>
    <div class="form-actions"><button class="btn gold">Save changes</button></div>
  </form>
</section>
<?php
foreach ($schema['items'] as $type) {
    render_items($type);
}
if ($key === 'contact') {
    echo '<section class="card"><div class="card-head"><h2>More contact settings</h2></div><div class="link-row"><a class="btn" href="/admin/settings.php?tab=contact">' . icon('phone') . 'Phone, email and address</a><a class="btn" href="/admin/settings.php?tab=form">' . icon('message') . 'Contact form</a><a class="btn" href="/admin/settings.php?tab=smtp">' . icon('_smtp') . 'Email</a></div></section>';
}
if ($key === 'hero') {
    echo '<section class="card"><div class="card-head"><h2>Header</h2></div><div class="link-row"><a class="btn" href="/admin/list.php?type=nav_links">' . icon('_link') . 'Menu links</a><a class="btn" href="/admin/settings.php?tab=brand">' . icon('_image') . 'Logo and header button</a></div></section>';
}
admin_footer();
