<?php
/* Autenticação do gestor. O gestor usa uma sessão própria ("cs_admin"),
   separada da sessão da loja — um cliente nunca chega aqui. */
function admin_logged_in(): bool { return !empty($_SESSION['admin_id']); }

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}

function require_admin(): void
{
    if (!admin_logged_in()) redirect(url('admin/login.php'));
    if (time() - ($_SESSION['admin_last'] ?? 0) > ADMIN_IDLE_SECONDS) {
        admin_logout();
        redirect(url('admin/login.php?expired=1'));
    }
    $_SESSION['admin_last'] = time();
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
}
?>

<link rel="icon" type="image/png" href="../images/favicon.png">