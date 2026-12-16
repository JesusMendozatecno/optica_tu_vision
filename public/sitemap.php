<?php
/**
 * Óptica Tu Visión — Sitemap XML dinámico
 * Se sirve como /sitemap.xml mediante rewrite en .htaccess.
 * Incluye páginas estáticas + productos y categorías activos (Supabase).
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';

header('Content-Type: application/xml; charset=utf-8');

$baseUrl = SITE_URL;
$now     = date('c');

/** Escapa para XML. */
function xml_e(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$urls = [];

// --- Páginas estáticas (prioridad por importancia) ---
$staticPages = [
    ['/index.php',         '1.0', 'daily'],
    ['/catalogo.php',      '0.9', 'daily'],
    ['/registro.php',      '0.8', 'weekly'],
    ['/login.php',         '0.4', 'monthly'],
    ['/contacto.php',      '0.7', 'monthly'],
    ['/nosotros.php',      '0.6', 'monthly'],
    ['/privacidad.php',    '0.3', 'yearly'],
    ['/descuentos.php',    '0.7', 'weekly'],
    ['/qr.php',            '0.3', 'yearly'],
];
foreach ($staticPages as [$path, $priority, $freq]) {
    $urls[] = ['loc' => $baseUrl . $path, 'priority' => $priority, 'freq' => $freq];
}

// --- Productos activos (Supabase) ---
if (supabase_configured()) {
    foreach (get_catalog_products([]) as $p) {
        $urls[] = [
            'loc'      => $baseUrl . '/producto.php?id=' . $p['id'],
            'priority' => $p['has_discount'] ? '0.9' : '0.8',
            'freq'     => 'weekly',
        ];
    }

    // Categorías del catálogo
    foreach (fetch_categories() as $c) {
        $urls[] = [
            'loc'      => $baseUrl . '/catalogo.php?cat=' . rawurlencode($c['slug']),
            'priority' => '0.6',
            'freq'     => 'weekly',
        ];
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . xml_e($u['loc']) . "</loc>\n";
    echo '    <lastmod>' . $now . "</lastmod>\n";
    echo '    <changefreq>' . $u['freq'] . "</changefreq>\n";
    echo '    <priority>' . $u['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
exit;
