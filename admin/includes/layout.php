<?php
function status_badge(string $s): string
{
    return '<span class="badge st-' . e($s) . '">' . e(ORDER_STATUSES[$s] ?? $s) . '</span>';
}

function admin_header(string $title, string $active): void
{
    $nav = [
        'painel'    => ['index.php',      'Painel'],
        'produtos'  => ['produtos.php',   'Produtos'],
        'categorias'=> ['categorias.php', 'Categorias'],
        'tamanhos'  => ['tamanhos.php',   'Tamanhos'],
        'cupoes'    => ['cupoes.php',     'Cupões'],
        'encomendas'=> ['encomendas.php', 'Encomendas'],
        'utilizadores' => ['utilizadores.php', 'Utilizadores'],
        'mensagens' => ['mensagens.php',  'Mensagens'],
        'blog'      => ['blog.php',       'Blog'],
        'newsletter'=> ['newsletter.php', 'Newsletter'],
        'admins'    => ['admins.php',     'Administradores'],
    ];
    ?><!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="<?= e(url('images/favicon.png')) ?>">
<title><?= e($title) ?> — Gestor CleanSheet</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@800;900&family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= e(url('admin/index.php')) ?>"><span>CleanSheet</span><small>Gestor</small></a>
    <nav>
      <?php foreach ($nav as $key => [$file, $label]): ?>
        <a href="<?= e(url('admin/' . $file)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Ver a loja ↗</a>
    </nav>
    <form class="logout" method="post" action="<?= e(url('admin/logout.php')) ?>">
      <?= csrf_field() ?>
      <span><?= e($_SESSION['admin_name'] ?? '') ?></span>
      <button type="submit">Terminar sessão</button>
    </form>
  </aside>
  <main class="content">
    <h1><?= e($title) ?></h1>
    <?php if ($f = flash()): ?><div class="notice <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
}

function admin_footer(): void
{
    echo "  </main>\n</div>\n</body>\n</html>";
}
