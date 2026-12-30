<?php
/**
 * Lógica de negocio con transacciones (COMMIT / ROLLBACK), control de concurrencia
 * (SELECT ... FOR UPDATE + columna version) e identificador único de solicitud.
 * Todos los montos se calculan en el servidor a partir de la base de datos.
 */

class ErrorNegocio extends RuntimeException {}

function transaccion(PDO $pdo, callable $fn)
{
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $t;
    }
}

/** Registra el UID de la solicitud; si ya existe, la operación es duplicada y se rechaza. */
function registrar_uid(PDO $pdo, string $uid, ?int $idUsuario, string $operacion): void
{
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uid)) {
        throw new ErrorNegocio('Solicitud inválida. Recarga la página e inténtalo de nuevo.');
    }
    try {
        $pdo->prepare('INSERT INTO solicitudes_unicas (uid, id_usuario, operacion) VALUES (?,?,?)')->execute([$uid, $idUsuario, $operacion]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new ErrorNegocio('Esta solicitud ya fue procesada. No se duplicó la operación.');
        }
        throw $e;
    }
}

function referencia_pago(): string
{
    return 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
}

function comision_de(float $monto, float $pct): float
{
    return round($monto * $pct / 100, 2);
}

/** Valida una tarjeta ficticia (formato + Luhn) y devuelve los últimos 4 dígitos. Nunca se guarda el número completo. */
function validar_tarjeta(array $t): string
{
    $num = preg_replace('/\D/', '', $t['numero'] ?? '');
    if (!preg_match('/^\d{13,19}$/', $num)) throw new ErrorNegocio('Número de tarjeta inválido.');
    $suma = 0; $alt = false;
    for ($i = strlen($num) - 1; $i >= 0; $i--) {
        $d = (int)$num[$i];
        if ($alt) { $d *= 2; if ($d > 9) $d -= 9; }
        $suma += $d; $alt = !$alt;
    }
    if ($suma % 10 !== 0) throw new ErrorNegocio('El número de tarjeta no es válido (verificación Luhn).');
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $t['vence'] ?? '', $m)) throw new ErrorNegocio('Vencimiento inválido. Usa el formato MM/AA.');
    if (mktime(0, 0, 0, (int)$m[1] + 1, 1, 2000 + (int)$m[2]) <= time()) throw new ErrorNegocio('La tarjeta está vencida.');
    if (!preg_match('/^\d{3,4}$/', $t['cvv'] ?? '')) throw new ErrorNegocio('CVV inválido.');
    if (mb_strlen(trim($t['titular'] ?? '')) < 3) throw new ErrorNegocio('Escribe el nombre del titular.');
    return substr($num, -4);
}

/* ===================== COTIZACIONES ===================== */

/** Marca como vencidas todas las cotizaciones 'enviada' cuya fecha de vigencia ya pasó. */
function actualizar_cotizaciones_vencidas(PDO $pdo, ?int $idSolicitud = null, ?int $idCotizacion = null): int
{
    $sql = "UPDATE cotizaciones SET estado = 'vencida' WHERE estado = 'enviada' AND vigencia_hasta < CURDATE()";
    $par = [];
    if ($idSolicitud !== null) {
        $sql .= ' AND id_solicitud = ?';
        $par[] = $idSolicitud;
    }
    if ($idCotizacion !== null) {
        $sql .= ' AND id_cotizacion = ?';
        $par[] = $idCotizacion;
    }
    $st = $pdo->prepare($sql);
    $st->execute($par);
    return $st->rowCount();
}

/** Cancela una solicitud de cotización y rechaza automáticamente sus cotizaciones pendientes. */
function cancelar_solicitud(PDO $pdo, int $idCliente, int $idSolicitud, string $uid): void
{
    if ($idSolicitud < 1) {
        throw new ErrorNegocio('Solicitud no válida.');
    }
    transaccion($pdo, function () use ($pdo, $idCliente, $idSolicitud, $uid) {
        $st = $pdo->prepare('SELECT id_solicitud, id_cliente, estado FROM solicitudes_cotizacion WHERE id_solicitud = ? FOR UPDATE');
        $st->execute([$idSolicitud]);
        $sol = $st->fetch();
        if (!$sol || (int)$sol['id_cliente'] !== $idCliente) {
            throw new ErrorNegocio('Solicitud no encontrada.');
        }
        if (!in_array($sol['estado'], ['abierta', 'cotizada'], true)) {
            throw new ErrorNegocio('Esta solicitud ya no se puede cancelar.');
        }
        registrar_uid($pdo, $uid, $idCliente, 'cancelar_solicitud');

        // Marcamos primero como vencidas las expiradas, y las demás enviadas pasan a rechazadas
        actualizar_cotizaciones_vencidas($pdo, $idSolicitud);
        $stProfs = $pdo->prepare("SELECT p.id_usuario FROM cotizaciones q JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil WHERE q.id_solicitud = ? AND q.estado = 'enviada'");
        $stProfs->execute([$idSolicitud]);
        $profs = $stProfs->fetchAll(PDO::FETCH_COLUMN);

        $stRech = $pdo->prepare("UPDATE cotizaciones SET estado = 'rechazada' WHERE id_solicitud = ? AND estado = 'enviada'");
        $stRech->execute([$idSolicitud]);
        $rechazadas = $stRech->rowCount();

        $pdo->prepare("UPDATE solicitudes_cotizacion SET estado = 'cancelada' WHERE id_solicitud = ?")->execute([$idSolicitud]);
        foreach ($profs as $idProf) {
            notificar_usuario($pdo, (int)$idProf, 'Solicitud cancelada', 'El cliente canceló una solicitud en la que habías cotizado.', 'profesional/solicitudes.php');
        }
        bitacora('CANCELAR', 'solicitudes_cotizacion', $idSolicitud, ['estado' => $sol['estado']], ['estado' => 'cancelada', 'cotizaciones_rechazadas' => $rechazadas], $idCliente);
    });
}

function validar_etapas(array $etapas): array
{
    $limpias = [];
    foreach ($etapas as $e) {
        $titulo = limpiar($e['titulo'] ?? '');
        $desc   = limpiar($e['descripcion'] ?? '');
        $monto  = validar_monto($e['monto'] ?? null);
        $dias   = (isset($e['dias']) && preg_match('/^\d{1,3}$/', (string)$e['dias'])) ? (int)$e['dias'] : 0;
        if ($titulo === '' && $desc === '' && ($e['monto'] ?? '') === '') continue;   // fila vacía
        if ($titulo === '' || mb_strlen($titulo) > 100) throw new ErrorNegocio('Cada etapa necesita un título (máx. 100 caracteres).');
        if ($desc === '' || mb_strlen($desc) > 300) throw new ErrorNegocio('Cada etapa necesita una descripción (máx. 300 caracteres).');
        if ($monto === null) throw new ErrorNegocio('El monto de cada etapa debe ser un número positivo (máx. 2 decimales).');
        if ($dias < 1 || $dias > 365) throw new ErrorNegocio('Los días de cada etapa deben estar entre 1 y 365.');
        $limpias[] = ['titulo' => $titulo, 'descripcion' => $desc, 'monto' => $monto, 'dias' => $dias];
    }
    if (count($limpias) < 1 || count($limpias) > 10) throw new ErrorNegocio('La cotización debe tener entre 1 y 10 etapas.');
    return $limpias;
}

