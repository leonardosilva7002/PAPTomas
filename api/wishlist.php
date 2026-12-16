<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Método inválido.'], 405);
if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) out(['ok' => false, 'error' => 'Sessão expirada. Recarrega a página.'], 403);
$me = customer();
if (!$me) out(['ok' => false, 'login' => url('conta/login.php'), 'error' => 'Entra na tua conta para guardar favoritos.'], 401);

$in  = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$pid = (int) ($in['product_id'] ?? 0);
if (!fetch_product($pid)) out(['ok' => false, 'error' => 'Produto não encontrado.'], 404);

$del = db()->prepare('DELETE FROM wishlist WHERE customer_id = ? AND product_id = ?');
$del->execute([$me['id'], $pid]);
$on = !$del->rowCount();
if ($on) db()->prepare('INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (?, ?)')->execute([$me['id'], $pid]);

out(['ok' => true, 'on' => $on]);
