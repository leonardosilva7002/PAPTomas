<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_customer();

// customer_id na condição: ninguém vê encomendas de outra pessoa
$st = db()->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
$st->execute([(int) ($_GET['id'] ?? 0), $me['id']]);
$o = $st->fetch();
if (!$o) { require __DIR__ . '/../404.php'; exit; }

$it = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$it->execute([$o['id']]);

account_start('Encomenda ' . order_ref($o['id']), 'encomendas');
?>
<div class="invoice">
  <div class="invoice-head">
    <div><strong>CleanSheet Co.</strong><br>Braga, Portugal<br>ola@cleansheet.pt</div>
    <div>
      <strong>Comprovativo <?= order_ref($o['id']) ?></strong><br><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?><br>
      Estado: <?= e(ORDER_STATUSES[$o['status']] ?? $o['status']) ?>
    </div>
  </div>
  <p><strong>Enviar para:</strong> <?= e($o['customer_name']) ?>, <?= e($o['address']) ?>, <?= e($o['postal_code']) ?> <?= e($o['city']) ?><br>
     <strong>Pagamento:</strong> <?= e(PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?></p>
  <div class="table-scroll"><table class="data">
    <thead><tr><th>Artigo</th><th>Tam.</th><th>Qtd.</th><th>Preço</th><th>Total</th></tr></thead>
    <tbody>
    <?php foreach ($it as $i): ?>
      <tr><td><?= e($i['product_name']) ?><br><small>Corte <?= e($i['cut']) ?>, <?= e($i['color_name']) ?></small></td>
          <td><?= (int) $i['size'] ?></td><td><?= (int) $i['qty'] ?></td><td><?= euro($i['unit_price']) ?></td><td><?= euro($i['unit_price'] * $i['qty']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="4">Subtotal</td><td><?= euro($o['subtotal']) ?></td></tr>
      <?php if ($o['discount'] > 0): ?><tr><td colspan="4">Desconto (<?= e($o['coupon_code']) ?>)</td><td>−<?= euro($o['discount']) ?></td></tr><?php endif; ?>
      <tr><td colspan="4">Portes</td><td><?= $o['shipping'] > 0 ? euro($o['shipping']) : 'Grátis' ?></td></tr>
      <tr><td colspan="4"><strong>Total</strong></td><td><strong><?= euro($o['total']) ?></strong></td></tr>
    </tfoot>
  </table></div>
  <p class="fine">Comprovativo de uma loja de demonstração, sem valor fiscal.</p>
</div>
<p class="no-print row-actions"><button class="btn btn-ink" type="button" onclick="window.print()">Imprimir / guardar PDF</button>
  <a href="<?= e(url('conta/encomendas.php')) ?>">← Todas as encomendas</a></p>
<?php account_end(); ?>
