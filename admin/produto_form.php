<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$product = $id ? fetch_product($id, false) : null;
if ($id && !$product) { flash('Produto não encontrado.', 'error'); redirect(url('admin/produtos.php')); }

$f = [
    'name' => $product['name'] ?? '', 'cut' => $product['cut'] ?? (cuts()[0] ?? ''), 'description' => $product['description'] ?? '',
    'long_desc' => $product['long_desc'] ?? '', 'price' => isset($product) ? number_format($product['price'], 2, '.', '') : '',
    'old_price' => isset($product['old_price']) ? number_format($product['old_price'], 2, '.', '') : '',
    'featured' => (int) ($product['featured'] ?? 0), 'active' => (int) ($product['active'] ?? 1),
];
$colors = $product['colors'] ?? [['id' => 0, 'name' => '', 'hex' => '#1FB66B']];
$images = [];        // todas as imagens do produto: [id, color_id, path]
$imgsByColor = [];   // cor => imagens
if ($product) {
    $q = db()->prepare('SELECT id, color_id, path FROM product_images WHERE product_id = ? ORDER BY position, id');
    $q->execute([$id]);
    $images = $q->fetchAll();
    foreach ($images as $im) $imgsByColor[(int) $im['color_id']][] = $im;
}
$stocks = [];  // tamanho => stock
foreach ($product['sizes'] ?? [] as $s) $stocks[$s['size']] = $s['stock'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Se os ficheiros passam o post_max_size, o PHP descarta TODO o pedido (chega vazio)
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('As imagens somam ' . round($_SERVER['CONTENT_LENGTH'] / 1048576, 1) . ' MB e o servidor só aceita ' . ini_get('post_max_size')
            . ' por envio (post_max_size). Nada foi guardado: envia menos imagens de cada vez ou aumenta o limite no php.ini.', 'error');
        redirect($_SERVER['REQUEST_URI']);
    }
    csrf_require();
    $f['name']        = trim((string) ($_POST['name'] ?? ''));
    $f['cut']         = (string) ($_POST['cut'] ?? '');
    $f['description'] = trim((string) ($_POST['description'] ?? ''));
    $f['long_desc']   = trim((string) ($_POST['long_desc'] ?? ''));
    $f['price']       = str_replace(',', '.', trim((string) ($_POST['price'] ?? '')));
    $f['old_price']   = str_replace(',', '.', trim((string) ($_POST['old_price'] ?? '')));
    $f['featured']    = isset($_POST['featured']) ? 1 : 0;
    $f['active']      = isset($_POST['active']) ? 1 : 0;

    $colors = [];
    foreach ((array) ($_POST['color_name'] ?? []) as $i => $n) {
        $n = trim((string) $n);
        $hex = strtoupper(trim((string) ($_POST['color_hex'][$i] ?? '')));
        if ($n === '' && $hex === '') continue;
        $colors[(int) $i] = ['id' => (int) ($_POST['color_id'][$i] ?? 0), 'name' => $n, 'hex' => $hex];
    }
    $stocks = [];
    foreach (size_numbers() as $sz) if (isset($_POST['size_on'][$sz])) $stocks[$sz] = max(0, (int) ($_POST['size_stock'][$sz] ?? 0));

    if ($f['name'] === '' || slen($f['name']) > 100)             $errors[] = 'O nome é obrigatório (máx. 100 caracteres).';
    if (!in_array($f['cut'], cuts(), true))                          $errors[] = 'Escolhe um corte válido.';
    if ($f['description'] === '' || slen($f['description']) > 255) $errors[] = 'A descrição curta é obrigatória (máx. 255 caracteres).';
    if ($f['long_desc'] === '')                                    $errors[] = 'A descrição completa é obrigatória.';
    if (!is_numeric($f['price']) || (float) $f['price'] <= 0 || (float) $f['price'] > 9999) $errors[] = 'Indica um preço válido.';
    if ($f['old_price'] !== '' && (!is_numeric($f['old_price']) || (float) $f['old_price'] <= (float) $f['price'])) $errors[] = 'O preço antigo tem de ser superior ao preço atual (ou ficar vazio).';
    if (!$colors) $errors[] = 'Adiciona pelo menos uma cor.';
    foreach ($colors as $c) {
        if ($c['name'] === '' || slen($c['name']) > 50 || !preg_match('/^#[0-9A-F]{6}$/', $c['hex'])) { $errors[] = 'Cada cor precisa de um nome e de um valor hexadecimal válido.'; break; }
    }
    if (!$stocks) $errors[] = 'Escolhe pelo menos um tamanho.';

    // imagens: remover / principal / novas (cada cor tem as suas)
    $removeIds = array_map('intval', (array) ($_POST['remove_img'] ?? []));
    $newByIdx  = [];
    foreach ($colors as $i => $c) {
        $new = [];
        foreach (uploaded_files('color_images', $i) as $file) {
            [$ext, $err] = check_image($file);
            if ($err) $errors[] = $err; else $new[] = [$file, $ext];
        }
        $kept = count(array_filter($imgsByColor[$c['id']] ?? [], fn($im) => !in_array((int) $im['id'], $removeIds, true)));
        if ($kept + count($new) > MAX_IMAGES_PER_COLOR) $errors[] = 'A cor «' . $c['name'] . '» pode ter no máximo ' . MAX_IMAGES_PER_COLOR . ' imagens.';
        $newByIdx[$i] = $new;
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $movedNow = [];
        try {
            $vals = [$f['name'], $f['cut'], $f['description'], $f['long_desc'], round((float) $f['price'], 2),
                     $f['old_price'] === '' ? null : round((float) $f['old_price'], 2), $f['featured'], $f['active']];
            if ($product) {
                $pdo->prepare('UPDATE products SET name=?, cut=?, description=?, long_desc=?, price=?, old_price=?, featured=?, active=? WHERE id=?')
                    ->execute([...$vals, $id]);
            } else {
                $pdo->prepare('INSERT INTO products (name,cut,description,long_desc,price,old_price,featured,active) VALUES (?,?,?,?,?,?,?,?)')->execute($vals);
                $id = (int) $pdo->lastInsertId();
            }

            // cores: atualiza as existentes, cria as novas, apaga as removidas (e as imagens delas)
            $keep = []; $colorIdByIdx = [];
            foreach ($colors as $i => $c) {
                if ($c['id']) {
                    $u = $pdo->prepare('UPDATE product_colors SET name=?, hex=? WHERE id=? AND product_id=?');
                    $u->execute([$c['name'], $c['hex'], $c['id'], $id]);
                    $cid = $c['id'];
                } else {
                    $pdo->prepare('INSERT INTO product_colors (product_id,name,hex) VALUES (?,?,?)')->execute([$id, $c['name'], $c['hex']]);
                    $cid = (int) $pdo->lastInsertId();
                }
                $keep[] = $cid; $colorIdByIdx[$i] = $cid;
            }
            $in = implode(',', array_fill(0, count($keep), '?'));
            $toDelete = [];
            $gone = $pdo->prepare("SELECT id FROM product_colors WHERE product_id = ? AND id NOT IN ($in)");
            $gone->execute([$id, ...$keep]);
            $goneIds = array_map('intval', $gone->fetchAll(PDO::FETCH_COLUMN));
            if ($goneIds) {
                $inG = implode(',', array_fill(0, count($goneIds), '?'));
                $paths = $pdo->prepare("SELECT path FROM product_images WHERE color_id IN ($inG)");
                $paths->execute($goneIds);
                foreach ($paths->fetchAll(PDO::FETCH_COLUMN) as $pth) $toDelete[] = $pth;
                $pdo->prepare("DELETE FROM product_colors WHERE id IN ($inG)")->execute($goneIds);   // as imagens saem por CASCADE
            }

            // tamanhos
            $in = implode(',', array_fill(0, count($stocks), '?'));
            $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ? AND size NOT IN ($in)")->execute([$id, ...array_keys($stocks)]);
            $up = $pdo->prepare('INSERT INTO product_sizes (product_id,size,stock) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stock = VALUES(stock)');
            foreach ($stocks as $sz => $stk) $up->execute([$id, $sz, $stk]);

            // imagens: remover as marcadas
            foreach ($images as $im) {
                if (in_array((int) $im['id'], $removeIds, true)) {
                    $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$im['id'], $id]);
                    $toDelete[] = $im['path'];
                }
            }
            // imagens novas, cada uma na sua cor
            foreach ($newByIdx as $i => $list) {
                foreach ($list as [$file, $ext]) {
                    $path = store_image($file, $ext);
                    if (!$path) throw new RuntimeException('upload');
                    $movedNow[] = $path;
                    $pdo->prepare('INSERT INTO product_images (product_id, color_id, path, position) VALUES (?,?,?,1)')->execute([$id, $colorIdByIdx[$i], $path]);
                }
            }
            // imagem principal de cada cor: a escolhida (ou a primeira) fica com position 0
            foreach ($colorIdByIdx as $i => $cid) {
                $all = $pdo->prepare('SELECT id FROM product_images WHERE product_id = ? AND color_id = ? ORDER BY position, id');
                $all->execute([$id, $cid]);
                $ids = array_map('intval', $all->fetchAll(PDO::FETCH_COLUMN));
                if ($ids) {
                    $want = (int) ($_POST['cover'][$i] ?? 0);
                    $main = in_array($want, $ids, true) ? $want : $ids[0];
                    $pdo->prepare('UPDATE product_images SET position = IF(id = ?, 0, 1) WHERE product_id = ? AND color_id = ?')->execute([$main, $id, $cid]);
                }
            }

            $pdo->commit();
            foreach ($toDelete as $path) delete_image_file($path);
            flash('Produto guardado.');
            redirect(url('admin/produtos.php'));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($movedNow as $path) delete_image_file($path);
            $errors[] = 'Erro ao guardar o produto ou as imagens.';
        }
    }
}

