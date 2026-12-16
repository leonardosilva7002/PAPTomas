<?php
require __DIR__ . '/../includes/bootstrap.php';

$back = safe_return((string) ($_GET['voltar'] ?? ''), url('conta/perfil.php'));
if (customer()) redirect($back);

$v = ['name' => '', 'email' => '', 'phone' => '']; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
    $v['email'] = strtolower($v['email']);
    $pw = (string) ($_POST['password'] ?? '');

    if (slen($v['name']) < 3 || slen($v['name']) > 100)          $errors[] = 'Indica o teu nome completo.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $errors[] = 'Introduz um email válido.';
    if (!valid_phone($v['phone']))                               $errors[] = 'O telemóvel deve ter 9 a 15 dígitos.';
    if (strlen($pw) < 8)                                         $errors[] = 'A password deve ter pelo menos 8 caracteres.';
    if ($pw !== (string) ($_POST['confirm'] ?? ''))              $errors[] = 'As passwords não coincidem.';
    if (empty($_POST['terms']))                                  $errors[] = 'Tens de aceitar os termos e a política de privacidade.';

    if (!$errors) {
        try {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            db()->prepare('INSERT INTO customers (name,email,phone,password_hash) VALUES (?,?,?,?)')
                ->execute([$v['name'], $v['email'], $v['phone'] ?: null, $hash]);
            customer_login(['id' => db()->lastInsertId(), 'password_hash' => $hash]);
            flash('Conta criada. Damos-te as boas-vindas à CleanSheet!');
            redirect($back);
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'Já existe uma conta com esse email.';
        }
    }
}

$pageTitle = 'Criar conta — CleanSheet Co.';
$navActive = 'conta';
require __DIR__ . '/../includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap narrow">
    <h1 class="page-title">Criar conta</h1>
    <?= alerts($errors) ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="fld full"><label for="name">Nome completo</label><input id="name" name="name" value="<?= e($v['name']) ?>" required autocomplete="name"></div>
        <div class="fld"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email"></div>
        <div class="fld"><label for="phone">Telemóvel (opcional)</label><input id="phone" name="phone" value="<?= e($v['phone']) ?>" autocomplete="tel"></div>
        <div class="fld"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="new-password"><small>Mínimo 8 caracteres.</small></div>
        <div class="fld"><label for="confirm">Repetir password</label><input id="confirm" type="password" name="confirm" required autocomplete="new-password"></div>
        <label class="check full"><input type="checkbox" name="terms" value="1"> <span>Aceito os <a href="<?= e(url('termos.php')) ?>" target="_blank">termos e condições</a> e a <a href="<?= e(url('privacidade.php')) ?>" target="_blank">política de privacidade</a>.</span></label>
      </div>
      <button type="submit" class="btn btn-block">Criar conta</button>
    </form>
    <p class="form-links"><a href="<?= e(url('conta/login.php') . '?voltar=' . rawurlencode($back)) ?>">Já tenho conta</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
