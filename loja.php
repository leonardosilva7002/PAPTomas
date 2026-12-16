<?php
require __DIR__ . '/includes/bootstrap.php';

$cut  = in_array($_GET['cut'] ?? '', cuts(), true) ? $_GET['cut'] : '';
$q    = trim((string) ($_GET['q'] ?? ''));
$sort = in_array($_GET['sort'] ?? '', ['price-asc', 'price-desc'], true) ? $_GET['sort'] : 'relevance';

$products = fetch_products(['cut' => $cut, 'q' => $q, 'sort' => $sort]);

$pageTitle = 'Loja — CleanSheet Co.';
$metaDesc  = 'Todas as luvas de guarda-redes CleanSheet Co. Filtra por corte, procura por modelo e ordena por preço.';
$navActive = 'loja';

/* Mantém os filtros ao mudar de corte */
function shop_link(string $cut, string $q, string $sort): string
{
    $p = array_filter(['cut' => $cut, 'q' => $q, 'sort' => $sort === 'relevance' ? '' : $sort]);
    return url('loja.php') . ($p ? '?' . http_build_query($p) : '');
}
require __DIR__ . '/includes/header.php';
?>
  <section class="sec shop-top" id="colecao">
    <div class="wrap">
      <?php if ($f = flash()): ?><div class="alert<?= $f['type'] === 'error' ? ' error' : '' ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
      <div class="sec-head">
        <h1 class="sec-title">Escolhe pelo teu estilo de jogo</h1>
        <p class="sec-copy">Cada corte muda a forma como a bola se agarra à palma. Filtra por corte ou ordena por preço até encontrares as tuas.</p>
      </div>

      <div class="controls">
        <a class="chip" href="<?= e(shop_link('', $q, $sort)) ?>"<?= $cut === '' ? ' aria-current="true"' : '' ?>>Todos</a>
        <?php foreach (cuts() as $c): ?>
          <a class="chip" href="<?= e(shop_link($c, $q, $sort)) ?>"<?= $cut === $c ? ' aria-current="true"' : '' ?>>Corte <?= e($c) ?></a>
        <?php endforeach; ?>

        <form class="controls-right" method="get" action="<?= e(url('loja.php')) ?>">
          <?php if ($cut): ?><input type="hidden" name="cut" value="<?= e($cut) ?>"><?php endif; ?>
          <label class="sr" for="searchInput">Procurar modelo</label>
          <input type="search" class="field" id="searchInput" name="q" value="<?= e($q) ?>" placeholder="Procurar modelo…">
          <label class="sr" for="sortSelect">Ordenar</label>
          <select class="field" id="sortSelect" name="sort" onchange="this.form.submit()">
            <option value="relevance"<?= $sort === 'relevance' ? ' selected' : '' ?>>Ordenar: relevância</option>
            <option value="price-asc"<?= $sort === 'price-asc' ? ' selected' : '' ?>>Preço: mais baixo</option>
            <option value="price-desc"<?= $sort === 'price-desc' ? ' selected' : '' ?>>Preço: mais alto</option>
          </select>
        </form>
      </div>

      <?php if ($products): ?>
        <p class="result-count"><?= count($products) ?> <?= count($products) === 1 ? 'modelo' : 'modelos' ?></p>
        <div class="grid">
          <?php foreach ($products as $p) echo render_tile($p); ?>
        </div>
      <?php else: ?>
        <div class="empty-state" style="display:block">Não encontrámos luvas com esse filtro. <a href="<?= e(url('loja.php')) ?>">Ver toda a loja</a>.</div>
      <?php endif; ?>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
