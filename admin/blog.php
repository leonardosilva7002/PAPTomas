<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

/* "Como lavar luvas?" -> "como-lavar-luvas" */
function slugify(string $s): string
{
    $s = strtr($s, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c',
                    'Á'=>'a','À'=>'a','Â'=>'a','Ã'=>'a','É'=>'e','Ê'=>'e','Í'=>'i','Ó'=>'o','Ô'=>'o','Õ'=>'o','Ú'=>'u','Ç'=>'c']);
    return trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), 0, 100), '-') ?: 'artigo';
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = db()->prepare('SELECT * FROM posts WHERE id = ?'); $st->execute([$id]);
$post = $st->fetch() ?: ['id' => 0, 'title' => '', 'excerpt' => '', 'body' => '', 'published' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (($_POST['action'] ?? '') === 'delete') {
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        flash('Artigo apagado.');
        redirect(url('admin/blog.php'));
    }
    foreach (['title', 'excerpt', 'body'] as $k) $post[$k] = trim((string) ($_POST[$k] ?? ''));
    $post['published'] = isset($_POST['published']) ? 1 : 0;
    if ($post['title'] === '' || slen($post['title']) > 150 || $post['excerpt'] === '' || slen($post['excerpt']) > 255 || $post['body'] === '') {
        flash('Preenche o título (máx. 150), o resumo (máx. 255) e o texto.', 'error');
    } else {
        $vals = [$post['title'], $post['excerpt'], $post['body'], $post['published']];
        if ($post['id']) {
            db()->prepare('UPDATE posts SET title=?, excerpt=?, body=?, published=? WHERE id=?')->execute([...$vals, $post['id']]);
        } else {
            $slug = slugify($post['title']);
            $dup = db()->prepare('SELECT 1 FROM posts WHERE slug = ?'); $dup->execute([$slug]);
            if ($dup->fetchColumn()) $slug .= '-' . bin2hex(random_bytes(3));
            db()->prepare('INSERT INTO posts (title,excerpt,body,published,slug) VALUES (?,?,?,?,?)')->execute([...$vals, $slug]);
        }
        flash('Artigo guardado.');
        redirect(url('admin/blog.php'));
    }
}

$rows = db()->query('SELECT id, title, published, created_at FROM posts ORDER BY id DESC')->fetchAll();
admin_header('Blog', 'blog');
?>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Título</th><th>Data</th><th>Publicado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= $r['published'] ? '' : 'off' ?>">
      <td><b><?= e($r['title']) ?></b></td><td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td><td><?= $r['published'] ? 'Sim' : 'Não' ?></td>
      <td class="actions"><a href="<?= e(url('admin/blog.php?id=' . $r['id'])) ?>">Editar</a>
        <form method="post" onsubmit="return confirm('Apagar este artigo?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="link danger" type="submit">Apagar</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="muted">Sem artigos.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>

<form method="post" class="card form" action="<?= e(url('admin/blog.php')) ?>">
  <h2><?= $post['id'] ? 'Editar artigo' : 'Novo artigo' ?></h2>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
  <label for="title">Título</label><input id="title" name="title" value="<?= e($post['title']) ?>" maxlength="150" required>
  <label for="excerpt">Resumo</label><input id="excerpt" name="excerpt" value="<?= e($post['excerpt']) ?>" maxlength="255" required>
  <label for="body">Texto <small>(uma linha em branco separa parágrafos)</small></label><textarea id="body" name="body" rows="10" required><?= e($post['body']) ?></textarea>
  <div class="checks"><label><input type="checkbox" name="published" value="1"<?= $post['published'] ? ' checked' : '' ?>> Publicado</label></div>
  <div class="form-actions"><button class="a-btn" type="submit">Guardar artigo</button><?php if ($post['id']): ?><a class="a-btn ghost" href="<?= e(url('admin/blog.php')) ?>">Cancelar</a><?php endif; ?></div>
</form>
<?php admin_footer();
