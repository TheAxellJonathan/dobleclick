<?php
// Copia este archivo como config/config.php y ajusta tus datos. NO subas config.php a repositorios.
return [
    'app_nombre'    => 'DobleClick.exe',
    'base_url'      => '',                 // '' si está en la raíz; '/dobleclick' si está en una subcarpeta
    'entorno'       => 'produccion',       // 'desarrollo' muestra errores detallados; 'produccion' los oculta
    'db' => [
        'host'       => 'localhost',
        'nombre'     => 'CAMBIAR_NOMBRE_BD',
        'usuario'    => 'CAMBIAR_USUARIO',
        'password'   => 'CAMBIAR_PASSWORD',
        'charset'    => 'utf8mb4',
        'persistente'=> false,             // ver análisis de conexiones persistentes en el documento
    ],
    'comision_pct'  => 12.00,              // comisión de la plataforma por etapa liberada
    'sesion_minutos'=> 20,                 // expiración de sesión por inactividad
    'permitir_fallo_simulado' => false,    // true solo para pruebas: tarjeta 4000 0000 0000 9995 fuerza un ROLLBACK
    'smtp' => [
        'activo'           => false,
        'host'             => 'smtp.gmail.com',
        'puerto'           => 587,
        'cifrado'          => 'tls',
        'usuario'          => '',
        'password'         => '',
        'remitente_correo' => '',
        'remitente_nombre' => 'DobleClick.exe',
    ],
    'paypal' => [
        'activo'        => false,
        'modo'          => 'sandbox',
        'client_id'     => '',
        'client_secret' => '',
        'moneda'        => 'MXN',
    ],
];
