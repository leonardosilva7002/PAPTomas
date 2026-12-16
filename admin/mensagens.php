<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'toggle')     db()->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    elseif (($_POST['action'] ?? '') === 'delete') db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    redirect(url('admin/mensagens.php'));
}

$rows = db()->query('SELECT * FROM contact_messages ORDER BY is_read, id DESC LIMIT 200')->fetchAll();
admin_header('Mensagens', 'mensagens');
?>
<?php foreach ($rows as $m): ?>
<section class="card">
  <h2><?= e($m['subject']) ?><?php if (!$m['is_read']): ?> <span class="badge st-pendente">Nova</span><?php endif; ?></h2>
  <p class="muted"><?= e($m['name']) ?> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> · <?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></p>
  <p><?= nl2br(e($m['message'])) ?></p>
  <div class="row-actions">
    <?php foreach (['toggle' => $m['is_read'] ? 'Marcar como nova' : 'Marcar como lida', 'delete' => 'Apagar'] as $act => $label): ?>
    <form method="post"<?= $act === 'delete' ? ' onsubmit="return confirm(\'Apagar esta mensagem?\')"' : '' ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><input type="hidden" name="action" value="<?= $act ?>"><button class="link<?= $act === 'delete' ? ' danger' : '' ?>" type="submit"><?= $label ?></button></form>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted">Ainda não há mensagens.</p><?php endif; ?>
<?php admin_footer();
