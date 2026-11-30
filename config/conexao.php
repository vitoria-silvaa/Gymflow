<?php

require_once __DIR__ . '/ambiente.php';

$configBanco = gymflowConfig();

$host = $configBanco['DB_HOST'];
$dbname = $configBanco['DB_NAME'];
$username = $configBanco['DB_USER'];
$password = $configBanco['DB_PASSWORD'];

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());

    http_response_code(503);

    die(
        'Servico temporariamente indisponivel. ' .
        'Tente novamente em instantes.'
    );
}