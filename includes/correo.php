<?php
/**
 * Cliente SMTP puro en PHP (compatible con PHP 7.3+) con soporte TLS (STARTTLS) y SSL,
 * verificación de certificados CA y plantillas HTML para códigos únicos de verificación.
 */

function smtp_config(): array
{
    $cfg = config('smtp', []);
    return is_array($cfg) ? $cfg : [];
}

function smtp_disponible(): bool
{
    $c = smtp_config();
    return !empty($c['activo'])
        && !empty($c['host'])
        && !empty($c['puerto'])
        && !empty($c['usuario'])
        && !empty($c['password']);
}

function smtp_leer_respuesta($sock): array
{
    $lineas = [];
    $codigo = 0;
    while (!feof($sock)) {
        $linea = fgets($sock, 2048);
        if ($linea === false) {
            break;
        }
        $lineas[] = rtrim($linea, "\r\n");
        if (preg_match('/^(\d{3})([ -])/', $linea, $m)) {
            $codigo = (int)$m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }
    return [$codigo, implode("\n", $lineas)];
}

function smtp_escribir_todo($sock, string $datos): void
{
    $total = strlen($datos);
    $escrito = 0;
    while ($escrito < $total) {
        $n = fwrite($sock, substr($datos, $escrito));
        if ($n === false || $n === 0) {
            throw new RuntimeException('Error al escribir datos en la conexión SMTP.');
        }
        $escrito += $n;
    }
}

function smtp_comando($sock, string $comando, array $codigosEsperados): string
{
    smtp_escribir_todo($sock, $comando . "\r\n");
    list($codigo, $resp) = smtp_leer_respuesta($sock);
    if (!in_array($codigo, $codigosEsperados, true)) {
        throw new RuntimeException('Error SMTP (' . $codigo . '): ' . $resp);
    }
    return $resp;
}

function smtp_codificar_cabecera(string $texto): string
{
    $texto = str_replace(["\r", "\n"], ' ', trim($texto));
    if ($texto === '') {
        return '';
    }
    if (!preg_match('/[^\x20-\x7E]/', $texto)) {
        return $texto;
    }
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($texto, 'UTF-8', 'B', "\r\n");
    }
    return '=?UTF-8?B?' . base64_encode($texto) . '?=';
}

function smtp_formatear_direccion(string $correo, string $nombre = ''): string
{
    $nombre = str_replace(["\r", "\n"], ' ', trim($nombre));
    if ($nombre === '') {
        return '<' . $correo . '>';
    }
    if (preg_match('/[^\x20-\x7E]/', $nombre)) {
        return smtp_codificar_cabecera($nombre) . ' <' . $correo . '>';
    }
    if (preg_match('/[()<>@,;:\\\\".\[\]]/', $nombre)) {
        $nombre = '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $nombre) . '"';
    }
    return $nombre . ' <' . $correo . '>';
}

function smtp_log_error(string $detalle): void
{
    $dir = __DIR__ . '/../logs';
    if (is_dir($dir) && is_writable($dir)) {
        @error_log('[' . date('c') . '] [SMTP] ' . $detalle . "\n", 3, $dir . '/app.log');
    }
}

