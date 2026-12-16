<?php
require __DIR__ . '/includes/bootstrap.php';
$rows = size_guide();
$last = count($rows) - 1;
$pageTitle = 'Guia de tamanhos — CleanSheet Co.';
$metaDesc  = 'Como medir a mão e escolher o tamanho das luvas de guarda-redes CleanSheet Co.';
$navActive = 'tamanhos';
$scripts   = ['sizes.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="sec shop-top">
  <div class="wrap">
    <h1 class="page-title">Guia de tamanhos</h1>
    <p class="page-lede">Uma luva do tamanho certo agarra melhor, dura mais e protege os dedos.</p>
    <div class="cards">
      <div class="panel"><h2>1. Mede</h2><p>Passa uma fita métrica à volta da palma da mão dominante, logo abaixo dos dedos, sem contar o polegar. Mantém a mão aberta e os dedos juntos.</p></div>
      <div class="panel"><h2>2. Compara</h2><p>Procura a tua medida na tabela ou escreve-a na calculadora. Não tens fita? Usa um fio e mede-o depois com uma régua.</p></div>
      <div class="panel"><h2>3. Confirma</h2><p>Entre dois tamanhos, escolhe o maior. Sobrar cerca de 1 cm na ponta dos dedos é normal numa luva de guarda-redes.</p></div>
    </div>
  </div>
</section>

<section class="sec sizes">
  <div class="wrap">
    <?php require __DIR__ . '/includes/size_guide.php'; ?>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <h2 class="page-title">Cada tamanho explicado</h2>
    <div class="cards">
      <?php foreach ($rows as $i => $r): ?>
      <div class="panel">
        <h2>Tamanho <?= (int) $r['size'] ?></h2>
        <p><strong><?= e(size_range($r, $i === $last)) ?></strong> de circunferência<?php if ($r['age_label'] !== ''): ?><br><?= e($r['age_label']) ?><?php endif; ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="fine">As idades são só uma referência: o que conta é a medida da mão.</p>
    <div class="section-cta"><a class="btn btn-ink" href="<?= e(url('loja.php')) ?>">Ver a loja</a></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
