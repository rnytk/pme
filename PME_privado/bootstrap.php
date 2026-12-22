<?php
declare(strict_types=1);

/**
 * Bootstrap central del proyecto PME Kato-Ki.
 * Resuelve rutas portables (Windows, macOS y Linux) y carga variables desde .env.
 */
if (!defined('PME_PRIVADO_DIR')) {
    define('PME_PRIVADO_DIR', __DIR__);
}
if (!defined('PME_ROOT_DIR')) {
    define('PME_ROOT_DIR', dirname(__DIR__));
}

if (!function_exists('pmeLoadEnv')) {
    function pmeLoadEnv(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if ($key === '') {
                continue;
            }
            if (
                strlen($val) >= 2
                && (($val[0] === '"' && $val[-1] === '"') || ($val[0] === "'" && $val[-1] === "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if (getenv($key) === false) {
                putenv($key . '=' . $val);
                $_ENV[$key] = $val;
            }
        }
    }
}

pmeLoadEnv(PME_ROOT_DIR . '/.env');

if (!function_exists('pmeEnv')) {
    function pmeEnv(string $key, string $default = ''): string
    {
        if (array_key_exists($key, $_ENV)) {
            $val = (string) $_ENV[$key];
            return $val === '' ? $default : $val;
        }
        $val = getenv($key);
        if ($val === false || $val === '') {
            return $default;
        }
        return (string) $val;
    }
}

if (!function_exists('pmeEnvOrEmpty')) {
    function pmeEnvOrEmpty(string $key, string $default = ''): string
    {
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        $val = getenv($key);
        if ($val === false) {
            return $default;
        }
        return (string) $val;
    }
}

if (!function_exists('pmeEnvBool')) {
    function pmeEnvBool(string $key, bool $default): bool
    {
        $raw = pmeEnv($key);
        if ($raw === '') {
            return $default;
        }
        return in_array(strtolower($raw), ['1', 'true', 'yes', 'on'], true);
    }
}

if (!function_exists('pmeResolvePath')) {
    function pmeResolvePath(string $path, string $base = PME_PRIVADO_DIR): string
    {
        if ($path === '') {
            return $base;
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }
        return rtrim($base, '/\\') . '/' . ltrim($path, '/\\');
    }
}

if (!defined('PME_ENV')) {
    define('PME_ENV', pmeEnv('APP_ENV', 'production'));
}

$pmeAppUrl = rtrim(pmeEnv('APP_URL', ''), '/');
$pmeAppParts = $pmeAppUrl !== '' ? parse_url($pmeAppUrl) : false;
$pmeAppScheme = is_array($pmeAppParts) ? strtolower((string) ($pmeAppParts['scheme'] ?? '')) : '';
$pmeAppHostOnly = is_array($pmeAppParts) ? strtolower((string) ($pmeAppParts['host'] ?? '')) : '';
$pmeAppPort = is_array($pmeAppParts) && isset($pmeAppParts['port']) ? ':' . (int) $pmeAppParts['port'] : '';
$pmeAppHost = $pmeAppHostOnly !== '' ? $pmeAppHostOnly . $pmeAppPort : '';
$pmeAppOrigin = ($pmeAppScheme !== '' && $pmeAppHost !== '') ? ($pmeAppScheme . '://' . $pmeAppHost) : '';

if (!defined('PME_APP_SCHEME')) {
    define('PME_APP_SCHEME', $pmeAppScheme);
}
if (!defined('PME_APP_HOST')) {
    define('PME_APP_HOST', $pmeAppHost);
}
if (!defined('PME_APP_ORIGIN')) {
    define('PME_APP_ORIGIN', $pmeAppOrigin);
}

$pmeDefaultDb = 'pme_katoki';
if (pmeEnv('DB_DATABASE') === '' && is_file(PME_PRIVADO_DIR . '/database.php')) {
    $legacyCfg = require PME_PRIVADO_DIR . '/database.php';
    if (is_array($legacyCfg) && !empty($legacyCfg['database'])) {
        $pmeDefaultDb = (string) $legacyCfg['database'];
    }
}
if (!defined('PME_DB_NAME')) {
    define('PME_DB_NAME', pmeEnv('DB_DATABASE', $pmeDefaultDb));
}

$pmeDefaultProdDb = 'pme_katoki_prod';
if (pmeEnv('DB_PROD_DATABASE') === '' && is_file(PME_PRIVADO_DIR . '/database_prod.php')) {
    $legacyProdCfg = require PME_PRIVADO_DIR . '/database_prod.php';
    if (is_array($legacyProdCfg) && !empty($legacyProdCfg['database'])) {
        $pmeDefaultProdDb = (string) $legacyProdCfg['database'];
    }
}
if (!defined('PME_DB_PROD_NAME')) {
    define('PME_DB_PROD_NAME', pmeEnv('DB_PROD_DATABASE', $pmeDefaultProdDb));
}
