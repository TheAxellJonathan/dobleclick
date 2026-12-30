<?php
/** Conexión PDO única. Consultas preparadas reales y excepciones activadas. */
function config(?string $clave = null, $defecto = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $ruta = __DIR__ . '/../config/config.php';
        if (!is_file($ruta)) {
            $ruta = __DIR__ . '/../config/config.example.php';
        }
        $cfg = require $ruta;
    }
    return $clave === null ? $cfg : ($cfg[$clave] ?? $defecto);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = "mysql:host={$c['host']};dbname={$c['nombre']};charset={$c['charset']}";
        $pdo = new PDO($dsn, $c['usuario'], $c['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => !empty($c['persistente']),
        ]);
    }
    return $pdo;
}
