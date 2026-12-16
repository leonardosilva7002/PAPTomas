<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_customer();

$v = ['name' => $me['name'], 'email' => $me['email'], 'phone' => (string) $me['phone']]; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = $_POST['action'] ?? '';
    $current = password_verify((string) ($_POST['current_password'] ?? ''), $me['password_hash']);

    if ($action === 'data') {
        foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
        $v['email'] = strtolower($v['email']);
        if (slen($v['name']) < 3 || slen($v['name']) > 100)  $errors[] = 'Indica o teu nome completo.';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $errors[] = 'Introduz um email válido.';
        if (!valid_phone($v['phone']))                       $errors[] = 'O telemóvel deve ter 9 a 15 dígitos.';
        if ($v['email'] !== $me['email'] && !$current)       $errors[] = 'Para mudar o email, escreve a tua password atual.';
        if (!$errors) {
            try {
                db()->prepare('UPDATE customers SET name=?, email=?, phone=? WHERE id=?')->execute([$v['name'], $v['email'], $v['phone'] ?: null, $me['id']]);
                flash('Dados guardados.');
                redirect(url('conta/perfil.php'));
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                $errors[] = 'Esse email já está a ser usado por outra conta.';
            }
        }
    } elseif ($action === 'password') {
        $new = (string) ($_POST['new_password'] ?? '');
        if (!$current)                                            $errors[] = 'A password atual está incorreta.';
        if (strlen($new) < 8)                                     $errors[] = 'A nova password deve ter pelo menos 8 caracteres.';
        if ($new !== (string) ($_POST['confirm_password'] ?? '')) $errors[] = 'A confirmação não coincide com a nova password.';
        if (!$errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db()->prepare('UPDATE customers SET password_hash=? WHERE id=?')->execute([$hash, $me['id']]);
            customer_login(['id' => $me['id'], 'password_hash' => $hash]);
            flash('Password alterada.');
            redirect(url('conta/perfil.php'));
        }
    } elseif ($action === 'delete') {
        if (!$current) $errors[] = 'Para apagar a conta, escreve a tua password atual.';
        else {
            db()->prepare('DELETE FROM customers WHERE id=?')->execute([$me['id']]);
            customer_logout();
            flash('A tua conta foi apagada.');
            redirect(url('loja.php'));
        }
    }
}

account_start('Os meus dados', 'perfil');
echo alerts($errors);
?>
<form method="post" class="panel" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="data">
  <h2>Dados pessoais</h2>
  <div class="form-grid">
    <div class="fld full"><label for="name">Nome completo</label><input id="name" name="name" value="<?= e($v['name']) ?>" autocomplete="name"></div>
    <div class="fld"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($v['email']) ?>" autocomplete="email"></div>
    <div class="fld"><label for="phone">Telemóvel (opcional)</label><input id="phone" name="phone" value="<?= e($v['phone']) ?>" autocomplete="tel"></div>
    <div class="fld full"><label for="cur1">Password atual (só para mudar o email)</label><input id="cur1" type="password" name="current_password" autocomplete="current-password"></div>
  </div>
  <button class="btn btn-ink" type="submit">Guardar</button>
</form>
<form method="post" class="panel" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2>Mudar password</h2>
  <div class="form-grid">
    <div class="fld full"><label for="cur2">Password atual</label><input id="cur2" type="password" name="current_password" autocomplete="current-password"></div>
    <div class="fld"><label for="new_password">Nova password</label><input id="new_password" type="password" name="new_password" autocomplete="new-password"></div>
    <div class="fld"><label for="confirm_password">Repetir</label><input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password"></div>
  </div>
  <button class="btn btn-ink" type="submit">Alterar password</button>
</form>
<form method="post" class="panel" onsubmit="return confirm('Apagar a tua conta? Esta ação não se pode desfazer.')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <h2>Apagar conta</h2>
  <p>Apaga a tua conta, moradas e favoritos. As encomendas já feitas ficam nos registos da loja.</p>
  <div class="form-grid"><div class="fld full"><label for="cur3">Password atual</label><input id="cur3" type="password" name="current_password" autocomplete="current-password"></div></div>
  <button class="btn btn-ink" type="submit">Apagar a minha conta</button>
</form>
<?php account_end(); ?>
