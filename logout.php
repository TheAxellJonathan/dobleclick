<?php
require __DIR__ . '/includes/init.php';
if (es_post()) {
    csrf_validar();
    if (!empty($_SESSION['id_usuario'])) bitacora('LOGOUT', 'usuarios', (int)$_SESSION['id_usuario']);
    cerrar_sesion();
}
redirigir('index.php');
