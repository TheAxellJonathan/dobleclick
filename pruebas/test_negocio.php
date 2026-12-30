<?php
/**
 * Pruebas automáticas de la lógica de negocio (CLI):  php pruebas/test_negocio.php
 * Usa la base configurada en config/config.php (datos ficticios). Crea sus propios datos de prueba.
 */
require __DIR__ . '/../includes/init.php';
$pdo = db();
$ok = 0; $fail = 0;
function prueba(string $nombre, callable $fn): void
{
    global $ok, $fail;
    try { $r = $fn(); if ($r === true) { $ok++; echo "  [OK]    $nombre\n"; } else { $fail++; echo "  [FALLA] $nombre -> " . var_export($r, true) . "\n"; } }
    catch (Throwable $t) { $fail++; echo "  [FALLA] $nombre -> excepción " . get_class($t) . ': ' . $t->getMessage() . "\n"; }
}
function rechaza(callable $fn, ?string $contiene = null): bool
{
    try { $fn(); return false; } catch (ErrorNegocio $e) { return $contiene === null || stripos($e->getMessage(), $contiene) !== false; }
}
$tarjeta = ['titular' => 'ANA PRUEBA', 'numero' => '4242 4242 4242 4242', 'vence' => '12/35', 'cvv' => '123'];
$n = function ($sql, $p = []) use ($pdo) {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn();
};

// Datos de apoyo: cliente 2 (Carla), profesional usuario 6 (Sofía), solicitud 4 es de cliente 3 y servicio 7 (perfil 3)
echo "== Cotizaciones ==\n";
$etapasOk = [['titulo' => 'Visita y configuración', 'descripcion' => 'Instalación del router y Wi-Fi', 'monto' => '800', 'dias' => '2'],
             ['titulo' => 'Pruebas', 'descripcion' => 'Verificación de cobertura y seguridad', 'monto' => '400.50', 'dias' => '1']];
prueba('Cantidad negativa en etapa rechazada', function () use ($pdo) {
    return rechaza(function () use ($pdo) { return crear_cotizacion($pdo, 6, 4, date('Y-m-d', strtotime('+5 days')), '', [['titulo'=>'x','descripcion'=>'y','monto'=>'-50','dias'=>'1']], nuevo_uid()); }, 'monto');
});
prueba('Monto cero rechazado', function () use ($pdo) {
    return rechaza(function () use ($pdo) { return crear_cotizacion($pdo, 6, 4, date('Y-m-d', strtotime('+5 days')), '', [['titulo'=>'x','descripcion'=>'y','monto'=>'0','dias'=>'1']], nuevo_uid()); });
});
prueba('Profesional ajeno no puede cotizar solicitud', function () use ($pdo, $etapasOk) {
    return rechaza(function () use ($pdo, $etapasOk) { return crear_cotizacion($pdo, 4, 4, date('Y-m-d', strtotime('+5 days')), '', $etapasOk, nuevo_uid()); }, 'no corresponde');
});
$uidCot = nuevo_uid();
$idCot = crear_cotizacion($pdo, 6, 4, date('Y-m-d', strtotime('+5 days')), 'Prueba', $etapasOk, $uidCot);
prueba('Cotización válida creada con 2 etapas', function () use ($n, $idCot) {
    return $n('SELECT COUNT(*) FROM cotizacion_etapas WHERE id_cotizacion=?', [$idCot]) == 2;
});
prueba('Solicitud duplicada (mismo UID) = una sola operación', function () use ($pdo, $etapasOk, $uidCot) {
    return rechaza(function () use ($pdo, $etapasOk, $uidCot) { return crear_cotizacion($pdo, 6, 4, date('Y-m-d', strtotime('+5 days')), 'Prueba', $etapasOk, $uidCot); }, 'ya fue procesada');
});
prueba('Segunda cotización del mismo profesional rechazada', function () use ($pdo, $etapasOk) {
    return rechaza(function () use ($pdo, $etapasOk) { return crear_cotizacion($pdo, 6, 4, date('Y-m-d', strtotime('+5 days')), '', $etapasOk, nuevo_uid()); }, 'Ya enviaste');
});

