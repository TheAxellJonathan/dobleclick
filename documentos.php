<?php
/** Historial de documentos PDF: cliente y profesional ven solo los suyos; admin ve todos. */
require __DIR__ . '/includes/init.php';
$u = requerir_login();
$pdo = db();
$titulo = 'Mi historial de documentos';

sincronizar_documentos_faltantes($pdo);

$tipos = [
    'todos'                  => 'Todos los tipos',
    'presupuesto'            => 'Presupuestos',
    'orden_servicio'         => 'Órdenes de servicio',
    'comprobante_retencion'  => 'Comprobantes de retención',
    'comprobante_liberacion' => 'Comprobantes de liberación',
    'comprobante_reembolso'  => 'Comprobantes de reembolso',
    'cancelacion'            => 'Constancias de cancelación',
    'inconformidad'          => 'Constancias de inconformidad',
];
$tipo = isset($_GET['tipo']) && is_string($_GET['tipo']) && isset($tipos[$_GET['tipo']]) ? $_GET['tipo'] : 'todos';
$busqueda = isset($_GET['q']) && is_string($_GET['q']) ? mb_substr(limpiar($_GET['q']), 0, 60) : '';

$where = [];
$params = [];
if ($u['rol'] === 'cliente') {
    $where[] = 'd.id_cliente = ?';
    $params[] = (int)$u['id_usuario'];
} elseif ($u['rol'] === 'profesional') {
    $where[] = 'd.id_profesional = ?';
    $params[] = (int)$u['id_usuario'];
}
if ($tipo !== 'todos') {
    $where[] = 'd.tipo = ?';
    $params[] = $tipo;
}
if ($busqueda !== '') {
    $where[] = '(d.folio LIKE ? OR COALESCE(sv_c.titulo, sv_q.titulo, "") LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $busqueda) . '%';
    array_push($params, $like, $like);
}

$sqlBase = "FROM documentos d
    LEFT JOIN usuarios uc ON uc.id_usuario = d.id_cliente
    LEFT JOIN usuarios up ON up.id_usuario = d.id_profesional
    LEFT JOIN contratos c ON c.id_contrato = d.id_contrato
    LEFT JOIN cotizaciones q_c ON q_c.id_cotizacion = c.id_cotizacion
    LEFT JOIN solicitudes_cotizacion s_c ON s_c.id_solicitud = q_c.id_solicitud
    LEFT JOIN servicios sv_c ON sv_c.id_servicio = s_c.id_servicio
    LEFT JOIN cotizaciones q_d ON q_d.id_cotizacion = d.id_cotizacion
    LEFT JOIN solicitudes_cotizacion s_q ON s_q.id_solicitud = q_d.id_solicitud
    LEFT JOIN servicios sv_q ON sv_q.id_servicio = s_q.id_servicio"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

$stCount = $pdo->prepare("SELECT COUNT(*) $sqlBase");
$stCount->execute($params);
$pg = pagina((int)$stCount->fetchColumn(), 15, (int)($_GET['p'] ?? 1));

$st = $pdo->prepare("SELECT d.id_documento, d.folio, d.tipo, d.id_cliente, d.id_profesional, d.id_cotizacion, d.id_contrato,
        d.id_pago, d.id_cancelacion, d.id_inconformidad, d.creado_en,
        CONCAT(COALESCE(uc.nombre,''), ' ', COALESCE(uc.apellidos,'')) AS cliente_nombre,
        CONCAT(COALESCE(up.nombre,''), ' ', COALESCE(up.apellidos,'')) AS prof_nombre,
        COALESCE(sv_c.titulo, sv_q.titulo, 'Servicio') AS servicio_titulo
    $sqlBase
    ORDER BY d.creado_en DESC, d.id_documento DESC
    LIMIT 15 OFFSET " . (int)$pg['offset']);
$st->execute($params);
$docs = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
  <?= boton_regresar($u['rol'] === 'profesional' ? 'profesional/panel.php' : ($u['rol'] === 'cliente' ? 'cliente/panel.php' : 'admin/panel.php')) ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h1 class="h3 mb-1"><?= $u['rol'] === 'administrador' ? 'Historial general de documentos' : 'Mi historial de documentos' ?></h1>
      <p class="small text-body-secondary mb-0">Comprobantes PDF simulados sin valor fiscal. Se conservan para futuras consultas y no se pueden eliminar desde tu cuenta.</p>
    </div>
  </div>

  <form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-12 col-md-5">
      <label class="form-label" for="doc-q">Buscar por folio o servicio</label>
      <input class="form-control" id="doc-q" name="q" value="<?= e($busqueda) ?>" maxlength="60" placeholder="Ej. DC-ORD o Sitio web">
    </div>
    <div class="col-12 col-md-4">
      <label class="form-label" for="doc-tipo">Tipo de documento</label>
      <select class="form-select" id="doc-tipo" name="tipo">
        <?php foreach ($tipos as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $tipo === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-3 d-flex gap-2">
      <button class="btn btn-dc flex-grow-1" type="submit">Filtrar</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('documentos.php')) ?>">Limpiar</a>
    </div>
  </form>

  <?php if (!$docs): ?>
    <div class="alert alert-info">Aún no hay documentos que coincidan con tu búsqueda.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover tabla-dc align-middle table-cards">
        <caption class="visually-hidden">Historial de documentos PDF</caption>
        <thead>
          <tr>
            <th scope="col">Folio</th>
            <th scope="col">Tipo</th>
            <th scope="col">Servicio / Referencia</th>
            <?php if ($u['rol'] === 'administrador'): ?>
              <th scope="col">Partes</th>
            <?php endif; ?>
            <th scope="col">Fecha</th>
            <th scope="col" class="text-end">PDF</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($docs as $d): ?>
            <tr>
              <td data-label="Folio"><code><?= e($d['folio']) ?></code></td>
              <td data-label="Tipo"><?= e(documento_etiqueta_tipo($d['tipo'])) ?></td>
              <td data-label="Referencia">
                <?= e($d['servicio_titulo']) ?>
                <?php if ($d['id_contrato']): ?>
                  <br><a class="small" href="<?= e(url('contrato.php?id=' . (int)$d['id_contrato'])) ?>">Contrato #<?= (int)$d['id_contrato'] ?></a>
                <?php endif; ?>
              </td>
              <?php if ($u['rol'] === 'administrador'): ?>
                <td data-label="Partes" class="small">
                  Cliente: <?= e(trim($d['cliente_nombre'])) ?><br>
                  Prof.: <?= e(trim($d['prof_nombre'])) ?>
                </td>
              <?php endif; ?>
              <td data-label="Fecha" class="text-nowrap"><?= e(fecha_hora($d['creado_en'])) ?></td>
              <td data-label="Acciones" class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('documento_pdf.php?id=' . (int)$d['id_documento'])) ?>" target="_blank" rel="noopener">Ver PDF</a>
                <a class="btn btn-sm btn-accent" href="<?= e(url('documento_pdf.php?id=' . (int)$d['id_documento'] . '&descargar=1')) ?>">Descargar</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="mt-3"><?= paginador($pg, array_filter(['tipo' => $tipo !== 'todos' ? $tipo : null, 'q' => $busqueda])) ?></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
