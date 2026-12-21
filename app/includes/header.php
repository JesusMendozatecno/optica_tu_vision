<?php
/**
 * Óptica Tu Visión — Header global (auto-ajustable: móvil + escritorio)
 *
 * Variables opcionales antes de incluir:
 *  - $pageTitle  → título de la página
 *  - $activePage → 'home' | 'catalog' | 'discounts' | 'contact' | 'about'
 *  - $pageDesc   → meta descripción
 */

$pageTitle  = $pageTitle  ?? t('hero_title');
$activePage = $activePage ?? '';
$pageDesc   = $pageDesc   ?? t('hero_subtitle');

$user = current_user();
$tailwindCssPath = dirname(__DIR__, 2) . '/public/assets/css/tailwind.css';
$stylesCssPath = dirname(__DIR__, 2) . '/public/assets/css/styles.css';

// Logo real (adaptado a la paleta del sitio); si no existe, placeholder
$logoFile = dirname(__DIR__, 2) . '/public/assets/img/logo.png';
$logoUrl  = file_exists($logoFile) ? asset('img/logo.png') . '?v=' . filemtime($logoFile) : asset('img/logo-placeholder.svg');

$navItems = [
    'home'     => ['url' => BASE_URL . '/index.php',     'label' => t('nav_home')],
    'catalog'  => ['url' => BASE_URL . '/catalogo.php',  'label' => t('nav_catalog')],
    'discounts'=> ['url' => BASE_URL . '/descuentos.php','label' => t('nav_discounts')],
    'contact'  => ['url' => BASE_URL . '/contacto.php',  'label' => t('nav_contact')],
    'about'    => ['url' => BASE_URL . '/nosotros.php',  'label' => t('nav_about')],
];
$visibleNavItems = $user ? $navItems : ['home' => $navItems['home'], 'catalog' => $navItems['catalog']];
$langUrl = (function () {
    $newLang = lang_code() === 'es' ? 'en' : 'es';
    $base = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    return $base . '?lang=' . $newLang;
})();
$requestPath = rawurldecode(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
$basePath = rawurldecode(BASE_URL);
if ($basePath !== '' && strpos($requestPath, $basePath) === 0) {
    $requestPath = substr($requestPath, strlen($basePath));
}
$canonicalPath = '/' . ltrim($requestPath, '/');
$canonicalPath = implode('/', array_map('rawurlencode', explode('/', $canonicalPath)));
$canonicalUrl = rtrim(SITE_URL, '/') . $canonicalPath;
?>
<!DOCTYPE html>
<html lang="<?= e(lang_code()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(OPTICA_NAME) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">

    <!-- Open Graph (compartir en WhatsApp / redes) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?> · <?= e(OPTICA_NAME) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:image" content="<?= asset('img/og-cover.svg') ?>">
    <meta property="og:url" content="<?= SITE_URL ?>/">
    <meta name="twitter:card" content="summary_large_image">

    <!-- URL canónica (SEO) -->
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <!-- Datos estructurados: negocio local (SEO / Google) -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Optician",
      "name": <?= json_encode(OPTICA_NAME, JSON_UNESCAPED_UNICODE) ?>,
      "url": <?= json_encode(SITE_URL) ?>,
      "image": <?= json_encode(asset('img/og-cover.svg')) ?>,
      "telephone": <?= json_encode(OPTICA_PHONE, JSON_UNESCAPED_UNICODE) ?>,
      "email": <?= json_encode(OPTICA_EMAIL) ?>,
      "priceRange": "$$",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": <?= json_encode(OPTICA_ADDRESS, JSON_UNESCAPED_UNICODE) ?>,
        "addressCountry": "CO"
      },
      "openingHours": <?= json_encode(OPTICA_HOURS, JSON_UNESCAPED_UNICODE) ?>,
      "sameAs": [
        <?= json_encode(OPTICA_INSTAGRAM) ?>,
        <?= json_encode(OPTICA_FACEBOOK) ?>
      ]
    }
    </script>

    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">

    <!-- Tipografías: Playfair Display (títulos) + Montserrat (texto) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <?php $cssVersion = max((int) @filemtime($tailwindCssPath), (int) @filemtime($stylesCssPath), (int) @filemtime(__FILE__)); ?>
    <link rel="stylesheet" href="<?= e(asset('css/tailwind.css') . '?v=' . $cssVersion) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/styles.css') . '?v=' . $cssVersion) ?>">
</head>
<body class="bg-page text-navy font-sans antialiased min-h-screen flex flex-col <?= $activePage === 'home' ? 'home-page' : '' ?>">

