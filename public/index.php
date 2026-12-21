<?php
/**
 * Óptica Tu Visión — Página principal (escaparate publicitario)
 * Muestra productos, promociones y descuentos desde Supabase.
 * Si Supabase no está configurado, no muestra productos de ejemplo.
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';
require_once dirname(__DIR__) . '/app/includes/promo-modal.php';

$pageTitle  = OPTICA_NAME . ' — ' . t('hero_title');
$activePage = 'home';

$ctx = load_catalog_context();

// --- Categorías (con conteo de productos) ---
$allProducts = get_catalog_products([]);
$featured = array_slice($allProducts, 0, 24);
$catCounts   = [];
foreach ($allProducts as $p) {
    $catCounts[$p['cat']] = ($catCounts[$p['cat']] ?? 0) + 1;
}

$categoryImageBySlug = [
    'graduados' => 'graduados.svg',
    'sol' => 'sol.svg',
    'contacto' => 'contacto.svg',
    'accesorios' => 'accesorios.svg',
];
// Fotos reales por categoría (una por panel); si no hay, queda el SVG de categoría
$categoryPhotos = [
    'graduados'  => 'img/categories/cat-graduados.jpg',
    'sol'        => 'img/categories/cat-sol.jpg',
    'contacto'   => 'img/categories/cat-contacto.jpg',
    'accesorios' => 'img/categories/cat-accesorios.jpg',
];
$categoryDescriptionBySlug = [
    'graduados' => 'category_desc_prescription',
    'sol' => 'category_desc_sunglasses',
    'contacto' => 'category_desc_contacts',
    'accesorios' => 'category_desc_accessories',
];
$categories = [
    ['name_es' => 'Lentes con graduación', 'name_en' => 'Prescription glasses', 'slug' => 'graduados',  'count' => $catCounts['graduados']  ?? 6, 'image' => $categoryImageBySlug['graduados']],
    ['name_es' => 'Lentes de sol',        'name_en' => 'Sunglasses',           'slug' => 'sol',        'count' => $catCounts['sol']        ?? 5, 'image' => $categoryImageBySlug['sol']],
    ['name_es' => 'Lentes de contacto',   'name_en' => 'Contact lenses',       'slug' => 'contacto',   'count' => $catCounts['contacto']   ?? 4, 'image' => $categoryImageBySlug['contacto']],
    ['name_es' => 'Accesorios',           'name_en' => 'Accessories',          'slug' => 'accesorios', 'count' => $catCounts['accesorios'] ?? 5, 'image' => $categoryImageBySlug['accesorios']],
];
// Si hay categorías en la BD, usarlas
$dbCategories = fetch_categories();
if ($dbCategories) {
    $categories = array_map(fn($c) => [
        'name_es' => $c['name_es'],
        'name_en' => $c['name_en'],
        'slug'    => $c['slug'],
        'count'   => $catCounts[$c['slug']] ?? 0,
        'image'   => $categoryImageBySlug[$c['slug']] ?? $categoryImageBySlug['graduados'],
    ], $dbCategories);
}
$categoryImageById = [];
foreach ($dbCategories as $category) {
    if (isset($category['id'], $category['slug'])) {
        $categoryImageById[(string) $category['id']] = $categoryImageBySlug[$category['slug']] ?? $categoryImageBySlug['graduados'];
    }
}

// --- Promociones vigentes (Supabase o ejemplo) ---
$promotions = $ctx['promotions'];
if (!$promotions && !supabase_configured()) {
    $promotions = [
        ['title_es' => '30% en lentes de sol seleccionados', 'title_en' => '30% off on selected sunglasses',
         'description_es' => 'Aprovecha antes de que termine el mes.', 'description_en' => 'Hurry before the month ends.',
         'discount_type' => 'percent', 'discount_value' => 30, 'expires_at' => '2026-12-31T23:59:59+00:00', 'image' => 'sol.svg'],
        ['title_es' => '$20.000 de descuento en accesorios', 'title_en' => '$20,000 off on accessories',
         'description_es' => 'Estuches, limpiadores y más.', 'description_en' => 'Cases, cleaners and more.',
         'discount_type' => 'fixed', 'discount_value' => 20000, 'expires_at' => '2027-01-15T23:59:59+00:00', 'image' => 'accesorios.svg'],
    ];
}
$homeCoupons = fetch_home_coupons();

$gallery = [
    ['img' => 'recepcion.jpg',    'key' => 'gallery_reception'],
    ['img' => 'sala.jpg',         'key' => 'gallery_showroom'],
    ['img' => 'cabina.jpg',       'key' => 'gallery_exam'],
    ['img' => 'optometrista.jpg', 'key' => 'gallery_optometrist'],
];
$locationAddress = OPTICA_ADDRESS;
$mapLatitude = 4.6270542;
$mapLongitude = -74.1505214;
$mapCoordinates = $mapLatitude . ',' . $mapLongitude;
$mapQuery = rawurlencode($mapCoordinates);
$mapZoom = 17;
$mapTileCount = 2 ** $mapZoom;
$mapLatitudeRadians = deg2rad($mapLatitude);
$mapTileX = (int) floor(($mapLongitude + 180) / 360 * $mapTileCount);
$mapTileY = (int) floor((1 - asinh(tan($mapLatitudeRadians)) / M_PI) / 2 * $mapTileCount);
$mapTileFractionX = ($mapLongitude + 180) / 360 * $mapTileCount - $mapTileX;
$mapTileFractionY = (1 - asinh(tan($mapLatitudeRadians)) / M_PI) / 2 * $mapTileCount - $mapTileY;
$mapTileOffsetX = (1 + $mapTileFractionX) * 256;
$mapTileOffsetY = (1 + $mapTileFractionY) * 256;
$mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapQuery;
$directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . $mapQuery;

include dirname(__DIR__) . '/app/includes/header.php';
?>

<link rel="stylesheet" href="<?= e(asset('css/showcase-carousel.css') . '?v=' . filemtime(__DIR__ . '/assets/css/showcase-carousel.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/home-photos.css') . '?v=' . filemtime(__DIR__ . '/assets/css/home-photos.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/promo-modal.css') . '?v=' . filemtime(__DIR__ . '/assets/css/promo-modal.css')) ?>">

<?php promo_modal_render(); ?>

<!-- ===== PRIMERA: presentación principal y carrusel de la óptica ===== -->
<section class="home-hero">
    <div class="home-hero-inner">
        <div class="home-hero-copy">
            <span class="home-hero-eyebrow">
                <span aria-hidden="true">★</span>
                <?= e(t('hero_eyebrow')) ?>
            </span>
            <h1 class="home-hero-title font-display">
                <?= e(t('hero_title_lead')) ?>
                <span><?= e(t('hero_title_highlight')) ?></span>
            </h1>
            <p class="home-hero-description"><?= e(t('hero_subtitle')) ?></p>
            <div class="home-hero-actions">
                <a href="<?= BASE_URL ?>/catalogo.php" class="home-hero-button home-hero-button-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H6M10 21h.01M18 21h.01"/>
                    </svg>
                    <?= e(t('btn_see_promo')) ?>
                    <span aria-hidden="true">›</span>
                </a>
                <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener noreferrer" class="home-hero-button home-hero-button-secondary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 11.5a8.4 8.4 0 0 1-12.4 7.4L4 20l1.1-3.4A8.4 8.4 0 1 1 20 11.5Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 8.5c.3-.6.6-.6.9-.6h.4c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4 0 .6l-.5.6c-.2.2-.2.4 0 .6.6 1 1.5 1.8 2.6 2.3.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.3.3.5 0 .5-.2 1-.6 1.3-.5.4-1.1.6-1.8.5-1.1-.2-2.6-.9-4-2.2-1.2-1.1-2-2.5-2.2-3.5-.2-.9.1-1.6.2-2Z"/>
                    </svg>
                    <?= e(t('btn_whatsapp')) ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Carrusel con fotos reales de la óptica -->
    <div class="home-hero-media">
        <div data-store-carousel
             role="region"
             aria-roledescription="carousel"
             aria-label="<?= e(t('gallery_title')) ?>"
             class="home-hero-carousel">
            <?php foreach ($gallery as $index => $photo): ?>
                <figure data-carousel-slide
                        aria-roledescription="slide"
                        aria-label="<?= $index + 1 ?> / <?= count($gallery) ?>"
                        aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>"
                        class="home-hero-slide transition-opacity duration-700 ease-in-out <?= $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' ?>">
                    <img src="<?= e(asset('img/store/' . $photo['img'])) ?>"
                         alt="<?= e(t($photo['key'])) ?> — <?= e(OPTICA_NAME) ?>"
                         loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                    <div class="home-hero-image-shade" aria-hidden="true"></div>
                    <figcaption><?= e(t($photo['key'])) ?></figcaption>
                </figure>
            <?php endforeach; ?>

            <div class="home-hero-photo-label">🏪 <?= e(t('gallery_title')) ?></div>
            <button type="button"
                    data-carousel-previous
                    aria-label="<?= lang_code() === 'en' ? 'Previous photo' : 'Foto anterior' ?>"
                    class="home-hero-arrow home-hero-arrow-previous">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                </svg>
            </button>
            <button type="button"
                    data-carousel-next
                    aria-label="<?= lang_code() === 'en' ? 'Next photo' : 'Foto siguiente' ?>"
                    class="home-hero-arrow home-hero-arrow-next">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                </svg>
            </button>
            <div class="home-hero-indicators" aria-label="<?= e(t('gallery_title')) ?>">
                <?php foreach ($gallery as $index => $photo): ?>
                    <button type="button"
                            data-carousel-indicator="<?= $index ?>"
                            aria-label="<?= e((lang_code() === 'en' ? 'Show photo ' : 'Mostrar foto ') . ($index + 1)) ?>"
                            aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                            class="home-hero-indicator <?= $index === 0 ? 'bg-gold' : 'bg-white/70 hover:bg-white' ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ===== SEGUNDA: productos destacados ===== -->
<section class="featured-showcase">
    <div class="featured-showcase-inner">
        <svg class="featured-showcase-watermark" viewBox="0 0 440 180" fill="none" aria-hidden="true">
            <path d="M22 30h43l17 91c5 27 23 43 50 43h32c28 0 46-16 51-43l14-62h41l14 62c5 27 23 43 51 43h32c27 0 45-16 50-43l17-91h43" stroke="currentColor" stroke-width="20" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <header class="featured-showcase-header">
            <div class="featured-showcase-heading">
                <span class="featured-showcase-icon" aria-hidden="true">
                    <svg viewBox="0 0 64 32" fill="none" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9h4l3 13c.5 2 2 3 4 3h5c2 0 3.5-1 4-3l2-8h8l2 8c.5 2 2 3 4 3h5c2 0 3.5-1 4-3l3-13h4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M25 14c2-3 4-4 7-4s5 1 7 4"/>
                    </svg>
                </span>
                <span class="featured-showcase-divider" aria-hidden="true"></span>
                <div>
                    <h2 class="featured-showcase-title font-display">
                        <?= e(t('featured_title_lead')) ?>
                        <span><?= e(t('featured_title_highlight')) ?></span>
                    </h2>
                    <p><?= e(t('featured_subtitle')) ?></p>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/catalogo.php" class="featured-showcase-link">
                <?= e(t('featured_all')) ?>
                <span aria-hidden="true">›</span>
            </a>
        </header>

        <?php if (!$featured): ?>
            <div class="featured-showcase-empty"><?= e(t('no_results')) ?></div>
        <?php else: ?>
            <div class="featured-showcase-carousel"
                 data-showcase-carousel
                 role="region"
                 aria-roledescription="carousel"
                 aria-label="<?= e(t('featured_title_lead')) ?> <?= e(t('featured_title_highlight')) ?>">
                <div class="featured-showcase-viewport">
                    <div class="featured-showcase-track">
                        <?php foreach ($featured as $p): ?>
                            <div class="featured-showcase-slide"
                                 role="group"
                                 aria-roledescription="slide"
                                 aria-label="<?= e($p['name']) ?>">
                                <?php render_product_card($p, true); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="button"
                        data-showcase-previous
                        aria-label="<?= lang_code() === 'en' ? 'Previous products' : 'Productos anteriores' ?>"
                        class="featured-showcase-arrow featured-showcase-arrow-previous">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
                <button type="button"
                        data-showcase-next
                        aria-label="<?= lang_code() === 'en' ? 'Next products' : 'Productos siguientes' ?>"
                        class="featured-showcase-arrow featured-showcase-arrow-next">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                    </svg>
                </button>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===== TERCERA: categorías de productos ===== -->
<section class="home-categories">
    <div class="home-categories-inner">
        <header class="home-categories-header">
            <span class="home-categories-rule" aria-hidden="true"></span>
            <span class="home-categories-glasses" aria-hidden="true">
                <svg viewBox="0 0 64 32" fill="none" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9h4l3 13c.5 2 2 3 4 3h5c2 0 3.5-1 4-3l2-8h8l2 8c.5 2 2 3 4 3h5c2 0 3.5-1 4-3l3-13h4"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M25 14c2-3 4-4 7-4s5 1 7 4"/>
                </svg>
            </span>
            <span class="home-categories-rule" aria-hidden="true"></span>
            <h2 class="font-display"><?= e(t('categories_title')) ?></h2>
            <p><?= e(t('categories_subtitle')) ?></p>
        </header>

        <div class="home-category-grid">
            <?php foreach ($categories as $c):
                $categoryName = lang_code() === 'en' ? $c['name_en'] : $c['name_es'];
                $descriptionKey = $categoryDescriptionBySlug[$c['slug']] ?? null;
                ?>
                <a href="<?= BASE_URL ?>/catalogo.php?cat=<?= e($c['slug']) ?>" class="home-category-card">
                    <?php $categoryPhoto = $categoryPhotos[$c['slug']] ?? null; ?>
                    <div class="home-category-art<?= $categoryPhoto ? ' home-category-art--photo' : '' ?>">
                        <img src="<?= e(asset($categoryPhoto ?? ('img/products/' . $c['image']))) ?>"
                             alt="<?= e($categoryName) ?>"
                             loading="lazy">
                    </div>
                    <div class="home-category-info">
                        <div>
                            <h3><?= e($categoryName) ?></h3>
                            <p><?= e($descriptionKey ? t($descriptionKey) : ((int) $c['count'] . ' ' . t('category_count_suffix'))) ?></p>
                        </div>
                        <span class="home-category-arrow" aria-hidden="true">→</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== CUARTA: promociones vigentes ===== -->
<?php if ($promotions): ?>
<section class="home-promotions">
    <div class="home-promotions-inner">
        <header class="home-promotions-header">
            <span class="home-promotions-icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 25V17a3 3 0 0 1 3-3h9l17-8v32l-17-8h-9a3 3 0 0 1-3-3Z"/>
                    <path d="m17 30 3 11h7l-4-9M41 16l4-3M42 25h5M41 34l4 3"/>
                </svg>
            </span>
            <div>
                <h2 class="font-display">
                    <?= e(t('promos_title_lead')) ?>
                    <span><?= e(t('promos_title_highlight')) ?></span>
                </h2>
                <p><?= e(t('promos_subtitle')) ?></p>
            </div>
        </header>

        <div class="home-promotion-grid">
            <?php foreach (array_slice($promotions, 0, 4) as $pr):
                $promoTitle = lang_code() === 'en' ? ($pr['title_en'] ?? $pr['title_es']) : $pr['title_es'];
                $promoDescription = lang_code() === 'en'
                    ? ($pr['description_en'] ?? $pr['description_es'] ?? '')
                    : ($pr['description_es'] ?? '');
                $promoImage = $categoryImageById[(string) ($pr['category_id'] ?? '')] ?? ($pr['image'] ?? $categoryImageBySlug['graduados']);
                // Fotos reales por categoría (una por panel); si no hay, queda el SVG de categoría
                $promoPhotos = [
                    'sol.svg'        => 'img/promotions/promo-lentes-sol.jpg',
                    'accesorios.svg' => 'img/promotions/promo-accesorios.jpg',
                ];
                $promoPhoto = $promoPhotos[$promoImage] ?? null;
                $discountAmount = $pr['discount_type'] === 'percent'
                    ? '-' . (0 + $pr['discount_value']) . '%'
                    : '-' . format_cop($pr['discount_value']);
                ?>
                <article class="home-promotion-card">
                    <div class="home-promotion-copy">
                        <div class="home-promotion-discount">
                            <strong><?= e($discountAmount) ?></strong>
                            <span><?= e(t('promo_discount_label')) ?></span>
                        </div>
                        <h3><?= e($promoTitle) ?></h3>
                        <?php if ($promoDescription): ?>
                            <p class="home-promotion-description"><?= e($promoDescription) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($pr['expires_at'])): ?>
                            <p class="home-promotion-expiry">
                                <?= e(t('valid_until')) ?>:
                                <?= e(date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($pr['expires_at']))) ?>
                            </p>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/catalogo.php" class="home-promotion-cta">
                            <?= e(t('promo_cta')) ?>
                            <span aria-hidden="true">➜</span>
                        </a>
                    </div>
                    <div class="home-promotion-art<?= $promoPhoto ? ' home-promotion-art--photo' : '' ?>" aria-hidden="true">
                        <img src="<?= e(asset($promoPhoto ?? ('img/products/' . $promoImage))) ?>" alt="" loading="lazy">
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($homeCoupons): ?>
<section class="home-coupons" aria-labelledby="home-coupons-title">
    <div class="home-coupons-inner">
        <header class="home-coupons-header">
            <span aria-hidden="true">🎟️</span>
            <div>
                <h2 id="home-coupons-title" class="font-display">
                    <?= lang_code() === 'en' ? 'Coupons for you' : 'Cupones para ti' ?>
                </h2>
                <p><?= lang_code() === 'en' ? 'Use these active codes on your next visit.' : 'Usa estos códigos vigentes en tu próxima visita.' ?></p>
            </div>
        </header>
        <div class="home-coupons-grid">
            <?php foreach (array_slice($homeCoupons, 0, 4) as $coupon): ?>
                <article class="home-coupon-card">
                    <span class="home-coupon-label"><?= lang_code() === 'en' ? 'Active coupon' : 'Cupón activo' ?></span>
                    <strong class="home-coupon-code"><?= e($coupon['code']) ?></strong>
                    <span class="home-coupon-value">
                        <?= $coupon['discount_type'] === 'percent'
                            ? '-' . (0 + $coupon['discount_value']) . '%'
                            : '-' . format_cop($coupon['discount_value']) ?>
                    </span>
                    <?php if (!empty($coupon['expires_at'])): ?>
                        <span class="home-coupon-expiry">
                            <?= lang_code() === 'en' ? 'Until' : 'Válido hasta' ?>
                            <?= e(date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($coupon['expires_at']))) ?>
                        </span>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/descuentos.php" class="home-coupon-cta">
                        <?= lang_code() === 'en' ? 'See details' : 'Ver detalles' ?> <span aria-hidden="true">→</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== QUINTA: ubicación de la óptica ===== -->
<section class="home-location">
    <div class="home-location-inner">
        <header class="home-location-header">
            <span class="home-location-pin" aria-hidden="true">
                <svg viewBox="0 0 48 58" fill="none">
                    <path d="M24 55S5 34 5 22a19 19 0 1 1 38 0c0 12-19 33-19 33Z" fill="currentColor"/>
                    <circle cx="24" cy="21" r="7" fill="#F8FAFE"/>
                    <ellipse cx="24" cy="53" rx="17" ry="3" stroke="#D5A014" stroke-width="3"/>
                </svg>
            </span>
            <h2 class="font-display">
                <?= e(t('location_title_lead')) ?>
                <span><?= e(t('location_title_highlight')) ?></span>
            </h2>
        </header>
        <p class="home-location-subtitle"><?= e(t('location_sub')) ?></p>

        <div class="home-location-layout">
            <div class="home-location-card">
                <div class="home-location-card-heading">
                    <span class="home-location-card-pin" aria-hidden="true">
                        <svg viewBox="0 0 48 58" fill="none">
                            <path d="M24 55S5 34 5 22a19 19 0 1 1 38 0c0 12-19 33-19 33Z" fill="currentColor"/>
                            <circle cx="24" cy="21" r="7" fill="#fff"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="font-display"><?= e(t('location_address_label')) ?></h3>
                        <span class="home-location-heading-rule" aria-hidden="true"></span>
                    </div>
                </div>
                <div class="home-location-detail">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v15m6-12v15"/>
                    </svg>
                    <p><?= e($locationAddress) ?></p>
                </div>
                <div class="home-location-detail">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                    </svg>
                    <p><?= e(OPTICA_HOURS) ?></p>
                </div>
                <div class="home-location-actions">
                    <a href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener noreferrer" class="home-location-directions">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M21.7 2.3a1 1 0 0 0-1-.2L2.4 9.2a1 1 0 0 0 .1 1.9l7.2 2.3 2.3 7.2a1 1 0 0 0 1.9.1l7.1-18.3a1 1 0 0 0-.3-1.1ZM12.4 17.1l-1.3-4.2 5.3-5.3-7 4.1-4.2-1.3 13-5.1-5.8 11.8Z"/>
                        </svg>
                        <?= e(t('location_directions')) ?>
                    </a>
                    <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer" class="home-location-open-map">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Z"/>
                            <path fill="#34A853" d="M12 22s-7-7.8-7-13c0-2.6 1.4-4.9 3.5-6.1L12 8.5v13.5Z"/>
                            <path fill="#FBBC04" d="M5 9c0-2.6 1.4-4.9 3.5-6.1l3.5 5.6-7 3.8V9Z"/>
                            <circle cx="12" cy="9" r="2.6" fill="#EA4335"/>
                        </svg>
                        <?= e(t('location_open_map')) ?>
                    </a>
                </div>
                <p class="home-location-hint"><?= e(t('location_directions_hint')) ?></p>
            </div>

            <div class="home-location-map">
                <a class="home-location-map-link" href="<?= e($mapUrl) ?>"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="<?= e(t('location_open_map')) ?>">
                    <div class="home-location-map-tiles" aria-hidden="true"
                         style="left:calc(50% - <?= e(number_format($mapTileOffsetX, 2, '.', '')) ?>px);top:calc(50% - <?= e(number_format($mapTileOffsetY, 2, '.', '')) ?>px)">
                        <?php for ($tileY = $mapTileY - 1; $tileY <= $mapTileY + 1; $tileY++): ?>
                            <?php for ($tileX = $mapTileX - 1; $tileX <= $mapTileX + 1; $tileX++): ?>
                                <img src="https://tile.openstreetmap.org/<?= $mapZoom ?>/<?= $tileX ?>/<?= $tileY ?>.png"
                                     alt="" width="256" height="256" loading="lazy" decoding="async">
                            <?php endfor; ?>
                        <?php endfor; ?>
                    </div>
                    <span class="home-location-map-marker" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M12 22s8-7.5 8-12a8 8 0 1 0-16 0c0 4.5 8 12 8 12Z" fill="currentColor"/>
                            <circle cx="12" cy="10" r="3" fill="#fff"/>
                        </svg>
                    </span>
                </a>
                <div class="home-location-map-attribution">
                    © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== SEXTA: registro y promociones exclusivas ===== -->
<section class="home-signup">
    <div class="home-signup-card">
        <div class="home-signup-art" aria-hidden="true">
            <span></span>
            <img src="<?= e(asset('img/products/graduados.svg')) ?>" alt="" loading="lazy">
        </div>
        <div class="home-signup-content">
            <div class="home-signup-ornament" aria-hidden="true">
                <span></span>
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M25 12a9 9 0 0 0-18 0c0 10-4 10-4 12h26c0-2-4-2-4-12ZM13 28h6"/>
                </svg>
                <span></span>
            </div>
            <h2>
                <?= e(t('cta_title_lead')) ?>
                <span><?= e(t('cta_title_highlight')) ?></span>
            </h2>
            <p><?= e(t('cta_subtitle')) ?></p>
            <a href="<?= BASE_URL ?>/<?= $user ? 'catalogo.php' : 'registro.php' ?>" class="home-signup-button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6"/>
                </svg>
                <span class="home-signup-button-divider" aria-hidden="true"></span>
                <?= e($user ? t('cta_catalog') : t('cta_register')) ?>
                <span aria-hidden="true">›</span>
            </a>
        </div>
        <svg class="home-signup-watermark" viewBox="0 0 440 180" fill="none" aria-hidden="true">
            <path d="M22 30h43l17 91c5 27 23 43 50 43h32c28 0 46-16 51-43l14-62h41l14 62c5 27 23 43 51 43h32c27 0 45-16 50-43l17-91h43" stroke="currentColor" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
</section>

<script src="<?= e(asset('js/showcase-carousel.js') . '?v=' . filemtime(__DIR__ . '/assets/js/showcase-carousel.js')) ?>"></script>
<script src="<?= e(asset('js/promo-modal.js') . '?v=' . filemtime(__DIR__ . '/assets/js/promo-modal.js')) ?>"></script>
<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