echo "== Contratación y pago simulado ==\n";
prueba('Tarjeta con Luhn inválido rechazada', function () use ($pdo, $idCot, $tarjeta) {
    return rechaza(function () use ($pdo, $idCot, $tarjeta) { return aceptar_cotizacion($pdo, 3, $idCot, ['numero'=>'4242 4242 4242 4243']+$tarjeta, nuevo_uid()); }, 'no es válido');
});
prueba('Cliente ajeno no puede contratar', function () use ($pdo, $idCot, $tarjeta) {
    return rechaza(function () use ($pdo, $idCot, $tarjeta) { return aceptar_cotizacion($pdo, 2, $idCot, $tarjeta, nuevo_uid()); }, 'no encontrada');
});
prueba('Banco simulado rechaza tarjeta ...0002 sin cargos', function () use ($pdo, $idCot, $tarjeta, $n) {
    return rechaza(function () use ($pdo, $idCot, $tarjeta) { return aceptar_cotizacion($pdo, 3, $idCot, ['numero'=>'4000 0000 0000 0002']+$tarjeta, nuevo_uid()); }, 'rechazó')
        && $n('SELECT COUNT(*) FROM contratos WHERE id_cotizacion=?', [$idCot]) == 0;
});
$antes = [$n('SELECT COUNT(*) FROM contratos'), $n('SELECT COUNT(*) FROM contrato_etapas'), $n('SELECT COUNT(*) FROM pagos')];
prueba('Error en transacción (tarjeta ...9995) = ROLLBACK total', function () use ($pdo, $idCot, $tarjeta, $antes, $n) {
    try { aceptar_cotizacion($pdo, 3, $idCot, ['numero'=>'4000 0000 0000 9995']+$tarjeta, nuevo_uid()); return false; } catch (RuntimeException $e) {}
    return $antes === [$n('SELECT COUNT(*) FROM contratos'), $n('SELECT COUNT(*) FROM contrato_etapas'), $n('SELECT COUNT(*) FROM pagos')]
        && $n('SELECT estado FROM cotizaciones WHERE id_cotizacion=?', [$idCot]) === 'enviada';
});
$uidPago = nuevo_uid();
$idContrato = aceptar_cotizacion($pdo, 3, $idCot, $tarjeta, $uidPago);
prueba('Contrato creado y total calculado en servidor (1200.50)', function () use ($n, $idContrato) {
    return (float)$n('SELECT monto_total FROM v_contratos WHERE id_contrato=?', [$idContrato]) === 1200.50;
});
prueba('Retención registrada una sola vez por 1200.50', function () use ($n, $idContrato) {
    return (float)$n("SELECT SUM(monto) FROM pagos WHERE id_contrato=? AND tipo='retencion'", [$idContrato]) === 1200.50;
});
prueba('Cobro duplicado (mismo UID) bloqueado', function () use ($pdo, $idCot, $tarjeta, $uidPago) {
    return rechaza(function () use ($pdo, $idCot, $tarjeta, $uidPago) { return aceptar_cotizacion($pdo, 3, $idCot, $tarjeta, $uidPago); });
});
prueba('Cotización ya aceptada no se contrata de nuevo', function () use ($pdo, $idCot, $tarjeta) {
    return rechaza(function () use ($pdo, $idCot, $tarjeta) { return aceptar_cotizacion($pdo, 3, $idCot, $tarjeta, nuevo_uid()); }, 'ya no está disponible');
});
prueba('Número completo de tarjeta nunca se guarda', function () use ($n) {
    return $n("SELECT COUNT(*) FROM pagos WHERE tarjeta_ultimos4 IS NOT NULL AND CHAR_LENGTH(tarjeta_ultimos4) > 4") == 0;
});

