<?php
/**
 * Generación de documentos PDF con FPDF a partir de datos reales en la base de datos.
 * Todos los PDFs incluyen la leyenda: "DOCUMENTO SIMULADO — SIN VALOR FISCAL".
 */
require_once __DIR__ . '/fpdf/fpdf.php';

/** Convierte texto UTF-8 a Windows-1252 para las fuentes estándar de FPDF. */
function pdf_txt(?string $texto): string
{
    $s = (string)$texto;
    if ($s === '') {
        return '';
    }
    $conv = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    if ($conv !== false) {
        return $conv;
    }
    return mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
}

class DocumentoDobleClickPDF extends FPDF
{
    public $tituloDoc = '';
    public $folio = '';
    public $fechaDoc = '';

    public function Header(): void
    {
        // Franja superior con azul medianoche (#1F4E79)
        $this->SetFillColor(31, 78, 121);
        $this->Rect(0, 0, 216, 26, 'F');
        // Línea inferior en ámbar (#F5A623)
        $this->SetFillColor(245, 166, 35);
        $this->Rect(0, 26, 216, 2, 'F');

        $rutaLogo = __DIR__ . '/../assets/img/logodbc.png';
        if (!is_file($rutaLogo)) {
            throw new RuntimeException('No se encontró el logo de DobleClick.exe para el PDF.');
        }
        $this->Image($rutaLogo, 14, 4, 17, 17, 'PNG');

        $this->SetY(6);
        $this->SetX(35);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 16);
        $this->Cell(80, 7, pdf_txt('DobleClick.exe'), 0, 1, 'L');
        $this->SetX(35);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(80, 5, pdf_txt('Conectamos tu idea con el talento'), 0, 0, 'L');

        // Folio y fecha a la derecha
        $this->SetY(6);
        $this->SetX(120);
        $this->SetFont('Helvetica', 'B', 10);
        $this->Cell(82, 6, pdf_txt('Folio: ' . $this->folio), 0, 1, 'R');
        $this->SetX(120);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(82, 5, pdf_txt('Emisión: ' . $this->fechaDoc), 0, 1, 'R');

        // Cintillo obligatorio de documento simulado
        $this->SetY(31);
        $this->SetFillColor(255, 243, 205);
        $this->SetDrawColor(245, 166, 35);
        $this->SetTextColor(120, 75, 0);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(188, 7, pdf_txt('DOCUMENTO SIMULADO — SIN VALOR FISCAL'), 1, 1, 'C', true);

