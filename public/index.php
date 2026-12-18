<?php
/**
 * Óptica Tu Visión — Página principal (escaparate publicitario)
 * Muestra productos, promociones y descuentos desde Supabase.
 * Si Supabase no está configurado, muestra datos de ejemplo.
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';
require_once dirname(__DIR__) . '/app/includes/promo-modal.php';

$pageTitle  = OPTICA_NAME . ' — ' . t('hero_title');
$activePage = 'home';

$ctx = load_catalog_context();

// --- 8 productos destacados (Supabase o demo sin .env) ---
$featured = get_catalog_products(['featured' => true, 'limit' => 8]);

// --- Categorías (con conteo de productos) ---
$allProducts = get_catalog_products([]);
$catCounts   = [];
foreach ($allProducts as $p) {
    $catCounts[$p['cat']] = ($catCounts[$p['cat']] ?? 0) + 1;
}

$categories = [
    ['icon' => '👓', 'name_es' => 'Lentes con graduación', 'name_en' => 'Prescription glasses', 'slug' => 'graduados',  'count' => $catCounts['graduados']  ?? 6],
    ['icon' => '🕶️', 'name_es' => 'Lentes de sol',        'name_en' => 'Sunglasses',           'slug' => 'sol',        'count' => $catCounts['sol']        ?? 5],
    ['icon' => '👁️', 'name_es' => 'Lentes de contacto',   'name_en' => 'Contact lenses',       'slug' => 'contacto',   'count' => $catCounts['contacto']   ?? 4],
    ['icon' => '🧰', 'name_es' => 'Accesorios',           'name_en' => 'Accessories',          'slug' => 'accesorios', 'count' => $catCounts['accesorios'] ?? 5],
];
// Si hay categorías en la BD, usarlas
$dbCategories = fetch_categories();
if ($dbCategories) {
    $categories = array_map(fn($c) => [
        'icon'    => $c['icon'] ?? '🗂️',
        'name_es' => $c['name_es'],
        'name_en' => $c['name_en'],
        'slug'    => $c['slug'],
        'count'   => $catCounts[$c['slug']] ?? 0,
    ], $dbCategories);
}

// --- Promociones vigentes (Supabase o ejemplo) ---
$promotions = $ctx['promotions'];
if (!$promotions) {
    $promotions = [
        ['title_es' => '30% en lentes de sol seleccionados', 'title_en' => '30% off on selected sunglasses',
         'description_es' => 'Aprovecha antes de que termine el mes.', 'description_en' => 'Hurry before the month ends.',
         'discount_type' => 'percent', 'discount_value' => 30, 'expires_at' => '2026-12-31T23:59:59+00:00'],
        ['title_es' => '$20.000 de descuento en accesorios', 'title_en' => '$20,000 off on accessories',
         'description_es' => 'Estuches, limpiadores y más.', 'description_en' => 'Cases, cleaners and more.',
         'discount_type' => 'fixed', 'discount_value' => 20000, 'expires_at' => '2027-01-15T23:59:59+00:00'],
    ];
}

$gallery = [
    ['img' => 'recepcion.jpg',    'key' => 'gallery_reception'],
    ['img' => 'sala.jpg',         'key' => 'gallery_showroom'],
    ['img' => 'cabina.jpg',       'key' => 'gallery_exam'],
    ['img' => 'optometrista.jpg', 'key' => 'gallery_optometrist'],
];
$locationAddress = OPTICA_ADDRESS;
$mapQuery = rawurlencode($locationAddress);
$mapEmbedUrl = 'https://maps.google.com/maps?q=' . $mapQuery . '&z=17&output=embed';
$mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapQuery;
$directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . $mapQuery;

include dirname(__DIR__) . '/app/includes/header.php';
?>

<link rel="stylesheet" href="<?= e(asset('css/promo-modal.css') . '?v=' . filemtime(__DIR__ . '/assets/css/promo-modal.css')) ?>">

<?php promo_modal_render(); ?>

<!-- ===== HERO publicitario (auto-ajustable) ===== -->
<section class="hero-gradient overflow-hidden">
    <div class="grid lg:grid-cols-2 items-stretch">
        <div class="flex items-center justify-center px-4 py-14 sm:py-20">
            <div class="w-full max-w-2xl text-center lg:text-left">
                <span class="inline-block bg-navy text-white text-xs sm:text-sm font-semibold tracking-wider uppercase px-4 py-1.5 rounded-full">
                    ✨ <?= t('hero_eyebrow') ?>
                </span>
                <h1 class="title-fluid font-display font-bold text-navy mt-5">
                    <?= t('hero_title') ?>
                </h1>
                <div class="gold-rule mt-5 mx-auto lg:mx-0"></div>
                <p class="subtitle-fluid text-navy/70 mt-5 max-w-xl mx-auto lg:mx-0">
                    <?= t('hero_subtitle') ?>
                </p>
                <div class="flex flex-wrap gap-3 justify-center lg:justify-start mt-8">
                    <a href="<?= BASE_URL ?>/catalogo.php" class="bg-gold text-white font-semibold px-7 py-3.5 rounded-xl hover:bg-golddark transition shadow-lg">
                        👉 <?= t('btn_see_promo') ?>
                    </a>
                    <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="bg-navy text-white font-semibold px-7 py-3.5 rounded-xl hover:bg-navydark transition shadow-lg">
                        💬 <?= t('btn_whatsapp') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Carrusel con fotos reales de la óptica -->
        <div class="relative min-h-[300px] sm:min-h-[420px] lg:min-h-[520px]">
            <div data-store-carousel
                 role="region"
                 aria-roledescription="carousel"
                 aria-label="<?= e(t('gallery_title')) ?>"
                 class="absolute inset-0 overflow-hidden">
                <?php foreach ($gallery as $index => $photo): ?>
                    <figure data-carousel-slide
                            aria-roledescription="slide"
                            aria-label="<?= $index + 1 ?> / <?= count($gallery) ?>"
                            aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>"
                            class="absolute inset-0 transition-opacity duration-700 ease-in-out <?= $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' ?>">
                        <img src="<?= asset('img/store/' . $photo['img']) ?>"
                             alt="<?= e(t($photo['key'])) ?> — <?= e(OPTICA_NAME) ?>"
                             loading="eager"
                             class="h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-navy/80 via-navy/10 to-transparent pointer-events-none"></div>
                        <figcaption class="absolute inset-x-0 bottom-0 p-5 sm:p-6 text-white font-semibold text-base sm:text-lg">
                            <?= e(t($photo['key'])) ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>

                <button type="button"
                        data-carousel-previous
                        aria-label="<?= lang_code() === 'en' ? 'Previous photo' : 'Foto anterior' ?>"
                        class="absolute left-3 top-1/2 z-20 -translate-y-1/2 rounded-full bg-navy/70 p-2.5 text-white hover:bg-navy transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
                <button type="button"
                        data-carousel-next
                        aria-label="<?= lang_code() === 'en' ? 'Next photo' : 'Foto siguiente' ?>"
                        class="absolute right-3 top-1/2 z-20 -translate-y-1/2 rounded-full bg-navy/70 p-2.5 text-white hover:bg-navy transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                    </svg>
                </button>

                <div class="absolute bottom-3 right-4 z-20 flex gap-2" aria-label="<?= e(t('gallery_title')) ?>">
                    <?php foreach ($gallery as $index => $photo): ?>
                        <button type="button"
                                data-carousel-indicator="<?= $index ?>"
                                aria-label="<?= e((lang_code() === 'en' ? 'Show photo ' : 'Mostrar foto ') . ($index + 1)) ?>"
                                aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                                class="h-2.5 w-2.5 rounded-full transition <?= $index === 0 ? 'bg-gold' : 'bg-white/70 hover:bg-white' ?>"></button>
                    <?php endforeach; ?>
                </div>

                <div class="absolute left-5 top-5 z-20 badge-discount text-sm sm:text-base px-4 py-2 rounded-full">
                    🏪 <?= e(t('gallery_title')) ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== 8 productos destacados ===== -->
<section class="max-w-7xl mx-auto px-4 py-12 sm:py-16">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-navy">⭐ <?= t('featured_title') ?></h2>
            <div class="gold-rule mt-3"></div>
        </div>
        <a href="<?= BASE_URL ?>/catalogo.php" class="text-golddark font-semibold hover:underline">
            <?= t('featured_all') ?> →
        </a>
    </div>

    <?php if (!$featured): ?>
        <div class="bg-white rounded-2xl border border-nude p-8 text-center text-navy/60">
            <?= t('no_results') ?>
        </div>
    <?php else: ?>
        <!-- Grid auto-ajustable: 1 col móvil → 2 tablet → 4 escritorio -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
            <?php foreach ($featured as $p) {
                render_product_card($p);
            } ?>
        </div>
    <?php endif; ?>
</section>

<!-- ===== Categorías ===== -->
<section class="bg-white border-t border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-12 sm:py-16">
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-navy text-center">🗂️ <?= t('categories_title') ?></h2>
        <div class="gold-rule mt-3 mx-auto"></div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mt-8">
            <?php foreach ($categories as $c): ?>
                <a href="<?= BASE_URL ?>/catalogo.php?cat=<?= e($c['slug']) ?>"
                   class="rounded-2xl p-6 text-center border transition group"
                   style="background:#FAF7F2;border-color:#E8D5C4"
                   onmouseover="this.style.borderColor='#C9A227';this.style.boxShadow='0 10px 25px -12px rgba(30,58,95,.35)'"
                   onmouseout="this.style.borderColor='#E8D5C4';this.style.boxShadow='none'">
                    <span class="text-4xl sm:text-5xl block group-hover:scale-110 transition-transform"><?= $c['icon'] ?></span>
                    <h3 class="font-semibold text-navy mt-3 text-sm sm:text-base"><?= e(lang_code() === 'en' ? $c['name_en'] : $c['name_es']) ?></h3>
                    <p class="text-xs mt-1" style="color:rgba(30,58,95,.5)"><?= (int) $c['count'] ?> <?= t('nav_catalog') ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== Promociones vigentes ===== -->
<section class="max-w-7xl mx-auto px-4 py-12 sm:py-16">
    <h2 class="font-display text-2xl sm:text-3xl font-bold text-navy text-center">🎉 <?= t('promos_title') ?></h2>
    <div class="gold-rule mt-3 mx-auto"></div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
        <?php foreach (array_slice($promotions, 0, 4) as $pr): ?>
            <div class="rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden"
                 style="background:linear-gradient(135deg,#1E3A5F 0%,#2E5E9E 100%)">
                <div class="absolute -right-6 -top-6 w-32 h-32 rounded-full" style="background:rgba(201,162,39,.3)"></div>
                <span class="font-display font-bold" style="font-size:clamp(1.8rem,4vw,2.5rem)">
                    <?= $pr['discount_type'] === 'percent'
                        ? '-' . (0 + $pr['discount_value']) . '%'
                        : '-' . format_cop($pr['discount_value']) ?>
                </span>
                <h3 class="font-display text-lg sm:text-xl font-semibold mt-3">
                    <?= e(lang_code() === 'en' ? ($pr['title_en'] ?? $pr['title_es']) : $pr['title_es']) ?>
                </h3>
                <?php $desc = lang_code() === 'en' ? ($pr['description_en'] ?? $pr['description_es'] ?? '') : ($pr['description_es'] ?? ''); ?>
                <?php if ($desc): ?>
                    <p class="text-white/80 text-sm mt-1"><?= e($desc) ?></p>
                <?php endif; ?>
                <p class="text-xs mt-3" style="color:rgba(255,255,255,.6)">
                    🕐 <?= t('valid_until') ?>: <?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($pr['expires_at'])) ?>
                </p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== Ubicación de la óptica ===== -->
<section class="bg-white border-t border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-12 sm:py-16">
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-navy text-center">📍 <?= t('location_title') ?></h2>
        <div class="gold-rule mt-3 mx-auto"></div>
        <p class="text-center text-navy/60 mt-4 max-w-2xl mx-auto text-sm sm:text-base"><?= t('location_sub') ?></p>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8 items-center mt-8">
            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-nude bg-page p-6 sm:p-8">
                    <div class="w-12 h-12 rounded-full bg-nudelight flex items-center justify-center text-2xl mb-4" aria-hidden="true">📍</div>
                    <h3 class="font-display text-xl font-semibold text-navy"><?= t('location_address_label') ?></h3>
                    <p class="text-navy/70 leading-relaxed mt-2"><?= e($locationAddress) ?></p>
                    <p class="text-sm text-navy/60 mt-4"><?= e(OPTICA_HOURS) ?></p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 mt-5">
                    <a href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 bg-gold text-white font-semibold px-5 py-3 rounded-xl hover:bg-golddark transition shadow-sm">
                        🧭 <?= t('location_directions') ?>
                    </a>
                    <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center border border-navy/20 text-navy font-semibold px-5 py-3 rounded-xl hover:bg-nudelight transition">
                        <?= t('location_open_map') ?>
                    </a>
                </div>
                <p class="text-xs text-navy/50 mt-3"><?= t('location_directions_hint') ?></p>
            </div>

            <div class="lg:col-span-3 overflow-hidden rounded-2xl shadow-xl border border-nude">
                <iframe src="<?= e($mapEmbedUrl) ?>"
                        title="<?= e(t('location_map_title')) ?>"
                        class="block w-full h-[320px] sm:h-[380px] lg:h-[420px] border-0"
                        loading="lazy"
                        allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

<!-- ===== CTA WhatsApp ===== -->
<section class="max-w-7xl mx-auto px-4 pb-14">
    <div class="rounded-3xl text-white text-center px-6 py-10 sm:py-12 shadow-xl relative overflow-hidden" style="background:linear-gradient(135deg,#C9A227,#A8861E)">
        <div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle at 20% 50%, #fff 2px, transparent 2px);background-size:26px 26px"></div>
        <h2 class="font-display text-2xl sm:text-3xl font-bold relative">¿Listo para ahorrar en tus lentes? 👓</h2>
        <p class="mt-3 relative max-w-2xl mx-auto" style="color:rgba(255,255,255,.9)">Escríbenos y te asesoramos con las mejores promociones vigentes.</p>
        <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
           class="inline-block mt-6 bg-navy text-white font-semibold px-8 py-4 rounded-xl hover:bg-navydark transition relative shadow-lg">
            💬 <?= t('btn_whatsapp') ?>
        </a>
    </div>
</section>

<script src="<?= e(asset('js/promo-modal.js') . '?v=' . filemtime(__DIR__ . '/assets/js/promo-modal.js')) ?>"></script>
<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
