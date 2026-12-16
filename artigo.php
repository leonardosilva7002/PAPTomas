<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';

$st = db()->prepare('SELECT * FROM posts WHERE slug = ? AND published = 1');
$st->execute([(string) ($_GET['slug'] ?? '')]);
$post = $st->fetch();
if (!$post) { require __DIR__ . '/404.php'; exit; }

page_start($post['title'], 'blog', $post['excerpt']);
?>
<div class="prose">
  <p class="fine"><?= date('d/m/Y', strtotime($post['created_at'])) ?></p>
  <?php foreach (preg_split('/\R{2,}/', trim($post['body'])) as $par): ?><p><?= nl2br(e($par)) ?></p><?php endforeach; ?>
  <p><a href="<?= e(url('blog.php')) ?>">← Todas as novidades</a></p>
</div>
<?php page_end(); ?>
