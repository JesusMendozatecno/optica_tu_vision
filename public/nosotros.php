<?php
/**
 * Óptica Tu Visión — Página "Nosotros"
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

$pageTitle  = t('nav_about') . ' · ' . OPTICA_NAME;
$pageDesc   = t('about_mission_d');
$activePage = 'about';

$values = [
    ['icon' => '💎', 'title' => t('value1'), 'desc' => t('value1_d')],
    ['icon' => '🤝', 'title' => t('value2'), 'desc' => t('value2_d')],
    ['icon' => '🏠', 'title' => t('value3'), 'desc' => t('value3_d')],
    ['icon' => '🎓', 'title' => t('value4'), 'desc' => t('value4_d')],
];

include dirname(__DIR__) . '/app/includes/header.php';
?>

<!-- Encabezado -->
<section class="hero-gradient border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14 text-center">
        <h1 class="title-fluid font-display font-bold text-navy">👓 <?= t('about_title') ?></h1>
        <div class="gold-rule mt-4 mx-auto"></div>
        <p class="subtitle-fluid text-navy/70 mt-4 max-w-2xl mx-auto">
            <?= lang_code() === 'es'
                ? 'Tradición, calidad y promociones reales para cuidar tu visión.'
                : 'Tradition, quality and real promotions to take care of your vision.' ?>
        </p>
    </div>
</section>

<!-- Misión + Visión -->
<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow-md border border-nude p-6 sm:p-8 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full" style="background:#C9A227"></div>
            <div class="pl-3">
                <div class="text-4xl">🎯</div>
                <h2 class="font-display text-xl font-bold text-navy mt-3"><?= t('about_mission') ?></h2>
                <div class="gold-rule mt-3"></div>
                <p class="text-navy/70 leading-relaxed mt-4"><?= t('about_mission_d') ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-md border border-nude p-6 sm:p-8 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full" style="background:#007F9D"></div>
            <div class="pl-3">
                <div class="text-4xl">🔭</div>
                <h2 class="font-display text-xl font-bold text-navy mt-3"><?= t('about_vision') ?></h2>
                <div class="gold-rule mt-3"></div>
                <p class="text-navy/70 leading-relaxed mt-4"><?= t('about_vision_d') ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Valores -->
<section class="bg-white border-t border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
        <h2 class="font-display text-xl sm:text-2xl font-bold text-navy text-center">💛 <?= t('about_values') ?></h2>
        <div class="gold-rule mt-3 mx-auto"></div>

        <!-- Auto-ajustable: 1 → 2 → 4 columnas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-8">
            <?php foreach ($values as $v): ?>
                <div class="bg-page rounded-2xl p-6 text-center border border-nude hover:border-gold hover:shadow-lg transition">
                    <div class="text-4xl"><?= $v['icon'] ?></div>
                    <h3 class="font-semibold text-navy mt-3"><?= e($v['title']) ?></h3>
                    <p class="text-sm mt-2" style="color:rgba(0, 127, 157,.6)"><?= e($v['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== Galería de la tienda (publicidad) ===== -->
<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <h2 class="font-display text-xl sm:text-2xl font-bold text-navy text-center">📸 <?= t('gallery_title') ?></h2>
    <div class="gold-rule mt-3 mx-auto"></div>
    <p class="text-center text-navy/60 mt-4 max-w-2xl mx-auto text-sm"><?= t('gallery_sub') ?></p>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 mt-8">
        <?php
        $gallery = [
            ['img' => 'recepcion.jpg',    'key' => 'gallery_reception'],
            ['img' => 'sala.jpg',         'key' => 'gallery_showroom'],
            ['img' => 'cabina.jpg',       'key' => 'gallery_exam'],
            ['img' => 'optometrista.jpg', 'key' => 'gallery_optometrist'],
        ];
        foreach ($gallery as $g): ?>
            <figure class="group">
                <div class="rounded-2xl overflow-hidden shadow-lg" style="background:#F5EDE4">
                    <img src="<?= asset('img/store/' . $g['img']) ?>"
                         alt="<?= e(t($g['key'])) ?> — <?= e(OPTICA_NAME) ?>"
                         loading="lazy"
                         class="w-full h-40 sm:h-56 object-cover group-hover:scale-105 transition-transform duration-500">
                </div>
                <figcaption class="text-center text-navy font-semibold text-xs sm:text-sm mt-3">
                    <?= e(t($g['key'])) ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>
</section>

<!-- Datos de la óptica -->
<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <div class="rounded-3xl overflow-hidden shadow-xl grid md:grid-cols-2">
        <!-- Texto -->
        <div class="p-8 sm:p-10 text-white" style="background:linear-gradient(135deg,#007F9D,#006E88)">
            <h2 class="font-display text-2xl font-bold"><?= e(OPTICA_NAME) ?></h2>
            <div class="gold-rule mt-3"></div>
            <ul class="mt-6 space-y-4 text-sm text-white/90">
                <li>📍 <?= e(OPTICA_ADDRESS) ?></li>
                <li>🕐 <?= e(OPTICA_HOURS) ?></li>
                <li>📞 <?= e(OPTICA_PHONE) ?></li>
                <li>✉️ <?= e(OPTICA_EMAIL) ?></li>
            </ul>
            <div class="flex flex-wrap gap-3 mt-7">
                <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
                   class="bg-white text-navy font-semibold px-6 py-3 rounded-xl hover:bg-nude transition text-sm">
                    💬 <?= t('btn_whatsapp') ?>
                </a>
                <a href="<?= BASE_URL ?>/contacto.php"
                   class="border-2 border-white/60 text-white font-semibold px-6 py-3 rounded-xl hover:bg-white/10 transition text-sm">
                    ✉️ <?= t('contact_title') ?>
                </a>
            </div>
        </div>

        <!-- Imagen de la tienda -->
        <div class="hidden md:flex items-center justify-center p-8" style="background:#F5EDE4">
            <figure class="w-full max-w-sm">
                <img src="<?= asset('img/store/recepcion.jpg') ?>"
                     alt="<?= e(t('gallery_reception')) ?> — <?= e(OPTICA_NAME) ?>"
                     loading="lazy"
                     class="w-full rounded-2xl shadow-lg object-cover">
                <figcaption class="text-center text-navy/70 text-xs mt-3">📸 <?= e(t('gallery_reception')) ?></figcaption>
            </figure>
        </div>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
