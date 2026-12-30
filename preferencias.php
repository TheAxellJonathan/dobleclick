<?php
/** Guarda una preferencia visual en una cookie. Las cookies NUNCA se usan para decidir privilegios. */
require __DIR__ . '/includes/init.php';
if (es_post()) {
    csrf_validar();
    $tema = ($_POST['tema'] ?? '') === 'oscuro' ? 'oscuro' : 'claro';
    setcookie('tema', $tema, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
}
$volver = $_POST['volver'] ?? '/';
$base = rtrim(config('base_url', ''), '/');
if (!is_string($volver) || $volver === '' || $volver[0] !== '/' || strpos($volver, '//') === 0 || strpos($volver, '\\') !== false) $volver = url('index.php');
redirigir($volver);
