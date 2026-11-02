<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'toggle_active':
            db()->prepare('UPDATE products SET active = 1 - active WHERE id = ?')->execute([$id]);
            flash('Visibilidade do produto atualizada.');
            break;
        case 'toggle_featured':
            db()->prepare('UPDATE products SET featured = 1 - featured WHERE id = ?')->execute([$id]);
            flash('Destaque da página inicial atualizado.');
            break;
        case 'delete':
            $imgs = db()->prepare('SELECT path FROM product_images WHERE product_id = ?');
            $imgs->execute([$id]);
            foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $path) delete_image_file($path);
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            flash('Produto apagado. As encomendas antigas mantêm o histórico.');
            break;
    }
    redirect(url('admin/produtos.php'));
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT p.*, (SELECT path FROM product_images WHERE product_id = p.id ORDER BY position, id LIMIT 1) AS img, COALESCE(SUM(s.stock),0) AS stock FROM products p LEFT JOIN product_sizes s ON s.product_id = p.id';
$params = [];
if ($q !== '') { $sql .= ' WHERE p.name LIKE ?'; $params[] = '%' . addcslashes($q, '%_\\') . '%'; }
$st = db()->prepare($sql . ' GROUP BY p.id ORDER BY p.id DESC');
$st->execute($params);
$products = $st->fetchAll();

admin_header('Produtos', 'produtos');
?>
<div class="toolbar">
  <form method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Procurar produto…"><button class="a-btn ghost" type="submit">Procurar</button></form>
  <a class="a-btn" href="<?= e(url('admin/produto_form.php')) ?>">Novo produto</a>
</div>

<section class="card flush">
<table class="a-table">
  <thead><tr><th>Produto</th><th>Corte</th><th>Preço</th><th>Stock</th><th>Loja</th><th>Destaque</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($products as $p): ?>
    <tr class="<?= $p['active'] ? '' : 'off' ?>">
      <td class="prod-cell"><?php if ($p['img']): ?><img class="mini-thumb" src="<?= e(url($p['img'])) ?>" alt=""><?php else: ?><span class="mini-thumb empty"></span><?php endif; ?><b><?= e($p['name']) ?></b></td>
      <td><?= e($p['cut']) ?></td>
      <td><?= euro($p['price']) ?><?php if ($p['old_price']): ?> <s class="muted"><?= euro($p['old_price']) ?></s><?php endif; ?></td>
      <td><?= (int) $p['stock'] ?></td>
      <td>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="toggle_active">
          <button class="pill <?= $p['active'] ? 'on' : '' ?>" type="submit"><?= $p['active'] ? 'Visível' : 'Escondido' ?></button></form>
      </td>
      <td>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="toggle_featured">
          <button class="pill <?= $p['featured'] ? 'on' : '' ?>" type="submit"><?= $p['featured'] ? 'Sim' : 'Não' ?></button></form>
      </td>
      <td class="actions">
        <a href="<?= e(url('admin/produto_form.php?id=' . $p['id'])) ?>">Editar</a>
        <form method="post" onsubmit="return confirm('Apagar «<?= e(addslashes($p['name'])) ?>»? Esta ação não se pode desfazer.')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete">
          <button class="link danger" type="submit">Apagar</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$products): ?><tr><td colspan="7" class="muted">Nenhum produto encontrado.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
<?php admin_footer();
