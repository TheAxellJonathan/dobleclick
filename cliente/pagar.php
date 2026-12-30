<?php
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/pdf.php';
$u = requerir_rol('cliente'); $pdo = db(); $titulo = 'Contratar y pagar';
$idCot = get_int('cot') ?? post_int('cot');
if ($idCot) {
    actualizar_cotizaciones_vencidas($pdo, null, $idCot);
}
$st = $pdo->prepare("SELECT q.*, s.id_cliente, s.estado AS estado_solicitud, sv.titulo, p.id_perfil, us.nombre, us.apellidos FROM cotizaciones q
    JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud JOIN servicios sv ON sv.id_servicio = s.id_servicio
    JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil JOIN usuarios us ON us.id_usuario = p.id_usuario
    WHERE q.id_cotizacion = ? AND s.id_cliente = ?");
$st->execute([$idCot ?? 0, $u['id_usuario']]); $q = $st->fetch();
if (!$q) { pagina_error(404, 'No encontrado', 'Cotización no encontrada.'); }
if (!es_post() && ($q['estado'] !== 'enviada' || $q['vigencia_hasta'] < date('Y-m-d') || !in_array($q['estado_solicitud'], ['abierta', 'cotizada'], true))) {
    flash('warning', 'Esta cotización ya no está disponible para contratación.');
    redirigir('cliente/solicitudes.php');
}
$st = $pdo->prepare('SELECT * FROM cotizacion_etapas WHERE id_cotizacion = ? ORDER BY numero'); $st->execute([$idCot]); $etapas = $st->fetchAll();
$total = 0.0; foreach ($etapas as $e) $total += (float)$e['monto'];     // el total SIEMPRE se calcula en el servidor
$pct = (float)config('comision_pct', 12);
$paypalActivo = paypal_disponible();

if (es_post()) {
    csrf_validar();
    try {
        $idC = aceptar_cotizacion($pdo, (int)$u['id_usuario'], (int)$idCot, [
            'titular' => post_texto('titular', 60), 'numero' => post_texto('numero', 25), 'vence' => post_texto('vence', 5), 'cvv' => post_texto('cvv', 4)],
            (string)($_POST['uid'] ?? ''));
        $stDoc = $pdo->prepare('SELECT * FROM documentos WHERE tipo = "orden_servicio" AND id_contrato = ?');
        $stDoc->execute([$idC]);
        $doc = $stDoc->fetch();
        if (!$doc) throw new RuntimeException('La contratación se completó, pero no se encontró su orden de servicio.');
        obtener_pdf_documento($pdo, $doc);
        redirigir('documento_pdf.php?id=' . (int)$doc['id_documento']);
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); redirigir('cliente/pagar.php?cot=' . (int)$idCot); }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4 checkout-page">
  <?= boton_regresar('cliente/solicitudes.php') ?>

  <header class="dc-page-hero mb-4">
    <div>
      <span class="dc-page-eyebrow">Contratación protegida por etapas</span>
      <h1 class="h3 mb-1">Contratar: <?= e($q['titulo']) ?></h1>
      <p class="mb-0">Profesional: <a href="<?= e(url('perfil.php?id=' . (int)$q['id_perfil'])) ?>"><?= e($q['nombre'] . ' ' . $q['apellidos']) ?></a> · Vigencia hasta <?= e(fecha_corta($q['vigencia_hasta'])) ?></p>
    </div>
    <div class="dc-page-hero-total">
      <span>Total a retener</span>
      <strong><?= e(dinero($total)) ?></strong>
    </div>
  </header>

  <div class="row g-4 align-items-start">
    <div class="col-lg-7">
      <div class="card shadow-sm checkout-summary-card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Desglose de etapas acordadas</h2>
            <span class="badge text-bg-info"><?= count($etapas) ?> <?= count($etapas) === 1 ? 'etapa' : 'etapas' ?></span>
          </div>
          <div class="table-responsive">
            <table class="table tabla-dc align-middle mb-0">
              <caption class="visually-hidden">Etapas de la cotización</caption>
              <thead><tr><th scope="col">#</th><th scope="col">Etapa</th><th scope="col">Entregable</th><th scope="col">Días</th><th scope="col" class="text-end">Monto</th></tr></thead>
              <tbody>
              <?php foreach ($etapas as $e): ?>
                <tr>
                  <td><?= (int)$e['numero'] ?></td>
                  <td class="fw-semibold"><?= e($e['titulo']) ?></td>
                  <td class="small text-body-secondary"><?= e($e['descripcion']) ?></td>
                  <td><?= (int)$e['dias'] ?></td>
                  <td class="text-end fw-semibold"><?= e(dinero($e['monto'])) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr><th colspan="4" class="text-end">Total a retener</th><th class="text-end fs-6"><?= e(dinero($total)) ?></th></tr>
              </tfoot>
            </table>
          </div>
          <?php if ($q['notas']): ?>
            <div class="mt-3 pt-3 border-top small">
              <strong>Notas del profesional:</strong> <?= e($q['notas']) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="alert alert-info small d-flex gap-2 align-items-start mb-0">
        <span aria-hidden="true">🛡️</span>
        <div>El importe total queda retenido de forma segura y se libera al profesional etapa por etapa únicamente cuando tú apruebas cada entrega. Comisión de la plataforma: <?= e($pct) ?>% por etapa liberada, descontada al profesional.</div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card shadow-sm checkout-payment-card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Método de pago</h2>
            <span class="badge text-bg-secondary"><?= paypal_es_sandbox() ? 'Entorno Sandbox' : 'Pago seguro' ?></span>
          </div>

          <ul class="nav nav-pills nav-fill checkout-method-tabs mb-3" id="metodoPagoTabs" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link<?= $paypalActivo ? ' active' : '' ?>" id="tab-paypal" data-bs-toggle="pill" data-bs-target="#panel-paypal" type="button" role="tab" aria-controls="panel-paypal" aria-selected="<?= $paypalActivo ? 'true' : 'false' ?>">
                PayPal <?= paypal_es_sandbox() ? '(Sandbox)' : '' ?>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link<?= !$paypalActivo ? ' active' : '' ?>" id="tab-tarjeta" data-bs-toggle="pill" data-bs-target="#panel-tarjeta" type="button" role="tab" aria-controls="panel-tarjeta" aria-selected="<?= !$paypalActivo ? 'true' : 'false' ?>">
                Tarjeta simulada
              </button>
            </li>
          </ul>

          <div class="tab-content" id="metodoPagoContenido">
            <div class="tab-pane fade<?= $paypalActivo ? ' show active' : '' ?>" id="panel-paypal" role="tabpanel" aria-labelledby="tab-paypal">
              <p class="small text-body-secondary mb-3">
                Paga con la API oficial de <strong>PayPal Sandbox</strong> usando una cuenta de pruebas (Personal Sandbox) sin cargos reales.
              </p>

              <?php if ($paypalActivo): ?>
                <div id="paypal-estado" class="alert d-none small mb-3" role="status"></div>
                <div id="paypal-button-container"
                     data-paypal-api="<?= e(url('cliente/paypal_api.php')) ?>"
                     data-cotizacion="<?= (int)$idCot ?>"
                     data-csrf="<?= e(csrf_token()) ?>"
                     data-uid="<?= e(nuevo_uid()) ?>"></div>
                <p class="small text-body-secondary mt-3 mb-0">
                  El monto (<strong><?= e(dinero($total)) ?></strong>) se valida y captura directamente en el servidor mediante PayPal Orders v2.
                </p>
              <?php else: ?>
                <div class="alert alert-warning small mb-3">
                  <strong>PayPal Sandbox aún no está activado.</strong>
                  <p class="mb-1 mt-1">Para habilitar el botón oficial de PayPal:</p>
                  <ol class="mb-0 ps-3">
                    <li>Crea una app Sandbox en <code>developer.paypal.com</code>.</li>
                    <li>Agrega <code>client_id</code>, <code>client_secret</code> y pon <code>'activo' =&gt; true</code> en la sección <code>'paypal'</code> de <code>config/config.php</code>.</li>
                  </ol>
                </div>
                <button type="button" class="btn btn-outline-primary w-100" onclick="document.getElementById('tab-tarjeta').click()">
                  Usar tarjeta simulada mientras tanto
                </button>
              <?php endif; ?>
            </div>

            <div class="tab-pane fade<?= !$paypalActivo ? ' show active' : '' ?>" id="panel-tarjeta" role="tabpanel" aria-labelledby="tab-tarjeta">
              <form method="post" class="needs-validation" data-una-vez novalidate autocomplete="off">
                <?= csrf_campo() ?><?= uid_campo() ?><input type="hidden" name="cot" value="<?= (int)$idCot ?>">
                <p class="small text-body-secondary">Usa solo tarjetas de prueba. No se almacena el número completo.</p>
                <div class="mb-2"><label class="form-label" for="titular">Titular</label><input class="form-control" id="titular" name="titular" required maxlength="60" autocomplete="off"></div>
                <div class="mb-2"><label class="form-label" for="tarjeta-numero">Número de tarjeta</label><input class="form-control" id="tarjeta-numero" name="numero" required inputmode="numeric" maxlength="23" placeholder="4242 4242 4242 4242" autocomplete="off"></div>
                <div class="row g-2 mb-3">
                  <div class="col-6"><label class="form-label" for="vence">Vence (MM/AA)</label><input class="form-control" id="vence" name="vence" required pattern="(0[1-9]|1[0-2])\/\d{2}" placeholder="12/30" maxlength="5" autocomplete="off"></div>
                  <div class="col-6"><label class="form-label" for="cvv">CVV</label><input class="form-control" id="cvv" name="cvv" required pattern="\d{3,4}" inputmode="numeric" maxlength="4" autocomplete="off"></div>
                </div>
                <div class="d-grid"><button class="btn btn-accent btn-lg" type="submit">Pagar <?= e(dinero($total)) ?> y contratar</button></div>
                <details class="mt-3 small"><summary>Tarjetas de prueba</summary><ul class="mb-0 mt-2"><li>4242 4242 4242 4242 — aprobada</li><li>4000 0000 0000 0002 — rechazada por el banco simulado</li><?php if (config('permitir_fallo_simulado')): ?><li>4000 0000 0000 9995 — fuerza un error y ROLLBACK (solo pruebas)</li><?php endif; ?></ul></details>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($paypalActivo): ?>
<script src="<?= e(paypal_sdk_url()) ?>"></script>
<script>
(function () {
  var cont = document.getElementById('paypal-button-container');
  var estado = document.getElementById('paypal-estado');
  if (!cont) return;

  function mostrarEstado(tipo, mensaje) {
    if (!estado) return;
    estado.className = 'alert alert-' + tipo + ' small mb-3';
    estado.textContent = mensaje;
  }

  if (typeof window.paypal === 'undefined') {
    mostrarEstado('danger', 'No se pudo cargar el SDK oficial de PayPal. Verifica tu Client ID o conexión a internet.');
    return;
  }

  var apiUrl = cont.getAttribute('data-paypal-api');
  var idCot = parseInt(cont.getAttribute('data-cotizacion'), 10);
  var csrf = cont.getAttribute('data-csrf');
  var uid = cont.getAttribute('data-uid');

  window.paypal.Buttons({
    style: {
      layout: 'vertical',
      color: 'blue',
      shape: 'rect',
      label: 'paypal',
      height: 45
    },
    createOrder: function () {
      mostrarEstado('info', 'Creando orden segura en PayPal Sandbox…');
      return fetch(apiUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrf
        },
        body: JSON.stringify({
          accion: 'create_order',
          cot: idCot,
          csrf: csrf
        })
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok || !data.id) {
          throw new Error((data && data.error) || 'No se pudo crear la orden de PayPal.');
        }
        estado.classList.add('d-none');
        return data.id;
      })
      .catch(function (err) {
        mostrarEstado('danger', err.message || 'Error al iniciar PayPal.');
        throw err;
      });
    },
    onApprove: function (data) {
      mostrarEstado('info', 'Confirmando pago y creando tu contrato…');
      return fetch(apiUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrf
        },
        body: JSON.stringify({
          accion: 'capture_order',
          cot: idCot,
          order_id: data.orderID,
          uid: uid,
          csrf: csrf
        })
      })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok) {
          throw new Error((res && res.error) || 'No se pudo capturar el pago en PayPal.');
        }
        mostrarEstado('success', '¡Pago aprobado en PayPal Sandbox! Redirigiendo…');
        window.location.href = res.redirect || res.contrato_url;
      })
      .catch(function (err) {
        mostrarEstado('danger', err.message || 'Error al capturar el pago.');
      });
    },
    onCancel: function () {
      mostrarEstado('warning', 'Cancelaste el pago en PayPal. Puedes intentarlo de nuevo o usar tarjeta simulada.');
    },
    onError: function () {
      mostrarEstado('danger', 'Ocurrió un problema en la ventana de PayPal Sandbox. Intenta nuevamente.');
    }
  }).render('#paypal-button-container');
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