        // Título del documento
        $this->Ln(3);
        $this->SetTextColor(31, 78, 121);
        $this->SetFont('Helvetica', 'B', 14);
        $this->Cell(188, 8, pdf_txt($this->tituloDoc), 0, 1, 'L');
        $this->SetDrawColor(46, 117, 182);
        $this->Line(14, $this->GetY(), 202, $this->GetY());
        $this->Ln(4);
        $this->SetTextColor(51, 51, 51);
    }

    public function Footer(): void
    {
        $this->SetY(-16);
        $this->SetDrawColor(220, 224, 230);
        $this->Line(14, $this->GetY(), 202, $this->GetY());
        $this->Ln(2);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(140, 5, pdf_txt('DobleClick.exe · DOCUMENTO SIMULADO — SIN VALOR FISCAL'), 0, 0, 'L');
        $this->Cell(48, 5, pdf_txt('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }

    /** Imprime un bloque de etiqueta + valor en dos columnas o ancho completo. */
    public function bloqueDato(string $etiqueta, string $valor, float $ancho = 94, bool $salto = false): void
    {
        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetTextColor(46, 117, 182);
        $this->Cell($ancho, 4.5, pdf_txt(mb_strtoupper($etiqueta)), 0, 2, 'L');
        $this->SetFont('Helvetica', '', 10);
        $this->SetTextColor(51, 51, 51);
        $this->Cell($ancho, 5.5, pdf_txt($valor), 0, 0, 'L');
        if ($salto) {
            $this->Ln(11);
        } else {
            $this->SetXY($x + $ancho, $y);
        }
    }

    /** Encabezado de tabla con el azul de marca. */
    public function tablaCabecera(array $cols): void
    {
        $this->SetFillColor(31, 78, 121);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 9);
        foreach ($cols as [$texto, $ancho, $alin]) {
            $this->Cell($ancho, 7, pdf_txt($texto), 1, 0, $alin, true);
        }
        $this->Ln();
        $this->SetTextColor(51, 51, 51);
        $this->SetFont('Helvetica', '', 9);
    }
}

/** Genera el PDF binario correspondiente al registro de la tabla documentos. */
function generar_pdf_documento(PDO $pdo, array $doc): string
{
    $pdf = new DocumentoDobleClickPDF('P', 'mm', 'Letter');
    $pdf->AliasNbPages();
    $pdf->SetMargins(14, 14, 14);
    $pdf->SetAutoPageBreak(true, 20);
    $pdf->folio = (string)$doc['folio'];
    $pdf->fechaDoc = fecha_hora($doc['creado_en'] ?? date('Y-m-d H:i:s'));
    $pdf->tituloDoc = documento_etiqueta_tipo((string)$doc['tipo']);
    $pdf->AddPage();

    switch ($doc['tipo']) {
        case 'presupuesto':
            pdf_cuerpo_presupuesto($pdo, $pdf, (int)$doc['id_cotizacion']);
            break;
        case 'orden_servicio':
            pdf_cuerpo_orden_servicio($pdo, $pdf, (int)$doc['id_contrato']);
            break;
        case 'comprobante_retencion':
        case 'comprobante_liberacion':
        case 'comprobante_reembolso':
            pdf_cuerpo_pago($pdo, $pdf, (int)$doc['id_pago']);
            break;
        case 'cancelacion':
            pdf_cuerpo_cancelacion($pdo, $pdf, (int)$doc['id_cancelacion']);
            break;
        case 'inconformidad':
            pdf_cuerpo_inconformidad($pdo, $pdf, (int)$doc['id_inconformidad']);
            break;
        default:
            throw new RuntimeException('Tipo de documento no soportado.');
    }

    return $pdf->Output('S');
}

function directorio_archivo_pdf_documentos(): string
{
    $raizProyecto = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $documentRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
    if ($documentRoot !== false) {
        $rutaProyectoNormalizada = rtrim(str_replace('\\', '/', $raizProyecto), '/') . '/';
        $documentRootNormalizado = rtrim(str_replace('\\', '/', $documentRoot), '/') . '/';
        $basePrivada = stripos($rutaProyectoNormalizada, $documentRootNormalizado) === 0
            ? dirname($documentRoot)
            : dirname($raizProyecto, 2);
    } else {
        $basePrivada = dirname($raizProyecto, 2);
    }

    return rtrim($basePrivada, '\\/') . DIRECTORY_SEPARATOR
        . basename($raizProyecto) . '-private' . DIRECTORY_SEPARATOR . 'documentos';
}

function ruta_archivo_pdf_documento(array $doc): string
{
    $folio = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)($doc['folio'] ?? ''));
    if ($folio === '') {
        throw new RuntimeException('El documento no tiene un folio válido para archivarse.');
    }
    return directorio_archivo_pdf_documentos() . DIRECTORY_SEPARATOR . $folio . '.pdf';
}

