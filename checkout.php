<?php
require __DIR__ . '/includes/bootstrap.php';

$lines = cart_lines();
if (!$lines) { flash('O carrinho está vazio.', 'error'); redirect(url('loja.php')); }

$v = ['name' => '', 'email' => '', 'phone' => '', 'address' => '', 'postal_code' => '', 'city' => '', 'payment_method' => 'mbway'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));

    if (slen($v['name']) < 3 || slen($v['name']) > 100)        $errors[] = 'Indica o teu nome completo.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL))                  $errors[] = 'Introduz um email válido.';
    if ($v['phone'] !== '' && !preg_match('/^\+?[0-9 ]{9,15}$/', $v['phone'])) $errors[] = 'O telemóvel deve ter 9 a 15 dígitos.';
    if (slen($v['address']) < 5 || slen($v['address']) > 200)   $errors[] = 'Indica a tua morada.';
    if (!preg_match('/^\d{4}-\d{3}$/', $v['postal_code']))                $errors[] = 'O código postal deve ter o formato 0000-000.';
    if (slen($v['city']) < 2 || slen($v['city']) > 80)          $errors[] = 'Indica a localidade.';
    if (!isset(PAYMENT_METHODS[$v['payment_method']]))                    $errors[] = 'Escolhe um método de pagamento.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Bloqueia o stock de cada linha e confirma que ainda existe
            $lock = $pdo->prepare('SELECT stock FROM product_sizes WHERE product_id = ? AND size = ? FOR UPDATE');
            foreach ($lines as $l) {
                $lock->execute([$l['product_id'], $l['size']]);
                $stock = (int) $lock->fetchColumn();
                if ($stock < $l['qty']) throw new RuntimeException('Já só temos ' . $stock . ' unidade(s) de ' . $l['name'] . ' (tam. ' . $l['size'] . '). Ajusta o carrinho.');
            }

            $t = cart_totals($lines);
            $pdo->prepare('INSERT INTO orders (customer_name,email,phone,address,postal_code,city,payment_method,subtotal,shipping,total)
                           VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$v['name'], strtolower($v['email']), $v['phone'] ?: null, $v['address'], $v['postal_code'], $v['city'],
                           $v['payment_method'], $t['subtotal'], $t['shipping'], $t['total']]);
            $orderId = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,cut,color_name,color_hex,size,unit_price,qty) VALUES (?,?,?,?,?,?,?,?,?)');
            $dec = $pdo->prepare('UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ?');
            foreach ($lines as $l) {
                $ins->execute([$orderId, $l['product_id'], $l['name'], $l['cut'], $l['color_name'], $l['color_hex'], $l['size'], $l['price'], $l['qty']]);
                $dec->execute([$l['qty'], $l['product_id'], $l['size']]);
            }
            $pdo->commit();

            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = $orderId;
            redirect(url('obrigado.php'));
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Não foi possível guardar a encomenda. Tenta novamente.';
        }
        $lines = cart_lines();
    }
}

$t = cart_totals($lines);
$pageTitle = 'Finalizar encomenda — CleanSheet Co.';
$navActive = 'loja';
require __DIR__ . '/includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap">
    <h1 class="sec-title" style="margin-bottom:40px">Finalizar encomenda</h1>

    <?php if ($errors): ?>
      <div class="alert error" role="alert">Corrige o seguinte:<ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="checkout-grid">
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="fld full"><label for="name">Nome completo</label><input id="name" name="name" value="<?= e($v['name']) ?>" required autocomplete="name"></div>
          <div class="fld"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email"></div>
          <div class="fld"><label for="phone">Telemóvel <small style="display:inline">(opcional)</small></label><input id="phone" name="phone" value="<?= e($v['phone']) ?>" autocomplete="tel"></div>
          <div class="fld full"><label for="address">Morada</label><input id="address" name="address" value="<?= e($v['address']) ?>" required autocomplete="street-address"></div>
          <div class="fld"><label for="postal_code">Código postal</label><input id="postal_code" name="postal_code" value="<?= e($v['postal_code']) ?>" placeholder="4700-000" required autocomplete="postal-code"></div>
          <div class="fld"><label for="city">Localidade</label><input id="city" name="city" value="<?= e($v['city']) ?>" required autocomplete="address-level2"></div>
          <div class="fld full">
            <label for="payment_method">Pagamento</label>
            <select id="payment_method" name="payment_method">
              <?php foreach (PAYMENT_METHODS as $k => $label): ?><option value="<?= $k ?>"<?= $v['payment_method'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <small>Loja de demonstração: nenhum pagamento é cobrado.</small>
          </div>
        </div>
        <button type="submit" class="btn btn-block">Confirmar encomenda · <?= euro($t['total']) ?></button>
      </form>

      <aside class="summary" aria-label="Resumo da encomenda">
        <h2>Resumo</h2>
        <?php foreach ($lines as $l): ?>
          <div class="sum-item">
            <div class="thumb"><?php if ($l['image']): ?><img src="<?= e($l['image']) ?>" alt=""><?php endif; ?></div>
            <div class="info"><strong><?= e($l['name']) ?></strong><span>Corte <?= e($l['cut']) ?>, <?= e($l['color_name']) ?>, tam. <?= $l['size'] ?> × <?= $l['qty'] ?></span></div>
            <div><?= euro($l['line_total']) ?></div>
          </div>
        <?php endforeach; ?>
        <div class="sum-row"><span>Subtotal</span><span><?= euro($t['subtotal']) ?></span></div>
        <div class="sum-row"><span>Portes</span><span><?= $t['shipping'] > 0 ? euro($t['shipping']) : 'Grátis' ?></span></div>
        <div class="sum-row total"><span>Total</span><b><?= euro($t['total']) ?></b></div>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
