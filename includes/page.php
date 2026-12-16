<?php
/* Páginas de texto (institucionais e legais): abre e fecha o mesmo esqueleto */
function page_start(string $title, string $nav = '', string $lede = ''): void
{
    $pageTitle = $title . ' — CleanSheet Co.';
    $navActive = $nav;
    require __DIR__ . '/header.php';
    echo '<section class="sec shop-top"><div class="wrap"><h1 class="page-title">' . e($title) . '</h1>';
    if ($lede !== '') echo '<p class="page-lede">' . e($lede) . '</p>';
}
function page_end(): void
{
    echo '</div></section>';
    require __DIR__ . '/footer.php';
}
