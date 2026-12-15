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

// Tailwind: usar copia local si existe (offline), si no el CDN
$twLocal  = dirname(__DIR__) . '/assets/js/tailwindcss.js';
$twSource = file_exists($twLocal) ? asset('js/tailwindcss.js') : 'https://cdn.tailwindcss.com';

// Logo real (adaptado a la paleta del sitio); si no existe, placeholder
$logoFile = dirname(__DIR__) . '/assets/img/logo.png';
$logoUrl  = file_exists($logoFile) ? asset('img/logo.png') : asset('img/logo-placeholder.svg');

$navItems = [
    'home'     => ['url' => BASE_URL . '/index.php',     'label' => t('nav_home')],
    'catalog'  => ['url' => BASE_URL . '/catalogo.php',  'label' => t('nav_catalog')],
    'discounts'=> ['url' => BASE_URL . '/descuentos.php','label' => t('nav_discounts')],
    'contact'  => ['url' => BASE_URL . '/contacto.php',  'label' => t('nav_contact')],
    'about'    => ['url' => BASE_URL . '/nosotros.php',  'label' => t('nav_about')],
];
$langUrl = (function () {
    $newLang = lang_code() === 'es' ? 'en' : 'es';
    $base = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    return $base . '?lang=' . $newLang;
})();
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
    <link rel="canonical" href="<?= SITE_URL . e(strtok($_SERVER['REQUEST_URI'] ?? '/', '?')) ?>">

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

    <!-- Tailwind CSS -->
    <script src="<?= e($twSource) ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy:     '#1E3A5F',
                        navydark: '#16293F',
                        gold:     '#C9A227',
                        golddark: '#A8861E',
                        nude:     '#E8D5C4',
                        nudelight:'#F5EDE4',
                        page:     '#FAF7F2',
                        bluelight:'#2E5E9E',
                    },
                    fontFamily: {
                        display: ['"Playfair Display"', 'Georgia', 'serif'],
                        sans:    ['Montserrat', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body class="bg-page text-navy font-sans antialiased min-h-screen flex flex-col">

<!-- ===== Barra superior (azul marino) ===== -->
<div class="bg-navy text-white text-xs sm:text-sm">
    <div class="max-w-7xl mx-auto px-4 py-2 flex items-center justify-between gap-3">
        <p class="truncate">✨ <?= t('hero_eyebrow') ?></p>
        <div class="flex items-center gap-3 shrink-0">
            <a href="tel:<?= e(preg_replace('/\s+/', '', OPTICA_PHONE)) ?>" class="hover:text-gold transition hidden sm:inline"><?= e(OPTICA_PHONE) ?></a>
            <!-- Selector de idioma ES | EN -->
            <a href="<?= e($langUrl) ?>" class="border border-white/30 rounded-full px-3 py-0.5 hover:bg-white hover:text-navy transition font-semibold" aria-label="<?= t('lang_label') ?>">
                <?= lang_code() === 'es' ? 'EN' : 'ES' ?>
            </a>
        </div>
    </div>
</div>

<!-- ===== Header principal ===== -->
<header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
        <!-- Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-2 shrink-0" aria-label="<?= e(OPTICA_NAME) ?>">
            <img src="<?= e($logoUrl) ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-9 sm:h-11 w-auto">
        </a>

        <!-- Menú de escritorio -->
        <nav class="hidden lg:flex items-center gap-1" aria-label="Principal">
            <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="px-3 py-2 rounded-lg text-sm font-medium transition <?= $activePage === $key ? 'bg-nudelight text-golddark' : 'text-navy hover:bg-nudelight' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Acciones -->
        <div class="flex items-center gap-2">
            <?php if ($user): ?>
                <?php if (has_role('empleado', 'superadmin')): ?>
                    <a href="<?= BASE_URL ?>/panel/index.php" class="hidden sm:inline-flex items-center gap-1 bg-navy text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-navydark transition">
                        <?= t('btn_panel') ?>
                    </a>
                <?php endif; ?>
                <span class="hidden md:inline text-sm text-navy/70 max-w-[140px] truncate">👋 <?= e($user['name']) ?></span>
                <a href="<?= BASE_URL ?>/logout.php" class="text-sm font-semibold text-navy border border-navy/20 px-4 py-2 rounded-lg hover:bg-nudelight transition">
                    <?= t('btn_logout') ?>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="hidden sm:inline-block text-sm font-semibold text-navy border border-navy/20 px-4 py-2 rounded-lg hover:bg-nudelight transition">
                    <?= t('btn_login') ?>
                </a>
                <a href="<?= BASE_URL ?>/registro.php" class="bg-gold text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-golddark transition shadow-sm">
                    <?= t('btn_register') ?>
                </a>
            <?php endif; ?>

            <!-- Botón hamburguesa (solo móvil/tablet) -->
            <button id="btn-menu" type="button" class="lg:hidden p-2 rounded-lg border border-navy/20 hover:bg-nudelight transition"
                    aria-label="Menú" aria-expanded="false" aria-controls="mobile-menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Menú móvil (se despliega) -->
    <nav id="mobile-menu" class="lg:hidden hidden border-t border-nude bg-white" aria-label="Móvil">
        <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col gap-1">
            <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="px-3 py-3 rounded-lg text-sm font-medium transition <?= $activePage === $key ? 'bg-nudelight text-golddark' : 'text-navy hover:bg-nudelight' ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>

<!-- Contenido principal -->
<main class="flex-1">
