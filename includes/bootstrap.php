<?php
/* Incluído no topo de TODAS as páginas.
   O gestor define IS_ADMIN_AREA antes, para usar uma sessão separada da loja. */
require_once __DIR__ . '/config.php';

session_name(defined('IS_ADMIN_AREA') ? 'cs_admin' : 'cs_shop');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/account.php';