function crear_cotizacion(PDO $pdo, int $idUsuario, int $idSolicitud, string $vigencia, string $notas, array $etapas, string $uid): int
{
    $etapas = validar_etapas($etapas);
    $d = DateTime::createFromFormat('Y-m-d', $vigencia);
    if (!$d || $d->format('Y-m-d') !== $vigencia) throw new ErrorNegocio('Fecha de vigencia inválida.');
    $hoy = new DateTime('today');
    if ($d < $hoy || $d > (clone $hoy)->modify('+90 days')) throw new ErrorNegocio('La vigencia debe ser entre hoy y 90 días.');
    if (mb_strlen($notas) > 1000) throw new ErrorNegocio('Las notas no pueden superar 1000 caracteres.');

    return transaccion($pdo, function () use ($pdo, $idUsuario, $idSolicitud, $vigencia, $notas, $etapas, $uid) {
        $st = $pdo->prepare('SELECT id_perfil FROM perfiles_profesionales WHERE id_usuario = ?');
        $st->execute([$idUsuario]);
        $idPerfil = $st->fetchColumn();
        if (!$idPerfil) throw new ErrorNegocio('No tienes perfil profesional.');

        $st = $pdo->prepare('SELECT s.id_solicitud, s.id_cliente, s.estado FROM solicitudes_cotizacion s
                             JOIN servicios sv ON sv.id_servicio = s.id_servicio
                             WHERE s.id_solicitud = ? AND sv.id_perfil = ? FOR UPDATE');
        $st->execute([$idSolicitud, $idPerfil]);
        $sol = $st->fetch();
        if (!$sol) throw new ErrorNegocio('La solicitud no existe o no corresponde a tus servicios.');
        if (!in_array($sol['estado'], ['abierta', 'cotizada'], true)) throw new ErrorNegocio('La solicitud ya no admite cotizaciones.');

        registrar_uid($pdo, $uid, $idUsuario, 'cotizar');
        try {
            $pdo->prepare('INSERT INTO cotizaciones (id_solicitud, id_perfil, vigencia_hasta, notas) VALUES (?,?,?,?)')
                ->execute([$idSolicitud, $idPerfil, $vigencia, $notas !== '' ? $notas : null]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new ErrorNegocio('Ya enviaste una cotización para esta solicitud.');
            throw $e;
        }
        $idCot = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO cotizacion_etapas (id_cotizacion, numero, titulo, descripcion, monto, dias) VALUES (?,?,?,?,?,?)');
        foreach ($etapas as $i => $e) {
            $ins->execute([$idCot, $i + 1, $e['titulo'], $e['descripcion'], $e['monto'], $e['dias']]);
        }
        $pdo->prepare("UPDATE solicitudes_cotizacion SET estado = 'cotizada' WHERE id_solicitud = ? AND estado = 'abierta'")->execute([$idSolicitud]);
        registrar_documento($pdo, 'presupuesto', (int)$sol['id_cliente'], $idUsuario, ['id_cotizacion' => $idCot]);
        notificar_usuario($pdo, (int)$sol['id_cliente'], 'Recibiste una cotización', 'Un profesional respondió a tu solicitud.', 'cliente/solicitudes.php');
        bitacora('CREAR', 'cotizaciones', $idCot, null, ['solicitud' => $idSolicitud, 'etapas' => count($etapas)], $idUsuario);
        return $idCot;
    });
}

/* ===================== CONTRATACIÓN + PAGO SIMULADO ===================== */

/**
 * Núcleo transaccional compartido para crear un contrato con retención de pago
 * (ya sea con tarjeta simulada o con PayPal Sandbox oficial).
 */
function crear_contrato_con_pago(PDO $pdo, int $idCliente, int $idCotizacion, array $pagoInfo, string $uid): int
{
    return transaccion($pdo, function () use ($pdo, $idCliente, $idCotizacion, $pagoInfo, $uid) {
        $st = $pdo->prepare('SELECT q.id_cotizacion, q.id_solicitud, q.estado, q.vigencia_hasta, s.id_cliente, p.id_usuario AS id_usuario_prof
                             FROM cotizaciones q JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
                             JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil
                             WHERE q.id_cotizacion = ? FOR UPDATE');
        $st->execute([$idCotizacion]);
        $q = $st->fetch();
        if (!$q || (int)$q['id_cliente'] !== $idCliente) throw new ErrorNegocio('Cotización no encontrada.');
        if ($q['estado'] !== 'enviada') throw new ErrorNegocio('Esta cotización ya no está disponible.');
        if ($q['vigencia_hasta'] < date('Y-m-d')) {
            $pdo->prepare("UPDATE cotizaciones SET estado = 'vencida' WHERE id_cotizacion = ?")->execute([$idCotizacion]);
            throw new ErrorNegocio('La cotización está vencida.');
        }
        $st = $pdo->prepare('SELECT numero, titulo, monto, dias FROM cotizacion_etapas WHERE id_cotizacion = ? ORDER BY numero');
        $st->execute([$idCotizacion]);
        $etapas = $st->fetchAll();
        if (!$etapas) throw new ErrorNegocio('La cotización no tiene etapas.');
        $total = 0.0;
        foreach ($etapas as $e) $total += (float)$e['monto'];
        $total = round($total, 2);

        if (($pagoInfo['metodo'] ?? '') === 'paypal_sandbox') {
            $montoPp = round((float)($pagoInfo['monto_capturado'] ?? 0), 2);
            if (abs($montoPp - $total) > 0.01) {
                throw new ErrorNegocio('El monto capturado en PayPal no coincide con el total de la cotización.');
            }
        }

        registrar_uid($pdo, $uid, $idCliente, 'contratar');
        $pct = (float)config('comision_pct', 12);
        $pdo->prepare('INSERT INTO contratos (id_cotizacion, comision_pct) VALUES (?,?)')->execute([$idCotizacion, $pct]);
        $idContrato = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO contrato_etapas (id_contrato, numero, titulo, monto, fecha_limite) VALUES (?,?,?,?,?)');
        $acum = 0;
        foreach ($etapas as $e) {
            $acum += (int)$e['dias'];
            $ins->execute([$idContrato, $e['numero'], $e['titulo'], $e['monto'], date('Y-m-d', strtotime("+$acum days"))]);
        }

        $ult4 = $pagoInfo['ult4'] ?? null;
        if ($ult4 === '9995' && config('permitir_fallo_simulado')) {
            throw new RuntimeException('Fallo simulado para demostrar ROLLBACK.');
        }

        $metodo = ($pagoInfo['metodo'] ?? '') === 'paypal_sandbox' ? 'paypal_sandbox' : 'tarjeta_simulada';
        $orderId = $pagoInfo['paypal_order_id'] ?? null;
        $captureId = $pagoInfo['paypal_capture_id'] ?? null;
        $payerEmail = $pagoInfo['paypal_payer_email'] ?? null;
        $referencia = $metodo === 'paypal_sandbox' && $captureId
            ? 'PP-' . substr((string)$captureId, 0, 36)
            : referencia_pago();

        try {
            $pdo->prepare("INSERT INTO pagos (id_contrato, tipo, monto, comision, metodo_pago, tarjeta_ultimos4, paypal_order_id, paypal_capture_id, paypal_payer_email, estado, referencia)
                           VALUES (?, 'retencion', ?, 0, ?, ?, ?, ?, ?, 'aprobado', ?)")
                ->execute([$idContrato, $total, $metodo, $ult4, $orderId, $captureId, $payerEmail, $referencia]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ErrorNegocio('Este pago ya fue registrado anteriormente.');
            }
            throw $e;
        }
        $idPagoRet = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE cotizaciones SET estado = 'aceptada' WHERE id_cotizacion = ?")->execute([$idCotizacion]);
        $pdo->prepare("UPDATE cotizaciones SET estado = 'rechazada' WHERE id_solicitud = ? AND id_cotizacion <> ? AND estado = 'enviada'")->execute([$q['id_solicitud'], $idCotizacion]);
        $pdo->prepare("UPDATE solicitudes_cotizacion SET estado = 'cerrada' WHERE id_solicitud = ?")->execute([$q['id_solicitud']]);
        registrar_documento($pdo, 'orden_servicio', $idCliente, (int)$q['id_usuario_prof'], ['id_cotizacion' => $idCotizacion, 'id_contrato' => $idContrato]);
        registrar_documento($pdo, 'comprobante_retencion', $idCliente, (int)$q['id_usuario_prof'], ['id_contrato' => $idContrato, 'id_pago' => $idPagoRet]);
        notificar_usuario($pdo, (int)$q['id_usuario_prof'], 'Cotización aceptada', 'El cliente aceptó tu cotización y se creó el contrato.', 'contrato.php?id=' . $idContrato);
        bitacora('CONTRATAR', 'contratos', $idContrato, null, ['cotizacion' => $idCotizacion, 'total' => $total, 'comision_pct' => $pct, 'metodo_pago' => $metodo], $idCliente);
        return $idContrato;
    });
}

function aceptar_cotizacion(PDO $pdo, int $idCliente, int $idCotizacion, array $tarjeta, string $uid): int
{
    $ult4 = validar_tarjeta($tarjeta);
    if ($ult4 === '0002') {   // tarjeta de prueba: rechazo del banco simulado
        bitacora('PAGO_RECHAZADO', 'cotizaciones', $idCotizacion, null, ['motivo' => 'tarjeta de prueba rechazada'], $idCliente);
        throw new ErrorNegocio('El banco simulado rechazó la tarjeta. No se realizó ningún cargo.');
    }
    return crear_contrato_con_pago($pdo, $idCliente, $idCotizacion, [
        'metodo' => 'tarjeta_simulada',
        'ult4'   => $ult4,
    ], $uid);
}

function aceptar_cotizacion_paypal(PDO $pdo, int $idCliente, int $idCotizacion, array $paypalDatos, string $uid): int
{
    $orderId = strtoupper(trim((string)($paypalDatos['order_id'] ?? '')));
    $captureId = strtoupper(trim((string)($paypalDatos['capture_id'] ?? '')));
    $payerEmail = mb_substr(mb_strtolower(trim((string)($paypalDatos['payer_email'] ?? ''))), 0, 120);
    $montoCapturado = (float)($paypalDatos['monto'] ?? 0);

    if (!preg_match('/^[A-Z0-9]{10,40}$/', $orderId) || !preg_match('/^[A-Z0-9]{10,40}$/', $captureId)) {
        throw new ErrorNegocio('Datos de transacción de PayPal inválidos.');
    }

    return crear_contrato_con_pago($pdo, $idCliente, $idCotizacion, [
        'metodo'             => 'paypal_sandbox',
        'paypal_order_id'    => $orderId,
        'paypal_capture_id'  => $captureId,
        'paypal_payer_email' => $payerEmail !== '' ? $payerEmail : null,
        'monto_capturado'    => $montoCapturado,
    ], $uid);
}

/* ===================== CONTRATOS Y ETAPAS ===================== */

function contrato_info(PDO $pdo, int $idContrato, bool $bloquear = false): ?array
{
    if ($bloquear) {
        $st = $pdo->prepare('SELECT id_contrato FROM contratos WHERE id_contrato = ? FOR UPDATE');
        $st->execute([$idContrato]);
        if (!$st->fetch()) return null;
    }
    $st = $pdo->prepare('SELECT * FROM v_contratos WHERE id_contrato = ?');
    $st->execute([$idContrato]);
    return $st->fetch() ?: null;
}

function es_parte(array $c, int $idUsuario): bool
{
    return (int)$c['id_cliente'] === $idUsuario || (int)$c['id_usuario_prof'] === $idUsuario;
}

function notificar_partes_contrato(PDO $pdo, array $c, int $idActor, string $titulo, string $mensaje): void
{
    $enlace = 'contrato.php?id=' . (int)$c['id_contrato'];
    foreach ([(int)$c['id_cliente'], (int)$c['id_usuario_prof']] as $idUsuario) {
        if ($idUsuario !== $idActor) {
            notificar_usuario($pdo, $idUsuario, $titulo, $mensaje, $enlace);
        }
    }
}

function mensajes_contrato(PDO $pdo, int $idUsuario, int $idContrato): array
{
    $c = contrato_info($pdo, $idContrato);
    if (!$c || !es_parte($c, $idUsuario)) {
        throw new ErrorNegocio('No tienes acceso a los mensajes de este contrato.');
    }
    $st = $pdo->prepare('SELECT m.id_mensaje, m.id_usuario, m.mensaje, m.fecha, u.nombre, u.apellidos, u.avatar_archivo
                         FROM mensajes_contrato m JOIN usuarios u ON u.id_usuario = m.id_usuario
                         WHERE m.id_contrato = ? ORDER BY m.fecha, m.id_mensaje');
    $st->execute([$idContrato]);
    return $st->fetchAll();
}

function enviar_mensaje_contrato(PDO $pdo, int $idUsuario, int $idContrato, string $mensaje, string $uid): void
{
    $mensaje = trim($mensaje);
    if ($mensaje === '' || mb_strlen($mensaje) > 2000) {
        throw new ErrorNegocio('El mensaje debe tener entre 1 y 2000 caracteres.');
    }
    transaccion($pdo, function () use ($pdo, $idUsuario, $idContrato, $mensaje, $uid) {
        $c = contrato_info($pdo, $idContrato, true);
        if (!$c || !es_parte($c, $idUsuario)) {
            throw new ErrorNegocio('No tienes acceso a los mensajes de este contrato.');
        }
        registrar_uid($pdo, $uid, $idUsuario, 'mensaje_contrato');
        $pdo->prepare('INSERT INTO mensajes_contrato (id_contrato, id_usuario, mensaje) VALUES (?,?,?)')
            ->execute([$idContrato, $idUsuario, $mensaje]);
        $idMensaje = (int)$pdo->lastInsertId();
        notificar_partes_contrato($pdo, $c, $idUsuario, 'Nuevo mensaje en un contrato', 'Tu contraparte envió un mensaje.');
        bitacora('ENVIAR_MENSAJE', 'mensajes_contrato', $idMensaje, null, ['contrato' => $idContrato, 'longitud' => mb_strlen($mensaje)], $idUsuario);
    });
}

function liberar_pago_etapa(PDO $pdo, int $idContrato, array $etapa, float $pct): void
{
    $com = comision_de((float)$etapa['monto'], $pct);
    $pdo->prepare("INSERT INTO pagos (id_contrato, id_etapa, tipo, monto, comision, estado, referencia) VALUES (?,?, 'liberacion', ?, ?, 'aprobado', ?)")
        ->execute([$idContrato, $etapa['id_etapa'], $etapa['monto'], $com, referencia_pago()]);
    $idPago = (int)$pdo->lastInsertId();
    $c = contrato_info($pdo, $idContrato);
    if ($c) {
        registrar_documento($pdo, 'comprobante_liberacion', (int)$c['id_cliente'], (int)$c['id_usuario_prof'], [
            'id_contrato' => $idContrato, 'id_pago' => $idPago,
        ]);
    }
}

function cerrar_contrato_si_completo(PDO $pdo, int $idContrato): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM contrato_etapas WHERE id_contrato = ? AND estado <> 'aprobada'");
    $st->execute([$idContrato]);
    if ((int)$st->fetchColumn() === 0) {
        $pdo->prepare("UPDATE contratos SET estado = 'completado', fecha_fin = NOW(), version = version + 1 WHERE id_contrato = ? AND estado = 'activo'")->execute([$idContrato]);
        return true;
    }
    return false;
}

function etapa_bloqueada(PDO $pdo, int $idEtapa): array
{
    $st = $pdo->prepare('SELECT * FROM contrato_etapas WHERE id_etapa = ? FOR UPDATE');
    $st->execute([$idEtapa]);
    $e = $st->fetch();
    if (!$e) throw new ErrorNegocio('Etapa no encontrada.');
    return $e;
}

function entregar_etapa(PDO $pdo, int $idUsuario, int $idEtapa, string $enlace, int $version, string $uid, ?int $idContratoEsperado = null): void
{
    $enlace = limpiar($enlace);
    if ($enlace === '' || mb_strlen($enlace) > 255) throw new ErrorNegocio('Indica el enlace o nota de la entrega (máx. 255 caracteres).');
    transaccion($pdo, function () use ($pdo, $idUsuario, $idEtapa, $enlace, $version, $uid, $idContratoEsperado) {
        $e = etapa_bloqueada($pdo, $idEtapa);
        if ($idContratoEsperado !== null && (int)$e['id_contrato'] !== $idContratoEsperado) throw new ErrorNegocio('La etapa no pertenece a este contrato.');
        $c = contrato_info($pdo, (int)$e['id_contrato'], true);
        if (!$c || (int)$c['id_usuario_prof'] !== $idUsuario) throw new ErrorNegocio('No puedes entregar esta etapa.');
        if ($c['estado'] !== 'activo') throw new ErrorNegocio('El contrato no está activo.');
        if (!in_array($e['estado'], ['pendiente', 'rechazada'], true)) throw new ErrorNegocio('La etapa no se puede entregar en su estado actual.');
        $st = $pdo->prepare("SELECT COUNT(*) FROM contrato_etapas WHERE id_contrato = ? AND numero < ? AND estado <> 'aprobada'");
        $st->execute([$e['id_contrato'], $e['numero']]);
        if ((int)$st->fetchColumn() > 0) throw new ErrorNegocio('Primero deben aprobarse las etapas anteriores.');
        if ((int)$e['version'] !== $version) throw new ErrorNegocio('La etapa cambió mientras la editabas. Recarga e inténtalo de nuevo.');
        registrar_uid($pdo, $uid, $idUsuario, 'entregar_etapa');
        $n = $pdo->prepare("UPDATE contrato_etapas SET estado='entregada', enlace_entrega=?, fecha_entrega=NOW(), version=version+1 WHERE id_etapa=? AND version=?");
        $n->execute([$enlace, $idEtapa, $version]);
        if ($n->rowCount() !== 1) throw new ErrorNegocio('Conflicto de concurrencia. Inténtalo de nuevo.');
        notificar_partes_contrato($pdo, $c, $idUsuario, 'Nueva entrega de etapa', 'El profesional entregó una etapa para revisión.');
        bitacora('ENTREGAR', 'contrato_etapas', $idEtapa, ['estado' => $e['estado']], ['estado' => 'entregada'], $idUsuario);
    });
}

function aprobar_etapa(PDO $pdo, int $idUsuario, int $idEtapa, int $version, string $uid, ?int $idContratoEsperado = null): void
{
    transaccion($pdo, function () use ($pdo, $idUsuario, $idEtapa, $version, $uid, $idContratoEsperado) {
        $e = etapa_bloqueada($pdo, $idEtapa);
        if ($idContratoEsperado !== null && (int)$e['id_contrato'] !== $idContratoEsperado) throw new ErrorNegocio('La etapa no pertenece a este contrato.');
        $c = contrato_info($pdo, (int)$e['id_contrato'], true);
        if (!$c || (int)$c['id_cliente'] !== $idUsuario) throw new ErrorNegocio('No puedes aprobar esta etapa.');
        if ($c['estado'] !== 'activo') throw new ErrorNegocio('El contrato no está activo.');
        if ($e['estado'] !== 'entregada') throw new ErrorNegocio('La etapa no está pendiente de revisión.');
        if ((int)$e['version'] !== $version) throw new ErrorNegocio('La etapa cambió mientras la revisabas. Recarga e inténtalo de nuevo.');
        registrar_uid($pdo, $uid, $idUsuario, 'aprobar_etapa');
        $n = $pdo->prepare("UPDATE contrato_etapas SET estado='aprobada', fecha_aprobacion=NOW(), version=version+1 WHERE id_etapa=? AND version=? AND estado='entregada'");
        $n->execute([$idEtapa, $version]);
        if ($n->rowCount() !== 1) throw new ErrorNegocio('Conflicto de concurrencia. La etapa ya fue procesada.');
        liberar_pago_etapa($pdo, (int)$e['id_contrato'], $e, (float)$c['comision_pct']);
        $completo = cerrar_contrato_si_completo($pdo, (int)$e['id_contrato']);
        notificar_partes_contrato($pdo, $c, $idUsuario, $completo ? 'Contrato completado' : 'Etapa aprobada', $completo ? 'Se aprobaron todas las etapas del contrato.' : 'El cliente aprobó una etapa y liberó el pago.');
        bitacora('APROBAR', 'contrato_etapas', $idEtapa, ['estado' => 'entregada'], ['estado' => 'aprobada', 'contrato_completado' => $completo], $idUsuario);
    });
}

function rechazar_etapa(PDO $pdo, int $idUsuario, int $idEtapa, int $version, string $motivo, string $uid, ?int $idContratoEsperado = null): void
{
    $motivo = limpiar($motivo);
    if (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 500) throw new ErrorNegocio('Explica el motivo del rechazo (10 a 500 caracteres).');
    transaccion($pdo, function () use ($pdo, $idUsuario, $idEtapa, $version, $motivo, $uid, $idContratoEsperado) {
        $e = etapa_bloqueada($pdo, $idEtapa);
        if ($idContratoEsperado !== null && (int)$e['id_contrato'] !== $idContratoEsperado) throw new ErrorNegocio('La etapa no pertenece a este contrato.');
        $c = contrato_info($pdo, (int)$e['id_contrato'], true);
        if (!$c || (int)$c['id_cliente'] !== $idUsuario) throw new ErrorNegocio('No puedes rechazar esta etapa.');
        if ($c['estado'] !== 'activo' || $e['estado'] !== 'entregada') throw new ErrorNegocio('La etapa no está pendiente de revisión.');
        if ((int)$e['version'] !== $version) throw new ErrorNegocio('La etapa cambió. Recarga e inténtalo de nuevo.');
        registrar_uid($pdo, $uid, $idUsuario, 'rechazar_etapa');
        $pdo->prepare("UPDATE contrato_etapas SET estado='rechazada', version=version+1 WHERE id_etapa=? AND version=?")->execute([$idEtapa, $version]);
        notificar_partes_contrato($pdo, $c, $idUsuario, 'Etapa requiere cambios', 'El cliente rechazó una entrega y dejó un motivo en el contrato.');
        bitacora('RECHAZAR', 'contrato_etapas', $idEtapa, ['estado' => 'entregada'], ['estado' => 'rechazada', 'motivo' => $motivo], $idUsuario);
    });
}

/* ===================== CANCELACIÓN ===================== */

/** Dinero retenido todavía no liberado ni devuelto (se calcula con SUM sobre pagos). */
function saldo_retenido(PDO $pdo, int $idContrato): float
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(CASE tipo WHEN 'retencion' THEN monto ELSE -monto END), 0)
                         FROM pagos WHERE id_contrato = ? AND estado = 'aprobado'");
    $st->execute([$idContrato]);
    return round((float)$st->fetchColumn(), 2);
}

function ejecutar_cancelacion(PDO $pdo, array $c, int $idUsuario, string $motivo): float
{
    $reembolso = saldo_retenido($pdo, (int)$c['id_contrato']);
    $idPagoReem = null;
    if ($reembolso > 0) {
        $st = $pdo->prepare("SELECT metodo_pago, tarjeta_ultimos4, paypal_payer_email FROM pagos WHERE id_contrato = ? AND tipo = 'retencion' ORDER BY id_pago LIMIT 1");
        $st->execute([$c['id_contrato']]);
        $retOrig = $st->fetch() ?: [];
        $pdo->prepare("INSERT INTO pagos (id_contrato, tipo, monto, comision, metodo_pago, tarjeta_ultimos4, paypal_payer_email, estado, referencia) VALUES (?, 'reembolso', ?, 0, ?, ?, ?, 'aprobado', ?)")
            ->execute([
                $c['id_contrato'],
                $reembolso,
                $retOrig['metodo_pago'] ?? 'tarjeta_simulada',
                $retOrig['tarjeta_ultimos4'] ?? null,
                $retOrig['paypal_payer_email'] ?? null,
                referencia_pago(),
            ]);
        $idPagoReem = (int)$pdo->lastInsertId();
    }
    $pdo->prepare("UPDATE contratos SET estado='cancelado', fecha_fin=NOW(), version=version+1 WHERE id_contrato=?")->execute([$c['id_contrato']]);
    $pdo->prepare('INSERT INTO cancelaciones (id_contrato, id_usuario, motivo, monto_reembolsado) VALUES (?,?,?,?)')
        ->execute([$c['id_contrato'], $idUsuario, $motivo, $reembolso]);
    $idCanc = (int)$pdo->lastInsertId();
    registrar_documento($pdo, 'cancelacion', (int)$c['id_cliente'], (int)$c['id_usuario_prof'], [
        'id_contrato' => (int)$c['id_contrato'], 'id_cancelacion' => $idCanc,
    ]);
    if ($idPagoReem !== null) {
        registrar_documento($pdo, 'comprobante_reembolso', (int)$c['id_cliente'], (int)$c['id_usuario_prof'], [
            'id_contrato' => (int)$c['id_contrato'], 'id_pago' => $idPagoReem,
        ]);
    }
    notificar_partes_contrato($pdo, $c, $idUsuario, 'Contrato cancelado', 'El contrato se canceló. Consulta el detalle para revisar el historial y el reembolso simulado.');
    bitacora('CANCELAR', 'contratos', (int)$c['id_contrato'], ['estado' => $c['estado']], ['estado' => 'cancelado', 'reembolso' => $reembolso], $idUsuario);
    return $reembolso;
}

function cancelar_contrato(PDO $pdo, int $idUsuario, int $idContrato, string $motivo, string $uid): float
{
    $motivo = limpiar($motivo);
    if (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 300) throw new ErrorNegocio('Escribe el motivo de la cancelación (10 a 300 caracteres).');
    return transaccion($pdo, function () use ($pdo, $idUsuario, $idContrato, $motivo, $uid) {
        $c = contrato_info($pdo, $idContrato, true);
        if (!$c || !es_parte($c, $idUsuario)) throw new ErrorNegocio('Contrato no encontrado.');
        if ($c['estado'] !== 'activo') throw new ErrorNegocio('Solo se pueden cancelar contratos activos y sin disputa.');
        $st = $pdo->prepare("SELECT COUNT(*) FROM contrato_etapas WHERE id_contrato = ? AND estado IN ('entregada','en_disputa')");
        $st->execute([$idContrato]);
        if ((int)$st->fetchColumn() > 0) throw new ErrorNegocio('Hay una etapa en revisión. Apruébala, recházala o abre una inconformidad antes de cancelar.');
        registrar_uid($pdo, $uid, $idUsuario, 'cancelar_contrato');
        return ejecutar_cancelacion($pdo, $c, $idUsuario, $motivo);
    });
}

/* ===================== INCONFORMIDADES ===================== */

function abrir_inconformidad(PDO $pdo, int $idUsuario, int $idContrato, ?int $idEtapa, string $motivo, string $descripcion, string $uid): int
{
    $descripcion = limpiar($descripcion);
    if (!in_array($motivo, ['incumplimiento', 'calidad', 'retraso', 'cobro', 'otro'], true)) throw new ErrorNegocio('Motivo no válido.');
    if (mb_strlen($descripcion) < 20 || mb_strlen($descripcion) > 2000) throw new ErrorNegocio('Describe el problema con 20 a 2000 caracteres.');
    return transaccion($pdo, function () use ($pdo, $idUsuario, $idContrato, $idEtapa, $motivo, $descripcion, $uid) {
        $c = contrato_info($pdo, $idContrato, true);
        if (!$c || !es_parte($c, $idUsuario)) throw new ErrorNegocio('Contrato no encontrado.');
        if ($c['estado'] !== 'activo') throw new ErrorNegocio('Solo se puede abrir una inconformidad en contratos activos.');
        if ($idEtapa !== null) {
            $e = etapa_bloqueada($pdo, $idEtapa);
            if ((int)$e['id_contrato'] !== $idContrato || $e['estado'] !== 'entregada') throw new ErrorNegocio('Solo puedes disputar una etapa entregada y pendiente de revisión.');
        }
        registrar_uid($pdo, $uid, $idUsuario, 'inconformidad');
        $pdo->prepare('INSERT INTO inconformidades (id_contrato, id_etapa, id_reclamante, motivo, descripcion) VALUES (?,?,?,?,?)')
            ->execute([$idContrato, $idEtapa, $idUsuario, $motivo, $descripcion]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE contratos SET estado='en_disputa', version=version+1 WHERE id_contrato=?")->execute([$idContrato]);
        if ($idEtapa !== null) {
            $pdo->prepare("UPDATE contrato_etapas SET estado='en_disputa', version=version+1 WHERE id_etapa=?")->execute([$idEtapa]);
        }
        registrar_documento($pdo, 'inconformidad', (int)$c['id_cliente'], (int)$c['id_usuario_prof'], [
            'id_contrato' => $idContrato, 'id_inconformidad' => $id,
        ]);
        notificar_partes_contrato($pdo, $c, $idUsuario, 'Inconformidad registrada', 'Se abrió una inconformidad para este contrato.');
        $admins = $pdo->query("SELECT u.id_usuario FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE r.nombre = 'administrador' AND u.estado = 'activo'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $idAdmin) {
            notificar_usuario($pdo, (int)$idAdmin, 'Inconformidad por revisar', 'Se abrió una inconformidad que requiere revisión.', 'admin/inconformidades.php');
        }
        bitacora('ABRIR', 'inconformidades', $id, null, ['contrato' => $idContrato, 'motivo' => $motivo], $idUsuario);
        return $id;
    });
}

function resolver_inconformidad(PDO $pdo, int $idAdmin, int $idInc, string $decision, string $resolucion): void
{
    $resolucion = limpiar($resolucion);
    if (!in_array($decision, ['a_favor_cliente', 'a_favor_profesional', 'acuerdo_parcial', 'rechazar'], true)) throw new ErrorNegocio('Decisión no válida.');
    if (mb_strlen($resolucion) < 20 || mb_strlen($resolucion) > 2000) throw new ErrorNegocio('Explica la resolución (20 a 2000 caracteres).');
    transaccion($pdo, function () use ($pdo, $idAdmin, $idInc, $decision, $resolucion) {
        $st = $pdo->prepare('SELECT * FROM inconformidades WHERE id_inconformidad = ? FOR UPDATE');
        $st->execute([$idInc]);
        $i = $st->fetch();
        if (!$i) throw new ErrorNegocio('Inconformidad no encontrada.');
        if (!in_array($i['estado'], ['abierta', 'en_revision'], true)) throw new ErrorNegocio('La inconformidad ya fue resuelta.');
        $c = contrato_info($pdo, (int)$i['id_contrato'], true);
        $idEtapa = $i['id_etapa'] !== null ? (int)$i['id_etapa'] : null;
        $etapa = $idEtapa ? etapa_bloqueada($pdo, $idEtapa) : null;

        if ($decision === 'a_favor_cliente') {
            ejecutar_cancelacion($pdo, $c, $idAdmin, 'Resolución de inconformidad #' . $idInc . ' a favor del cliente');
        } elseif ($decision === 'a_favor_profesional') {
            $pdo->prepare("UPDATE contratos SET estado='activo', version=version+1 WHERE id_contrato=?")->execute([$c['id_contrato']]);
            if ($etapa && $etapa['estado'] === 'en_disputa') {
                $pdo->prepare("UPDATE contrato_etapas SET estado='aprobada', fecha_aprobacion=NOW(), version=version+1 WHERE id_etapa=?")->execute([$idEtapa]);
                liberar_pago_etapa($pdo, (int)$c['id_contrato'], $etapa, (float)$c['comision_pct']);
            }
            cerrar_contrato_si_completo($pdo, (int)$c['id_contrato']);
        } else {   // acuerdo_parcial o rechazar: el proyecto continúa
            $pdo->prepare("UPDATE contratos SET estado='activo', version=version+1 WHERE id_contrato=?")->execute([$c['id_contrato']]);
            if ($etapa && $etapa['estado'] === 'en_disputa') {
                $nuevo = $decision === 'rechazar' ? 'entregada' : 'rechazada';
                $pdo->prepare('UPDATE contrato_etapas SET estado=?, version=version+1 WHERE id_etapa=?')->execute([$nuevo, $idEtapa]);
            }
        }
        $estadoFinal = $decision === 'rechazar' ? 'rechazada' : 'resuelta';
        $decisionBd = $decision === 'rechazar' ? null : $decision;
        $pdo->prepare('UPDATE inconformidades SET estado=?, decision=?, resolucion=?, id_admin=?, fecha_resolucion=NOW() WHERE id_inconformidad=?')
            ->execute([$estadoFinal, $decisionBd, $resolucion, $idAdmin, $idInc]);
        notificar_partes_contrato($pdo, $c, $idAdmin, 'Inconformidad resuelta', 'El administrador publicó una resolución para el contrato.');
        bitacora('RESOLVER', 'inconformidades', $idInc, ['estado' => $i['estado']], ['estado' => $estadoFinal, 'decision' => $decision], $idAdmin);
    });
}

/* ===================== CALIFICACIONES ===================== */

function calificar(PDO $pdo, int $idUsuario, int $idContrato, int $puntos, string $comentario, string $uid): void
{
    $comentario = limpiar($comentario);
    if ($puntos < 1 || $puntos > 5) throw new ErrorNegocio('La puntuación debe ser de 1 a 5.');
    if (mb_strlen($comentario) > 500) throw new ErrorNegocio('El comentario no puede superar 500 caracteres.');
    transaccion($pdo, function () use ($pdo, $idUsuario, $idContrato, $puntos, $comentario, $uid) {
        $c = contrato_info($pdo, $idContrato);
        if (!$c || !es_parte($c, $idUsuario)) throw new ErrorNegocio('Contrato no encontrado.');
        if ($c['estado'] !== 'completado') throw new ErrorNegocio('Solo puedes calificar contratos completados.');
        $dest = (int)$c['id_cliente'] === $idUsuario ? (int)$c['id_usuario_prof'] : (int)$c['id_cliente'];
        registrar_uid($pdo, $uid, $idUsuario, 'calificar');
        try {
            $pdo->prepare('INSERT INTO calificaciones (id_contrato, id_autor, id_destinatario, puntuacion, comentario) VALUES (?,?,?,?,?)')
                ->execute([$idContrato, $idUsuario, $dest, $puntos, $comentario !== '' ? $comentario : null]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new ErrorNegocio('Ya calificaste este contrato.');
            throw $e;
        }
        notificar_usuario($pdo, $dest, 'Recibiste una calificación', 'Tu contraparte calificó un contrato completado.', 'contrato.php?id=' . $idContrato);
        bitacora('CALIFICAR', 'calificaciones', (int)$pdo->lastInsertId(), null, ['contrato' => $idContrato, 'puntos' => $puntos], $idUsuario);
    });
}

/* ===================== REGISTRO CON VERIFICACIÓN DE CORREO ÚNICO ===================== */

function normalizar_correo(string $correo): string
{
    return mb_strtolower(trim($correo), 'UTF-8');
}

function correo_ya_registrado(PDO $pdo, string $correo): bool
{
    $correo = normalizar_correo($correo);
    if ($correo === '') {
        return false;
    }
    $st = $pdo->prepare('SELECT 1 FROM usuarios WHERE LOWER(correo) = ? LIMIT 1');
    $st->execute([$correo]);
    return (bool)$st->fetchColumn();
}

function validar_datos_registro(array $datos, string $pass, string $pass2, bool $acepto): array
{
    $nombre = limpiar((string)($datos['nombre'] ?? ''));
    $apellidos = limpiar((string)($datos['apellidos'] ?? ''));
    $correo = normalizar_correo((string)($datos['correo'] ?? ''));
    $telefono = preg_replace('/\D/', '', (string)($datos['telefono'] ?? ''));
    $rol = trim((string)($datos['rol'] ?? ''));

    $err = [];
    if (mb_strlen($nombre) < 2) $err[] = 'Escribe tu nombre.';
    if (mb_strlen($apellidos) < 2) $err[] = 'Escribe tus apellidos.';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $err[] = 'El correo electrónico no es válido.';
    if ($telefono !== '' && !preg_match('/^\d{10}$/', $telefono)) $err[] = 'El teléfono debe tener 10 dígitos.';
    if (!in_array($rol, ['cliente', 'profesional'], true)) $err[] = 'Selecciona un tipo de cuenta válido.';   // nunca se puede registrar un administrador
    if ($e = validar_password($pass)) $err[] = $e;
    if (!hash_equals($pass, $pass2)) $err[] = 'Las contraseñas no coinciden.';
    if (!$acepto) $err[] = 'Debes aceptar los términos y el aviso de privacidad.';

    return [
        'errores' => $err,
        'limpio' => [
            'nombre' => mb_substr($nombre, 0, 60),
            'apellidos' => mb_substr($apellidos, 0, 80),
            'correo' => mb_substr($correo, 0, 120),
            'telefono' => $telefono !== '' ? $telefono : null,
            'rol' => $rol,
        ],
    ];
}

function generar_codigo_verificacion(): string
{
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Paso 1 del registro: verifica que el correo NO exista ya en usuarios,
 * genera un código único de 6 dígitos (vigente 15 min) y lo envía por correo.
 */
function solicitar_verificacion_registro(PDO $pdo, array $datos, string $pass, string $pass2, bool $acepto, string $uid): array
{
    $val = validar_datos_registro($datos, $pass, $pass2, $acepto);
    if ($val['errores']) {
        throw new ErrorNegocio(implode("\n", $val['errores']));
    }
    $v = $val['limpio'];
    $correo = $v['correo'];

    if (correo_ya_registrado($pdo, $correo)) {
        throw new ErrorNegocio('Ese correo ya está registrado. Solo se permite una cuenta por correo electrónico; inicia sesión o usa otro correo.');
    }

    $codigo = generar_codigo_verificacion();
    $codigoHash = hash('sha256', $correo . '|' . $codigo);
    $passHash = password_hash($pass, PASSWORD_DEFAULT);

    $enviadoSmtp = transaccion($pdo, function () use ($pdo, $v, $correo, $codigo, $codigoHash, $passHash, $uid) {
        $chk = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE LOWER(correo) = ? LIMIT 1 FOR UPDATE');
        $chk->execute([$correo]);
        if ($chk->fetchColumn()) {
            throw new ErrorNegocio('Ese correo ya está registrado. Solo se permite una cuenta por correo electrónico; inicia sesión o usa otro correo.');
        }

        registrar_uid($pdo, $uid, null, 'registro_solicitar');
        $pdo->prepare('UPDATE verificaciones_registro SET usado_en = NOW() WHERE correo = ? AND usado_en IS NULL')->execute([$correo]);
        $pdo->prepare('INSERT INTO verificaciones_registro (correo, codigo_hash, nombre, apellidos, telefono, rol, password_hash, vence_en, ip)
                       VALUES (?,?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), ?)')
            ->execute([$correo, $codigoHash, $v['nombre'], $v['apellidos'], $v['telefono'], $v['rol'], $passHash, ip_cliente()]);
        $idVerif = (int)$pdo->lastInsertId();
        $enviado = enviar_codigo_registro_correo($correo, $v['nombre'], $codigo);
        bitacora('SOLICITAR_REGISTRO', 'verificaciones_registro', $idVerif, null, ['correo' => $correo, 'rol' => $v['rol'], 'smtp' => $enviado], null);
        return $enviado;
    });

    return [
        'correo' => $correo,
        'nombre' => $v['nombre'],
        'enviado_smtp' => $enviadoSmtp,
        'codigo_dev' => (!$enviadoSmtp && config('entorno') === 'desarrollo') ? $codigo : null,
    ];
}

function reenviar_codigo_registro(PDO $pdo, string $correo, string $uid): array
{
    $correo = normalizar_correo($correo);
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new ErrorNegocio('Correo electrónico no válido.');
    }
    if (correo_ya_registrado($pdo, $correo)) {
        throw new ErrorNegocio('Ese correo ya está registrado. Inicia sesión o usa otro correo.');
    }

    $codigo = generar_codigo_verificacion();
    $codigoHash = hash('sha256', $correo . '|' . $codigo);

    return transaccion($pdo, function () use ($pdo, $correo, $codigo, $codigoHash, $uid) {
        $st = $pdo->prepare('SELECT * FROM verificaciones_registro WHERE correo = ? AND usado_en IS NULL AND vence_en > NOW() ORDER BY id_verificacion DESC LIMIT 1 FOR UPDATE');
        $st->execute([$correo]);
        $actual = $st->fetch();
        if (!$actual) {
            throw new ErrorNegocio('Tu solicitud de registro venció. Completa el formulario nuevamente.');
        }
        if (strtotime((string)$actual['creado_en']) > (time() - 45)) {
            throw new ErrorNegocio('Espera unos segundos antes de solicitar otro código.');
        }

        registrar_uid($pdo, $uid, null, 'registro_reenviar');
        $pdo->prepare('UPDATE verificaciones_registro SET usado_en = NOW() WHERE correo = ? AND usado_en IS NULL')->execute([$correo]);
        $pdo->prepare('INSERT INTO verificaciones_registro (correo, codigo_hash, nombre, apellidos, telefono, rol, password_hash, vence_en, ip)
                       VALUES (?,?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), ?)')
            ->execute([$correo, $codigoHash, $actual['nombre'], $actual['apellidos'], $actual['telefono'], $actual['rol'], $actual['password_hash'], ip_cliente()]);
        $idVerif = (int)$pdo->lastInsertId();
        $enviado = enviar_codigo_registro_correo($correo, (string)$actual['nombre'], $codigo);
        bitacora('REENVIAR_CODIGO_REGISTRO', 'verificaciones_registro', $idVerif, null, ['correo' => $correo, 'smtp' => $enviado], null);

        return [
            'correo' => $correo,
            'nombre' => (string)$actual['nombre'],
            'enviado_smtp' => $enviado,
            'codigo_dev' => (!$enviado && config('entorno') === 'desarrollo') ? $codigo : null,
        ];
    });
}

/**
 * Paso 2 del registro: valida el código único enviado al correo y crea la cuenta
 * garantizando que el correo solo exista una vez en la tabla usuarios.
 */
function confirmar_verificacion_registro(PDO $pdo, string $correo, string $codigo, string $uid): int
{
    $correo = normalizar_correo($correo);
    $codigo = preg_replace('/\s+/', '', trim($codigo));

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new ErrorNegocio('Correo electrónico no válido.');
    }
    if (!preg_match('/^\d{6}$/', $codigo)) {
        throw new ErrorNegocio('Escribe el código numérico de 6 dígitos enviado a tu correo.');
    }
    if (correo_ya_registrado($pdo, $correo)) {
        throw new ErrorNegocio('Ese correo ya está registrado. Solo puede haber una cuenta por correo electrónico.');
    }

    $stPre = $pdo->prepare('SELECT id_verificacion, codigo_hash, intentos FROM verificaciones_registro
                            WHERE correo = ? AND usado_en IS NULL AND vence_en > NOW()
                            ORDER BY id_verificacion DESC LIMIT 1');
    $stPre->execute([$correo]);
    $pre = $stPre->fetch();
    if (!$pre) {
        throw new ErrorNegocio('El código no es válido o ya venció. Solicita uno nuevo.');
    }
    if ((int)$pre['intentos'] >= 5) {
        $pdo->prepare('UPDATE verificaciones_registro SET usado_en = NOW() WHERE id_verificacion = ?')->execute([$pre['id_verificacion']]);
        throw new ErrorNegocio('Superaste el límite de intentos para este código. Solicita uno nuevo.');
    }
    if (!hash_equals((string)$pre['codigo_hash'], hash('sha256', $correo . '|' . $codigo))) {
        $nuevosIntentos = (int)$pre['intentos'] + 1;
        if ($nuevosIntentos >= 5) {
            $pdo->prepare('UPDATE verificaciones_registro SET intentos = ?, usado_en = NOW() WHERE id_verificacion = ?')
                ->execute([$nuevosIntentos, $pre['id_verificacion']]);
            throw new ErrorNegocio('Código incorrecto. Superaste el límite de intentos; solicita un nuevo código.');
        }
        $pdo->prepare('UPDATE verificaciones_registro SET intentos = ? WHERE id_verificacion = ?')
            ->execute([$nuevosIntentos, $pre['id_verificacion']]);
        throw new ErrorNegocio('El código de verificación no coincide. Revisa tu correo e inténtalo de nuevo.');
    }

    return transaccion($pdo, function () use ($pdo, $correo, $codigo, $uid, $pre) {
        $st = $pdo->prepare('SELECT * FROM verificaciones_registro WHERE id_verificacion = ? AND usado_en IS NULL AND vence_en > NOW() FOR UPDATE');
        $st->execute([$pre['id_verificacion']]);
        $row = $st->fetch();
        if (!$row || !hash_equals((string)$row['codigo_hash'], hash('sha256', $correo . '|' . $codigo))) {
            throw new ErrorNegocio('El código no es válido o ya fue utilizado.');
        }

        $chk = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE LOWER(correo) = ? LIMIT 1 FOR UPDATE');
        $chk->execute([$correo]);
        if ($chk->fetchColumn()) {
            throw new ErrorNegocio('Ese correo ya está registrado. Solo puede haber una cuenta por correo electrónico.');
        }

        registrar_uid($pdo, $uid, null, 'registro_verificar');

        $rolStmt = $pdo->prepare('SELECT id_rol FROM roles WHERE nombre = ?');
        $rolStmt->execute([$row['rol']]);
        $idRol = $rolStmt->fetchColumn();
        if (!$idRol || !in_array($row['rol'], ['cliente', 'profesional'], true)) {
            throw new ErrorNegocio('Tipo de cuenta no válido.');
        }

        try {
            $pdo->prepare('INSERT INTO usuarios (id_rol, nombre, apellidos, correo, password_hash, telefono) VALUES (?,?,?,?,?,?)')
                ->execute([$idRol, $row['nombre'], $row['apellidos'], $correo, $row['password_hash'], $row['telefono'] ?: null]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ErrorNegocio('Ese correo ya está registrado. Solo puede haber una cuenta por correo electrónico.');
            }
            throw $e;
        }
        $idUsuario = (int)$pdo->lastInsertId();

        if ($row['rol'] === 'profesional') {
            $pdo->prepare('INSERT INTO perfiles_profesionales (id_usuario, titular, biografia) VALUES (?,?,?)')
                ->execute([$idUsuario, 'Profesional independiente', 'Cuéntales a tus clientes sobre tu experiencia. Edita tu perfil para completarlo.']);
        }

        $pdo->prepare('UPDATE verificaciones_registro SET usado_en = NOW() WHERE correo = ? AND usado_en IS NULL')->execute([$correo]);
        bitacora('REGISTRO', 'usuarios', $idUsuario, null, ['rol' => $row['rol'], 'correo' => $correo, 'verificado_email' => true], $idUsuario);
        return $idUsuario;
    });
}

/* ===================== CUENTA DE USUARIO ===================== */

/** Cambia la contraseña de un usuario autenticado verificando su contraseña actual. */
function cambiar_password(PDO $pdo, int $idUsuario, string $actual, string $nueva, string $confirmar, string $uid): void
{
    if ($actual === '') throw new ErrorNegocio('Escribe tu contraseña actual.');
    if ($err = validar_password($nueva)) throw new ErrorNegocio($err);
    if (!hash_equals($nueva, $confirmar)) throw new ErrorNegocio('Las contraseñas nuevas no coinciden.');
    if (hash_equals($actual, $nueva)) throw new ErrorNegocio('La nueva contraseña debe ser diferente a la actual.');

    transaccion($pdo, function () use ($pdo, $idUsuario, $actual, $nueva, $uid) {
        $st = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id_usuario = ? FOR UPDATE');
        $st->execute([$idUsuario]);
        $hash = $st->fetchColumn();
        if (!$hash || !password_verify($actual, (string)$hash)) {
            throw new ErrorNegocio('La contraseña actual es incorrecta.');
        }
        registrar_uid($pdo, $uid, $idUsuario, 'cambiar_password');
        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?')->execute([$nuevoHash, $idUsuario]);
        // Invalida tokens de recuperación pendientes del usuario
        $pdo->prepare('UPDATE tokens_recuperacion SET usado_en = NOW() WHERE id_usuario = ? AND usado_en IS NULL')->execute([$idUsuario]);
        bitacora('CAMBIAR_PASSWORD', 'usuarios', $idUsuario, null, null, $idUsuario);
    });
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/** Sube, recodifica con GD y guarda la foto de perfil del usuario (para los 3 roles). */
function actualizar_avatar_usuario(PDO $pdo, int $idUsuario, array $archivo): string
{
    $st = $pdo->prepare('SELECT avatar_archivo FROM usuarios WHERE id_usuario = ?');
    $st->execute([$idUsuario]);
    $anterior = $st->fetchColumn() ?: null;

    try {
        $nuevo = guardar_avatar($archivo);
    } catch (RuntimeException $e) {
        throw new ErrorNegocio($e->getMessage());
    }

    try {
        transaccion($pdo, function () use ($pdo, $idUsuario, $nuevo) {
            $pdo->prepare('UPDATE usuarios SET avatar_archivo = ? WHERE id_usuario = ?')->execute([$nuevo, $idUsuario]);
            $pdo->prepare('UPDATE perfiles_profesionales SET avatar_archivo = ? WHERE id_usuario = ?')->execute([$nuevo, $idUsuario]);
            bitacora('ACTUALIZAR_AVATAR', 'usuarios', $idUsuario, null, ['avatar' => $nuevo], $idUsuario);
        });
    } catch (Throwable $e) {
        eliminar_avatar_archivo($nuevo);
        throw $e;
    }

    if ($anterior && $anterior !== $nuevo) {
        eliminar_avatar_archivo($anterior);
    }
    return $nuevo;
}

/** Elimina la foto de perfil del usuario y restaura el avatar con iniciales. */
function eliminar_avatar_usuario(PDO $pdo, int $idUsuario): void
{
    $st = $pdo->prepare('SELECT avatar_archivo FROM usuarios WHERE id_usuario = ?');
    $st->execute([$idUsuario]);
    $anterior = $st->fetchColumn() ?: null;

    transaccion($pdo, function () use ($pdo, $idUsuario, $anterior) {
        $pdo->prepare('UPDATE usuarios SET avatar_archivo = NULL WHERE id_usuario = ?')->execute([$idUsuario]);
        $pdo->prepare('UPDATE perfiles_profesionales SET avatar_archivo = NULL WHERE id_usuario = ?')->execute([$idUsuario]);
        if ($anterior) {
            bitacora('ELIMINAR_AVATAR', 'usuarios', $idUsuario, ['avatar' => $anterior], null, $idUsuario);
        }
    });
    eliminar_avatar_archivo($anterior);
}

/* ===================== DOCUMENTOS PDF (FOLIOS ÚNICOS) ===================== */

function generar_folio_documento(string $tipo, string $identificador = 'DC'): string
{
    $prefijos = [
        'presupuesto'            => 'PRES',
        'orden_servicio'         => 'ORD',
        'comprobante_retencion'  => 'RET',
        'comprobante_liberacion' => 'LIB',
        'comprobante_reembolso'  => 'REEM',
        'cancelacion'            => 'CANC',
        'inconformidad'          => 'INC',
    ];
    $pref = $prefijos[$tipo] ?? 'DOC';
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $identificador);
    $tag = strtoupper(preg_replace('/[^A-Z0-9-]/', '', $ascii !== false ? $ascii : $identificador));
    $tag = trim(substr($tag, 0, 12), '-');
    if ($tag === '') {
        $tag = 'DC';
    }
    return 'DC-' . $pref . '-' . date('Ymd') . '-' . $tag . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function documento_etiqueta_tipo(string $tipo): string
{
    return [
        'presupuesto'            => 'Presupuesto / Cotización',
        'orden_servicio'         => 'Orden de servicio',
        'comprobante_retencion'  => 'Comprobante de retención',
        'comprobante_liberacion' => 'Comprobante de liberación',
        'comprobante_reembolso'  => 'Comprobante de reembolso',
        'cancelacion'            => 'Constancia de cancelación',
        'inconformidad'          => 'Constancia de inconformidad',
    ][$tipo] ?? $tipo;
}

/**
 * Registra un documento con folio único de forma idempotente (evita duplicados por restricción UNIQUE).
 */
function registrar_documento(PDO $pdo, string $tipo, ?int $idCliente, ?int $idProfesional, array $refs = []): int
{
    $idCot  = isset($refs['id_cotizacion']) ? (int)$refs['id_cotizacion'] : null;
    $idCon  = isset($refs['id_contrato']) ? (int)$refs['id_contrato'] : null;
    $idPag  = isset($refs['id_pago']) ? (int)$refs['id_pago'] : null;
    $idCanc = isset($refs['id_cancelacion']) ? (int)$refs['id_cancelacion'] : null;
    $idInc  = isset($refs['id_inconformidad']) ? (int)$refs['id_inconformidad'] : null;

    $buscarExistente = function () use ($pdo, $tipo, $idCot, $idPag, $idCanc, $idInc): ?int {
        if ($idPag !== null) {
            $s = $pdo->prepare('SELECT id_documento FROM documentos WHERE tipo = ? AND id_pago = ?');
            $s->execute([$tipo, $idPag]);
        } elseif ($idCanc !== null) {
            $s = $pdo->prepare('SELECT id_documento FROM documentos WHERE tipo = ? AND id_cancelacion = ?');
            $s->execute([$tipo, $idCanc]);
        } elseif ($idInc !== null) {
            $s = $pdo->prepare('SELECT id_documento FROM documentos WHERE tipo = ? AND id_inconformidad = ?');
            $s->execute([$tipo, $idInc]);
        } elseif ($idCot !== null) {
            $s = $pdo->prepare('SELECT id_documento FROM documentos WHERE tipo = ? AND id_cotizacion = ?');
            $s->execute([$tipo, $idCot]);
        } else {
            return null;
        }
        $id = $s->fetchColumn();
        return $id ? (int)$id : null;
    };

    if ($existente = $buscarExistente()) {
        return $existente;
    }

    $identificador = 'DC';
    if ($idProfesional !== null) {
        $stProf = $pdo->prepare('SELECT u.nombre, u.apellidos, p.id_perfil
            FROM usuarios u LEFT JOIN perfiles_profesionales p ON p.id_usuario = u.id_usuario
            WHERE u.id_usuario = ?');
        $stProf->execute([$idProfesional]);
        $profesional = $stProf->fetch();
        if ($profesional) {
            $iniciales = iniciales_usuario((string)$profesional['nombre'], (string)$profesional['apellidos']);
            $idPerfil = (int)($profesional['id_perfil'] ?? 0);
            $identificador = $iniciales . '-P' . ($idPerfil > 0 ? $idPerfil : $idProfesional);
        }
    }

    for ($intento = 0; $intento < 5; $intento++) {
        $folio = generar_folio_documento($tipo, $identificador);
        try {
            $pdo->prepare('INSERT INTO documentos (folio, tipo, id_cliente, id_profesional, id_cotizacion, id_contrato, id_pago, id_cancelacion, id_inconformidad)
                           VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$folio, $tipo, $idCliente, $idProfesional, $idCot, $idCon, $idPag, $idCanc, $idInc]);
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                if ($existente = $buscarExistente()) {
                    return $existente;
                }
                continue; // Colisión improbable de folio aleatorio; reintenta
            }
            throw $e;
        }
    }
    throw new RuntimeException('No se pudo generar un folio único para el documento.');
}

/** Genera registros en documentos para operaciones existentes que aún no tengan folio (datos demo). */
function sincronizar_documentos_faltantes(PDO $pdo): void
{
    // 1. Presupuestos (cotizaciones)
    $cots = $pdo->query('SELECT q.id_cotizacion, s.id_cliente, p.id_usuario AS id_prof
                         FROM cotizaciones q
                         JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
                         JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil
                         LEFT JOIN documentos d ON d.tipo = "presupuesto" AND d.id_cotizacion = q.id_cotizacion
                         WHERE d.id_documento IS NULL')->fetchAll();
    foreach ($cots as $r) {
        registrar_documento($pdo, 'presupuesto', (int)$r['id_cliente'], (int)$r['id_prof'], ['id_cotizacion' => (int)$r['id_cotizacion']]);
    }

    // 2. Órdenes de servicio (contratos)
    $cons = $pdo->query('SELECT v.id_contrato, v.id_cotizacion, v.id_cliente, v.id_usuario_prof
                         FROM v_contratos v
                         LEFT JOIN documentos d ON d.tipo = "orden_servicio" AND d.id_cotizacion = v.id_cotizacion
                         WHERE d.id_documento IS NULL')->fetchAll();
    foreach ($cons as $r) {
        registrar_documento($pdo, 'orden_servicio', (int)$r['id_cliente'], (int)$r['id_usuario_prof'], [
            'id_cotizacion' => (int)$r['id_cotizacion'], 'id_contrato' => (int)$r['id_contrato'],
        ]);
    }

    // 3. Comprobantes de pago (retención, liberación, reembolso)
    $pags = $pdo->query("SELECT pg.id_pago, pg.id_contrato, pg.tipo, v.id_cliente, v.id_usuario_prof
                         FROM pagos pg
                         JOIN v_contratos v ON v.id_contrato = pg.id_contrato
                         WHERE pg.estado = 'aprobado'")->fetchAll();
    foreach ($pags as $r) {
        $tipoDoc = 'comprobante_' . $r['tipo'];
        if (in_array($tipoDoc, ['comprobante_retencion', 'comprobante_liberacion', 'comprobante_reembolso'], true)) {
            registrar_documento($pdo, $tipoDoc, (int)$r['id_cliente'], (int)$r['id_usuario_prof'], [
                'id_contrato' => (int)$r['id_contrato'], 'id_pago' => (int)$r['id_pago'],
            ]);
        }
    }

    // 4. Cancelaciones
    $cancs = $pdo->query('SELECT c.id_cancelacion, c.id_contrato, v.id_cliente, v.id_usuario_prof
                          FROM cancelaciones c
                          JOIN v_contratos v ON v.id_contrato = c.id_contrato
                          LEFT JOIN documentos d ON d.tipo = "cancelacion" AND d.id_cancelacion = c.id_cancelacion
                          WHERE d.id_documento IS NULL')->fetchAll();
    foreach ($cancs as $r) {
        registrar_documento($pdo, 'cancelacion', (int)$r['id_cliente'], (int)$r['id_usuario_prof'], [
            'id_contrato' => (int)$r['id_contrato'], 'id_cancelacion' => (int)$r['id_cancelacion'],
        ]);
    }

    // 5. Inconformidades
    $incs = $pdo->query('SELECT i.id_inconformidad, i.id_contrato, v.id_cliente, v.id_usuario_prof
                         FROM inconformidades i
                         JOIN v_contratos v ON v.id_contrato = i.id_contrato
                         LEFT JOIN documentos d ON d.tipo = "inconformidad" AND d.id_inconformidad = i.id_inconformidad
                         WHERE d.id_documento IS NULL')->fetchAll();
    foreach ($incs as $r) {
        registrar_documento($pdo, 'inconformidad', (int)$r['id_cliente'], (int)$r['id_usuario_prof'], [
            'id_contrato' => (int)$r['id_contrato'], 'id_inconformidad' => (int)$r['id_inconformidad'],
        ]);
    }
}
