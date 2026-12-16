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
    'Clientes'             => (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'Mensagens por ler'    => (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn(),
];
$recent = $pdo->query('SELECT id, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
$low = $pdo->query('SELECT p.id, p.name, s.size, s.stock FROM product_sizes s JOIN products p ON p.id = s.product_id
                    WHERE p.active = 1 AND s.stock <= 3 ORDER BY s.stock, p.name LIMIT 10')->fetchAll();

/* vendas dos últimos 14 dias (os dias sem vendas também aparecem) */
$sales = [];
for ($d = 13; $d >= 0; $d--) $sales[(string) $pdo->query("SELECT DATE_FORMAT(CURDATE() - INTERVAL $d DAY, '%Y-%m-%d')")->fetchColumn()] = 0.0;
foreach ($pdo->query("SELECT DATE(created_at) AS d, SUM(total) AS t FROM orders WHERE status <> 'cancelada' AND created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)") as $r) $sales[$r['d']] = (float) $r['t'];
$max = max($sales) ?: 1;
$top = $pdo->query("SELECT i.product_name, SUM(i.qty) AS n, SUM(i.qty * i.unit_price) AS t FROM order_items i JOIN orders o ON o.id = i.order_id
                    WHERE o.status <> 'cancelada' GROUP BY i.product_name ORDER BY n DESC, t DESC LIMIT 5")->fetchAll();

admin_header('Painel', 'painel');
?>
<div class="stats">
  <?php foreach ($stats as $label => $value): ?>
    <div class="stat"><b><?= e((string) $value) ?></b><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="two-col">
  <section class="card">
    <h2>Vendas (14 dias)</h2>
    <p class="muted">Total: <?= euro(array_sum($sales)) ?></p>
    <div class="bars">
      <?php foreach ($sales as $day => $total): ?>
      <div class="bar" title="<?= date('d/m', strtotime($day)) ?>: <?= euro($total) ?>"><i style="height:<?= round($total / $max * 100) ?>%"></i><span><?= date('d', strtotime($day)) ?></span></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <h2>Mais vendidos</h2>
    <?php if ($top): ?>
    <table class="a-table">
      <thead><tr><th>Produto</th><th>Unid.</th><th>Total</th></tr></thead>
      <tbody><?php foreach ($top as $t): ?><tr><td><?= e($t['product_name']) ?></td><td><?= (int) $t['n'] ?></td><td><?= euro($t['t']) ?></td></tr><?php endforeach; ?></tbody>
    </table>
    <?php else: ?><p class="muted">Ainda não há vendas.</p><?php endif; ?>
  </section>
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
