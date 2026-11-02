<?php
/* =====================================================================
   Configuração — altera aqui se o teu XAMPP for diferente
   ===================================================================== */
const DB_HOST = 'localhost';
const DB_NAME = 'cleansheet';
const DB_USER = 'root';   // XAMPP: root
const DB_PASS = '';       // XAMPP: sem password

// Portes: grátis a partir de FREE_SHIPPING_FROM
const SHIPPING_FEE       = 3.99;
const FREE_SHIPPING_FROM = 60.00;

// Gestor: termina a sessão após X segundos sem atividade
const ADMIN_IDLE_SECONDS = 7200;

const CUTS  = ['Flat', 'Roll', 'Negative', 'Hybrid'];
const SIZES = [4, 5, 6, 7, 8, 9, 10];

const ORDER_STATUSES = [
    'pendente'  => 'Pendente',
    'paga'      => 'Paga',
    'enviada'   => 'Enviada',
    'concluida' => 'Concluída',
    'cancelada' => 'Cancelada',
];
const PAYMENT_METHODS = [
    'mbway'      => 'MB WAY',
    'multibanco' => 'Multibanco',
    'cartao'     => 'Cartão',
    'entrega'    => 'Pagar na entrega',
];

// BASE_URL é calculado sozinho: se o site estiver em htdocs/cleansheet => "/cleansheet"
$__doc  = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', ($__doc !== '' && str_starts_with($__root, $__doc)) ? substr($__root, strlen($__doc)) : '');
unset($__doc, $__root);
