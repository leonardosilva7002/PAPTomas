<?php
require __DIR__ . '/../includes/bootstrap.php';
require_customer();

$products = fetch_products(['ids' => wishlist_ids()]);

account_start('Favoritos', 'favoritos');
?>
<?php if ($products): ?>
  <div class="grid"><?php foreach ($products as $p) echo render_tile($p); ?></div>
<?php else: ?>
  <p>Ainda não tens favoritos. Carrega no coração de uma luva para a guardares. <a href="<?= e(url('loja.php')) ?>">Ver a loja</a>.</p>
<?php endif; ?>
<?php account_end(); ?>
