<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../includes/init.php';
if ($argc !== 8) exit(2);
$idEtapa = (int)$argv[1];
$version = (int)$argv[2];
$uid = $argv[3];
$idCliente = (int)$argv[4];
$barrera = $argv[5];
$listo = $argv[6];
$resultado = $argv[7];
file_put_contents($listo, 'ready', LOCK_EX);
$limite = microtime(true) + 10;
while (!is_file($barrera) && microtime(true) < $limite) usleep(10000);
if (!is_file($barrera)) exit(3);

try {
    aprobar_etapa(db(), $idCliente, $idEtapa, $version, $uid);
    file_put_contents($resultado, 'OK', LOCK_EX);
} catch (ErrorNegocio $e) {
    file_put_contents($resultado, 'RECHAZADA', LOCK_EX);
} catch (Throwable $e) {
    file_put_contents($resultado, 'ERROR: ' . get_class($e), LOCK_EX);
    exit(4);
}
