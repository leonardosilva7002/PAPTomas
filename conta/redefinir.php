<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Referrer-Policy: no-referrer');   // o token não pode sair no endereço

$token = (string) ($_GET['token'] ?? '');
$st = db()->prepare('SELECT customer_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()');
$st->execute([hash('sha256', $token)]);
$cid = $st->fetchColumn();

$errors = [];
if ($cid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $pw = (string) ($_POST['password'] ?? '');
    if (strlen($pw) < 8)                             $errors[] = 'A password deve ter pelo menos 8 caracteres.';
    if ($pw !== (string) ($_POST['confirm'] ?? ''))  $errors[] = 'As passwords não coincidem.';
    if (!$errors) {
        db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $cid]);
        db()->prepare('DELETE FROM password_resets WHERE customer_id = ?')->execute([$cid]);
        flash('Password alterada. Já podes entrar.');
        redirect(url('conta/login.php'));
    }
}

$pageTitle = 'Nova password — CleanSheet Co.';
$navActive = 'conta';
require __DIR__ . '/../includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap narrow">
    <h1 class="page-title">Nova password</h1>
    <?= alerts($errors) ?>
    <?php if (!$cid): ?>
      <div class="alert error">Este link não é válido ou já expirou.</div>
      <p class="form-links"><a href="<?= e(url('conta/recuperar.php')) ?>">Pedir um link novo</a></p>
    <?php else: ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="fld full"><label for="password">Nova password</label><input id="password" type="password" name="password" required autocomplete="new-password"><small>Mínimo 8 caracteres.</small></div>
          <div class="fld full"><label for="confirm">Repetir password</label><input id="confirm" type="password" name="confirm" required autocomplete="new-password"></div>
        </div>
        <button type="submit" class="btn btn-block">Guardar password</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