function archivar_pdf_documento(array $doc, string $bytes): void
{
    if (substr($bytes, 0, 5) !== '%PDF-') {
        throw new RuntimeException('El contenido del documento no es un PDF válido.');
    }

    $ruta = ruta_archivo_pdf_documento($doc);
    if (is_file($ruta) && @file_get_contents($ruta) === $bytes) {
        if (DIRECTORY_SEPARATOR !== '\\'
            && (!@chmod(dirname($ruta), 0750) || !@chmod($ruta, 0640))) {
            throw new RuntimeException('No se pudieron asegurar los permisos privados del PDF.');
        }
        return;
    }

    $directorio = dirname($ruta);
    if (!is_dir($directorio) && !@mkdir($directorio, 0750, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el archivo permanente de documentos PDF.');
    }
    if (!is_writable($directorio)) {
        throw new RuntimeException('La carpeta de archivo PDF no tiene permisos de escritura.');
    }
    if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($directorio, 0750)) {
        throw new RuntimeException('No se pudieron asegurar los permisos privados de la carpeta PDF.');
    }

    $temporal = $ruta . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($temporal, $bytes, LOCK_EX) !== strlen($bytes)) {
        if (is_file($temporal)) {
            @unlink($temporal);
        }
        throw new RuntimeException('No se pudo escribir el PDF en el archivo permanente.');
    }

    if (is_file($ruta)) {
        if (!@copy($temporal, $ruta)) {
            @unlink($temporal);
            throw new RuntimeException('No se pudo actualizar la copia archivada del PDF.');
        }
        if (!@unlink($temporal)) {
            throw new RuntimeException('No se pudo limpiar el archivo temporal del PDF.');
        }
    } elseif (!@rename($temporal, $ruta)) {
        $coincide = is_file($ruta) && @file_get_contents($ruta) === $bytes;
        if (is_file($temporal)) {
            @unlink($temporal);
        }
        if (!$coincide) {
            throw new RuntimeException('No se pudo finalizar el archivo permanente del PDF.');
        }
    }

    if ((DIRECTORY_SEPARATOR !== '\\' && !@chmod($ruta, 0640))
        || @hash_file('sha256', $ruta) !== hash('sha256', $bytes)) {
        throw new RuntimeException('La copia permanente del PDF no pasó la verificación de integridad.');
    }
}

/** Devuelve el PDF archivado o genera y conserva copias en base de datos y disco. */
function obtener_pdf_documento(PDO $pdo, array $doc): string
{
    $bytes = (string)($doc['contenido_pdf'] ?? '');
    if ($bytes === '') {
        $st = $pdo->prepare('SELECT contenido_pdf FROM documentos WHERE id_documento = ?');
        $st->execute([(int)$doc['id_documento']]);
        $guardado = $st->fetchColumn();
        $bytes = is_string($guardado) ? $guardado : '';
    }

    if ($bytes === '') {
        $ruta = ruta_archivo_pdf_documento($doc);
        if (is_file($ruta)) {
            $archivado = @file_get_contents($ruta);
            if (!is_string($archivado) || substr($archivado, 0, 5) !== '%PDF-') {
                throw new RuntimeException('El PDF archivado está dañado y no se puede recuperar.');
            }
            $bytes = $archivado;
        } else {
            $bytes = generar_pdf_documento($pdo, $doc);
        }
        if (substr($bytes, 0, 5) !== '%PDF-') {
            throw new RuntimeException('No se pudo generar un PDF válido para este documento.');
        }

        $st = $pdo->prepare("UPDATE documentos SET contenido_pdf = ? WHERE id_documento = ? AND (contenido_pdf IS NULL OR contenido_pdf = '')");
        $st->execute([$bytes, (int)$doc['id_documento']]);
        if ($st->rowCount() === 0) {
            $st = $pdo->prepare('SELECT contenido_pdf FROM documentos WHERE id_documento = ?');
            $st->execute([(int)$doc['id_documento']]);
            $guardado = $st->fetchColumn();
            if (!is_string($guardado) || $guardado === '') {
                throw new RuntimeException('No se pudo conservar el PDF generado en la base de datos.');
            }
            $bytes = $guardado;
        }
    }

    archivar_pdf_documento($doc, $bytes);
    return $bytes;
}

