<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_customer();

$st = db()->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC');
$st->execute([$me['id']]);
$orders = $st->fetchAll();

account_start('Encomendas', 'encomendas');
?>
<?php if ($orders): ?>
<div class="table-scroll"><table class="data">
  <thead><tr><th>Nº</th><th>Data</th><th>Estado</th><th>Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= order_ref($o['id']) ?></td>
      <td><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
      <td><span class="badge"><?= e(ORDER_STATUSES[$o['status']] ?? $o['status']) ?></span></td>
      <td><?= euro($o['total']) ?></td>
      <td><a href="<?= e(url('conta/encomenda.php?id=' . $o['id'])) ?>">Ver detalhe</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php else: ?>
  <p>Ainda não fizeste nenhuma encomenda com esta conta. <a href="<?= e(url('loja.php')) ?>">Ver a loja</a>.</p>
<?php endif; ?>
<?php account_end(); ?>
