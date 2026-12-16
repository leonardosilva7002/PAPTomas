<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';

$posts = db()->query('SELECT slug, title, excerpt, created_at FROM posts WHERE published = 1 ORDER BY created_at DESC, id DESC')->fetchAll();
page_start('Novidades', 'blog', 'Dicas de guarda-redes e notícias da CleanSheet.');
?>
<div class="cards">
  <?php foreach ($posts as $p): ?>
  <article class="panel">
    <small><?= date('d/m/Y', strtotime($p['created_at'])) ?></small>
    <h2><a href="<?= e(url('artigo.php?slug=' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h2>
    <p><?= e($p['excerpt']) ?></p>
  </article>
  <?php endforeach; ?>
</div>
<?php if (!$posts): ?><p>Ainda não há artigos.</p><?php endif; ?>
<?php page_end(); ?>
