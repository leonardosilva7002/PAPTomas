<?php
require __DIR__ . '/../includes/bootstrap.php';

$sent = false; $link = null; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Introduz um email válido.';
    } else {
        $sent = true;   // a resposta é igual exista ou não a conta
        $st = db()->prepare('SELECT id FROM customers WHERE email = ? AND active = 1');
        $st->execute([$email]);
        if ($cid = $st->fetchColumn()) {
            $token = bin2hex(random_bytes(32));
            db()->prepare('DELETE FROM password_resets WHERE customer_id = ?')->execute([$cid]);
            db()->prepare('INSERT INTO password_resets (customer_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$cid, hash('sha256', $token)]);
            $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            if (DEMO_MAIL && $local) $link = url('conta/redefinir.php?token=' . $token);
            // Num site real, envia aqui o link por email
        }
    }
}

$pageTitle = 'Recuperar password — CleanSheet Co.';
$navActive = 'conta';
require __DIR__ . '/../includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap narrow">
    <h1 class="page-title">Recuperar password</h1>
    <?= alerts($errors) ?>
    <?php if ($sent): ?>
      <div class="alert" role="status">Se existir uma conta com esse email, vais receber um link para definir uma nova password. É válido durante 1 hora.</div>
      <?php if ($link): ?><div class="alert">Modo de demonstração (sem envio de email): <a href="<?= e($link) ?>">definir nova password</a></div><?php endif; ?>
    <?php else: ?>
      <p>Escreve o email da tua conta e enviamos-te um link para escolheres uma password nova.</p>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid"><div class="fld full"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="email"></div></div>
        <button type="submit" class="btn btn-block">Enviar link</button>
      </form>
    <?php endif; ?>
    <p class="form-links"><a href="<?= e(url('conta/login.php')) ?>">Voltar a entrar</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
