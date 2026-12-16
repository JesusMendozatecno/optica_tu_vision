<?php
/**
 * Óptica Tu Visión — Bootstrap
 * Carga dependencias compartidas para los endpoints en /public.
 *
 * Uso: require_once dirname(__DIR__, 2) . '/app/includes/bootstrap.php';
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