function correo_log_dev(string $para, string $asunto, string $texto): void
{
    $dir = __DIR__ . '/../logs';
    if (is_dir($dir) && is_writable($dir)) {
        $linea = str_repeat('=', 60) . "\n"
            . 'Fecha: ' . date('c') . "\n"
            . 'Para: ' . $para . "\n"
            . 'Asunto: ' . $asunto . "\n\n"
            . $texto . "\n\n";
        @file_put_contents($dir . '/correos_dev.log', $linea, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Envía un correo electrónico vía SMTP autenticado (SSL 465 o STARTTLS 587).
 */
function enviar_correo_smtp(string $paraCorreo, string $paraNombre, string $asunto, string $html, string $textoPlano = ''): void
{
    $c = smtp_config();
    if (!smtp_disponible()) {
        throw new RuntimeException('El servicio SMTP no está configurado.');
    }

    $host = trim((string)$c['host']);
    $puerto = (int)($c['puerto'] ?? 587);
    $cifrado = strtolower(trim((string)($c['cifrado'] ?? 'tls')));
    $usuario = trim((string)$c['usuario']);
    $password = (string)$c['password'];
    $remitenteCorreo = trim((string)($c['remitente_correo'] ?? '')) ?: $usuario;
    $remitenteNombre = trim((string)($c['remitente_nombre'] ?? 'DobleClick.exe'));

    if (!filter_var($paraCorreo, FILTER_VALIDATE_EMAIL) || !filter_var($remitenteCorreo, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Dirección de correo inválida.');
    }

    $cafile = __DIR__ . '/../config/cacert.pem';
    $sslOpciones = [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'allow_self_signed' => false,
        'peer_name' => $host,
    ];
    if (is_file($cafile)) {
        $sslOpciones['cafile'] = $cafile;
    }

    $contexto = stream_context_create(['ssl' => $sslOpciones]);
    $transporte = ($cifrado === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $puerto;
    $errno = 0;
    $errstr = '';
    $sock = @stream_socket_client($transporte, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $contexto);
    if (!$sock) {
        smtp_log_error("Conexión fallida a $transporte: $errstr ($errno)");
        throw new RuntimeException('No se pudo conectar al servidor de correo SMTP.');
    }

    stream_set_timeout($sock, 15);
    $heloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';

    try {
        list($codigoSaludo, $respSaludo) = smtp_leer_respuesta($sock);
        if ($codigoSaludo !== 220) {
            throw new RuntimeException('Saludo SMTP inesperado (' . $codigoSaludo . '): ' . $respSaludo);
        }

        $ehloResp = smtp_comando($sock, 'EHLO ' . $heloHost, [250]);

        if ($cifrado === 'tls') {
            smtp_comando($sock, 'STARTTLS', [220]);
            $crypto = defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')
                ? (STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))
                : STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (!@stream_socket_enable_crypto($sock, true, $crypto)) {
                throw new RuntimeException('No se pudo iniciar el cifrado TLS con el servidor SMTP.');
            }
            $ehloResp = smtp_comando($sock, 'EHLO ' . $heloHost, [250]);
        }

        if (stripos($ehloResp, 'LOGIN') !== false || stripos($ehloResp, 'PLAIN') === false) {
            smtp_comando($sock, 'AUTH LOGIN', [334]);
            smtp_comando($sock, base64_encode($usuario), [334]);
            smtp_comando($sock, base64_encode($password), [235]);
        } else {
            $tokenPlain = base64_encode("\0" . $usuario . "\0" . $password);
            smtp_comando($sock, 'AUTH PLAIN ' . $tokenPlain, [235]);
        }

        smtp_comando($sock, 'MAIL FROM:<' . $remitenteCorreo . '>', [250]);
        smtp_comando($sock, 'RCPT TO:<' . $paraCorreo . '>', [250, 251]);
        smtp_comando($sock, 'DATA', [354]);

        if ($textoPlano === '') {
            $textoPlano = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ["\n", "\n", "\n", "\n\n"], $html)));
        }

        $boundary = 'dc_' . bin2hex(random_bytes(12));
        $dominioId = substr(strrchr($remitenteCorreo, '@') ?: '@dobleclick.local', 1);
        $fromHeader = smtp_formatear_direccion($remitenteCorreo, $remitenteNombre);
        $toHeader = smtp_formatear_direccion($paraCorreo, $paraNombre);

        $cabeceras = [
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $dominioId . '>',
            'From: ' . $fromHeader,
            'To: ' . $toHeader,
            'Subject: ' . smtp_codificar_cabecera($asunto),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $cuerpo = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($textoPlano), 76, "\r\n") . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n") . "\r\n"
            . "--{$boundary}--\r\n";

        $mensajeCompleto = implode("\r\n", $cabeceras) . "\r\n\r\n" . $cuerpo;
        if (isset($mensajeCompleto[0]) && $mensajeCompleto[0] === '.') {
            $mensajeCompleto = '.' . $mensajeCompleto;
        }
        $mensajeCompleto = str_replace("\r\n.", "\r\n..", $mensajeCompleto);

        smtp_escribir_todo($sock, $mensajeCompleto . ".\r\n");
        list($codigoData, $respData) = smtp_leer_respuesta($sock);
        if ($codigoData !== 250) {
            throw new RuntimeException('El servidor rechazó el envío (' . $codigoData . '): ' . $respData);
        }
        @fwrite($sock, "QUIT\r\n");
    } catch (Throwable $e) {
        smtp_log_error($e->getMessage());
        @fclose($sock);
        throw $e;
    }
    @fclose($sock);
}

function plantilla_correo_codigo(string $titulo, string $saludo, string $intro, string $codigo, string $vigenciaTexto, string $pie = ''): string
{
    $t = htmlspecialchars($titulo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $s = htmlspecialchars($saludo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $i = htmlspecialchars($intro, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $c = htmlspecialchars($codigo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $v = htmlspecialchars($vigenciaTexto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $p = htmlspecialchars($pie, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!doctype html><html lang="es"><body style="margin:0;padding:24px;background:#f0f4f8;font-family:Segoe UI,Arial,sans-serif;color:#1b2632;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #dbe4ec;box-shadow:0 10px 30px rgba(17,24,32,0.08);">'
        . '<tr><td style="padding:24px 28px;background:linear-gradient(115deg,#0b1118,#14283b 65%,#282044);color:#ffffff;">'
        . '<div style="font-size:20px;font-weight:700;letter-spacing:-0.02em;">DobleClick<span style="color:#54d6df;">.exe</span></div>'
        . '<div style="font-size:13px;color:rgba(255,255,255,0.78);margin-top:4px;">' . $t . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:28px;">'
        . '<p style="margin:0 0 12px;font-size:16px;font-weight:600;">' . $s . '</p>'
        . '<p style="margin:0 0 22px;font-size:15px;line-height:1.55;color:#3c4b59;">' . $i . '</p>'
        . '<div style="margin:0 0 22px;padding:18px;border-radius:12px;background:#f3f9fb;border:1px dashed #28c4d5;text-align:center;">'
        . '<div style="font-size:11px;text-transform:uppercase;letter-spacing:0.12em;color:#285575;font-weight:700;margin-bottom:6px;">Código único de verificación</div>'
        . '<div style="font-size:30px;font-weight:800;letter-spacing:0.22em;color:#111820;font-family:Consolas,Monaco,monospace;">' . $c . '</div>'
        . '</div>'
        . '<p style="margin:0 0 10px;font-size:13px;color:#526373;">' . $v . '</p>'
        . ($p !== '' ? '<p style="margin:0;font-size:12px;color:#6c7d8d;">' . $p . '</p>' : '')
        . '</td></tr>'
        . '<tr><td style="padding:16px 28px;background:#f7fafc;border-top:1px solid #e6edf3;font-size:12px;color:#6c7d8d;">'
        . 'DobleClick.exe · Este es un mensaje automático, por favor no lo respondas.'
        . '</td></tr></table></body></html>';
}

/**
 * Envía el código único de registro por correo. Devuelve true si se envió por SMTP real,
 * o false si está en modo desarrollo sin SMTP configurado (registrándolo en logs/correos_dev.log).
 */
function enviar_codigo_registro_correo(string $correo, string $nombre, string $codigo): bool
{
    $asunto = 'Tu código de verificación en DobleClick.exe: ' . $codigo;
    $html = plantilla_correo_codigo(
        'Verificación de correo electrónico',
        'Hola, ' . $nombre . ':',
        'Recibimos tu solicitud para crear una cuenta en DobleClick.exe. Ingresa el siguiente código único en el formulario de registro para activar tu cuenta:',
        $codigo,
        'Este código es válido durante 15 minutos y solo puede utilizarse una vez.',
        'Si no solicitaste este registro, puedes ignorar este correo de forma segura.'
    );
    $texto = "Hola, {$nombre}:\n\n"
        . "Tu código único para completar el registro en DobleClick.exe es: {$codigo}\n\n"
        . "Válido durante 15 minutos. Si no fuiste tú, ignora este mensaje.\n";

    if (smtp_disponible()) {
        try {
            enviar_correo_smtp($correo, $nombre, $asunto, $html, $texto);
            return true;
        } catch (Throwable $e) {
            throw new ErrorNegocio('No se pudo enviar el correo de verificación. Verifica la configuración SMTP o intenta de nuevo.');
        }
    }

    if (config('entorno') === 'desarrollo') {
        correo_log_dev($correo, $asunto, $texto);
        return false;
    }

    throw new ErrorNegocio('El servicio de correo electrónico no está habilitado en el servidor.');
}

function enviar_codigo_recuperacion_correo(string $correo, string $nombre, string $token): bool
{
    $asunto = 'Código de recuperación de contraseña — DobleClick.exe';
    $html = plantilla_correo_codigo(
        'Recuperación de contraseña',
        'Hola, ' . $nombre . ':',
        'Solicitaste restablecer tu contraseña en DobleClick.exe. Usa el siguiente código en la pantalla de cambio de contraseña:',
        $token,
        'El código vence en 30 minutos y solo puede utilizarse una vez.',
        'Si no solicitaste este cambio, ignora este mensaje; tu contraseña seguirá siendo la misma.'
    );
    $texto = "Hola, {$nombre}:\n\n"
        . "Tu código de recuperación de contraseña en DobleClick.exe es:\n{$token}\n\n"
        . "Vence en 30 minutos.\n";

    if (smtp_disponible()) {
        try {
            enviar_correo_smtp($correo, $nombre, $asunto, $html, $texto);
            return true;
        } catch (Throwable $e) {
            throw new ErrorNegocio('No se pudo enviar el correo de recuperación. Verifica la configuración SMTP.');
        }
    }

    if (config('entorno') === 'desarrollo') {
        correo_log_dev($correo, $asunto, $texto);
        return false;
    }

    throw new ErrorNegocio('La recuperación por correo no está habilitada en esta instalación.');
}
