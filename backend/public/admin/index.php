<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$count = fn(string $sql) => (int) q($sql)->fetchColumn();
$stats = [
    ['_inbox', $count('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0'), 'Unread messages', '/admin/messages.php'],
    ['email', $count('SELECT COUNT(*) FROM contact_messages'), 'All messages', '/admin/messages.php'],
    ['briefcase', $count('SELECT COUNT(*) FROM services WHERE is_active = 1'), 'Services shown', '/admin/section.php?key=services'],
    ['_faq', $count('SELECT COUNT(*) FROM faqs WHERE is_active = 1'), 'FAQs shown', '/admin/section.php?key=faq'],
];
$sections = q('SELECT * FROM sections ORDER BY sort_order, id')->fetchAll();
$messages = q('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 5')->fetchAll();
admin_header('Dashboard', 'dashboard');
?>
<div class="stats">
<?php foreach ($stats as [$icon, $number, $label, $url]): ?>
  <a class="stat" href="<?= $url ?>"><span class="chip"><?= icon($icon) ?></span><span><b><?= $number ?></b><?= $label ?></span></a>
<?php endforeach ?>
</div>
<section class="card">
  <div class="card-head"><h2>Page sections</h2><p>Use the switch to show or hide a section on the website.</p></div>
  <ul class="items">
  <?php foreach ($sections as $row): ?>
    <li><span class="chip"><?= icon(section_schema()[$row['section_key']]['icon'] ?? 'star') ?></span>
      <div class="item-text"><strong><?= e($row['name']) ?></strong></div>
      <?= toggle('sections', $row, $row['name']) ?>
      <div class="actions">
        <a class="btn small" href="/admin/section.php?key=<?= e($row['section_key']) ?>"><?= icon('_edit') ?>Edit<span class="sr"> <?= e($row['name']) ?></span></a>
        <a class="btn small outline" target="_blank" rel="noopener" href="<?= site_url('#' . $row['section_key']) ?>"><?= icon('_eye') ?>View<span class="sr"> <?= e($row['name']) ?> on website</span></a>
      </div></li>
  <?php endforeach ?>
  </ul>
</section>
<section class="card">
  <div class="card-head"><h2>Latest messages</h2><a class="btn small" href="/admin/messages.php">View all</a></div>
  <?php if (!$messages): ?><p class="empty">No messages yet.</p><?php else: ?>
  <ul class="items">
  <?php foreach ($messages as $row): ?>
    <li class="<?= $row['is_read'] ? '' : 'unread' ?>"><span class="chip"><?= icon('email') ?></span><div class="item-text"><strong><?= e($row['name']) ?></strong><small><?= e($row['service']) ?> - <?= e(date('d M Y, h:i A', strtotime($row['created_at']))) ?></small></div>
    <div class="actions"><a class="btn small" href="/admin/messages.php?id=<?= $row['id'] ?>">Open<span class="sr"> message from <?= e($row['name']) ?></span></a></div></li>
  <?php endforeach ?>
  </ul><?php endif ?>
</section>
<?php admin_footer();
