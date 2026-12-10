<?php
/**
 * Conexão com o banco.
 *
 * As credenciais vêm de variáveis de ambiente (definidas pelo docker-compose
 * a partir do .env de produção). Os valores padrão servem para o XAMPP local.
 * Nenhuma senha real deve ser escrita neste arquivo.
 */

$dbHost    = getenv('DB_HOST') ?: 'localhost';
$dbName    = getenv('DB_NAME') ?: 'financecontrol';
$dbUser    = getenv('DB_USER') ?: 'root';
$dbPass    = getenv('DB_PASSWORD');
$dbPass    = $dbPass === false ? '' : $dbPass;
$dbPort    = getenv('DB_PORT') ?: '3306';

$pdo = new PDO(
    "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Prepared statements nativos: LIMIT/OFFSET e tipos funcionam igual
        // em qualquer versão do PHP 8.
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]
);
$pdo->exec("SET time_zone = '-03:00'");
