<?php
require __DIR__ . '/includes/bootstrap.php';

$lines = cart_lines();
if (!$lines) { flash('O carrinho está vazio.', 'error'); redirect(url('loja.php')); }

$v = ['name' => '', 'email' => '', 'phone' => '', 'address' => '', 'postal_code' => '', 'city' => '', 'payment_method' => 'mbway'];
$errors = [];

/* Cliente com sessão: preenche com os dados e a morada escolhida */
$me = customer();
$addresses = [];
if ($me) {
    $st = db()->prepare('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id');
    $st->execute([$me['id']]);
    $addresses = $st->fetchAll();
    $v = array_merge($v, ['name' => $me['name'], 'email' => $me['email'], 'phone' => (string) $me['phone']]);
    $pick = (int) ($_GET['morada'] ?? 0);
    foreach ($addresses as $a) {
        if ($pick && (int) $a['id'] !== $pick) continue;
        foreach (['name', 'address', 'postal_code', 'city'] as $k) $v[$k] = $a[$k];
        break;
    }
}
$couponCode = (string) ($_SESSION['coupon'] ?? '');
$couponMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));

    /* aplicar ou retirar cupão: não valida o resto do formulário */
    /* um código escrito mas por aplicar (ex.: tecla Enter) é aplicado primeiro, para a encomenda não sair sem desconto */
    if (isset($_POST['apply_coupon']) || isset($_POST['remove_coupon']) || trim((string) ($_POST['coupon'] ?? '')) !== '') {
        unset($_SESSION['coupon']);
        $couponCode = '';
        if (!isset($_POST['remove_coupon'])) {
            $typed = find_coupon((string) ($_POST['coupon'] ?? ''));
            $couponMsg = coupon_error($typed, cart_totals($lines)['subtotal']);
            if (!$couponMsg) $_SESSION['coupon'] = $couponCode = $typed['code'];
        }
    } else {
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

            $coupon = null;
            if ($couponCode !== '') {
                $coupon = find_coupon($couponCode, true);   // bloqueia a linha até ao fim da transação
                if ($why = coupon_error($coupon, cart_totals($lines)['subtotal'])) {
                    unset($_SESSION['coupon']); $couponCode = '';
                    throw new RuntimeException($why . ' Confirma o novo total.');
                }
                $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([$coupon['id']]);
            }

            $t = cart_totals($lines, $coupon);
            $pdo->prepare('INSERT INTO orders (customer_id,customer_name,email,phone,address,postal_code,city,payment_method,subtotal,coupon_code,discount,shipping,total)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$me['id'] ?? null, $v['name'], strtolower($v['email']), $v['phone'] ?: null, $v['address'], $v['postal_code'], $v['city'],
                           $v['payment_method'], $t['subtotal'], $coupon['code'] ?? null, $t['discount'], $t['shipping'], $t['total']]);
            $orderId = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,cut,color_name,color_hex,size,unit_price,qty) VALUES (?,?,?,?,?,?,?,?,?)');
            $dec = $pdo->prepare('UPDATE product_sizes SET stock = stock - ? WHERE product_id = ? AND size = ?');
            foreach ($lines as $l) {
                $ins->execute([$orderId, $l['product_id'], $l['name'], $l['cut'], $l['color_name'], $l['color_hex'], $l['size'], $l['price'], $l['qty']]);
                $dec->execute([$l['qty'], $l['product_id'], $l['size']]);
            }
            $pdo->commit();

            if ($me && !empty($_POST['save_address'])) {
                $dup = $pdo->prepare('SELECT 1 FROM customer_addresses WHERE customer_id = ? AND address = ? AND postal_code = ?');
                $dup->execute([$me['id'], $v['address'], $v['postal_code']]);
                if (!$dup->fetchColumn()) {
                    $pdo->prepare('INSERT INTO customer_addresses (customer_id,label,name,address,postal_code,city,is_default) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$me['id'], $addresses ? 'Outra' : 'Casa', $v['name'], $v['address'], $v['postal_code'], $v['city'], $addresses ? 0 : 1]);
                }
            }

            unset($_SESSION['coupon']);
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
}

/* o cupão guardado pode ter deixado de servir (ex.: o carrinho mudou) */
$coupon = null;
if ($couponCode !== '') {
    $coupon = find_coupon($couponCode);
    if ($why = coupon_error($coupon, cart_totals($lines)['subtotal'])) { $coupon = null; $couponMsg = $why; unset($_SESSION['coupon']); }
}
$t = cart_totals($lines, $coupon);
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
        <?php /* primeiro botão = o que a tecla Enter usa */ ?>
        <button type="submit" class="sr" tabindex="-1" aria-hidden="true">Confirmar</button>
        <?php if (!$me): ?>
          <p class="alert">Já tens conta? <a href="<?= e(url('conta/login.php') . '?voltar=' . rawurlencode(url('checkout.php'))) ?>">Entra</a> para usares as tuas moradas e veres a encomenda no histórico.</p>
        <?php elseif (count($addresses) > 1): ?>
          <p class="saved">Usar morada: <?php foreach ($addresses as $a): ?><a class="chip" href="<?= e(url('checkout.php?morada=' . $a['id'])) ?>"><?= e($a['label']) ?></a> <?php endforeach; ?></p>
        <?php endif; ?>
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
          <div class="fld full">
            <label for="coupon">Cupão de desconto</label>
            <?php if ($coupon): ?>
              <div class="coupon-row"><strong><?= e($coupon['code']) ?> aplicado</strong><button type="submit" name="remove_coupon" value="1" class="textlink">Retirar</button></div>
            <?php else: ?>
              <div class="coupon-row"><input id="coupon" name="coupon" maxlength="30" autocomplete="off"><button type="submit" name="apply_coupon" value="1" class="btn btn-ink">Aplicar</button></div>
            <?php endif; ?>
            <?php if ($couponMsg): ?><small class="err" role="alert"><?= e($couponMsg) ?></small><?php endif; ?>
          </div>
          <?php if ($me): ?><label class="check full"><input type="checkbox" name="save_address" value="1"> <span>Guardar esta morada na minha conta</span></label><?php endif; ?>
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
        <?php if ($t['discount'] > 0): ?><div class="sum-row"><span>Desconto</span><span>−<?= euro($t['discount']) ?></span></div><?php endif; ?>
        <div class="sum-row"><span>Portes</span><span><?= $t['shipping'] > 0 ? euro($t['shipping']) : 'Grátis' ?></span></div>
        <div class="sum-row total"><span>Total</span><b><?= euro($t['total']) ?></b></div>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