function pdf_cuerpo_presupuesto(PDO $pdo, DocumentoDobleClickPDF $pdf, int $idCot): void
{
    $st = $pdo->prepare('SELECT q.*, sv.titulo AS servicio, s.descripcion AS necesidad, s.presupuesto_estimado,
                                uc.nombre AS cli_nom, uc.apellidos AS cli_ape, uc.correo AS cli_mail,
                                up.nombre AS prof_nom, up.apellidos AS prof_ape, up.correo AS prof_mail, p.titular
                         FROM cotizaciones q
                         JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
                         JOIN servicios sv ON sv.id_servicio = s.id_servicio
                         JOIN usuarios uc ON uc.id_usuario = s.id_cliente
                         JOIN perfiles_profesionales p ON p.id_perfil = q.id_perfil
                         JOIN usuarios up ON up.id_usuario = p.id_usuario
                         WHERE q.id_cotizacion = ?');
    $st->execute([$idCot]);
    $q = $st->fetch();
    if (!$q) throw new RuntimeException('Cotización no encontrada.');

    $stEt = $pdo->prepare('SELECT * FROM cotizacion_etapas WHERE id_cotizacion = ? ORDER BY numero');
    $stEt->execute([$idCot]);
    $etapas = $stEt->fetchAll();

    $pdf->bloqueDato('Servicio solicitado', $q['servicio'], 120);
    $pdf->bloqueDato('Estado / Vigencia', ucfirst($q['estado']) . ' · Hasta ' . fecha_corta($q['vigencia_hasta']), 68, true);
    $pdf->bloqueDato('Cliente', $q['cli_nom'] . ' ' . $q['cli_ape'] . ' (' . $q['cli_mail'] . ')', 94);
    $pdf->bloqueDato('Profesional', $q['prof_nom'] . ' ' . $q['prof_ape'] . ' (' . $q['prof_mail'] . ')', 94, true);

    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetTextColor(31, 78, 121);
    $pdf->Cell(188, 6, pdf_txt('Descripción de la necesidad del cliente'), 0, 1);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(51, 51, 51);
    $pdf->MultiCell(188, 5, pdf_txt($q['necesidad']), 0, 'L');
    $pdf->Ln(4);

    $pdf->tablaCabecera([['#', 12, 'C'], ['Etapa y entregable', 112, 'L'], ['Días', 20, 'C'], ['Monto', 44, 'R']]);
    $total = 0.0;
    $diasTotal = 0;
    foreach ($etapas as $e) {
        $total += (float)$e['monto'];
        $diasTotal += (int)$e['dias'];
        $textoEtapa = $e['titulo'] . ' - ' . $e['descripcion'];
        if (mb_strlen($textoEtapa) > 78) $textoEtapa = mb_substr($textoEtapa, 0, 75) . '...';
        $pdf->Cell(12, 7, (string)$e['numero'], 1, 0, 'C');
        $pdf->Cell(112, 7, pdf_txt($textoEtapa), 1, 0, 'L');
        $pdf->Cell(20, 7, (string)$e['dias'], 1, 0, 'C');
        $pdf->Cell(44, 7, pdf_txt(dinero($e['monto'])), 1, 1, 'R');
    }
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetFillColor(242, 244, 247);
    $pdf->Cell(124, 8, pdf_txt('Total del presupuesto'), 1, 0, 'R', true);
    $pdf->Cell(20, 8, pdf_txt($diasTotal . ' d'), 1, 0, 'C', true);
    $pdf->Cell(44, 8, pdf_txt(dinero($total)), 1, 1, 'R', true);

    if (!empty($q['notas'])) {
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->Cell(188, 5, pdf_txt('Notas del profesional:'), 0, 1);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->MultiCell(188, 5, pdf_txt($q['notas']), 0, 'L');
    }
}

function pdf_cuerpo_orden_servicio(PDO $pdo, DocumentoDobleClickPDF $pdf, int $idContrato): void
{
    $c = contrato_info($pdo, $idContrato);
    if (!$c) throw new RuntimeException('Contrato no encontrado.');

    $stServicio = $pdo->prepare('SELECT sv.descripcion AS descripcion_servicio, s.descripcion AS necesidad
                                 FROM contratos co
                                 JOIN cotizaciones q ON q.id_cotizacion = co.id_cotizacion
                                 JOIN solicitudes_cotizacion s ON s.id_solicitud = q.id_solicitud
                                 JOIN servicios sv ON sv.id_servicio = s.id_servicio
                                 WHERE co.id_contrato = ?');
    $stServicio->execute([$idContrato]);
    $detalleServicio = $stServicio->fetch();
    if (!$detalleServicio) throw new RuntimeException('No se encontró la descripción del servicio contratado.');

    $stEt = $pdo->prepare('SELECT * FROM contrato_etapas WHERE id_contrato = ? ORDER BY numero');
    $stEt->execute([$idContrato]);
    $etapas = $stEt->fetchAll();

    $pdf->bloqueDato('Contrato', '#' . $c['id_contrato'] . ' · ' . $c['servicio'], 120);
    $pdf->bloqueDato('Estado', strtoupper(str_replace('_', ' ', $c['estado'])), 68, true);
    $pdf->bloqueDato('Cliente', $c['cliente_nombre'] . ' ' . $c['cliente_apellidos'], 94);
    $pdf->bloqueDato('Profesional', $c['prof_nombre'] . ' ' . $c['prof_apellidos'], 94, true);
    $pdf->bloqueDato('Fecha de inicio', fecha_hora($c['fecha_inicio']), 94);
    $pdf->bloqueDato('Comisión plataforma', $c['comision_pct'] . '% por etapa liberada', 94, true);

    foreach ([
        'Descripción del servicio' => $detalleServicio['descripcion_servicio'],
        'Alcance solicitado por el cliente' => $detalleServicio['necesidad'],
    ] as $etiqueta => $descripcion) {
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(31, 78, 121);
        $pdf->Cell(188, 6, pdf_txt($etiqueta), 0, 1);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->SetTextColor(51, 51, 51);
        $pdf->MultiCell(188, 5, pdf_txt($descripcion), 0, 'L');
        $pdf->Ln(2);
    }

    $pdf->tablaCabecera([['#', 12, 'C'], ['Etapa', 86, 'L'], ['Fecha límite', 30, 'C'], ['Estado', 28, 'C'], ['Monto', 32, 'R']]);
    foreach ($etapas as $e) {
        $pdf->Cell(12, 7, (string)$e['numero'], 1, 0, 'C');
        $pdf->Cell(86, 7, pdf_txt(mb_substr($e['titulo'], 0, 48)), 1, 0, 'L');
        $pdf->Cell(30, 7, pdf_txt(fecha_corta($e['fecha_limite'])), 1, 0, 'C');
        $pdf->Cell(28, 7, pdf_txt(str_replace('_', ' ', $e['estado'])), 1, 0, 'C');
        $pdf->Cell(32, 7, pdf_txt(dinero($e['monto'])), 1, 1, 'R');
    }
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetFillColor(242, 244, 247);
    $pdf->Cell(156, 8, pdf_txt('Monto total pactado'), 1, 0, 'R', true);
    $pdf->Cell(32, 8, pdf_txt(dinero($c['monto_total'])), 1, 1, 'R', true);

    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->MultiCell(188, 5, pdf_txt('Condiciones: El monto total queda retenido de forma simulada por DobleClick.exe y se libera al profesional conforme el cliente aprueba cada etapa entregada.'), 0, 'L');
}

function pdf_cuerpo_pago(PDO $pdo, DocumentoDobleClickPDF $pdf, int $idPago): void
{
    $st = $pdo->prepare('SELECT pg.*, ce.numero AS etapa_num, ce.titulo AS etapa_titulo,
                                v.servicio, v.cliente_nombre, v.cliente_apellidos, v.prof_nombre, v.prof_apellidos, v.comision_pct
                         FROM pagos pg
                         JOIN v_contratos v ON v.id_contrato = pg.id_contrato
                         LEFT JOIN contrato_etapas ce ON ce.id_etapa = pg.id_etapa
                         WHERE pg.id_pago = ?');
    $st->execute([$idPago]);
    $p = $st->fetch();
    if (!$p) throw new RuntimeException('Pago no encontrado.');

    $pdf->bloqueDato('Referencia de pago', $p['referencia'], 94);
    $pdf->bloqueDato('Fecha de operación', fecha_hora($p['fecha_pago']), 94, true);
    $pdf->bloqueDato('Contrato', '#' . $p['id_contrato'] . ' · ' . $p['servicio'], 120);
    $pdf->bloqueDato('Tipo / Estado', ucfirst($p['tipo']) . ' (' . $p['estado'] . ')', 68, true);
    $pdf->bloqueDato('Cliente', $p['cliente_nombre'] . ' ' . $p['cliente_apellidos'], 94);
    $pdf->bloqueDato('Profesional', $p['prof_nombre'] . ' ' . $p['prof_apellidos'], 94, true);

    $pdf->Ln(2);
    $pdf->tablaCabecera([['Concepto', 138, 'L'], ['Importe', 50, 'R']]);
    $concepto = 'Movimiento simulado (' . $p['tipo'] . ')';
    if ($p['etapa_num']) {
        $concepto .= ' — Etapa #' . $p['etapa_num'] . ': ' . $p['etapa_titulo'];
    }
    if (!empty($p['metodo_pago']) && $p['metodo_pago'] === 'paypal_sandbox') {
        $concepto .= ' · PayPal Sandbox';
        if (!empty($p['paypal_order_id'])) {
            $concepto .= ' (' . $p['paypal_order_id'] . ')';
        }
    } elseif ($p['tarjeta_ultimos4']) {
        $concepto .= ' · Tarjeta **** ' . $p['tarjeta_ultimos4'];
    }
    $pdf->Cell(138, 8, pdf_txt(mb_substr($concepto, 0, 74)), 1, 0, 'L');
    $pdf->Cell(50, 8, pdf_txt(dinero($p['monto'])), 1, 1, 'R');

    if ($p['tipo'] === 'liberacion') {
        $neto = round((float)$p['monto'] - (float)$p['comision'], 2);
        $pdf->Cell(138, 7, pdf_txt('Comisión de la plataforma (' . $p['comision_pct'] . '%)'), 1, 0, 'L');
        $pdf->Cell(50, 7, pdf_txt('- ' . dinero($p['comision'])), 1, 1, 'R');
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(242, 244, 247);
        $pdf->Cell(138, 8, pdf_txt('Importe neto acreditado al profesional'), 1, 0, 'R', true);
        $pdf->Cell(50, 8, pdf_txt(dinero($neto)), 1, 1, 'R', true);
    } else {
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(242, 244, 247);
        $pdf->Cell(138, 8, pdf_txt('Total del movimiento'), 1, 0, 'R', true);
        $pdf->Cell(50, 8, pdf_txt(dinero($p['monto'])), 1, 1, 'R', true);
    }
}

function pdf_cuerpo_cancelacion(PDO $pdo, DocumentoDobleClickPDF $pdf, int $idCancelacion): void
{
    $st = $pdo->prepare('SELECT k.*, u.nombre AS actor_nom, u.apellidos AS actor_ape,
                                v.servicio, v.cliente_nombre, v.cliente_apellidos, v.prof_nombre, v.prof_apellidos, v.monto_total
                         FROM cancelaciones k
                         JOIN usuarios u ON u.id_usuario = k.id_usuario
                         JOIN v_contratos v ON v.id_contrato = k.id_contrato
                         WHERE k.id_cancelacion = ?');
    $st->execute([$idCancelacion]);
    $k = $st->fetch();
    if (!$k) throw new RuntimeException('Cancelación no encontrada.');

    $pdf->bloqueDato('Contrato cancelado', '#' . $k['id_contrato'] . ' · ' . $k['servicio'], 120);
    $pdf->bloqueDato('Fecha cancelación', fecha_hora($k['fecha_cancelacion']), 68, true);
    $pdf->bloqueDato('Cliente', $k['cliente_nombre'] . ' ' . $k['cliente_apellidos'], 94);
    $pdf->bloqueDato('Profesional', $k['prof_nombre'] . ' ' . $k['prof_apellidos'], 94, true);
    $pdf->bloqueDato('Solicitada / ejecutada por', $k['actor_nom'] . ' ' . $k['actor_ape'], 94);
    $pdf->bloqueDato('Reembolso simulado', dinero($k['monto_reembolsado']), 94, true);

    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetTextColor(31, 78, 121);
    $pdf->Cell(188, 6, pdf_txt('Motivo registrado'), 0, 1);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(51, 51, 51);
    $pdf->MultiCell(188, 5.5, pdf_txt($k['motivo']), 1, 'L');

    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->MultiCell(188, 5, pdf_txt('De acuerdo con las políticas de DobleClick.exe, el monto total original del contrato fue ' . dinero($k['monto_total']) . '; las etapas previamente aprobadas y liberadas no se revierten y el saldo retenido restante (' . dinero($k['monto_reembolsado']) . ') fue reembolsado de forma simulada.'), 0, 'L');
}

function pdf_cuerpo_inconformidad(PDO $pdo, DocumentoDobleClickPDF $pdf, int $idInc): void
{
    $st = $pdo->prepare('SELECT i.*, ur.nombre AS rec_nom, ur.apellidos AS rec_ape,
                                ua.nombre AS adm_nom, ua.apellidos AS adm_ape,
                                ce.numero AS etapa_num, ce.titulo AS etapa_titulo,
                                v.servicio, v.cliente_nombre, v.cliente_apellidos, v.prof_nombre, v.prof_apellidos, v.monto_total
                         FROM inconformidades i
                         JOIN usuarios ur ON ur.id_usuario = i.id_reclamante
                         LEFT JOIN usuarios ua ON ua.id_usuario = i.id_admin
                         LEFT JOIN contrato_etapas ce ON ce.id_etapa = i.id_etapa
                         JOIN v_contratos v ON v.id_contrato = i.id_contrato
                         WHERE i.id_inconformidad = ?');
    $st->execute([$idInc]);
    $i = $st->fetch();
    if (!$i) throw new RuntimeException('Inconformidad no encontrada.');

    $pdf->bloqueDato('Folio de inconformidad', '#' . $i['id_inconformidad'] . ' · Motivo: ' . ucfirst($i['motivo']), 120);
    $pdf->bloqueDato('Estado actual', strtoupper(str_replace('_', ' ', $i['estado'])), 68, true);
    $pdf->bloqueDato('Contrato', '#' . $i['id_contrato'] . ' · ' . $i['servicio'], 120);
    $pdf->bloqueDato('Fecha apertura', fecha_hora($i['fecha_apertura']), 68, true);
    $pdf->bloqueDato('Reclamante', $i['rec_nom'] . ' ' . $i['rec_ape'], 94);
    $pdf->bloqueDato('Etapa asociada', $i['etapa_num'] ? ('Etapa #' . $i['etapa_num'] . ': ' . $i['etapa_titulo']) : 'Contrato en general', 94, true);

    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetTextColor(31, 78, 121);
    $pdf->Cell(188, 6, pdf_txt('Descripción de la inconformidad'), 0, 1);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(51, 51, 51);
    $pdf->MultiCell(188, 5.5, pdf_txt($i['descripcion']), 1, 'L');

    $pdf->Ln(4);
    if (!empty($i['resolucion'])) {
        $pdf->bloqueDato('Decisión administrativa', $i['decision'] ? str_replace('_', ' ', ucfirst($i['decision'])) : 'Rechazada', 94);
        $pdf->bloqueDato('Fecha resolución', fecha_hora($i['fecha_resolucion']), 94, true);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(31, 78, 121);
        $pdf->Cell(188, 6, pdf_txt('Resolución del administrador' . ($i['adm_nom'] ? ' (' . $i['adm_nom'] . ' ' . $i['adm_ape'] . ')' : '')), 0, 1);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->SetTextColor(51, 51, 51);
        $pdf->MultiCell(188, 5.5, pdf_txt($i['resolucion']), 1, 'L');
    } else {
        $pdf->SetFont('Helvetica', 'I', 9.5);
        $pdf->Cell(188, 6, pdf_txt('Estado: Pendiente de resolución por parte del equipo administrador.'), 0, 1);
    }
}