<!-- ===== Header principal unificado ===== -->
<header class="site-header bg-navy text-white shadow-sm sticky top-0 z-40">
    <div class="site-header-inner">
        <!-- Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="site-header-brand" aria-label="<?= e(OPTICA_NAME) ?>">
            <img src="<?= e($logoUrl) ?>" alt="<?= e(OPTICA_NAME) ?>" class="site-header-logo">
        </a>

        <!-- Menú de escritorio (centrado en la página: columna central del grid) -->
        <nav class="hidden xl:flex items-center justify-center gap-3" aria-label="Principal">
            <?php foreach ($visibleNavItems as $key => $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="text-sm font-medium whitespace-nowrap transition <?= $activePage === $key ? 'text-gold font-semibold border-b-2 border-gold pb-2' : 'text-white hover:text-gold' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Contacto, idioma y acciones -->
        <div class="flex items-center gap-1 sm:gap-2 shrink-0 justify-end">
            <a href="tel:<?= e(preg_replace('/\s+/', '', OPTICA_PHONE)) ?>"
               aria-label="Llamar a <?= e(OPTICA_PHONE) ?>"
               class="hidden sm:inline-flex items-center gap-1 text-sm font-medium hover:text-gold transition whitespace-nowrap">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 0 1 2-2h3.3a1 1 0 0 1 1 .8l.7 3.2a1 1 0 0 1-.5 1.1L7.4 9.5a11 11 0 0 0 7.1 7.1l1.4-2.1a1 1 0 0 1 1.1-.5l3.2.7a1 1 0 0 1 .8 1V19a2 2 0 0 1-2 2h-1C9.2 21 3 14.8 3 7V5Z"/>
                </svg>
                <span class="hidden lg:inline"><?= e(OPTICA_PHONE) ?></span>
            </a>
            <a href="<?= e($langUrl) ?>"
               class="border border-white/40 rounded-full px-2 py-0.5 leading-5 hover:bg-white hover:text-navy transition font-semibold text-xs sm:text-sm"
               aria-label="<?= t('lang_label') ?>">
                <?= lang_code() === 'es' ? 'EN' : 'ES' ?>
            </a>

            <?php if ($user): ?>
                <?php if (has_role('empleado', 'superadmin')): ?>
                    <a href="<?= BASE_URL ?>/panel/index.php" class="hidden xl:inline-flex items-center gap-1 border border-white/40 bg-white/10 text-white text-sm font-semibold px-3 py-2 rounded-lg hover:bg-white hover:text-navy transition whitespace-nowrap">
                        <?= t('btn_panel') ?>
                    </a>
                <?php endif; ?>
                <!-- Saludo oculto: estorba el centrado del menú en pantallas anchas -->
                <span class="hidden text-sm text-white/80 max-w-[140px] truncate" aria-hidden="true">👋 <?= e($user['name']) ?></span>
                <a href="<?= BASE_URL ?>/logout.php" class="hidden xl:inline-flex text-sm font-semibold text-white border border-white/40 px-3 py-2 rounded-lg hover:bg-white hover:text-navy transition whitespace-nowrap">
                    <?= t('btn_logout') ?>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="hidden xl:inline-flex items-center justify-center text-sm font-semibold text-white border border-white/60 px-6 py-2.5 rounded-lg hover:bg-white hover:text-navy transition whitespace-nowrap">
                    <?= t('btn_login') ?>
                </a>
                <a href="<?= BASE_URL ?>/registro.php" class="inline-flex items-center justify-center bg-gold text-white text-[11px] sm:text-sm font-semibold px-2 sm:px-4 xl:px-6 py-2 sm:py-2.5 rounded-lg hover:bg-golddark transition shadow-sm whitespace-nowrap">
                    <?= t('btn_register') ?>
                </a>
            <?php endif; ?>

            <!-- Botón hamburguesa (solo móvil/tablet) -->
            <button id="btn-menu" type="button" class="xl:hidden p-1 sm:p-2 rounded-lg border border-white/40 text-white hover:bg-white/10 transition"
                    aria-label="Menú" aria-expanded="false" aria-controls="mobile-menu">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Menú móvil (se despliega) -->
    <nav id="mobile-menu" class="xl:hidden hidden border-t border-white/20 bg-navy" aria-label="Móvil">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col gap-1">
            <?php foreach ($visibleNavItems as $key => $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="px-3 py-3 rounded-lg text-sm font-medium transition <?= $activePage === $key ? 'bg-white/10 text-gold' : 'text-white hover:bg-white/10 hover:text-gold' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($user): ?>
                <?php if (has_role('empleado', 'superadmin')): ?>
                    <a href="<?= BASE_URL ?>/panel/index.php" class="px-3 py-3 rounded-lg text-sm font-medium text-white hover:bg-white/10 hover:text-gold transition">
                        <?= t('btn_panel') ?>
                    </a>
                <?php endif; ?>
                <span class="px-3 py-2 text-sm text-white/70">👋 <?= e($user['name']) ?></span>
                <a href="<?= BASE_URL ?>/logout.php" class="px-3 py-3 rounded-lg text-sm font-medium text-white hover:bg-white/10 hover:text-gold transition">
                    <?= t('btn_logout') ?>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="px-3 py-3 rounded-lg text-sm font-medium text-white hover:bg-white/10 hover:text-gold transition">
                    <?= t('btn_login') ?>
                </a>
            <?php endif; ?>
            <a href="tel:<?= e(preg_replace('/\s+/', '', OPTICA_PHONE)) ?>" class="sm:hidden flex items-center gap-2 px-3 py-3 rounded-lg text-sm font-medium text-white hover:bg-white/10 hover:text-gold transition">
                <?= e(OPTICA_PHONE) ?>
            </a>
        </div>
    </nav>
</header>

<!-- Contenido principal -->
<main class="flex-1">
