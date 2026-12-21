<?php
/**
 * Óptica Tu Visión — Configuración global
 * Carga el archivo .env y define las constantes del sistema.
 */

// --- Sesión segura ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

// --- Cargar archivo .env ---
// Se guarda en un array global para no depender de putenv() (bloqueado en algunos hostings).
$GLOBALS['OTV_ENV'] = [];
$envPath = dirname(__DIR__, 2) . '/.env';
if (is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // Quitar comillas envolventes
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $GLOBALS['OTV_ENV'][$key] = $value;
        $_ENV[$key] = $value;
        if (getenv($key) === false && function_exists('putenv')) {
            @putenv("$key=$value");
        }
    }
}

/**
 * Lee una variable de entorno con valor por defecto.
 */
function env(string $key, string $default = ''): string
{
    if (isset($GLOBALS['OTV_ENV'][$key]) && $GLOBALS['OTV_ENV'][$key] !== '') {
        return (string) $GLOBALS['OTV_ENV'][$key];
    }
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return $v;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    return $default;
}

// --- Supabase ---
define('SUPABASE_URL',              env('SUPABASE_URL', ''));
define('SUPABASE_PUBLISHABLE_KEY',  env('SUPABASE_PUBLISHABLE_KEY', ''));
define('SUPABASE_ANON_KEY',         env('SUPABASE_ANON_KEY', ''));
define('SUPABASE_SERVICE_KEY', env('SUPABASE_SERVICE_KEY', ''));

// --- Sitio y datos de la óptica (placeholders configurables en .env) ---
define('OPTICA_NAME',       env('OPTICA_NAME', 'Óptica Tu Visión'));
define('OPTICA_WHATSAPP',   env('OPTICA_WHATSAPP', '573138297525')); // formato internacional sin +
define('OPTICA_PHONE',      env('OPTICA_PHONE', '+57 313 829 7525'));
define('OPTICA_ADDRESS',    env('OPTICA_ADDRESS', 'Carrera 78K #33A-48 Sur, Kennedy, Bogotá, Cundinamarca, Colombia'));
define('OPTICA_HOURS',      env('OPTICA_HOURS', 'Lun a Sáb: 8:00 a.m. – 6:00 p.m.'));
define('OPTICA_EMAIL',      env('OPTICA_EMAIL', 'contacto@opticatuvision.com'));
define('OPTICA_INSTAGRAM',  env('OPTICA_INSTAGRAM', '#'));
define('OPTICA_FACEBOOK',   env('OPTICA_FACEBOOK', '#'));

// --- Rutas base (con o sin rewrite interno hacia /public) ---
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (preg_match('#/(panel|api)(/|$)#', $scriptDir)) {
    $rootDir = preg_replace('#/(panel|api)(/.*)?$#', '', $scriptDir);
} else {
    $rootDir = $scriptDir;
}
$rootDir = preg_replace('#/public$#', '', $rootDir);
define('BASE_URL', rtrim($rootDir, '/'));

/** URL operativa del sitio, detectada desde la petición actual. */
function current_site_url(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?$/iD', $host)) {
        $host = 'localhost';
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    $basePath = implode('/', array_map('rawurlencode', explode('/', rawurldecode(BASE_URL))));

    return ($isHttps ? 'https' : 'http') . '://' . $host . $basePath;
}

// La URL del sitio se detecta siempre desde la petición actual (dominio, HTTPS y subcarpeta).
// Así los enlaces, el sitemap y el generador de QR funcionan en local y en producción sin rutas fijas.
define('SITE_URL', current_site_url());

// --- Cambio de idioma (?lang=es | ?lang=en) ---
if (isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'en'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . '/index.php');
    // Evitar bucles: quitar el parámetro lang de la URL de retorno
    $back = preg_replace('/([?&])lang=(es|en)&?/', '$1', $back);
    $back = rtrim($back, '?&');
    header('Location: ' . $back);
    exit;
}
