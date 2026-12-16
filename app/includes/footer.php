    </main>

    <!-- ===== Franja de beneficios ===== -->
    <section class="bg-nudelight border-t" style="border-color:#E8D5C4">
        <div class="max-w-7xl mx-auto px-4 py-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php
            $benefits = [
                ['icon' => '💸', 'title' => t('benefit_1'), 'desc' => t('benefit_1_d')],
                ['icon' => '💬', 'title' => t('benefit_2'), 'desc' => t('benefit_2_d')],
                ['icon' => '✅', 'title' => t('benefit_3'), 'desc' => t('benefit_3_d')],
                ['icon' => '⭐', 'title' => t('benefit_4'), 'desc' => t('benefit_4_d')],
            ];
            foreach ($benefits as $b): ?>
                <div class="text-center">
                    <div class="text-3xl mb-2"><?= $b['icon'] ?></div>
                    <h3 class="font-semibold text-navy text-sm sm:text-base"><?= e($b['title']) ?></h3>
                    <p class="text-xs sm:text-sm text-navy/60 mt-1"><?= e($b['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ===== Footer ===== -->
    <footer class="bg-navy text-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <!-- Marca -->
            <div>
                <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="<?= e(OPTICA_NAME) ?>" class="h-10 w-auto mb-3">
                <p class="text-white/70 leading-relaxed"><?= t('footer_about') ?></p>
            </div>

            <!-- Enlaces rápidos -->
            <div>
                <h4 class="font-display text-lg text-gold mb-3"><?= t('footer_quick') ?></h4>
                <ul class="space-y-2 text-white/80">
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/index.php"><?= t('nav_home') ?></a></li>
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/catalogo.php"><?= t('nav_catalog') ?></a></li>
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/descuentos.php"><?= t('nav_discounts') ?></a></li>
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/qr.php">QR</a></li>
                </ul>
            </div>

            <!-- Contacto -->
            <div>
                <h4 class="font-display text-lg text-gold mb-3"><?= t('footer_contact') ?></h4>
                <ul class="space-y-2 text-white/80">
                    <li>📍 <?= e(OPTICA_ADDRESS) ?></li>
                    <li>🕐 <?= e(OPTICA_HOURS) ?></li>
                    <li>📞 <?= e(OPTICA_PHONE) ?></li>
                    <li>✉️ <?= e(OPTICA_EMAIL) ?></li>
                </ul>
            </div>

            <!-- Legal + redes -->
            <div>
                <h4 class="font-display text-lg text-gold mb-3"><?= t('footer_legal') ?></h4>
                <ul class="space-y-2 text-white/80">
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/privacidad.php"><?= t('privacy') ?></a></li>
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/nosotros.php"><?= t('nav_about') ?></a></li>
                    <li><a class="hover:text-gold transition" href="<?= BASE_URL ?>/contacto.php"><?= t('nav_contact') ?></a></li>
                </ul>
                <div class="flex gap-3 mt-4">
                    <a href="<?= e(OPTICA_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="Instagram" class="w-9 h-9 rounded-full bg-white/10 flex items-center justify-center hover:bg-gold transition">📷</a>
                    <a href="<?= e(OPTICA_FACEBOOK) ?>" target="_blank" rel="noopener" aria-label="Facebook" class="w-9 h-9 rounded-full bg-white/10 flex items-center justify-center hover:bg-gold transition">📘</a>
                    <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" class="w-9 h-9 rounded-full bg-white/10 flex items-center justify-center hover:bg-gold transition">💬</a>
                </div>
            </div>
        </div>

        <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">
            © <?= date('Y') ?> <?= e(OPTICA_NAME) ?> · <?= t('rights') ?>
        </div>
    </footer>

    <!-- ===== Botón flotante de WhatsApp ===== -->
    <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
       class="fixed bottom-5 right-5 z-50 w-14 h-14 rounded-full bg-[#25D366] text-white shadow-lg flex items-center justify-center text-2xl hover:scale-110 transition-transform"
       aria-label="WhatsApp">
        <svg viewBox="0 0 32 32" class="w-7 h-7 fill-current"><path d="M16 3C9.4 3 4 8.4 4 15c0 2.1.6 4.2 1.6 6L4 29l8.2-1.5c1.7.9 3.6 1.4 5.6 1.4h.2c6.6 0 12-5.4 12-12S22.6 3 16 3zm0 21.8c-1.7 0-3.4-.4-4.9-1.3l-.4-.2-4.9.9.9-4.7-.2-.4c-1-1.6-1.5-3.4-1.5-5.3 0-5.4 4.4-9.8 9.8-9.8s9.8 4.4 9.8 9.8-4.4 10-9.6 10zm5.4-7.4c-.3-.1-1.7-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.4-1.5-.9-.8-1.5-1.8-1.6-2.1-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.1-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.2-.6-.4z"/></svg>
    </a>

    <script src="<?= e(asset('js/main.js') . '?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/js/main.js')) ?>"></script>
</body>
</html>
