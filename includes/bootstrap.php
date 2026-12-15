<?php
/**
 * Óptica Tu Visión — Bootstrap
 * Carga todo lo necesario en cada página (raíz, /panel, /api).
 *
 * Uso en páginas raíz:    require_once __DIR__ . '/includes/bootstrap.php';
 * Uso en /panel:          require_once __DIR__ . '/../includes/bootstrap.php';
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/supabase.php';

// --- Idioma (es | en) ---
$langCode = $_SESSION['lang'] ?? 'es';
if (!in_array($langCode, ['es', 'en'], true)) {
    $langCode = 'es';
}
$GLOBALS['lang']   = $langCode;
$GLOBALS['texts']  = require dirname(__DIR__) . '/lang/' . $langCode . '.php';
