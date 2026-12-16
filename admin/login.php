<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';

if (admin_logged_in()) redirect(url('admin/index.php'));

$error = '';
if (isset($_GET['expired'])) $error = 'A sessão terminou por inatividade. Entra de novo.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $lockLeft = ($_SESSION['lock_until'] ?? 0) - time();

    if ($lockLeft > 0) {
        $error = 'Demasiadas tentativas. Aguarda ' . $lockLeft . ' segundos.';
    } else {
        $st = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
        $st->execute([trim((string) ($_POST['username'] ?? ''))]);
        $admin = $st->fetch();

        // verifica sempre um hash, mesmo que o utilizador não exista (tempo de resposta igual)
        $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidhashinvalidhashinvalidhashinvalid';
        if (password_verify((string) ($_POST['password'] ?? ''), $hash) && $admin) {
            session_regenerate_id(true);
            $_SESSION = ['admin_id' => (int) $admin['id'], 'admin_name' => $admin['username'], 'admin_last' => time()];
            redirect(url('admin/index.php'));
        }

        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        usleep(400000);
        $error = 'Utilizador ou password incorretos.';
    }
}
?><!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Entrar — Gestor CleanSheet</title>
<link rel="icon" type="image/png" href="<?= e(url('images/favicon.png')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@800;900&family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="login-body">
  <form class="login-card" method="post" autocomplete="off">
    <div class="brand dark"><span>CleanSheet</span><small>Gestor</small></div>
    <h1>Entrar</h1>
    <?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label for="username">Utilizador</label>
    <input id="username" name="username" required autofocus>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required>
    <button class="a-btn" type="submit">Entrar</button>
    <a class="back" href="<?= e(url('index.php')) ?>">← Voltar à loja</a>
  </form>
</body>
</html>
