<?php
/** Exportación e importación XML con validación contra XSD y protección contra XXE. */

function xml_exportar_categorias(PDO $pdo): string
{
    $arbol = arbol_categorias(categorias_todas($pdo));
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;
    $raiz = $dom->createElement('categorias');
    $dom->appendChild($raiz);
    $pintar = function (array $nodos, DOMElement $padre) use (&$pintar, $dom) {   // recursivo
        foreach ($nodos as $c) {
            $el = $dom->createElement('categoria');
            $el->setAttribute('nombre', $c['nombre']);
            $el->setAttribute('activa', $c['activo'] ? 'true' : 'false');
            if ($c['descripcion'] !== null && $c['descripcion'] !== '') {
                $el->appendChild($dom->createElement('descripcion', htmlspecialchars($c['descripcion'], ENT_XML1)));
            }
            $pintar($c['hijos'], $el);
            $padre->appendChild($el);
        }
    };
    $pintar($arbol, $raiz);
    return $dom->saveXML();
}

/** Valida y carga un XML. Lanza ErrorNegocio con el detalle si es inválido. */
function xml_cargar_validado(string $contenido, string $xsd): DOMDocument
{
    if ($contenido === '' || strlen($contenido) > 1048576) throw new ErrorNegocio('El archivo XML está vacío o supera 1 MB.');
    if (preg_match('/<!DOCTYPE|<!ENTITY/i', $contenido)) throw new ErrorNegocio('Por seguridad no se aceptan XML con DOCTYPE o entidades externas.');
    $prev = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $dom = new DOMDocument();
    try {
        if (!$dom->loadXML($contenido, LIBXML_NONET | LIBXML_NOBLANKS)) {
            $m = libxml_get_errors();
            throw new ErrorNegocio('XML mal formado: ' . trim($m[0]->message ?? 'error de sintaxis') . ' (línea ' . ($m[0]->line ?? '?') . ').');
        }
        if (!$dom->schemaValidate($xsd)) {
            $m = libxml_get_errors();
            throw new ErrorNegocio('XML inválido según el esquema: ' . trim($m[0]->message ?? 'estructura incorrecta') . ' (línea ' . ($m[0]->line ?? '?') . ').');
        }
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
    }
    return $dom;
}

/** Inserta recursivamente las categorías del XML bajo $idPadre. Omite las que ya existen (mismo nombre y padre). */
function xml_importar_nodos(PDO $pdo, DOMElement $contenedor, ?int $idPadre, int $nivel, array &$cuenta): void
{
    if ($nivel > 6) throw new ErrorNegocio('El XML supera el máximo de 6 niveles de anidación.');
    foreach ($contenedor->childNodes as $nodo) {
        if (!($nodo instanceof DOMElement) || $nodo->tagName !== 'categoria') continue;
        $nombre = limpiar($nodo->getAttribute('nombre'));
        $activa = $nodo->hasAttribute('activa') ? (in_array(strtolower($nodo->getAttribute('activa')), ['true', '1'], true) ? 1 : 0) : 1;
        $desc = null;
        foreach ($nodo->childNodes as $h) if ($h instanceof DOMElement && $h->tagName === 'descripcion') $desc = limpiar($h->textContent) ?: null;
        $st = $pdo->prepare('SELECT id_categoria FROM categorias WHERE nombre = ? AND ((id_padre IS NULL AND ? IS NULL) OR id_padre = ?)');
        $st->execute([$nombre, $idPadre, $idPadre]);
        $id = $st->fetchColumn();
        if ($id) { $cuenta['omitidas']++; }
        else {
            $pdo->prepare('INSERT INTO categorias (id_padre, nombre, descripcion, activo) VALUES (?,?,?,?)')->execute([$idPadre, $nombre, $desc, $activa]);
            $id = (int)$pdo->lastInsertId(); $cuenta['creadas']++;
        }
        xml_importar_nodos($pdo, $nodo, (int)$id, $nivel + 1, $cuenta);
    }
}

function xml_importar_categorias(PDO $pdo, string $contenido, ?int $idPadre, string $uid, int $idAdmin): array
{
    $dom = xml_cargar_validado($contenido, __DIR__ . '/../database/categorias.xsd');
    $cuenta = ['creadas' => 0, 'omitidas' => 0];
    transaccion($pdo, function () use ($pdo, $dom, $idPadre, $uid, $idAdmin, &$cuenta) {
        registrar_uid($pdo, $uid, $idAdmin, 'importar_xml');
        xml_importar_nodos($pdo, $dom->documentElement, $idPadre, 1, $cuenta);
        bitacora('IMPORTAR_XML', 'categorias', null, null, $cuenta, $idAdmin);
    });
    return $cuenta;
}
