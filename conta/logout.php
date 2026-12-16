<?php
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_require(); customer_logout(); flash('Sessão terminada.'); }
redirect(url('loja.php'));
