<?php
/**
 * Integración oficial con la API REST v2 de PayPal (modo Sandbox para pagos simulados).
 * Compatible con PHP 7.3+ usando cURL y el paquete de certificados CA en config/cacert.pem.
 */

function paypal_config(): array
{
    $cfg = config('paypal', []);
    return is_array($cfg) ? $cfg : [];
}

function paypal_disponible(): bool
{
    $c = paypal_config();
    return !empty($c['activo'])
        && trim((string)($c['client_id'] ?? '')) !== ''
        && trim((string)($c['client_secret'] ?? '')) !== ''
        && function_exists('curl_init');
}

function paypal_es_sandbox(): bool
{
    $c = paypal_config();
    return strtolower(trim((string)($c['modo'] ?? 'sandbox'))) !== 'live';
}

function paypal_base_url(): string
{
    return paypal_es_sandbox() ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
}

function paypal_moneda(): string
{
    $c = paypal_config();
    $m = strtoupper(trim((string)($c['moneda'] ?? 'MXN')));
    return preg_match('/^[A-Z]{3}$/', $m) ? $m : 'MXN';
}

function paypal_client_id(): string
{
    $c = paypal_config();
    return trim((string)($c['client_id'] ?? ''));
}

function paypal_sdk_url(): string
{
    return 'https://www.paypal.com/sdk/js?client-id=' . rawurlencode(paypal_client_id())
        . '&currency=' . rawurlencode(paypal_moneda())
        . '&intent=capture';
}

function paypal_log_error(string $detalle): void
{
    $dir = __DIR__ . '/../logs';
    if (is_dir($dir) && is_writable($dir)) {
        @error_log('[' . date('c') . '] [PayPal] ' . $detalle . "\n", 3, $dir . '/app.log');
    }
}

function paypal_request(string $method, string $path, array $headers = [], ?string $body = null, ?string $basicAuth = null): array
{
    if (!function_exists('curl_init')) {
        throw new ErrorNegocio('La extensión cURL de PHP no está disponible.');
    }

    $ch = curl_init(paypal_base_url() . $path);
    $headers[] = 'Expect:';
    $headers[] = 'Accept-Language: es-MX,es;q=0.9,en;q=0.8';
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 DobleClick/1.0',
        CURLOPT_HTTPHEADER     => $headers,
    ];
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
    } else {
        $opts[CURLOPT_CUSTOMREQUEST] = strtoupper($method);
    }
    $cafile = __DIR__ . '/../config/cacert.pem';
    if (is_file($cafile)) {
        $opts[CURLOPT_CAINFO] = $cafile;
    }
    if ($basicAuth !== null) {
        $opts[CURLOPT_USERPWD] = $basicAuth;
    }
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = $body;
    }

    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $errno !== 0) {
        paypal_log_error("cURL error ($errno) en $method $path: $err");
        throw new ErrorNegocio('No se pudo conectar con la API oficial de PayPal. Intenta de nuevo.');
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        paypal_log_error("Respuesta no JSON ($http) en $method $path: " . substr($raw, 0, 300));
        throw new ErrorNegocio('Respuesta inesperada de PayPal.');
    }

    if ($http < 200 || $http >= 300) {
        $msg = (string)($json['message'] ?? $json['error_description'] ?? 'Error de PayPal');
        $issue = '';
        if (!empty($json['details'][0]['issue'])) {
            $issue = ' [' . $json['details'][0]['issue'] . ']';
        }
        paypal_log_error("HTTP $http en $method $path: $msg$issue | " . substr($raw, 0, 500));
        throw new ErrorNegocio('PayPal rechazó la operación: ' . $msg);
    }

    return $json;
}

function paypal_access_token(): string
{
    if (!paypal_disponible()) {
        throw new ErrorNegocio('PayPal Sandbox no está configurado en config/config.php.');
    }
    $c = paypal_config();
    $clientId = trim((string)$c['client_id']);
    $secret = trim((string)$c['client_secret']);

    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['paypal_oauth']['token']) && !empty($_SESSION['paypal_oauth']['expira']) && $_SESSION['paypal_oauth']['expira'] > time() + 30) {
        return (string)$_SESSION['paypal_oauth']['token'];
    }

    $resp = paypal_request(
        'POST',
        '/v1/oauth2/token',
        ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        'grant_type=client_credentials',
        $clientId . ':' . $secret
    );

    if (empty($resp['access_token'])) {
        throw new ErrorNegocio('No se pudo obtener el token de acceso de PayPal.');
    }
    $token = (string)$resp['access_token'];
    $ttl = max(60, (int)($resp['expires_in'] ?? 300));
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['paypal_oauth'] = ['token' => $token, 'expira' => time() + $ttl];
    }
    return $token;
}

function paypal_crear_orden(float $monto, string $descripcion, string $referenciaInterna, string $payerEmail = ''): array
{
    $token = paypal_access_token();
    $moneda = paypal_moneda();
    $valor = number_format($monto, 2, '.', '');
    $payload = [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => $referenciaInterna,
            'custom_id'    => $referenciaInterna,
            'description'  => mb_substr(preg_replace('/\s+/', ' ', trim($descripcion)), 0, 120),
            'amount'       => [
                'currency_code' => $moneda,
                'value'         => $valor,
            ],
        ]],
        'application_context' => [
            'brand_name'          => 'DobleClick.exe',
            'landing_page'        => 'LOGIN',
            'shipping_preference' => 'NO_SHIPPING',
            'user_action'         => 'PAY_NOW',
        ],
    ];

    $payerEmail = trim($payerEmail);
    if ($payerEmail !== '' && filter_var($payerEmail, FILTER_VALIDATE_EMAIL)) {
        $payload['payer'] = ['email_address' => mb_strtolower($payerEmail)];
    }

    return paypal_request(
        'POST',
        '/v2/checkout/orders',
        [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
            'PayPal-Request-Id: ' . $referenciaInterna . '-' . bin2hex(random_bytes(4)),
        ],
        json_encode($payload)
    );
}

function paypal_capturar_orden(string $orderId): array
{
    $orderId = strtoupper(trim($orderId));
    if (!preg_match('/^[A-Z0-9]{10,40}$/', $orderId)) {
        throw new ErrorNegocio('Identificador de orden de PayPal no válido.');
    }
    $token = paypal_access_token();
    return paypal_request(
        'POST',
        '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture',
        [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
        ],
        '{}'
    );
}
