<?php
require_once __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
$pageTitle = 'Página não encontrada — CleanSheet Co.';
$navActive = '';
require __DIR__ . '/includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap thanks">
    <div class="big-ref">404</div>
    <h1 class="page-title">Essa bola passou ao lado</h1>
    <p>A página que procuras não existe ou mudou de sítio.</p>
    <div class="section-cta">
      <a class="btn btn-ink" href="<?= e(url('index.php')) ?>">Voltar ao início</a>
      <a href="<?= e(url('loja.php')) ?>">Ver a loja</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
