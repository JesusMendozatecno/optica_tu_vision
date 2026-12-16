<?php
/**
 * Óptica Tu Visión — robots.txt dinámico
 * Se sirve como /robots.txt mediante rewrite en .htaccess.
 */

require_once dirname(__DIR__) . '/app/includes/config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "User-agent: *\n";
echo "Allow: /\n\n";
echo "Disallow: /panel/\n";
echo "Disallow: /api/\n";
echo "Disallow: /_devlogin\n";
echo "Disallow: /app/\n";
echo "Disallow: /database/\n";
echo "Disallow: /docs/\n";
echo "Disallow: /_test\n\n";
echo "# Sitemap\n";
echo 'Sitemap: ' . SITE_URL . "/sitemap.xml\n";
exit;
