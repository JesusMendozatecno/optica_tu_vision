    </main>

    <!-- ===== SÉPTIMA: beneficios de la óptica ===== -->
    <section class="home-benefits-section">
        <div class="home-benefits-frame">
            <svg class="home-benefits-watermark home-benefits-watermark-left" viewBox="0 0 200 90" fill="none" aria-hidden="true">
                <path d="M8 16h20l8 40c2 12 10 18 22 18h15c12 0 20-6 22-18l7-27h17l7 27c2 12 10 18 22 18h15c12 0 20-6 22-18l8-40h20" stroke="currentColor" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <svg class="home-benefits-watermark home-benefits-watermark-right" viewBox="0 0 200 90" fill="none" aria-hidden="true">
                <path d="M8 16h20l8 40c2 12 10 18 22 18h15c12 0 20-6 22-18l7-27h17l7 27c2 12 10 18 22 18h15c12 0 20-6 22-18l8-40h20" stroke="currentColor" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div class="home-benefits-grid">
            <?php
            $benefits = [
                ['icon' => 'discount', 'title' => t('benefit_1'), 'desc' => t('benefit_1_d')],
                ['icon' => 'chat', 'title' => t('benefit_2'), 'desc' => t('benefit_2_d')],
                ['icon' => 'shield', 'title' => t('benefit_3'), 'desc' => t('benefit_3_d')],
                ['icon' => 'star', 'title' => t('benefit_4'), 'desc' => t('benefit_4_d')],
            ];
            foreach ($benefits as $b): ?>
                <article class="home-benefit-item">
                    <span class="home-benefit-icon" aria-hidden="true">
                        <?php if ($b['icon'] === 'discount'): ?>
                            <svg viewBox="0 0 64 64" fill="none">
                                <path d="m9 17 26-9 22 22-25 26L9 33V17Z" fill="#007F9D" stroke="#D6A31A" stroke-width="3" stroke-linejoin="round"/>
                                <circle cx="19" cy="21" r="3" fill="#F7D65C"/>
                                <text x="35" y="39" fill="#F7C63E" font-family="Arial,sans-serif" font-size="24" font-weight="700" text-anchor="middle">%</text>
                            </svg>
                        <?php elseif ($b['icon'] === 'chat'): ?>
                            <svg viewBox="0 0 64 64" fill="none">
                                <path d="M17 15h31a11 11 0 0 1 11 11v12a11 11 0 0 1-11 11H34L22 59v-10a11 11 0 0 1-10-11V26a11 11 0 0 1 5-11Z" fill="#F2BD31"/>
                                <path d="M11 9h31a11 11 0 0 1 11 11v12a11 11 0 0 1-11 11H28L16 53V43A11 11 0 0 1 5 32V20A11 11 0 0 1 11 9Z" fill="#fff" stroke="#007F9D" stroke-width="3" stroke-linejoin="round"/>
                                <circle cx="18" cy="26" r="2.5" fill="#007F9D"/>
                                <circle cx="29" cy="26" r="2.5" fill="#007F9D"/>
                                <circle cx="40" cy="26" r="2.5" fill="#007F9D"/>
                            </svg>
                        <?php elseif ($b['icon'] === 'shield'): ?>
                            <svg viewBox="0 0 64 64" fill="none">
                                <path d="M32 6 55 15v16c0 14-10 23-23 29C19 54 9 45 9 31V15l23-9Z" fill="#007F9D" stroke="#E1AE21" stroke-width="3" stroke-linejoin="round"/>
                                <path d="m21 32 7 7 15-16" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        <?php else: ?>
                            <svg viewBox="0 0 64 64" fill="none">
                                <path d="m32 6 8 17 18 2-13 12 4 19-17-10-17 10 4-19L6 25l18-2 8-17Z" fill="#F6C643" stroke="#007F9D" stroke-width="3" stroke-linejoin="round"/>
                            </svg>
                        <?php endif; ?>
                    </span>
                    <h3><?= e($b['title']) ?></h3>
                    <p><?= e($b['desc']) ?></p>
                </article>
            <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if (($activePage ?? '') === 'home'): ?>
        <nav class="home-section-navigation" aria-label="Navegación por secciones">
            <button type="button" data-home-section-previous
                    aria-label="<?= lang_code() === 'en' ? 'Previous section' : 'Sección anterior' ?>"
                    title="<?= lang_code() === 'en' ? 'Previous section' : 'Sección anterior' ?>"
                    disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 14 6-6 6 6"/>
                </svg>
            </button>
            <button type="button" data-home-section-next
                    aria-label="<?= lang_code() === 'en' ? 'Next section' : 'Sección siguiente' ?>"
                    title="<?= lang_code() === 'en' ? 'Next section' : 'Sección siguiente' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 10 6 6 6-6"/>
                </svg>
            </button>
        </nav>
    <?php endif; ?>

    <!-- ===== Footer real del sitio ===== -->
    <footer class="site-footer">
        <div class="site-footer-inner site-footer-main">
            <div class="site-footer-grid">

                <!-- Marca -->
                <div class="site-footer-brand">
                    <a href="<?= BASE_URL ?>/index.php" class="site-footer-logo" aria-label="<?= e(OPTICA_NAME) ?>">
                        <img src="<?= e($logoUrl ?? asset('img/logo.png')) ?>" alt="<?= e(OPTICA_NAME) ?>">
                    </a>
                    <p class="site-footer-about"><?= e(t('footer_about')) ?></p>
                    <p class="site-footer-follow"><?= e(t('follow_us')) ?></p>
                    <div class="site-footer-social">
                        <a href="<?= e(OPTICA_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="Instagram">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.741 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.741 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.259 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06l.045.03zm0 3.678a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 1 0 0-12.324zM12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4zm7.846-10.405a1.441 1.441 0 0 1-2.88 0 1.44 1.44 0 0 1 2.88 0z"/></svg>
                        </a>
                        <a href="<?= e(OPTICA_FACEBOOK) ?>" target="_blank" rel="noopener" aria-label="Facebook">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.734-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/></svg>
                        </a>
                        <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Enlaces rápidos -->
                <nav class="site-footer-col" aria-label="<?= e(t('footer_quick')) ?>">
                    <h3><?= e(t('footer_quick')) ?></h3>
                    <ul class="site-footer-links">
                        <li><a href="<?= BASE_URL ?>/index.php"><?= e(t('nav_home')) ?></a></li>
                        <li><a href="<?= BASE_URL ?>/catalogo.php"><?= e(t('nav_catalog')) ?></a></li>
                        <li><a href="<?= BASE_URL ?>/descuentos.php"><?= e(t('nav_discounts')) ?></a></li>
                        <li><a href="<?= BASE_URL ?>/contacto.php"><?= e(t('nav_contact')) ?></a></li>
                        <li><a href="<?= BASE_URL ?>/nosotros.php"><?= e(t('nav_about')) ?></a></li>
                    </ul>
                </nav>

                <!-- Contacto -->
                <div class="site-footer-col">
                    <h3><?= e(t('footer_contact')) ?></h3>
                    <ul class="site-footer-contact">
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <div>
                                <span class="site-footer-contact-label"><?= e(t('address')) ?></span>
                                <span class="site-footer-contact-value"><?= e(OPTICA_ADDRESS) ?></span>
                            </div>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                            <div>
                                <span class="site-footer-contact-label"><?= e(t('contact_phone')) ?></span>
                                <a class="site-footer-contact-value" href="tel:<?= e(preg_replace('/\s+/', '', OPTICA_PHONE)) ?>"><?= e(OPTICA_PHONE) ?></a>
                            </div>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                            <div>
                                <span class="site-footer-contact-label"><?= e(t('contact_email')) ?></span>
                                <a class="site-footer-contact-value" href="mailto:<?= e(OPTICA_EMAIL) ?>"><?= e(OPTICA_EMAIL) ?></a>
                            </div>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <div>
                                <span class="site-footer-contact-label"><?= e(t('hours')) ?></span>
                                <span class="site-footer-contact-value"><?= e(OPTICA_HOURS) ?></span>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Legal -->
                <nav class="site-footer-col" aria-label="<?= e(t('footer_legal')) ?>">
                    <h3><?= e(t('footer_legal')) ?></h3>
                    <ul class="site-footer-links">
                        <li><a href="<?= BASE_URL ?>/privacidad.php"><?= e(t('privacy')) ?></a></li>
                        <li><a href="<?= BASE_URL ?>/sitemap.xml"><?= e(t('footer_sitemap')) ?></a></li>
                    </ul>
                </nav>

            </div>
        </div>

        <div class="site-footer-bottom">
            <div class="site-footer-inner site-footer-bottom-inner">
                <p>© <?= date('Y') ?> <?= e(OPTICA_NAME) ?>. <?= e(t('rights')) ?></p>
            </div>
        </div>
    </footer>

    <script src="<?= e(asset('js/main.js') . '?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/js/main.js')) ?>"></script>
</body>
</html>
