<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_SESSION['last_order'] ?? 0);
if (!$id) redirect(url('index.php'));

$st = db()->prepare('SELECT * FROM orders WHERE id = ?');
$st->execute([$id]);
$order = $st->fetch();
if (!$order) redirect(url('index.php'));

$pageTitle = 'Encomenda recebida — CleanSheet Co.';
$navActive = 'loja';
require __DIR__ . '/includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap thanks">
    <div class="big-ref">#<?= str_pad((string) $order['id'], 4, '0', STR_PAD_LEFT) ?></div>
    <h1 class="sec-title" style="margin:18px 0 20px">Encomenda recebida</h1>
    <p>Obrigado, <?= e(explode(' ', $order['customer_name'])[0]) ?>. Registámos a tua encomenda (<strong><?= e($order['email']) ?></strong>) e vamos prepará-la para envio em 24 h.</p>
    <p>Total: <strong><?= euro($order['total']) ?></strong> · <?= e(PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?><br>
       Morada: <?= e($order['address']) ?>, <?= e($order['postal_code']) ?> <?= e($order['city']) ?></p>
    <p style="font-size:14px">Loja de demonstração — nenhum pagamento foi cobrado.</p>
    <div class="section-cta"><a class="btn btn-ink" href="<?= e(url('loja.php')) ?>">Continuar a comprar</a></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
