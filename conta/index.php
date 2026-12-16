<?php
require __DIR__ . '/../includes/bootstrap.php';
redirect(url(customer() ? 'conta/perfil.php' : 'conta/login.php'));
