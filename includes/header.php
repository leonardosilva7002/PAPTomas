<?php
/* Cabeçalho comum da loja.
   Variáveis opcionais antes do include: $pageTitle, $metaDesc, $navActive ('home'|'loja'), $bodyClass */
$pageTitle = $pageTitle ?? 'CleanSheet Co. — Luvas de Guarda-Redes';
$metaDesc  = $metaDesc  ?? 'CleanSheet Co. — luvas de guarda-redes com latex que agarra à chuva, ao suor e ao minuto 93.';
$navActive = $navActive ?? '';
$isHome    = ($navActive === 'home');
?><!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>

<link rel="icon" type="image/png" href="<?= e(url('images/favicon.png')) ?>">

<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="theme-color" content="#4A27F0">
<meta name="cs-base" content="<?= e(BASE_URL) ?>">
<meta name="cs-csrf" content="<?= e(csrf_token()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;800;900&family=Schibsted+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>document.documentElement.classList.add('js');</script>
<link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/pages.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">

<header class="site-header fade-in<?= $isHome ? '' : ' solid' ?>" id="siteHeader" style="--d:.15s">
  <div class="header-inner">
    <a class="logo" href="<?= e(url('index.php')) ?>" aria-label="CleanSheet Co. — início">
      <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 22V7h15v15" fill="none" stroke="#fff" stroke-width="3.2" stroke-linejoin="round"/><circle cx="23.5" cy="23.5" r="5.5" fill="#FF3D8B"/></svg>
      <span>CleanSheet</span><span class="co">Co.</span>
    </a>
    <nav class="main-nav" id="mainNav" aria-label="Principal">
      <a href="<?= e(url('loja.php')) ?>"<?= $navActive === 'loja' ? ' aria-current="page"' : '' ?>>Loja</a>
      <a href="<?= e(url('tamanhos.php')) ?>"<?= $navActive === 'tamanhos' ? ' aria-current="page"' : '' ?>>Tamanhos</a>
      <?php foreach (['sobre' => 'Sobre nós', 'blog' => 'Novidades', 'faq' => 'FAQ', 'contactos' => 'Contactos'] as $k => $label): ?>
      <a href="<?= e(url($k . '.php')) ?>"<?= $navActive === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="header-actions">
      <a class="account-link"<?= $navActive === 'conta' ? ' aria-current="page"' : '' ?> href="<?= e(url(customer() ? 'conta/perfil.php' : 'conta/login.php')) ?>"><?= customer() ? 'Conta' : 'Entrar' ?></a>
      <button class="cart-btn" id="openCart" aria-label="Abrir carrinho">Carrinho <span id="cartCount">0</span></button>
      <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="mainNav">Menu</button>
    </div>
  </div>
</header>

<main id="main">