echo "== Etapas, concurrencia y pagos ==\n";
$et = $pdo->prepare('SELECT id_etapa, version FROM contrato_etapas WHERE id_contrato=? ORDER BY numero'); $et->execute([$idContrato]); $E = $et->fetchAll();
prueba('No se puede entregar la etapa 2 antes de aprobar la 1', function () use ($pdo, $E) {
    return rechaza(function () use ($pdo, $E) { return entregar_etapa($pdo, 6, (int)$E[1]['id_etapa'], 'http://x.test', (int)$E[1]['version'], nuevo_uid()); }, 'anteriores');
});
prueba('El cliente no puede entregar (rol incorrecto)', function () use ($pdo, $E) {
    return rechaza(function () use ($pdo, $E) { return entregar_etapa($pdo, 3, (int)$E[0]['id_etapa'], 'http://x.test', 0, nuevo_uid()); }, 'No puedes');
});
entregar_etapa($pdo, 6, (int)$E[0]['id_etapa'], 'https://entregas.test/e1', 0, nuevo_uid());
prueba('Aprobar con versión vieja = conflicto de concurrencia', function () use ($pdo, $E) {
    return rechaza(function () use ($pdo, $E) { return aprobar_etapa($pdo, 3, (int)$E[0]['id_etapa'], 0, nuevo_uid()); }, 'cambió');
});
$v = (int)$n('SELECT version FROM contrato_etapas WHERE id_etapa=?', [$E[0]['id_etapa']]);
$uidAp = nuevo_uid();
aprobar_etapa($pdo, 3, (int)$E[0]['id_etapa'], $v, $uidAp);
prueba('Pago liberado: 800 con comisión 12% = 96.00', function () use ($n, $E) {
    return (float)$n("SELECT comision FROM pagos WHERE id_etapa=? AND tipo='liberacion'", [$E[0]['id_etapa']]) === 96.00;
});
prueba('Aprobar dos veces = una sola liberación', function () use ($pdo, $E, $v, $n) {
    return rechaza(function () use ($pdo, $E, $v) { return aprobar_etapa($pdo, 3, (int)$E[0]['id_etapa'], $v + 1, nuevo_uid()); })
        && $n("SELECT COUNT(*) FROM pagos WHERE id_etapa=? AND tipo='liberacion'", [$E[0]['id_etapa']]) == 1;
});
prueba('Aprobación duplicada (mismo UID) bloqueada', function () use ($pdo, $E, $v, $uidAp) {
    return rechaza(function () use ($pdo, $E, $v, $uidAp) { return aprobar_etapa($pdo, 3, (int)$E[0]['id_etapa'], $v, $uidAp); });
});
prueba('Saldo retenido = 400.50 tras liberar 800', function () use ($pdo, $idContrato) {
    return saldo_retenido($pdo, $idContrato) === 400.50;
});

echo "== Inconformidad y cancelación ==\n";
$v1 = (int)$n('SELECT version FROM contrato_etapas WHERE id_etapa=?', [$E[1]['id_etapa']]);
entregar_etapa($pdo, 6, (int)$E[1]['id_etapa'], 'https://entregas.test/e2', $v1, nuevo_uid());
prueba('No se puede cancelar con una etapa en revisión', function () use ($pdo, $idContrato) {
    return rechaza(function () use ($pdo, $idContrato) { return cancelar_contrato($pdo, 3, $idContrato, 'Quiero cancelar el contrato', nuevo_uid()); }, 'etapa en revisión');
});
$idInc = abrir_inconformidad($pdo, 3, $idContrato, (int)$E[1]['id_etapa'], 'calidad', 'La entrega no cumple con lo acordado en la cotización original.', nuevo_uid());
prueba('Inconformidad abierta pone el contrato en disputa', function () use ($n, $idContrato) {
    return $n('SELECT estado FROM contratos WHERE id_contrato=?', [$idContrato]) === 'en_disputa';
});
prueba('Solo el administrador (rol) puede resolver: cliente no puede aprobar etapa en disputa', function () use ($pdo, $E, $v1) {
    return rechaza(function () use ($pdo, $E, $v1) { return aprobar_etapa($pdo, 3, (int)$E[1]['id_etapa'], $v1 + 1, nuevo_uid()); });
});
resolver_inconformidad($pdo, 1, $idInc, 'a_favor_cliente', 'Se revisó la entrega y no cumple con el alcance pactado; se reembolsa lo retenido.');
prueba('Resolución a favor del cliente: contrato cancelado y reembolso 400.50', function () use ($n, $idContrato) {
    return $n('SELECT estado FROM contratos WHERE id_contrato=?', [$idContrato]) === 'cancelado'
        && (float)$n("SELECT monto FROM pagos WHERE id_contrato=? AND tipo='reembolso'", [$idContrato]) === 400.50;
});
prueba('Cancelación conserva historial', function () use ($n, $idContrato) {
    return $n('SELECT COUNT(*) FROM cancelaciones WHERE id_contrato=?', [$idContrato]) == 1;
});
prueba('Saldo retenido final = 0', function () use ($pdo, $idContrato) {
    return saldo_retenido($pdo, $idContrato) === 0.0;
});

