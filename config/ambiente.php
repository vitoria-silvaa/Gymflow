<?php

function gymflowConfig(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $config = [
        'DB_HOST' => 'localhost',
        'DB_NAME' => 'gymcore_db',
        'DB_USER' => 'root',
        'DB_PASSWORD' => '',
        'APP_BASE_URL' => '/Gymflow',
        'APP_URL' => 'http://localhost/Gymflow'
    ];

    $arquivo = __DIR__ . '/deploy.local.php';

    if (is_file($arquivo)) {
        if (!defined('GYMFLOW_CONFIG_ACCESS')) {
            define('GYMFLOW_CONFIG_ACCESS', true);
        }

        $local = require $arquivo;

        if (!is_array($local)) {
            throw new RuntimeException(
                'Configuracao de ambiente invalida.'
            );
        }

        $config = array_replace($config, $local);
    }

    foreach ($config as $chave => $valor) {
        $env = getenv($chave);

        if ($env !== false) {
            $config[$chave] = $env;
        }
    }

    return $config;
}

if (!defined('BASE_URL')) {
    define(
        'BASE_URL',
        rtrim(gymflowConfig()['APP_BASE_URL'], '/')
    );
}