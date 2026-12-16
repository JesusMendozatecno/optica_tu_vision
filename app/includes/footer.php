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

    <script src="<?= e(asset('js/main.js') . '?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/js/main.js')) ?>"></script>
</body>
</html>
