<?php
require __DIR__ . '/includes/bootstrap.php';

$p = fetch_product((int) ($_GET['id'] ?? 0));
if (!$p) { require __DIR__ . '/404.php'; exit; }

$color  = $p['colors'][0];
$avail  = array_values(array_filter($p['sizes'], fn($s) => $s['stock'] > 0));
$first  = $avail[0] ?? null;

// galeria de cada cor: [id da cor => [urls]]
$galleries = [];
foreach ($p['colors'] as $c) $galleries[$c['id']] = array_map(fn($im) => url($im), $c['images']);

$related = array_values(array_filter(fetch_products(['cut' => $p['cut']]), fn($x) => $x['id'] !== $p['id']));
if (!$related) $related = array_values(array_filter(fetch_products([]), fn($x) => $x['id'] !== $p['id']));
$related = array_slice($related, 0, 4);

$pageTitle = $p['name'] . ' — CleanSheet Co.';
$metaDesc  = $p['description'];
$navActive = 'loja';
require __DIR__ . '/includes/header.php';
?>
<section class="product-page">
  <div class="wrap">
    <a class="back-link" href="<?= e(url('loja.php')) ?>"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3L5 8l5 5"/></svg>Voltar à loja</a>

    <div class="product-detail" id="productDetail"
         data-product-id="<?= $p['id'] ?>" data-color-id="<?= $color['id'] ?>" data-hex="<?= e($color['hex']) ?>"
         data-color-name="<?= e($color['name']) ?>" data-size="<?= $first['size'] ?? 0 ?>" data-stock="<?= $first['stock'] ?? 0 ?>">

      <div class="product-media">
        <div class="product-stage" id="pStage" style="--bg:<?= e(stage_bg($color['hex'])) ?>">
          <img id="pImg" src="<?= e($galleries[$color['id']][0] ?? '') ?>" alt="<?= e($p['name']) ?>"<?= $galleries[$color['id']] ? '' : ' hidden' ?>>
          <span class="noimg" id="pNoImg"<?= $galleries[$color['id']] ? ' hidden' : '' ?>>Sem imagem</span>
          <button type="button" class="gal-btn gal-prev" id="galPrev" aria-label="Imagem anterior" hidden>‹</button>
          <button type="button" class="gal-btn gal-next" id="galNext" aria-label="Imagem seguinte" hidden>›</button>
          <span class="gal-count" id="galCount" aria-live="polite" hidden></span>
          <span class="tag"><?= e($p['cut']) ?></span>
          <?php if ($p['old_price']): ?><span class="tag sale">Saldo</span><?php endif; ?>
        </div>
        <div class="thumbs" id="thumbs" hidden></div>
        <script type="application/json" id="galleryData"><?= json_encode($galleries, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
      </div>

      <div class="product-info">
        <span class="cut-tag">Corte <?= e($p['cut']) ?></span>
        <h1><?= e($p['name']) ?></h1>
        <div class="product-price-row">
          <span class="price"><?= euro($p['price']) ?></span>
          <?php if ($p['old_price']): ?><span class="price-old"><?= euro($p['old_price']) ?></span><?php endif; ?>
        </div>
        <p class="product-desc"><?= nl2br(e($p['long_desc'])) ?></p>

        <div class="option-block">
          <div class="option-label"><span>Cor</span><span class="value" id="colorValue"><?= e($color['name']) ?></span></div>
          <div class="color-swatches" id="colorSwatches">
            <?php foreach ($p['colors'] as $i => $c): ?>
              <button class="swatch<?= $i === 0 ? ' selected' : '' ?>" style="background:<?= e($c['hex']) ?>;" data-color-id="<?= $c['id'] ?>" data-hex="<?= e($c['hex']) ?>" data-name="<?= e($c['name']) ?>" aria-label="<?= e($c['name']) ?>"></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="option-block">
          <div class="option-label"><span>Tamanho</span><span class="value" id="sizeValue"><?= $first ? 'Tam. ' . $first['size'] : 'Esgotado' ?></span></div>
          <a class="size-help" href="<?= e(url('tamanhos.php')) ?>">Como escolher o tamanho?</a>
          <div class="size-pills" id="sizePills">
            <?php foreach ($p['sizes'] as $s): ?>
              <button class="size-pill<?= ($first && $s['size'] === $first['size']) ? ' selected' : '' ?>" data-size="<?= $s['size'] ?>" data-stock="<?= $s['stock'] ?>"<?= $s['stock'] < 1 ? ' disabled title="Esgotado"' : '' ?>><?= $s['size'] ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="option-block">
          <div class="option-label"><span>Quantidade</span></div>
          <div class="qty-stepper" id="qtyStepper">
            <button data-act="dec" aria-label="Menos um">−</button>
            <span id="qtyValue">1</span>
            <button data-act="inc" aria-label="Mais um">+</button>
          </div>
        </div>

        <div class="stock-note" id="stockNote" aria-live="polite"></div>
        <div class="buy-row">
          <button class="add-to-cart-big" id="addBig"<?= $first ? '' : ' disabled' ?>><?= $first ? 'Adicionar ao carrinho' : 'Esgotado' ?></button>
          <?= wish_button($p['id'], true) ?>
        </div>

        <div class="product-meta-list">
          <div><strong>Corte</strong><?= e($p['cut']) ?></div>
          <div><strong>Tamanhos</strong><?= e(implode(', ', array_column($p['sizes'], 'size'))) ?></div>
          <div><strong>Envio</strong>24h em Portugal continental</div>
        </div>
      </div>
    </div>

    <?php if ($related): ?>
    <div class="related">
      <h3>Também podes gostar</h3>
      <div class="grid">
        <?php foreach ($related as $r) echo render_tile($r, true); ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
