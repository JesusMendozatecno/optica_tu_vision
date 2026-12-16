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
$envPath = dirname(__DIR__, 2) . '/.env';
if (file_exists($envPath)) {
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
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Lee una variable de entorno con valor por defecto.
 */
function env(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v === false ? $default : $v;
}

// --- Supabase ---
define('SUPABASE_URL',              env('SUPABASE_URL', ''));
define('SUPABASE_PUBLISHABLE_KEY',  env('SUPABASE_PUBLISHABLE_KEY', ''));
define('SUPABASE_ANON_KEY',         env('SUPABASE_ANON_KEY', ''));
define('SUPABASE_SERVICE_KEY', env('SUPABASE_SERVICE_KEY', ''));

// --- Sitio y datos de la óptica (placeholders configurables en .env) ---
define('SITE_URL',          env('SITE_URL', 'http://localhost/proyecto%20francis/optica%20tu%20vision'));
define('OPTICA_NAME',       env('OPTICA_NAME', 'Óptica Tu Visión'));
define('OPTICA_WHATSAPP',   env('OPTICA_WHATSAPP', '573000000000')); // formato internacional sin +
define('OPTICA_PHONE',      env('OPTICA_PHONE', '+57 300 000 0000'));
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
