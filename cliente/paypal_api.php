<?php
/**
 * Endpoint JSON protegido para crear y capturar órdenes oficiales de PayPal (Sandbox / Live).
 * El monto siempre se recalcula en el servidor desde cotizacion_etapas.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pdf.php';

header('Content-Type: application/json; charset=utf-8');

function json_salida(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$u = usuario_actual();
if (!$u || $u['rol'] !== 'cliente') {
    json_salida(403, ['ok' => false, 'error' => 'Debes iniciar sesión como cliente para pagar.']);
}

if (!es_post()) {
    json_salida(405, ['ok' => false, 'error' => 'Método no permitido.']);
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) {
    $body = $_POST;
}

$tokenSesion = $_SESSION['csrf'] ?? '';
$csrfEnviado = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf'] ?? ''));
if ($tokenSesion === '' || $csrfEnviado === '' || !hash_equals($tokenSesion, $csrfEnviado)) {
    json_salida(403, ['ok' => false, 'error' => 'Token de seguridad inválido. Recarga la página.']);
}

if (!paypal_disponible()) {
    json_salida(400, ['ok' => false, 'error' => 'PayPal Sandbox no está configurado en config/config.php.']);
}

$pdo = db();
$accion = trim((string)($body['accion'] ?? ''));
$idCot = isset($body['cot']) && preg_match('/^\d+$/', (string)$body['cot']) ? (int)$body['cot'] : 0;

if ($idCot < 1) {
    json_salida(400, ['ok' => false, 'error' => 'Cotización no válida.']);
}

actualizar_cotizaciones_vencidas($pdo, null, $idCot);

$st = $pdo->prepare("SELECT q.id_cotizacion, q.estado, q.vigencia_hasta, s.id_cliente, s.estado AS estado_solicitud, sv.titulo
                     FROM cotizaciones q
                     JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
                     JOIN servicios sv ON sv.id_servicio = s.id_servicio
                     WHERE q.id_cotizacion = ? AND s.id_cliente = ?");
$st->execute([$idCot, (int)$u['id_usuario']]);
$q = $st->fetch();

if (!$q) {
    json_salida(404, ['ok' => false, 'error' => 'Cotización no encontrada.']);
}
if ($q['estado'] !== 'enviada' || $q['vigencia_hasta'] < date('Y-m-d') || !in_array($q['estado_solicitud'], ['abierta', 'cotizada'], true)) {
    json_salida(409, ['ok' => false, 'error' => 'Esta cotización ya no está disponible para contratación.']);
}

$stEt = $pdo->prepare('SELECT monto FROM cotizacion_etapas WHERE id_cotizacion = ?');
$stEt->execute([$idCot]);
$etapas = $stEt->fetchAll();
if (!$etapas) {
    json_salida(400, ['ok' => false, 'error' => 'La cotización no tiene etapas.']);
}
$total = 0.0;
foreach ($etapas as $e) {
    $total += (float)$e['monto'];
}
$total = round($total, 2);

try {
    if ($accion === 'create_order') {
        $payerEmail = trim((string)($body['payer_email'] ?? ''));
        if ($payerEmail !== '' && !filter_var($payerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new ErrorNegocio('El correo de PayPal ingresado no tiene un formato válido.');
        }
        $orden = paypal_crear_orden($total, 'DobleClick.exe: ' . $q['titulo'], 'COT-' . $idCot, $payerEmail);
        $orderId = (string)($orden['id'] ?? '');
        if ($orderId === '') {
            throw new ErrorNegocio('PayPal no devolvió un ID de orden válido.');
        }
        if (!isset($_SESSION['paypal_pendiente']) || !is_array($_SESSION['paypal_pendiente'])) {
            $_SESSION['paypal_pendiente'] = [];
        }
        $_SESSION['paypal_pendiente'][$orderId] = [
            'cot'     => $idCot,
            'cliente' => (int)$u['id_usuario'],
            'total'   => $total,
            'moneda'  => paypal_moneda(),
        ];
        json_salida(200, ['ok' => true, 'id' => $orderId]);
    } elseif ($accion === 'capture_order') {
        $orderId = strtoupper(trim((string)($body['order_id'] ?? '')));
        $uid = (string)($body['uid'] ?? '');
        if ($orderId === '') {
            throw new ErrorNegocio('Falta el identificador de orden de PayPal.');
        }

        $pend = $_SESSION['paypal_pendiente'][$orderId] ?? null;
        if (is_array($pend)) {
            if ((int)$pend['cot'] !== $idCot || (int)$pend['cliente'] !== (int)$u['id_usuario']) {
                throw new ErrorNegocio('La orden de PayPal no corresponde a esta cotización.');
            }
        }

        $captura = paypal_capturar_orden($orderId);
        if (strtoupper((string)($captura['status'] ?? '')) !== 'COMPLETED') {
            throw new ErrorNegocio('PayPal no completó la captura del pago.');
        }

        $cap = $captura['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (!is_array($cap) || strtoupper((string)($cap['status'] ?? '')) !== 'COMPLETED') {
            throw new ErrorNegocio('La captura del pago en PayPal no fue aprobada.');
        }

        $captureId = (string)($cap['id'] ?? '');
        $montoCapturado = (float)($cap['amount']['value'] ?? 0);
        $monedaCapturada = strtoupper((string)($cap['amount']['currency_code'] ?? ''));
        $payerEmail = (string)($captura['payer']['email_address'] ?? '');

        if ($monedaCapturada !== paypal_moneda()) {
            throw new ErrorNegocio('La moneda del pago en PayPal (' . $monedaCapturada . ') no coincide con ' . paypal_moneda() . '.');
        }
        if (abs(round($montoCapturado, 2) - $total) > 0.01) {
            throw new ErrorNegocio('El importe pagado en PayPal no coincide con el total de la cotización.');
        }

        $idContrato = aceptar_cotizacion_paypal($pdo, (int)$u['id_usuario'], $idCot, [
            'order_id'    => $orderId,
            'capture_id'  => $captureId,
            'payer_email' => $payerEmail,
            'monto'       => $montoCapturado,
        ], $uid);

        unset($_SESSION['paypal_pendiente'][$orderId]);

        $stDoc = $pdo->prepare('SELECT * FROM documentos WHERE tipo = "orden_servicio" AND id_contrato = ?');
        $stDoc->execute([$idContrato]);
        $doc = $stDoc->fetch();
        $redirect = url('contrato.php?id=' . $idContrato);
        if ($doc) {
            obtener_pdf_documento($pdo, $doc);
            $redirect = url('documento_pdf.php?id=' . (int)$doc['id_documento']);
        }
        flash('success', 'Pago confirmado con PayPal Sandbox. Contrato #' . $idContrato . ' creado.');
        json_salida(200, [
            'ok'           => true,
            'id_contrato'  => $idContrato,
            'redirect'     => $redirect,
            'contrato_url' => url('contrato.php?id=' . $idContrato),
        ]);
    } else {
        json_salida(400, ['ok' => false, 'error' => 'Acción no reconocida.']);
    }
} catch (ErrorNegocio $e) {
    json_salida(422, ['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $t) {
    log_error($t);
    json_salida(500, ['ok' => false, 'error' => 'Ocurrió un error al procesar el pago con PayPal.']);
}