/* Bloco de uma cor: seletor, nome, as imagens dessa cor e a caixa para arrastar mais */
function color_block($idx, array $c, array $imgs): string
{
    ob_start(); ?>
    <div class="color-block" data-idx="<?= e((string) $idx) ?>">
      <div class="color-row">
        <input type="hidden" name="color_id[<?= e((string) $idx) ?>]" value="<?= (int) $c['id'] ?>">
        <input type="color" name="color_hex[<?= e((string) $idx) ?>]" value="<?= e($c['hex'] ?: '#1FB66B') ?>" aria-label="Cor">
        <input name="color_name[<?= e((string) $idx) ?>]" value="<?= e($c['name']) ?>" placeholder="Nome da cor (ex.: Verde Relva)" maxlength="50" aria-label="Nome da cor">
        <button type="button" class="link danger rm-color">Remover cor</button>
      </div>
      <?php if ($imgs): ?>
      <div class="img-grid">
        <?php foreach ($imgs as $k => $im): ?>
          <div class="img-card">
            <img src="<?= e(url($im['path'])) ?>" alt="">
            <label class="mini"><input type="radio" name="cover[<?= e((string) $idx) ?>]" value="<?= (int) $im['id'] ?>"<?= $k === 0 ? ' checked' : '' ?>> Principal</label>
            <label class="mini danger"><input type="checkbox" name="remove_img[]" value="<?= (int) $im['id'] ?>"> Remover</label>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="dropzone" tabindex="0" role="button" aria-label="Adicionar imagens a esta cor">
        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
        <strong>Arrasta aqui as imagens desta cor</strong>
        <span>ou clica para escolher · JPG, PNG ou WebP · até <?= MAX_IMAGES_PER_COLOR ?> por cor</span>
      </div>
      <input class="dz-input" type="file" name="color_images[<?= e((string) $idx) ?>][]" accept="image/jpeg,image/png,image/webp" multiple hidden>
      <div class="dz-msg" role="status" aria-live="polite"></div>
      <div class="img-preview"></div>
    </div>
    <?php return ob_get_clean();
}

