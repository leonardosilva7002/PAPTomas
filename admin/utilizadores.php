<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'toggle') {
        db()->prepare('UPDATE customers SET active = 1 - active WHERE id = ?')->execute([$id]);
        flash('Estado da conta atualizado.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        db()->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
        flash('Cliente apagado. As encomendas mantêm-se no histórico da loja.');
    }
    redirect(url('admin/utilizadores.php'));
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT c.*, COUNT(o.id) AS n, COALESCE(SUM(CASE WHEN o.status <> 'cancelada' THEN o.total ELSE 0 END),0) AS spent
          FROM customers c LEFT JOIN orders o ON o.customer_id = c.id";
$args = [];
if ($q !== '') { $like = '%' . addcslashes($q, '%_\\') . '%'; $sql .= ' WHERE c.name LIKE ? OR c.email LIKE ?'; $args = [$like, $like]; }
$st = db()->prepare($sql . ' GROUP BY c.id ORDER BY c.id DESC');
$st->execute($args);
$rows = $st->fetchAll();

admin_header('Utilizadores', 'utilizadores');
?>
<p class="muted">Contas de clientes da loja. As contas do gestor estão em <a href="<?= e(url('admin/admins.php')) ?>">Administradores</a>.</p>
<div class="toolbar"><form method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome ou email…"><button class="a-btn ghost" type="submit">Procurar</button></form></div>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Cliente</th><th>Registo</th><th>Encomendas</th><th>Total gasto</th><th>Conta</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr class="<?= $c['active'] ? '' : 'off' ?>">
      <td><b><?= e($c['name']) ?></b><br><small><?= e($c['email']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?></small></td>
      <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
      <td><?= (int) $c['n'] ?></td>
      <td><?= euro($c['spent']) ?></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="pill <?= $c['active'] ? 'on' : '' ?>" type="submit"><?= $c['active'] ? 'Ativa' : 'Bloqueada' ?></button></form></td>
      <td class="actions"><form method="post" onsubmit="return confirm('Apagar este cliente? Esta ação não se pode desfazer.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="action" value="delete"><button class="link danger" type="submit">Apagar</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">Sem clientes.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
<?php admin_footer();
