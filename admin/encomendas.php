<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$status = isset(ORDER_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$page   = max(1, (int) ($_GET['p'] ?? 1));
$per    = 20;

$where = $status ? 'WHERE status = ?' : '';
$args  = $status ? [$status] : [];
$cnt = db()->prepare("SELECT COUNT(*) FROM orders $where"); $cnt->execute($args);
$total = (int) $cnt->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page  = min($page, $pages);

$st = db()->prepare("SELECT o.*, (SELECT SUM(qty) FROM order_items WHERE order_id = o.id) AS items
                       FROM orders o $where ORDER BY o.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$orders = $st->fetchAll();

admin_header('Encomendas', 'encomendas');
?>
<div class="tabs">
  <a href="<?= e(url('admin/encomendas.php')) ?>"<?= $status === '' ? ' aria-current="true"' : '' ?>>Todas</a>
  <?php foreach (ORDER_STATUSES as $k => $label): ?>
    <a href="<?= e(url('admin/encomendas.php?status=' . $k)) ?>"<?= $status === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<section class="card flush">
<table class="a-table">
  <thead><tr><th>Nº</th><th>Data</th><th>Cliente</th><th>Artigos</th><th>Total</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td>#<?= str_pad((string) $o['id'], 4, '0', STR_PAD_LEFT) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
      <td><?= e($o['customer_name']) ?><br><small class="muted"><?= e($o['email']) ?></small></td>
      <td><?= (int) $o['items'] ?></td>
      <td><?= euro($o['total']) ?></td>
      <td><?= status_badge($o['status']) ?></td>
      <td><a href="<?= e(url('admin/encomenda.php?id=' . $o['id'])) ?>">Abrir</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="7" class="muted">Sem encomendas neste filtro.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?= e(url('admin/encomendas.php?' . http_build_query(array_filter(['status' => $status, 'p' => $i])))) ?>"<?= $i === $page ? ' aria-current="true"' : '' ?>><?= $i ?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
<?php admin_footer();
