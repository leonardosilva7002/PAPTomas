<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $desc = trim((string) ($_POST['description'] ?? ''));
    $pos = max(0, min(255, (int) ($_POST['position'] ?? 1)));
    $action = $_POST['action'] ?? '';

    if ($action === 'save' && (slen($name) < 2 || slen($name) > 50 || slen($desc) > 200)) {
        flash('O nome precisa de 2 a 50 caracteres e a descrição de 200 no máximo.', 'error');
    } else {
        try {
            if ($action === 'delete') {
                db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash('Categoria apagada.');
            } elseif ($id) {
                // o novo nome passa para os produtos (ON UPDATE CASCADE)
                db()->prepare('UPDATE categories SET name=?, description=?, position=? WHERE id=?')->execute([$name, $desc, $pos, $id]);
                flash('Categoria guardada.');
            } else {
                db()->prepare('INSERT INTO categories (name,description,position) VALUES (?,?,?)')->execute([$name, $desc, $pos]);
                flash('Categoria criada.');
            }
        } catch (PDOException $ex) {
            flash($action === 'delete' ? 'Não podes apagar uma categoria que ainda tem produtos.' : 'Já existe uma categoria com esse nome.', 'error');
        }
    }
    redirect(url('admin/categorias.php'));
}

$rows = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.cut = c.name) AS n FROM categories c ORDER BY c.position, c.id')->fetchAll();
admin_header('Categorias', 'categorias');
?>
<p class="muted">As categorias são os cortes das luvas: aparecem na página inicial, nos filtros da loja e no formulário de produto.</p>
<?php foreach (array_merge($rows, [['id' => 0, 'name' => '', 'description' => '', 'position' => count($rows) + 1, 'n' => 0]]) as $c): $k = $c['id']; ?>
<section class="card form">
  <h2><?= $k ? e($c['name']) . ' <small>' . (int) $c['n'] . ' produto(s)</small>' : 'Nova categoria' ?></h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $k ?>"><input type="hidden" name="action" value="save">
    <div class="grid-2">
      <div><label for="n<?= $k ?>">Nome</label><input id="n<?= $k ?>" name="name" value="<?= e($c['name']) ?>" maxlength="50" required></div>
      <div><label for="p<?= $k ?>">Ordem</label><input id="p<?= $k ?>" type="number" min="0" max="255" name="position" value="<?= (int) $c['position'] ?>"></div>
      <div class="span-2"><label for="d<?= $k ?>">Descrição</label><input id="d<?= $k ?>" name="description" value="<?= e($c['description']) ?>" maxlength="200"></div>
    </div>
    <div class="form-actions"><button class="a-btn" type="submit"><?= $k ? 'Guardar' : 'Criar categoria' ?></button></div>
  </form>
  <?php if ($k && !$c['n']): ?>
  <form method="post" onsubmit="return confirm('Apagar esta categoria?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $k ?>"><input type="hidden" name="action" value="delete"><button class="link danger" type="submit">Apagar categoria</button></form>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php admin_footer();
