<?php
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Método inválido.'], 405);
if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) out(['ok' => false, 'error' => 'Sessão expirada. Recarrega a página.'], 403);

$in    = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$email = trim((string) ($in['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
    out(['ok' => false, 'error' => 'Introduz um email válido para subscrever.'], 422);
}

$st = db()->prepare('INSERT IGNORE INTO newsletter (email) VALUES (?)');
$st->execute([strtolower($email)]);

out(['ok' => true, 'message' => $st->rowCount()
    ? 'Ficas a saber em primeira mão. Obrigado, ' . $email . '.'
    : 'Esse email já está subscrito. Obrigado!']);
