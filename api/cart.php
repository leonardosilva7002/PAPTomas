<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Método inválido.'], 405);
if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) out(['ok' => false, 'error' => 'Sessão expirada. Recarrega a página.'], 403);

$in     = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$action = $in['action'] ?? 'get';
$notice = null;

function payload(?string $notice): array
{
    $lines = cart_lines();
    $t = cart_totals($lines);
    return ['ok' => true, 'notice' => $notice, 'items' => $lines, 'freeFrom' => FREE_SHIPPING_FROM] + $t;
}

if ($action === 'add') {
    $pid  = (int) ($in['product_id'] ?? 0);
    $cid  = (int) ($in['color_id'] ?? 0);
    $size = (int) ($in['size'] ?? 0);
    $qty  = max(1, min(20, (int) ($in['qty'] ?? 1)));

    $st = db()->prepare(
        'SELECT s.stock FROM products p
           JOIN product_colors c ON c.product_id = p.id AND c.id = ?
           JOIN product_sizes  s ON s.product_id = p.id AND s.size = ?
          WHERE p.id = ? AND p.active = 1'
    );
    $st->execute([$cid, $size, $pid]);
    $row = $st->fetch();
    if (!$row || (int) $row['stock'] < 1) out(['ok' => false, 'error' => 'Esse tamanho está esgotado.'], 422);

    $key = cart_key($pid, $cid, $size);
    $have = (int) ($_SESSION['cart'][$key]['qty'] ?? 0);
    $want = $have + $qty;
    if ($want > (int) $row['stock']) { $want = (int) $row['stock']; $notice = 'Só temos ' . $want . ' unidade(s) deste tamanho em stock.'; }
    $_SESSION['cart'][$key] = ['product_id' => $pid, 'color_id' => $cid, 'size' => $size, 'qty' => $want];
}
elseif ($action === 'change') {
    $key = (string) ($in['key'] ?? '');
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += (int) ($in['delta'] ?? 0);
        if ($_SESSION['cart'][$key]['qty'] <= 0) unset($_SESSION['cart'][$key]);
    }
}
elseif ($action === 'remove') {
    unset($_SESSION['cart'][(string) ($in['key'] ?? '')]);
}
elseif ($action !== 'get') {
    out(['ok' => false, 'error' => 'Ação desconhecida.'], 400);
}

out(payload($notice));
