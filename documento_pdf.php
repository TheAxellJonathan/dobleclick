<?php
/** Descarga controlada de documentos PDF (verifica rol, pertenencia y registra en bitácora). */
require __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/pdf.php';

$u = requerir_login();
$pdo = db();
sincronizar_documentos_faltantes($pdo);

$id = get_int('id');
$folio = isset($_GET['folio']) && is_string($_GET['folio']) ? trim($_GET['folio']) : '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM documentos WHERE id_documento = ?');
    $st->execute([$id]);
} elseif ($folio !== '' && preg_match('/^DC-[A-Z0-9-]{8,36}$/', $folio)) {
    $st = $pdo->prepare('SELECT * FROM documentos WHERE folio = ?');
    $st->execute([$folio]);
} else {
    pagina_error(404, 'No encontrado', 'Documento no encontrado.');
}

$doc = $st->fetch();
if (!$doc) {
    pagina_error(404, 'No encontrado', 'El documento solicitado no existe.');
}

// Control estricto de acceso por rol y titularidad
$idUsuario = (int)$u['id_usuario'];
$esAdmin = $u['rol'] === 'administrador';
$autorizado = $esAdmin
    || ($u['rol'] === 'cliente' && (int)$doc['id_cliente'] === $idUsuario)
    || ($u['rol'] === 'profesional' && (int)$doc['id_profesional'] === $idUsuario);

if (!$autorizado) {
    pagina_error(403, 'Acceso denegado', 'No tienes permiso para acceder a este documento.');
}

$bytesPdf = obtener_pdf_documento($pdo, $doc);
bitacora('DESCARGAR_PDF', 'documentos', (int)$doc['id_documento'], null, [
    'folio' => $doc['folio'],
    'tipo'  => $doc['tipo'],
], $idUsuario);

$disposicion = isset($_GET['descargar']) && $_GET['descargar'] === '1' ? 'attachment' : 'inline';
$nombreArchivo = preg_replace('/[^A-Za-z0-9_-]/', '_', $doc['folio']) . '.pdf';

if ($disposicion === 'inline' && (!isset($_GET['raw']) || $_GET['raw'] !== '1')) {
    $titulo = 'Documento ' . $doc['folio'];
    $rutaRegreso = $u['rol'] === 'profesional'
        ? 'profesional/panel.php'
        : ($u['rol'] === 'cliente' ? 'cliente/panel.php' : 'admin/panel.php');
    $urlPdf = url('documento_pdf.php?id=' . (int)$doc['id_documento'] . '&raw=1');
    $urlDescarga = url('documento_pdf.php?id=' . (int)$doc['id_documento'] . '&descargar=1');
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="container py-4 pdf-viewer-page">
      <?= boton_regresar($rutaRegreso, 'Volver a la página anterior') ?>
      <div class="pdf-viewer-heading">
        <div>
          <p class="pdf-viewer-eyebrow mb-1">Documento protegido</p>
          <h1 class="h3 mb-1"><?= e(documento_etiqueta_tipo($doc['tipo'])) ?></h1>
          <p class="text-body-secondary mb-0">Folio <code><?= e($doc['folio']) ?></code></p>
        </div>
        <a class="btn btn-accent" href="<?= e($urlDescarga) ?>">Descargar PDF</a>
      </div>
      <iframe class="pdf-document-frame" src="<?= e($urlPdf) ?>" title="Vista previa del documento <?= e($doc['folio']) ?>"></iframe>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreArchivo . '"');
header('Content-Length: ' . strlen($bytesPdf));
header('Cache-Control: private, max-age=0, must-revalidate');
header('X-Content-Type-Options: nosniff');
echo $bytesPdf;
exit;
