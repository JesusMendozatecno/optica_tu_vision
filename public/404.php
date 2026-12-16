<?php
/**
 * Óptica Tu Visión — Página 404 personalizada
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

http_response_code(404);
$pageTitle  = t('404_title');
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="hero-gradient min-h-[60vh] flex items-center">
    <div class="max-w-3xl mx-auto px-4 text-center py-16">
        <p class="font-display text-7xl sm:text-9xl font-bold text-gold">404</p>
        <h1 class="title-fluid font-display font-bold text-navy mt-4"><?= t('404_title') ?></h1>
        <div class="gold-rule mt-5 mx-auto"></div>
        <p class="text-navy/70 mt-5 subtitle-fluid"><?= t('404_text') ?></p>

        <div class="flex flex-wrap gap-3 justify-center mt-8">
            <a href="<?= BASE_URL ?>/index.php" class="bg-gold text-white font-semibold px-7 py-3.5 rounded-xl hover:bg-golddark transition shadow-lg">
                🏠 <?= t('404_home') ?>
            </a>
            <a href="<?= BASE_URL ?>/catalogo.php" class="bg-navy text-white font-semibold px-7 py-3.5 rounded-xl hover:bg-navydark transition shadow-lg">
                🛍️ <?= t('nav_catalog') ?>
            </a>
        </div>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
