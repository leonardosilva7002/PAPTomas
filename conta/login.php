<?php
require __DIR__ . '/../includes/bootstrap.php';

$back = safe_return((string) ($_GET['voltar'] ?? ''), url('conta/perfil.php'));
if (customer()) redirect($back);

$email = ''; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $left = ($_SESSION['c_lock_until'] ?? 0) - time();
    if ($left > 0) {
        $errors[] = 'Demasiadas tentativas. Aguarda ' . $left . ' segundos.';
    } else {
        $st = db()->prepare('SELECT * FROM customers WHERE email = ?');
        $st->execute([$email]);
        $c = $st->fetch();
        $hash = $c['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidhashinvalidhashinvalidhashinvalid';
        if (password_verify((string) ($_POST['password'] ?? ''), $hash) && $c) {
            if (!$c['active']) {
                $errors[] = 'Esta conta está bloqueada. Contacta-nos.';
            } else {
                unset($_SESSION['c_fails']);
                customer_login($c);
                redirect($back);
            }
        } else {
            $_SESSION['c_fails'] = ($_SESSION['c_fails'] ?? 0) + 1;
            if ($_SESSION['c_fails'] >= 5) { $_SESSION['c_lock_until'] = time() + 60; $_SESSION['c_fails'] = 0; }
            usleep(400000);
            $errors[] = 'Email ou password incorretos.';
        }
    }
}

$pageTitle = 'Entrar — CleanSheet Co.';
$navActive = 'conta';
require __DIR__ . '/../includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap narrow">
    <h1 class="page-title">Entrar</h1>
    <?= alerts($errors) ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="fld full"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
        <div class="fld full"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      </div>
      <button type="submit" class="btn btn-block">Entrar</button>
    </form>
    <p class="form-links"><a href="<?= e(url('conta/recuperar.php')) ?>">Esqueci-me da password</a>
      <a href="<?= e(url('conta/registo.php') . '?voltar=' . rawurlencode($back)) ?>">Criar conta</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
