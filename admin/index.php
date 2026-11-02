<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$stats = [
    'Produtos ativos'      => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn(),
    'Encomendas pendentes' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pendente'")->fetchColumn(),
    'Faturação'            => euro((float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelada'")->fetchColumn()),
    'Subscritores'         => (int) $pdo->query('SELECT COUNT(*) FROM newsletter')->fetchColumn(),
];
$recent = $pdo->query('SELECT id, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
$low = $pdo->query('SELECT p.id, p.name, s.size, s.stock FROM product_sizes s JOIN products p ON p.id = s.product_id
                    WHERE p.active = 1 AND s.stock <= 3 ORDER BY s.stock, p.name LIMIT 10')->fetchAll();

admin_header('Painel', 'painel');
?>
<div class="stats">
  <?php foreach ($stats as $label => $value): ?>
    <div class="stat"><b><?= e((string) $value) ?></b><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="two-col">
  <section class="card">
    <h2>Últimas encomendas</h2>
    <?php if ($recent): ?>
    <table class="a-table">
      <thead><tr><th>Nº</th><th>Cliente</th><th>Total</th><th>Estado</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $o): ?>
        <tr>
          <td>#<?= str_pad((string) $o['id'], 4, '0', STR_PAD_LEFT) ?></td>
          <td><?= e($o['customer_name']) ?></td>
          <td><?= euro($o['total']) ?></td>
          <td><?= status_badge($o['status']) ?></td>
          <td><a href="<?= e(url('admin/encomenda.php?id=' . $o['id'])) ?>">Abrir</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?><p class="muted">Ainda não há encomendas.</p><?php endif; ?>
  </section>

  <section class="card">
    <h2>Stock a acabar</h2>
    <?php if ($low): ?>
    <table class="a-table">
      <thead><tr><th>Produto</th><th>Tam.</th><th>Stock</th></tr></thead>
      <tbody>
      <?php foreach ($low as $l): ?>
        <tr><td><a href="<?= e(url('admin/produto_form.php?id=' . $l['id'])) ?>"><?= e($l['name']) ?></a></td><td><?= $l['size'] ?></td><td><b><?= $l['stock'] ?></b></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?><p class="muted">Tudo com stock suficiente.</p><?php endif; ?>
  </section>
</div>
<?php admin_footer();
