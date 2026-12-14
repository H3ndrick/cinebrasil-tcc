<?php
// config/config.php — Lê um ajuste: variável de ambiente > config/env.php > padrão

date_default_timezone_set('America/Sao_Paulo');

function config($key, $default = ''){
    static $env;
    $env ??= is_file(__DIR__ . '/env.php') ? require __DIR__ . '/env.php' : [];
    return (string)(getenv($key) ?: ($env[$key] ?? $default));
}
