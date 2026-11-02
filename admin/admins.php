<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$me = (int) $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $pdo = db();
    switch ($_POST['action'] ?? '') {
        case 'add':
            $u = trim((string) $_POST['username']); $p = (string) $_POST['password'];
            if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u))  flash('Utilizador: 3 a 50 caracteres (letras, números, _ . -).', 'error');
            elseif (strlen($p) < 8)                             flash('A password deve ter pelo menos 8 caracteres.', 'error');
            else {
                try {
                    $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
                    flash('Administrador «' . $u . '» criado.');
                } catch (PDOException $ex) { flash('Esse nome de utilizador já existe.', 'error'); }
            }
            break;

        case 'password':
            $st = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?'); $st->execute([$me]);
            $new = (string) $_POST['new_password'];
            if (!password_verify((string) $_POST['current_password'], (string) $st->fetchColumn())) flash('A password atual está incorreta.', 'error');
            elseif (strlen($new) < 8)                              flash('A nova password deve ter pelo menos 8 caracteres.', 'error');
            elseif ($new !== (string) $_POST['confirm_password'])  flash('A confirmação não coincide com a nova password.', 'error');
            else {
                $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me]);
                flash('Password alterada.');
            }
            break;

        case 'delete':
            $id = (int) $_POST['id'];
            if ($id === $me) flash('Não podes apagar a tua própria conta.', 'error');
            else { $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]); flash('Administrador removido.'); }
            break;
    }
    redirect(url('admin/admins.php'));
}

$admins = db()->query('SELECT id, username, created_at FROM admins ORDER BY id')->fetchAll();
admin_header('Administradores', 'admins');
?>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Utilizador</th><th>Criado em</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($admins as $a): ?>
    <tr>
      <td><b><?= e($a['username']) ?></b><?= (int) $a['id'] === $me ? ' <small class="muted">(tu)</small>' : '' ?></td>
      <td><?= e(date('d/m/Y', strtotime($a['created_at']))) ?></td>
      <td class="actions"><?php if ((int) $a['id'] !== $me): ?>
        <form method="post" onsubmit="return confirm('Remover este administrador?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="link danger" type="submit">Remover</button></form>
      <?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</section>

<div class="two-col">
  <form method="post" class="card form">
    <h2>Novo administrador</h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label for="username">Utilizador</label><input id="username" name="username" required autocomplete="off">
    <label for="password">Password <small>(mín. 8 caracteres)</small></label><input id="password" name="password" type="password" required autocomplete="new-password">
    <div class="form-actions"><button class="a-btn" type="submit">Criar administrador</button></div>
  </form>

  <form method="post" class="card form">
    <h2>Alterar a minha password</h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label for="current_password">Password atual</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password">
    <label for="new_password">Nova password</label><input id="new_password" name="new_password" type="password" required autocomplete="new-password">
    <label for="confirm_password">Repetir nova password</label><input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password">
    <div class="form-actions"><button class="a-btn" type="submit">Guardar password</button></div>
  </form>
</div>
<?php admin_footer();
