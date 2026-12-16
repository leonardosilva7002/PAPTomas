<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = db()->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([$id]);
$order = $st->fetch();
if (!$order) { flash('Encomenda não encontrada.', 'error'); redirect(url('admin/encomendas.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $new = (string) ($_POST['status'] ?? '');
    $old = $order['status'];

    if (!isset(ORDER_STATUSES[$new]))          flash('Estado inválido.', 'error');
    elseif ($old === 'cancelada')              flash('Uma encomenda cancelada não pode ser reaberta (o stock já foi devolvido).', 'error');
    elseif ($new !== $old) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($new === 'cancelada') {   // devolve o stock
                $items = $pdo->prepare('SELECT product_id, size, qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                $items->execute([$id]);
                $back = $pdo->prepare('INSERT INTO product_sizes (product_id,size,stock) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stock = stock + VALUES(stock)');
                foreach ($items as $it) $back->execute([$it['product_id'], $it['size'], $it['qty']]);
                if ($order['coupon_code']) $pdo->prepare('UPDATE coupons SET used_count = used_count - 1 WHERE code = ? AND used_count > 0')->execute([$order['coupon_code']]);
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
            $pdo->commit();
            flash('Estado atualizado para «' . ORDER_STATUSES[$new] . '».' . ($new === 'cancelada' ? ' Stock devolvido.' : ''));
        } catch (Throwable $ex) { $pdo->rollBack(); flash('Não foi possível atualizar a encomenda.', 'error'); }
    }
    redirect(url('admin/encomenda.php?id=' . $id));
}

$it = db()->prepare('SELECT * FROM order_items WHERE order_id = ?'); $it->execute([$id]);
$items = $it->fetchAll();

admin_header('Encomenda #' . str_pad((string) $id, 4, '0', STR_PAD_LEFT), 'encomendas');
?>
<p><a href="<?= e(url('admin/encomendas.php')) ?>">← Todas as encomendas</a></p>

<div class="two-col">
  <section class="card">
    <h2>Cliente</h2>
    <dl class="def">
      <dt>Nome</dt><dd><?= e($order['customer_name']) ?></dd>
      <dt>Email</dt><dd><a href="mailto:<?= e($order['email']) ?>"><?= e($order['email']) ?></a></dd>
      <dt>Telemóvel</dt><dd><?= e($order['phone'] ?: '—') ?></dd>
      <dt>Morada</dt><dd><?= e($order['address']) ?><br><?= e($order['postal_code']) ?> <?= e($order['city']) ?></dd>
      <dt>Pagamento</dt><dd><?= e(PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></dd>
      <dt>Data</dt><dd><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd>
    </dl>
  </section>

  <section class="card">
    <h2>Estado</h2>
    <p><?= status_badge($order['status']) ?></p>
    <?php if ($order['status'] === 'cancelada'): ?>
      <p class="muted">Encomenda cancelada — o stock foi devolvido ao armazém.</p>
    <?php else: ?>
      <form method="post" class="inline-form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <select name="status" aria-label="Novo estado"><?php foreach (ORDER_STATUSES as $k => $label): ?><option value="<?= $k ?>"<?= $order['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <button class="a-btn" type="submit">Atualizar</button>
      </form>
      <p class="muted"><small>Ao cancelar, o stock das luvas volta a ficar disponível.</small></p>
    <?php endif; ?>
  </section>
</div>

<section class="card flush">
<table class="a-table">
  <thead><tr><th>Produto</th><th>Cor</th><th>Tam.</th><th>Preço</th><th>Qtd.</th><th>Total</th></tr></thead>
  <tbody>
  <?php foreach ($items as $i): ?>
    <tr>
      <td><b><?= e($i['product_name']) ?></b> <small class="muted">Corte <?= e($i['cut']) ?></small></td>
      <td><span class="dot" style="background:<?= e($i['color_hex']) ?>"></span><?= e($i['color_name']) ?></td>
      <td><?= $i['size'] ?></td>
      <td><?= euro($i['unit_price']) ?></td>
      <td><?= $i['qty'] ?></td>
      <td><?= euro($i['unit_price'] * $i['qty']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr><td colspan="5" class="r">Subtotal</td><td><?= euro($order['subtotal']) ?></td></tr>
    <?php if ($order['discount'] > 0): ?><tr><td colspan="5" class="r">Desconto (<?= e($order['coupon_code']) ?>)</td><td>−<?= euro($order['discount']) ?></td></tr><?php endif; ?>
    <tr><td colspan="5" class="r">Portes</td><td><?= $order['shipping'] > 0 ? euro($order['shipping']) : 'Grátis' ?></td></tr>
    <tr class="sum"><td colspan="5" class="r">Total</td><td><b><?= euro($order['total']) ?></b></td></tr>
  </tfoot>
</table>
</section>
<?php admin_footer();
