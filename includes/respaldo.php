<?php
/** Genera un respaldo SQL completo (estructura + datos) usando solo PDO. */
function generar_respaldo_sql(PDO $pdo): string
{
    $nombreBd = $pdo->query('SELECT DATABASE()')->fetchColumn();
    $out = "-- Respaldo de DobleClick.exe\n-- Base: $nombreBd\n-- Fecha: " . date('Y-m-d H:i:s') . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    $tablas = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    foreach ($tablas as [$t]) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $out .= "DROP TABLE IF EXISTS `$t`;\n$create;\n\n";
        $filas = $pdo->query("SELECT * FROM `$t`");
        $lote = [];
        $cols = null;
        while ($f = $filas->fetch(PDO::FETCH_ASSOC)) {
            if ($cols === null) {
                $cols = '`' . implode('`,`', array_keys($f)) . '`';
            }
            $lote[] = '(' . implode(',', array_map(function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string)$v);
            }, $f)) . ')';
            if (count($lote) >= 100) { $out .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $lote) . ";\n"; $lote = []; }
        }
        if ($lote) $out .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $lote) . ";\n";
        $out .= "\n";
    }
    $vistas = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_NUM);
    foreach ($vistas as [$v]) {
        $create = $pdo->query("SHOW CREATE VIEW `$v`")->fetch(PDO::FETCH_NUM)[1];
        $create = preg_replace('/DEFINER=`[^`]*`@`[^`]*`\s*/i', '', $create);
        $create = preg_replace('/ALGORITHM=\w+\s*/i', '', $create);
        $create = preg_replace('/SQL SECURITY \w+\s*/i', '', $create);
        $out .= "DROP VIEW IF EXISTS `$v`;\n$create;\n\n";
    }
    return $out . "SET FOREIGN_KEY_CHECKS = 1;\n";
}
