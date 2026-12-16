<?php
/* Área de cliente: sessão, favoritos e menu da conta.
   O cliente vive na sessão da loja ("cs_shop"), junto com o carrinho. */

/* Se a password mudar, as sessões antigas deixam de valer */
function pw_mark(string $hash): string { return substr(hash('sha256', $hash), 0, 16); }

function customer(): ?array
{
    static $me = null, $seen = null;
    $id = $_SESSION['customer_id'] ?? null;
    $key = $id . '|' . ($_SESSION['customer_pw'] ?? '');
    if ($seen === $key) return $me;
    $seen = $key;
    $me = null;
    if (!$id) return $me;
    $st = db()->prepare('SELECT * FROM customers WHERE id = ? AND active = 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if ($row && hash_equals(pw_mark($row['password_hash']), (string) ($_SESSION['customer_pw'] ?? ''))) $me = $row;
    else unset($_SESSION['customer_id'], $_SESSION['customer_pw']);
    return $me;
}

function customer_login(array $c): void
{
    session_regenerate_id(true);   // o carrinho mantém-se
    $_SESSION['customer_id'] = (int) $c['id'];
    $_SESSION['customer_pw'] = pw_mark($c['password_hash']);
}

function customer_logout(): void
{
    unset($_SESSION['customer_id'], $_SESSION['customer_pw'], $_SESSION['last_order'], $_SESSION['coupon']);
    session_regenerate_id(true);
}

/* Só aceita voltar para páginas deste site */
function safe_return(string $to, string $default): string
{
    $ok = str_starts_with($to, BASE_URL . '/') && !str_starts_with($to, '//')
          && !str_contains($to, '\\') && !preg_match('/[\x00-\x1F]/', $to);
    return $ok ? $to : $default;
}

function require_customer(): array
{
    $c = customer();
    if (!$c) redirect(url('conta/login.php') . '?voltar=' . rawurlencode($_SERVER['REQUEST_URI'] ?? ''));
    header('Cache-Control: no-store');
    return $c;
}

function wishlist_ids(): array
{
    static $ids = null;
    if ($ids !== null) return $ids;
    $c = customer();
    if (!$c) return $ids = [];
    $st = db()->prepare('SELECT product_id FROM wishlist WHERE customer_id = ? ORDER BY created_at DESC');
    $st->execute([$c['id']]);
    return $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function wish_button(int $productId, bool $inline = false): string
{
    $on = in_array($productId, wishlist_ids(), true);
    return '<button type="button" class="wish' . ($inline ? ' wish-inline' : '') . '" data-wish="' . $productId . '" aria-pressed="' . ($on ? 'true' : 'false')
        . '" aria-label="Favorito" title="Guardar nos favoritos"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">'
        . '<path d="M12 20.5C7 16.8 3 13.4 3 9.3 3 6.6 5.1 4.5 7.7 4.5c1.7 0 3.3.9 4.3 2.4 1-1.5 2.6-2.4 4.3-2.4 2.6 0 4.7 2.1 4.7 4.8 0 4.1-4 7.500-9 11.2z"/></svg></button>';
}

function order_ref(int $id): string { return '#' . str_pad((string) $id, 4, '0', STR_PAD_LEFT); }

function valid_phone(string $v): bool { return $v === '' || (bool) preg_match('/^\+?[0-9 ]{9,15}$/', $v); }

/* Erros de um formulário de morada */
function address_errors(array $v): array
{
    $e = [];
    if (slen($v['name']) < 3 || slen($v['name']) > 100)        $e[] = 'Indica o nome completo.';
    if (slen($v['address']) < 5 || slen($v['address']) > 200)  $e[] = 'Indica a morada.';
    if (!preg_match('/^\d{4}-\d{3}$/', $v['postal_code']))     $e[] = 'O código postal deve ter o formato 0000-000.';
    if (slen($v['city']) < 2 || slen($v['city']) > 80)         $e[] = 'Indica a localidade.';
    return $e;
}

/* Mensagens no topo das páginas */
function alerts(array $errors = []): string
{
    $o = '';
    if ($f = flash()) $o .= '<div class="alert' . ($f['type'] === 'error' ? ' error' : '') . '" role="status">' . e($f['msg']) . '</div>';
    if ($errors) {
        $o .= '<div class="alert error" role="alert">Corrige o seguinte:<ul>';
        foreach ($errors as $er) $o .= '<li>' . e($er) . '</li>';
        $o .= '</ul></div>';
    }
    return $o;
}

/* Abre uma página da área de cliente (cabeçalho + menu lateral) */
function account_start(string $title, string $active): void
{
    $pageTitle = $title . ' — CleanSheet Co.';
    $navActive = 'conta';
    require __DIR__ . '/header.php';
    $menu = [
        'perfil'     => ['conta/perfil.php',     'Os meus dados'],
        'moradas'    => ['conta/moradas.php',    'As minhas moradas'],
        'encomendas' => ['conta/encomendas.php', 'Encomendas'],
        'favoritos'  => ['conta/favoritos.php',  'Favoritos'],
    ];
    echo '<section class="sec shop-top"><div class="wrap"><h1 class="page-title">' . e($title) . '</h1><div class="account"><nav class="account-nav" aria-label="Área de cliente">';
    foreach ($menu as $k => [$file, $label]) echo '<a href="' . e(url($file)) . '"' . ($k === $active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    echo '<form method="post" action="' . e(url('conta/logout.php')) . '">' . csrf_field() . '<button type="submit">Terminar sessão</button></form></nav><div class="account-body">';
    echo alerts();
}
function account_end(): void
{
    echo '</div></div></div></section>';
    require __DIR__ . '/footer.php';
}
