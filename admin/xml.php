<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/xml.php';
$adm = requerir_rol('administrador'); $pdo = db(); $titulo = 'Importar / exportar XML';

if (isset($_GET['exportar'])) {
    $xml = xml_exportar_categorias($pdo);
    xml_cargar_validado($xml, __DIR__ . '/../database/categorias.xsd');    // el XML exportado también se valida
    bitacora('EXPORTAR_XML', 'categorias', null, null, ['bytes' => strlen($xml)]);
    header('Content-Type: application/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="categorias_' . date('Ymd_His') . '.xml"');
    echo $xml; exit;
}
$resultado = null;
if (es_post()) {
    csrf_validar();
    try {
        if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) throw new ErrorNegocio('Selecciona un archivo XML válido.');
        if (!preg_match('/\.xml$/i', $_FILES['archivo']['name'])) throw new ErrorNegocio('El archivo debe tener extensión .xml');
        $contenido = file_get_contents($_FILES['archivo']['tmp_name'], false, null, 0, 1048577);
        $resultado = xml_importar_categorias($pdo, (string)$contenido, post_int('padre') ?: null, (string)($_POST['uid'] ?? ''), (int)$adm['id_usuario']);
        flash('success', "Importación completada: {$resultado['creadas']} categorías creadas, {$resultado['omitidas']} ya existían.");
    } catch (ErrorNegocio $e) { flash('danger', $e->getMessage()); }
    redirigir('admin/xml.php');
}
$arbol = arbol_categorias(categorias_todas($pdo));
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:860px"><h1 class="h3 mb-3">Importación y exportación XML</h1>
  <div class="row g-4">
    <div class="col-md-6"><div class="card card-body h-100"><h2 class="h5">Exportar categorías</h2><p class="small">Descarga el árbol completo de categorías en XML validado con el esquema <code>categorias.xsd</code>.</p><a class="btn btn-dc" href="?exportar=1">Descargar XML</a></div></div>
    <div class="col-md-6"><form class="card card-body h-100" method="post" enctype="multipart/form-data" data-una-vez><?= csrf_campo() . uid_campo() ?>
      <h2 class="h5">Importar categorías</h2>
      <div class="mb-2"><label class="form-label" for="archivo">Archivo XML (máx. 1 MB)</label><input class="form-control" id="archivo" name="archivo" type="file" accept=".xml,application/xml,text/xml" required></div>
      <div class="mb-3"><label class="form-label" for="padre">Importar dentro de</label><select class="form-select" id="padre" name="padre"><option value="">(raíz)</option><?= opciones_categorias($arbol) ?></select></div>
      <button class="btn btn-accent" type="submit">Validar e importar</button></form></div>
  </div>
  <p class="small text-body-secondary mt-3">Se rechazan XML mal formados, que no cumplan el esquema, que incluyan DOCTYPE/entidades externas o que superen 6 niveles. La importación es una transacción: si algo falla, no se guarda nada. Archivos de prueba en <code>database/categorias_ejemplo.xml</code> y <code>database/categorias_invalido.xml</code>.</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
