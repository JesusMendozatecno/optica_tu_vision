<?php
/**
 * Óptica Tu Visión — Página principal (escaparate publicitario)
 * Fase 1: estructura con datos de ejemplo. Fase 5: se conecta a Supabase.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle  = OPTICA_NAME . ' — ' . t('hero_title');
$activePage = 'home';

// --- 8 productos destacados (datos de ejemplo por ahora) ---
$featured = [
    ['id' => 1,  'name' => 'Armazón Clásico Dorado',   'brand' => 'VistaLuxe',  'cat' => 'graduados', 'price' => 189000, 'sale' => 149000, 'rating' => 4.8, 'reviews' => 24],
    ['id' => 2,  'name' => 'Lente Solar Aviador',      'brand' => 'SolarPro',   'cat' => 'sol',       'price' => 159000, 'sale' => 119000, 'rating' => 4.9, 'reviews' => 41],
    ['id' => 3,  'name' => 'Armazón Ultraliviano',     'brand' => 'AirFlex',    'cat' => 'graduados', 'price' => 210000, 'sale' => null,   'rating' => 4.6, 'reviews' => 12],
    ['id' => 4,  'name' => 'Contacto Mensual Pro',     'brand' => 'ClearEye',   'cat' => 'contacto',  'price' => 95000,  'sale' => 79000,  'rating' => 4.7, 'reviews' => 33],
    ['id' => 5,  'name' => 'Lente Polarizado Urbano',  'brand' => 'UrbanShade', 'cat' => 'sol',       'price' => 175000, 'sale' => 139000, 'rating' => 4.5, 'reviews' => 18],
    ['id' => 6,  'name' => 'Estuche Premium Dorado',   'brand' => 'VistaLuxe',  'cat' => 'accesorios', 'price' => 45000, 'sale' => 32000,  'rating' => 4.9, 'reviews' => 56],
    ['id' => 7,  'name' => 'Armazón Clásico Azul',     'brand' => 'VistaLuxe',  'cat' => 'graduados', 'price' => 165000, 'sale' => null,   'rating' => 4.4, 'reviews' => 9],
    ['id' => 8,  'name' => 'Kit de Contacto Semanal',  'brand' => 'ClearEye',   'cat' => 'contacto',  'price' => 120000, 'sale' => 98000,  'rating' => 4.8, 'reviews' => 27],
];

$categories = [
    ['icon' => '👓', 'name_es' => 'Lentes con graduación', 'name_en' => 'Prescription glasses', 'slug' => 'graduados', 'count' => 6],
    ['icon' => '🕶️', 'name_es' => 'Lentes de sol',        'name_en' => 'Sunglasses',           'slug' => 'sol',       'count' => 5],
    ['icon' => '👁️', 'name_es' => 'Lentes de contacto',   'name_en' => 'Contact lenses',       'slug' => 'contacto',  'count' => 4],
    ['icon' => '🧰', 'name_es' => 'Accesorios',           'name_en' => 'Accessories',          'slug' => 'accesorios','count' => 5],
];

$promotions = [
    ['title_es' => '30% en lentes de sol seleccionados', 'title_en' => '30% off on selected sunglasses',
     'desc_es' => 'Aprovecha antes de que termine el mes.', 'desc_en' => 'Hurry before the month ends.',
     'type' => 'percent', 'value' => 30, 'until' => '2026-12-31'],
    ['title_es' => '$20.000 de descuento en accesorios', 'title_en' => '$20,000 off on accessories',
     'desc_es' => 'Estuches, limpiadores y más.', 'desc_en' => 'Cases, cleaners and more.',
     'type' => 'fixed', 'value' => 20000, 'until' => '2027-01-15'],
];

include __DIR__ . '/includes/header.php';
?>

<!-- ===== HERO publicitario (auto-ajustable) ===== -->
<section class="hero-gradient">
    <div class="max-w-7xl mx-auto px-4 py-14 sm:py-20 grid lg:grid-cols-2 gap-10 items-center">
        <div class="text-center lg:text-left">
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

        <!-- Imagen decorativa -->
        <div class="relative hidden lg:block">
            <div class="bg-white rounded-3xl shadow-2xl p-8 rotate-2">
                <img src="<?= asset('img/products/sol.svg') ?>" alt="" class="w-full rounded-2xl">
                <div class="absolute -top-4 -left-4 badge-discount text-lg px-5 py-2.5 rounded-full">-30% HOY</div>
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

    <!-- Grid auto-ajustable: 1 col móvil → 2 tablet → 4 escritorio -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">
        <?php foreach ($featured as $p):
            $final   = $p['sale'] ?? $p['price'];
            $percent = $p['sale'] ? round((1 - $p['sale'] / $p['price']) * 100) : 0;
        ?>
            <article class="card-product bg-white rounded-2xl overflow-hidden shadow-md border border-nude/50 relative">
                <?php if ($p['sale']): ?>
                    <span class="badge-discount absolute top-3 left-3 z-10 text-xs px-3 py-1 rounded-full">-<?= $percent ?>%</span>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="block">
                    <img src="<?= asset('img/products/' . $p['cat'] . '.svg') ?>" alt="<?= e($p['name']) ?>" class="w-full h-40 object-cover" loading="lazy">
                </a>
                <div class="p-4">
                    <p class="text-xs text-navy/50 uppercase tracking-wide"><?= e($p['brand']) ?></p>
                    <h3 class="font-semibold text-navy leading-tight mt-1 line-clamp-2">
                        <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="hover:text-golddark transition"><?= e($p['name']) ?></a>
                    </h3>
                    <div class="flex items-center gap-1 mt-2 text-sm">
                        <?= star_rating($p['rating']) ?>
                        <span class="text-navy/50 text-xs">(<?= $p['reviews'] ?>)</span>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2 flex-wrap">
                        <?php if ($p['sale']): ?>
                            <span class="price-old text-sm"><?= format_cop($p['price']) ?></span>
                            <span class="text-xl font-bold text-golddark"><?= format_cop($p['sale']) ?></span>
                        <?php else: ?>
                            <span class="text-xl font-bold text-navy"><?= format_cop($p['price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="mt-4 block text-center bg-nudelight text-navy font-semibold text-sm py-2.5 rounded-xl hover:bg-gold hover:text-white transition">
                        <?= t('view_product') ?>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== Categorías ===== -->
<section class="bg-white border-y border-nude" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-12 sm:py-16">
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-navy text-center">🗂️ <?= t('categories_title') ?></h2>
        <div class="gold-rule mt-3 mx-auto"></div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mt-8">
            <?php foreach ($categories as $c): ?>
                <a href="<?= BASE_URL ?>/catalogo.php?cat=<?= e($c['slug']) ?>"
                   class="bg-page rounded-2xl p-6 text-center border border-nude hover:border-gold hover:shadow-lg transition group">
                    <span class="text-4xl sm:text-5xl block group-hover:scale-110 transition-transform"><?= $c['icon'] ?></span>
                    <h3 class="font-semibold text-navy mt-3 text-sm sm:text-base"><?= e(lang_code() === 'es' ? $c['name_es'] : $c['name_en']) ?></h3>
                    <p class="text-xs text-navy/50 mt-1"><?= $c['count'] ?> <?= t('nav_catalog') ?></p>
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
        <?php foreach ($promotions as $pr): ?>
            <div class="rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden"
                 style="background:linear-gradient(135deg,#1E3A5F 0%,#2E5E9E 100%)">
                <div class="absolute -right-6 -top-6 w-32 h-32 rounded-full bg-gold/30"></div>
                <span class="bg-gold text-white text-3xl sm:text-4xl font-display font-bold">
                    <?= $pr['type'] === 'percent' ? '-' . $pr['value'] . '%' : '-' . format_cop($pr['value']) ?>
                </span>
                <h3 class="font-display text-lg sm:text-xl font-semibold mt-3"><?= e(lang_code() === 'es' ? $pr['title_es'] : $pr['title_en']) ?></h3>
                <p class="text-white/80 text-sm mt-1"><?= e(lang_code() === 'es' ? $pr['desc_es'] : $pr['desc_en']) ?></p>
                <p class="text-xs text-white/60 mt-3">🕐 <?= t('valid_until') ?>: <?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($pr['until'])) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== CTA WhatsApp ===== -->
<section class="max-w-7xl mx-auto px-4 pb-14">
    <div class="rounded-3xl bg-gold text-white text-center px-6 py-10 sm:py-12 shadow-xl relative overflow-hidden">
        <div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle at 20% 50%, #fff 2px, transparent 2px);background-size:26px 26px"></div>
        <h2 class="font-display text-2xl sm:text-3xl font-bold relative">¿Listo para ahorrar en tus lentes? 👓</h2>
        <p class="mt-3 text-white/90 relative max-w-2xl mx-auto">Escríbenos y te asesoramos con las mejores promociones vigentes.</p>
        <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
           class="inline-block mt-6 bg-navy text-white font-semibold px-8 py-4 rounded-xl hover:bg-navydark transition relative shadow-lg">
            💬 <?= t('btn_whatsapp') ?>
        </a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