echo "== Calificaciones ==\n";
prueba('No se califica un contrato no completado', function () use ($pdo, $idContrato) {
    return rechaza(function () use ($pdo, $idContrato) { return calificar($pdo, 3, $idContrato, 5, 'ok', nuevo_uid()); }, 'completados');
});
prueba('Calificación duplicada rechazada (contrato 2, autor 3)', function () use ($pdo) {
    return rechaza(function () use ($pdo) { return calificar($pdo, 3, 2, 4, '', nuevo_uid()); }, 'Ya calificaste');
});
prueba('Puntuación fuera de rango rechazada', function () use ($pdo) {
    return rechaza(function () use ($pdo) { return calificar($pdo, 3, 2, 9, '', nuevo_uid()); });
});

echo "== Inyección SQL / validaciones ==\n";
prueba('Inyección SQL en correo no devuelve usuarios (consulta preparada)', function () use ($pdo) {
    $s = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = ?'); $s->execute(["' OR '1'='1"]); return (int)$s->fetchColumn() === 0; });
prueba('Escape XSS', function () { return e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;'; });
prueba('Validador de monto acepta 100.50 y rechaza 1e3, -5 y 10.999', function () {
    return validar_monto('100.50') === 100.5 && validar_monto('1e3') === null && validar_monto('-5') === null && validar_monto('10.999') === null;
});

echo "== Correcciones de negocio (Etapa 1) ==\n";
prueba('Cancelar solicitud rechaza automáticamente sus cotizaciones activas', function () use ($pdo, $etapasOk, $n) {
    $pdo->prepare("INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, estado) VALUES (2, 1, 'Solicitud temporal para probar cancelación automática', 'abierta')")
        ->execute();
    $idSolTmp = (int)$pdo->lastInsertId();
    $idCotTmp = crear_cotizacion($pdo, 4, $idSolTmp, date('Y-m-d', strtotime('+5 days')), 'Cot temporal', $etapasOk, nuevo_uid());
    cancelar_solicitud($pdo, 2, $idSolTmp, nuevo_uid());
    return $n('SELECT estado FROM solicitudes_cotizacion WHERE id_solicitud = ?', [$idSolTmp]) === 'cancelada'
        && $n('SELECT estado FROM cotizaciones WHERE id_cotizacion = ?', [$idCotTmp]) === 'rechazada';
});
prueba('Cotización vencida se actualiza automáticamente a estado vencida', function () use ($pdo, $etapasOk, $n) {
    $pdo->prepare("INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, estado) VALUES (2, 1, 'Solicitud temporal para cotización vencida', 'cotizada')")
        ->execute();
    $idSolTmp = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO cotizaciones (id_solicitud, id_perfil, vigencia_hasta, notas, estado) VALUES (?, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Expirada', 'enviada')")
        ->execute([$idSolTmp]);
    $idCotTmp = (int)$pdo->lastInsertId();
    actualizar_cotizaciones_vencidas($pdo, $idSolTmp);
    return $n('SELECT estado FROM cotizaciones WHERE id_cotizacion = ?', [$idCotTmp]) === 'vencida';
});
prueba('Bloqueo de login persistente por BD tras 5 fallos (sin depender de sesión)', function () use ($pdo) {
    $mail = 'bloqueo_test@dobleclick.test';
    $ip = '192.0.2.99';
    login_limpiar_intentos($pdo, $mail, $ip);
    for ($i = 0; $i < 5; $i++) {
        login_registrar_fallo($pdo, $mail, $ip);
    }
    $bloqueado = login_esta_bloqueado($pdo, $mail, $ip) !== null;
    login_limpiar_intentos($pdo, $mail, $ip);
    return $bloqueado && login_esta_bloqueado($pdo, $mail, $ip) === null;
});
prueba('Cambio de contraseña autenticado valida contraseña actual', function () use ($pdo) {
    $rechazoMal = rechaza(function () use ($pdo) {
        cambiar_password($pdo, 2, 'Incorrecta1', 'NuevaClave123', 'NuevaClave123', nuevo_uid());
    }, 'actual es incorrecta');
    cambiar_password($pdo, 2, 'Demo1234!', 'NuevaDemo123!', 'NuevaDemo123!', nuevo_uid());
    $hashNuevo = $pdo->query('SELECT password_hash FROM usuarios WHERE id_usuario = 2')->fetchColumn();
    // Restaurar la contraseña demo para no afectar pruebas HTTP
    $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id_usuario = 2')->execute([password_hash('Demo1234!', PASSWORD_DEFAULT)]);
    return $rechazoMal && password_verify('NuevaDemo123!', (string)$hashNuevo);
});

echo "== Documentos PDF (FPDF) ==\n";
require_once __DIR__ . '/../includes/pdf.php';
sincronizar_documentos_faltantes($pdo);
prueba('Todos los tipos de documento PDF se generan desde BD (%PDF-)', function () use ($pdo) {
    $tiposEsperados = [
        'presupuesto', 'orden_servicio', 'comprobante_retencion',
        'comprobante_liberacion', 'comprobante_reembolso', 'cancelacion', 'inconformidad',
    ];
    foreach ($tiposEsperados as $t) {
        $st = $pdo->prepare('SELECT * FROM documentos WHERE tipo = ? LIMIT 1');
        $st->execute([$t]);
        $doc = $st->fetch();
        if (!$doc) return false;
        $pdf = generar_pdf_documento($pdo, $doc);
        if (strpos($pdf, '%PDF-') !== 0 || strlen($pdf) < 500) return false;
    }
    return true;
});
prueba('Orden de servicio PDF queda guardada y se reutiliza', function () use ($pdo) {
    $doc = $pdo->query("SELECT * FROM documentos WHERE tipo = 'orden_servicio' ORDER BY id_documento LIMIT 1")->fetch();
    if (!$doc) return false;
    $pdf = obtener_pdf_documento($pdo, $doc);
    $guardado = $pdo->prepare('SELECT contenido_pdf FROM documentos WHERE id_documento = ?');
    $guardado->execute([(int)$doc['id_documento']]);
    $bytesGuardados = $guardado->fetchColumn();
    $archivo = ruta_archivo_pdf_documento($doc);
    return strpos($pdf, '%PDF-') === 0 && strlen($pdf) > 500
        && is_string($bytesGuardados) && $bytesGuardados === $pdf
        && is_file($archivo) && file_get_contents($archivo) === $pdf
        && obtener_pdf_documento($pdo, $doc) === $pdf;
});
prueba('Folio nuevo identifica tipo, fecha y perfil profesional', function () {
    $folio = generar_folio_documento('orden_servicio', 'AR-P17');
    return preg_match('/^DC-ORD-\d{8}-AR-P17-[0-9A-F]{6}$/', $folio) === 1 && strlen($folio) <= 40;
});
prueba('Registro idempotente de documento no duplica folios', function () use ($pdo, $idContrato, $n) {
    $antes = (int)$n('SELECT COUNT(*) FROM documentos WHERE id_contrato = ? AND tipo = "orden_servicio"', [$idContrato]);
    $c = contrato_info($pdo, $idContrato);
    registrar_documento($pdo, 'orden_servicio', (int)$c['id_cliente'], (int)$c['id_usuario_prof'], [
        'id_cotizacion' => (int)$c['id_cotizacion'], 'id_contrato' => $idContrato,
    ]);
    $despues = (int)$n('SELECT COUNT(*) FROM documentos WHERE id_contrato = ? AND tipo = "orden_servicio"', [$idContrato]);
    return $antes === 1 && $despues === 1;
});

echo "== Verificación de correo en registro y PayPal Sandbox ==\n";
$correoVerif = 'verif_' . bin2hex(random_bytes(4)) . '@dobleclick.test';
$resVerif = solicitar_verificacion_registro($pdo, [
    'nombre' => 'Usuario',
    'apellidos' => 'Verificado',
    'correo' => $correoVerif,
    'telefono' => '5511223344',
    'rol' => 'cliente',
], 'ClaveSegura123', 'ClaveSegura123', true, nuevo_uid());
prueba('Paso 1 genera código de 6 dígitos sin crear todavía la cuenta', function () use ($pdo, $resVerif, $correoVerif, $n) {
    return preg_match('/^\d{6}$/', (string)($resVerif['codigo_dev'] ?? '')) === 1
        && (int)$n('SELECT COUNT(*) FROM usuarios WHERE correo = ?', [$correoVerif]) === 0;
});
prueba('Código incorrecto rechazado en paso 2', function () use ($pdo, $correoVerif) {
    return rechaza(function () use ($pdo, $correoVerif) {
        confirmar_verificacion_registro($pdo, $correoVerif, '000000', nuevo_uid());
    }, 'no coincide');
});
$idNuevoVerif = confirmar_verificacion_registro($pdo, $correoVerif, (string)$resVerif['codigo_dev'], nuevo_uid());
prueba('Código único válido crea la cuenta una sola vez', function () use ($idNuevoVerif, $correoVerif, $n) {
    return $idNuevoVerif > 0 && (int)$n('SELECT COUNT(*) FROM usuarios WHERE correo = ?', [$correoVerif]) === 1;
});
prueba('Correo ya registrado no puede volver a solicitar ni duplicar cuenta', function () use ($pdo, $correoVerif) {
    return rechaza(function () use ($pdo, $correoVerif) {
        solicitar_verificacion_registro($pdo, [
            'nombre' => 'Otro',
            'apellidos' => 'Intento',
            'correo' => strtoupper($correoVerif),
            'telefono' => '',
            'rol' => 'cliente',
        ], 'ClaveSegura123', 'ClaveSegura123', true, nuevo_uid());
    }, 'ya está registrado');
});
prueba('PayPal Sandbox rechaza monto alterado o ID inválido', function () use ($pdo, $etapasOk, $idNuevoVerif) {
    $pdo->prepare("INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, estado) VALUES (?, 1, 'Solicitud para prueba PayPal Sandbox', 'abierta')")
        ->execute([$idNuevoVerif]);
    $idSolPp = (int)$pdo->lastInsertId();
    $idCotPp = crear_cotizacion($pdo, 4, $idSolPp, date('Y-m-d', strtotime('+5 days')), 'Cot PayPal', $etapasOk, nuevo_uid());
    $rechId = rechaza(function () use ($pdo, $idNuevoVerif, $idCotPp) {
        aceptar_cotizacion_paypal($pdo, $idNuevoVerif, $idCotPp, ['order_id' => 'bad', 'capture_id' => 'bad', 'monto' => 1200.50], nuevo_uid());
    }, 'inválidos');
    $rechMonto = rechaza(function () use ($pdo, $idNuevoVerif, $idCotPp) {
        aceptar_cotizacion_paypal($pdo, $idNuevoVerif, $idCotPp, ['order_id' => '5O190127TN364715T', 'capture_id' => '9AB12345CD678901E', 'monto' => 1.00], nuevo_uid());
    }, 'no coincide');
    $idConPp = aceptar_cotizacion_paypal($pdo, $idNuevoVerif, $idCotPp, [
        'order_id' => '5O190127TN364715T',
        'capture_id' => '9AB12345CD678901E',
        'payer_email' => 'sb-buyer@personal.example.com',
        'monto' => 1200.50,
    ], nuevo_uid());
    $st = $pdo->prepare("SELECT metodo_pago, paypal_order_id, paypal_capture_id FROM pagos WHERE id_contrato = ? AND tipo = 'retencion'");
    $st->execute([$idConPp]);
    $pg = $st->fetch();
    return $rechId && $rechMonto && $pg && $pg['metodo_pago'] === 'paypal_sandbox' && $pg['paypal_order_id'] === '5O190127TN364715T';
});

echo "\nResultado: $ok correctas, $fail con falla.\n";
exit($fail ? 1 : 0);
