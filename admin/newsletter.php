<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    db()->prepare('DELETE FROM newsletter WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('Subscritor removido.');
    redirect(url('admin/newsletter.php'));
}

$rows = db()->query('SELECT id, email, created_at FROM newsletter ORDER BY id DESC')->fetchAll();

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="newsletter-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM para o Excel abrir os acentos bem
    fputcsv($out, ['email', 'subscrito_em'], ';');
    foreach ($rows as $r) fputcsv($out, [$r['email'], $r['created_at']], ';');
    exit;
}

admin_header('Newsletter', 'newsletter');
?>
<div class="toolbar">
  <span class="muted"><?= count($rows) ?> subscritor<?= count($rows) === 1 ? '' : 'es' ?></span>
  <a class="a-btn ghost" href="<?= e(url('admin/newsletter.php?export=1')) ?>">Exportar CSV</a>
</div>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Email</th><th>Subscrito em</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['email']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
      <td class="actions"><form method="post" onsubmit="return confirm('Remover este subscritor?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="link danger" type="submit">Remover</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="3" class="muted">Ainda ninguém subscreveu.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
<?php admin_footer();
