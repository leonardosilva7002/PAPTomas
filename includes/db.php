<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
                header('Content-Type: application/json; charset=utf-8');
                exit(json_encode(['ok' => false, 'error' => 'Sem ligação à base de dados.']));
            }
            exit('<h1>Sem ligação à base de dados</h1><p>Confirma que o MySQL está ligado no XAMPP e que importaste o <code>database.sql</code>.</p>');
        }
    }
    return $pdo;
}