admin_header($product ? 'Editar produto' : 'Novo produto', 'produtos');
?>
<?php if ($errors): ?><div class="notice error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php $lim = upload_limits(); ?>
<form method="post" class="card form" enctype="multipart/form-data" id="productForm"
      data-file-max="<?= $lim['file'] ?>" data-post-max="<?= $lim['post'] ?>" data-max-images="<?= MAX_IMAGES_PER_COLOR ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="grid-2">
    <div><label for="name">Nome</label><input id="name" name="name" value="<?= e($f['name']) ?>" maxlength="100" required></div>
    <div><label for="cut">Corte</label>
      <select id="cut" name="cut"><?php foreach (cuts() as $c): ?><option<?= $f['cut'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="span-2"><label for="description">Descrição curta <small>(aparece nos cartões)</small></label><input id="description" name="description" value="<?= e($f['description']) ?>" maxlength="255" required></div>
    <div class="span-2"><label for="long_desc">Descrição completa</label><textarea id="long_desc" name="long_desc" rows="4" required><?= e($f['long_desc']) ?></textarea></div>
    <div><label for="price">Preço (€)</label><input id="price" name="price" value="<?= e($f['price']) ?>" inputmode="decimal" required></div>
    <div><label for="old_price">Preço antigo (€) <small>— preenche para mostrar «Saldo»</small></label><input id="old_price" name="old_price" value="<?= e($f['old_price']) ?>" inputmode="decimal"></div>
  </div>

  <h2>Cores e imagens</h2>
  <p class="muted"><small>Cada cor tem as suas próprias fotos: quando o cliente escolhe a cor, a galeria muda. As fotos grandes são otimizadas automaticamente antes de enviar.</small></p>
  <div id="colorRows">
    <?php foreach ($colors as $i => $c) echo color_block($i, $c, $imgsByColor[$c['id']] ?? []); ?>
  </div>
  <button type="button" class="a-btn ghost" id="addColor" data-next="<?= $colors ? max(array_keys($colors)) + 1 : 0 ?>">Adicionar cor</button>
  <template id="colorTpl"><?= color_block('__IDX__', ['id' => 0, 'name' => '', 'hex' => '#4A27F0'], []) ?></template>

  <h2>Tamanhos e stock</h2>
  <div class="size-grid">
    <?php foreach (size_numbers() as $sz): ?>
      <label class="size-cell">
        <span><input type="checkbox" name="size_on[<?= $sz ?>]" value="1"<?= isset($stocks[$sz]) ? ' checked' : '' ?>> Tam. <?= $sz ?></span>
        <input type="number" min="0" name="size_stock[<?= $sz ?>]" value="<?= (int) ($stocks[$sz] ?? 0) ?>" aria-label="Stock do tamanho <?= $sz ?>">
      </label>
    <?php endforeach; ?>
  </div>

  <div class="checks">
    <label><input type="checkbox" name="active" value="1"<?= $f['active'] ? ' checked' : '' ?>> Visível na loja</label>
    <label><input type="checkbox" name="featured" value="1"<?= $f['featured'] ? ' checked' : '' ?>> Destacar na página inicial</label>
  </div>

  <div class="form-actions">
    <button class="a-btn" type="submit">Guardar produto</button>
    <a class="a-btn ghost" href="<?= e(url('admin/produtos.php')) ?>">Cancelar</a>
  </div>
</form>

<script src="<?= e(url('assets/js/admin-upload.js')) ?>"></script>
<script>
(function(){
  const rows = document.getElementById('colorRows'), addBtn = document.getElementById('addColor');
  let next = parseInt(addBtn.dataset.next, 10) || 0;
  addBtn.addEventListener('click', () => {
    const html = document.getElementById('colorTpl').innerHTML.replace(/__IDX__/g, next++);
    const wrap = document.createElement('div'); wrap.innerHTML = html.trim();
    const block = wrap.firstElementChild; rows.appendChild(block);
    window.CSUpload.initBlock(block);
    block.querySelector('input[name^="color_name"]').focus();
  });
  rows.addEventListener('click', e => {
    if(e.target.classList.contains('rm-color')){
      if(rows.children.length > 1) e.target.closest('.color-block').remove();
      else alert('O produto precisa de pelo menos uma cor.');
    }
  });
})();
</script>
<?php admin_footer();
