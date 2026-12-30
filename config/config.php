<?php
// Configuración local de DESARROLLO (XAMPP/WAMP por defecto). Cambia estos valores en tu servidor.
// En producción usa config.example.php como base, entorno 'produccion' y permitir_fallo_simulado = false.
return [
    'app_nombre'    => 'DobleClick.exe',
    'base_url'      => '/dobleclick',      // ruta local del proyecto dentro de htdocs
    'entorno'       => 'desarrollo',
    'db' => [
        'host'       => 'localhost',
        'nombre'     => 'dobleclick',
        'usuario'    => 'root',
        'password'   => '12345678',
        'charset'    => 'utf8mb4',
        'persistente'=> false,
    ],
    'comision_pct'  => 12.00,
    'sesion_minutos'=> 20,
    'permitir_fallo_simulado' => true,
    'smtp' => [
        'activo'           => true,          // pon true y llena usuario/password (ej. Gmail App Password) para enviar correos reales
        'host'             => 'smtp.gmail.com',
        'puerto'           => 587,            // 587 (tls / STARTTLS) o 465 (ssl)
        'cifrado'          => 'tls',          // 'tls', 'ssl' o ''
        'usuario'          => 'codelinksolutions0@gmail.com',             // tu correo remitente (ej. tucorreo@gmail.com)
        'password'         => 'zlbn gfhd abdj kend',             // contraseña de aplicación SMTP
        'remitente_correo' => 'codelinksolutions0@gmail.com',             // opcional; por defecto usa 'usuario'
        'remitente_nombre' => 'DobleClick.exe Team',
    ],
    'paypal' => [
        'activo'        => true,              // pon true y llena tus credenciales Sandbox de developer.paypal.com
        'modo'          => 'sandbox',         // 'sandbox' (pagos simulados oficiales) o 'live'
        'client_id'     => 'BAA0bWqDcgAw6fBo2e1T0mGkn454bjr8i3vPfQFixYGgv1Vy_ag6C0V0rm4u-UlyqUFggNSQqUL6HSi9U0',
        'client_secret' => 'EOJXfEgZEtfggC-NCOkaoEfJ42zd60rZTMV2LiSaTwOAjq83ht40E4ZrxwAP11AXefgNqVygX1nxL9Bj',
        'moneda'        => 'MXN',
    ],
];
