<?php
require __DIR__ . '/../../src/admin.php';
require_login();

$status = ['sent' => 'Emailed', 'failed' => 'Email failed', 'not_configured' => 'Saved only'];
$delete = fn(array $row) => '<form method="post" action="/admin/action.php" data-confirm="Delete the message from ' . e($row['name']) . '? This cannot be undone.">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="type" value="contact_messages"><input type="hidden" name="id" value="' . $row['id'] . '"><button class="btn small danger">' . icon('_delete') . 'Delete<span class="sr"> message from ' . e($row['name']) . '</span></button></form>';

if (isset($_GET['id'])) {
    $row = q('SELECT * FROM contact_messages WHERE id = ?', [(int) $_GET['id']])->fetch();
    if (!$row) {
        flash('That message no longer exists.', 'error');
        redirect('/admin/messages.php');
    }
    q('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$row['id']]);
    admin_header('Message', 'messages');
    ?>
<section class="card">
  <div class="card-head"><h2><?= e($row['name']) ?></h2><a class="btn small" href="/admin/messages.php"><?= icon('_back') ?>Back</a></div>
  <dl class="details">
    <dt>Email</dt><dd><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></dd>
    <dt>Phone</dt><dd><a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a></dd>
    <dt>Service</dt><dd><?= e($row['service']) ?></dd>
    <dt>Received</dt><dd><?= e(date('d M Y, h:i A', strtotime($row['created_at']))) ?></dd>
    <dt>Email status</dt><dd><?= $status[$row['email_status']] ?><?= $row['email_error'] !== '' ? ' - ' . e($row['email_error']) : '' ?></dd>
    <dt>Message</dt><dd class="message"><?= nl2br(e($row['message'])) ?></dd>
  </dl>
  <div class="link-row"><a class="btn gold" href="mailto:<?= e($row['email']) ?>"><?= icon('email') ?>Reply</a><?= $delete($row) ?></div>
</section>
<?php
    admin_footer();
    exit;
}

$perPage = 20;
$total = (int) q('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
$rows = q('SELECT * FROM contact_messages ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . ($page - 1) * $perPage)->fetchAll();
admin_header('Messages', 'messages');
?>
<section class="card">
  <div class="card-head"><h2>Contact form messages</h2><p><?= $total ?> in total</p></div>
  <?php if (!$rows): ?><p class="empty">No messages yet. They will appear here when a visitor sends the contact form.</p><?php else: ?>
  <ul class="items">
  <?php foreach ($rows as $row): ?>
    <li class="<?= $row['is_read'] ? '' : 'unread' ?>"><span class="chip"><?= icon('email') ?></span>
      <div class="item-text"><strong><?= e($row['name']) ?></strong><small><?= e($row['service']) ?> - <?= e(date('d M Y, h:i A', strtotime($row['created_at']))) ?></small></div>
      <span class="tag <?= $row['email_status'] ?>"><?= $status[$row['email_status']] ?></span>
      <div class="actions"><a class="btn small" href="/admin/messages.php?id=<?= $row['id'] ?>"><?= icon('_eye') ?>Open<span class="sr"> message from <?= e($row['name']) ?></span></a><?= $delete($row) ?></div></li>
  <?php endforeach ?>
  </ul>
  <?php if ($pages > 1): ?><nav class="link-row" aria-label="Pages"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="btn small <?= $i === $page ? 'gold' : '' ?>" href="?page=<?= $i ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor ?></nav><?php endif ?>
  <?php endif ?>
</section>
<?php admin_footer();
