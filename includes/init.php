<?php
/** Arranque común de todas las páginas. */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/seguridad.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/correo.php';
require_once __DIR__ . '/paypal.php';
require_once __DIR__ . '/negocio.php';

mb_internal_encoding('UTF-8');
date_default_timezone_set('America/Mexico_City');

if (config('entorno') === 'desarrollo') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

set_exception_handler(function (Throwable $t) {
    log_error($t);
    if (PHP_SAPI === 'cli') {
        file_put_contents('php://stderr', get_class($t) . ': ' . $t->getMessage() . "\n");
        exit(1);
    }
    pagina_error(500, 'Ocurrió un error', 'No pudimos completar la operación. Intenta de nuevo más tarde.',
        config('entorno') === 'desarrollo' ? (string)$t : null);
});

if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    iniciar_sesion_segura();
}
