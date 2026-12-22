<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/oidc70.php';

ini_set('display_errors', PME_ENV === 'local' ? '1' : '0');

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self' https://login.microsoftonline.com; frame-ancestors 'none'; base-uri 'none'");

// Control de acceso por red interna.
// No confiar en encabezados de IP reenviados.
function pmeIpPermitida70(string $ip, string $reglasCsv): bool
{
    if ($ip === '') {
        return false;
    }
    $reglas = array_filter(array_map('trim', explode(',', $reglasCsv)), static fn(string $v): bool => $v !== '');
    foreach ($reglas as $regla) {
        if ($regla === '*' || $ip === $regla) {
            return true;
        }
        if (str_ends_with($regla, '.*')) {
            $prefijo = substr($regla, 0, -1);
            if (
                filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
                && str_starts_with($ip, $prefijo)
                && !in_array($ip, [$prefijo . '0', $prefijo . '1', $prefijo . '255'], true)
            ) {
                return true;
            }
        }
    }
    return false;
}

$ipPme70 = $_SERVER['REMOTE_ADDR'] ?? '';
$allowedIps = pmeEnv('PME_ALLOWED_IPS', '127.0.0.1,::1');
if (PME_ENV === 'local') {
    $allowedIps .= ',127.0.0.1,::1';
}
$ipPermitida70 = pmeIpPermitida70($ipPme70, $allowedIps);

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$defaultRequireHttps = PME_APP_SCHEME !== '' ? (PME_APP_SCHEME === 'https') : (PME_ENV !== 'local');
$requireHttps = pmeEnvBool('PME_REQUIRE_HTTPS', $defaultRequireHttps);

$rawHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$hostSinPuerto = explode(':', $rawHost)[0];
$allowedHostsRaw = pmeEnv('PME_ALLOWED_HOST', PME_APP_HOST);
$allowedHosts = array_filter(array_map('trim', explode(',', strtolower($allowedHostsRaw))), static fn(string $v): bool => $v !== '');

$hostPermitido = PME_ENV === 'local'
    ? in_array($hostSinPuerto, $allowedHosts, true)
    : ($rawHost !== '' && in_array($rawHost, $allowedHosts, true));

if (
    !$ipPermitida70
    || ($requireHttps && !$isHttps)
    || !$hostPermitido
) {
    http_response_code(403);
    exit('Acceso restringido.');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_name('PMEENTRA70');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/auth/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

function e70(string $s): string {
    return htmlspecialchars(
        $s,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function page70(string $body): never {
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PME Kato-Ki</title><style>body{background:#101824;color:#eef5ff;font:16px system-ui,sans-serif;min-height:100vh;margin:0;display:grid;place-items:center}main{box-sizing:border-box;width:min(92vw,460px);padding:32px;background:#172231;border:1px solid #354456;border-radius:16px}h1{font-size:24px}p{line-height:1.5;color:#bdc9da}button{background:#46c9a0;color:#09251e;border:0;border-radius:8px;padding:13px 18px;font:inherit;font-weight:600;cursor:pointer;width:100%}small{color:#9eafc4}</style><main><h1>Cooperativa Kato-Ki R.L.</h1><p>PME Gerencial · Prueba institucional</p>'.$body.'</main></html>';
    exit;
}

function back70(): never {
    header('Location: /auth/index.php', true, 303);
    exit;
}

function fail70(): never {
    unset($_SESSION['flow'], $_SESSION['identity']);
    $_SESSION['failure'] = true;
    back70();
}
