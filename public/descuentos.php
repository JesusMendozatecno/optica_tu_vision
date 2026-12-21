<?php
/**
 * Óptica Tu Visión — Mis descuentos (cliente registrado)
 * Muestra cupones disponibles para copiar + historial de canjes + puntos.
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';

require_login();

$user = current_user();

// --- Cupones activos y vigentes (visibles para cualquier cliente) ---
$coupons = [];
$myRedemptions = [];

if (supabase_configured()) {
    $res = supabase_get('rest/v1/coupons', [
        'select' => '*',
        'active' => 'eq.true',
        'order'  => 'expires_at.asc',
        'limit'  => '100',
    ], false, $_SESSION['access_token'] ?? null);

    if ($res['ok'] && is_array($res['data'])) {
        $now = time();
        $coupons = array_values(array_filter($res['data'], function ($c) use ($now) {
            $notExpired = empty($c['expires_at']) || strtotime($c['expires_at']) >= $now;
            $notUsedUp = empty($c['max_uses']) || (int) $c['used_count'] < (int) $c['max_uses'];
            return $notExpired && $notUsedUp;
        }));
    }

    // Canjes del usuario actual
    $res2 = supabase_get('rest/v1/coupon_redemptions', [
        'select' => '*,coupons(code,discount_type,discount_value)',
        'user_id'=> 'eq.' . $user['id'],
        'order'  => 'redeemed_at.desc',
        'limit'  => '50',
    ], false, $_SESSION['access_token'] ?? null);
    if ($res2['ok'] && is_array($res2['data'])) {
        $myRedemptions = $res2['data'];
    }
}

// --- Puntos del usuario (perfil) ---
$points = 0;
if (supabase_configured()) {
    $profile = fetch_profile($user['id'], $_SESSION['access_token'] ?? null);
    $points  = (int) ($profile['profile']['points'] ?? 0);
}

$pageTitle  = t('my_discounts') . ' · ' . OPTICA_NAME;
$pageDesc   = t('discounts_intro');
$activePage = 'discounts';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<!-- Encabezado -->
<section class="hero-gradient border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14 text-center">
        <span class="inline-block bg-navy text-white text-xs sm:text-sm font-semibold tracking-wider uppercase px-4 py-1.5 rounded-full">
            🎟️ <?= e($user['name']) ?>
        </span>
        <h1 class="title-fluid font-display font-bold text-navy mt-4">🎟️ <?= t('my_discounts') ?></h1>
        <div class="gold-rule mt-4 mx-auto"></div>
        <p class="subtitle-fluid text-navy/70 mt-4 max-w-2xl mx-auto"><?= t('discounts_intro') ?></p>
    </div>
</section>

<!-- Puntos + resumen -->
<section class="max-w-7xl mx-auto px-4 -mt-6 relative z-10">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl shadow-lg border border-nude p-5 text-center">
            <p class="text-3xl font-bold" style="color:#A8861E"><?= count($coupons) ?></p>
            <p class="text-sm font-semibold text-navy mt-1">🎟️ <?= t('available_coupons') ?></p>
        </div>
        <div class="bg-white rounded-2xl shadow-lg border border-nude p-5 text-center">
            <p class="text-3xl font-bold text-navy"><?= count($myRedemptions) ?></p>
            <p class="text-sm font-semibold text-navy mt-1">✅ <?= t('my_redemptions') ?></p>
        </div>
        <div class="bg-white rounded-2xl shadow-lg border border-nude p-5 text-center">
            <p class="text-3xl font-bold" style="color:#C9A227"><?= $points ?></p>
            <p class="text-sm font-semibold text-navy mt-1">⭐ <?= t('points_balance') ?></p>
            <p class="text-xs mt-1" style="color:rgba(0, 127, 157,.5)"><?= t('soon') ?></p>
        </div>
    </div>
</section>

<!-- Cupones disponibles -->
<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <h2 class="font-display text-xl sm:text-2xl font-bold text-navy">🎟️ <?= t('available_coupons') ?></h2>
    <div class="gold-rule mt-3 mb-6"></div>

    <?php if (!$coupons): ?>
        <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
            <div class="text-4xl mb-3">🎟️</div>
            <?= t('no_discounts_yet') ?>
        </div>
    <?php else: ?>
        <!-- Auto-ajustable: 1 → 2 → 3 columnas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($coupons as $c):
                $usesLeft = $c['max_uses'] ? max(0, (int) $c['max_uses'] - (int) $c['used_count']) : null;
            ?>
                <div class="bg-white rounded-2xl shadow-md border border-nude p-5 relative overflow-hidden">
                    <!-- Franja dorada -->
                    <div class="absolute top-0 left-0 w-full h-1.5" style="background:linear-gradient(90deg,#C9A227,#E8D5C4)"></div>

                    <div class="flex items-center justify-between gap-2 mt-1">
                        <span class="font-bold text-lg tracking-wider text-navy bg-page px-3 py-1.5 rounded-lg border border-dashed" style="border-color:#C9A227">
                            <?= e($c['code']) ?>
                        </span>
                        <span class="text-xs font-bold px-2 py-1 rounded-full bg-green-100 text-green-700">
                            ✓ <?= t('active') ?>
                        </span>
                    </div>

                    <p class="text-4xl font-bold mt-4" style="color:#A8861E">
                        <?= $c['discount_type'] === 'percent' ? '-' . (0 + $c['discount_value']) . '%' : '-' . format_cop($c['discount_value']) ?>
                    </p>

                    <div class="text-xs mt-3 space-y-1" style="color:rgba(0, 127, 157,.6)">
                        <?php if ($usesLeft !== null): ?>
                            <p>👥 <?= t('coupon_uses') ?>: <strong><?= $usesLeft ?></strong></p>
                        <?php else: ?>
                            <p>♾️ <?= t('coupon_uses') ?>: <strong><?= t('unlimited') ?></strong></p>
                        <?php endif; ?>
                        <?php if (!empty($c['expires_at'])): ?>
                            <p>⏳ <?= t('valid_until') ?>: <strong><?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($c['expires_at'])) ?></strong></p>
                        <?php endif; ?>
                    </div>

                    <!-- Copiar código -->
                    <button type="button"
                            class="w-full mt-4 bg-gold text-white font-semibold text-sm py-2.5 rounded-xl hover:bg-golddark transition shadow"
                            data-copy="<?= e($c['code']) ?>" data-copied-label="<?= e(t('copied')) ?>">
                        📋 <?= t('copy_code') ?>
                    </button>

                    <!-- Consultar por WhatsApp con el código -->
                    <a href="<?= e(whatsapp_link(t('wa_default') . ' ' . t('copy_code') . ': ' . $c['code'])) ?>"
                       target="_blank" rel="noopener"
                       class="block mt-2 text-center text-sm font-semibold py-2.5 rounded-xl border-2 border-navy text-navy hover:bg-nudelight transition">
                        💬 <?= t('btn_whatsapp') ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Cómo funciona -->
<section class="bg-white border-t border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
        <h2 class="font-display text-xl sm:text-2xl font-bold text-navy text-center">💡 <?= t('how_it_works') ?></h2>
        <div class="gold-rule mt-3 mx-auto"></div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mt-8">
            <?php
            $steps = [
                ['n' => '1', 'icon' => '📋', 'title' => t('step1'), 'desc' => t('step1_d')],
                ['n' => '2', 'icon' => '💬', 'title' => t('step2'), 'desc' => t('step2_d')],
                ['n' => '3', 'icon' => '💰', 'title' => t('step3'), 'desc' => t('step3_d')],
            ];
            foreach ($steps as $s): ?>
                <div class="text-center relative">
                    <div class="w-14 h-14 mx-auto rounded-full flex items-center justify-center text-2xl font-bold text-white shadow-lg" style="background:#007F9D">
                        <?= $s['icon'] ?>
                    </div>
                    <span class="absolute top-0 right-1/2 translate-x-9 -translate-y-1 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background:#C9A227">
                        <?= $s['n'] ?>
                    </span>
                    <h3 class="font-semibold text-navy mt-3"><?= e($s['title']) ?></h3>
                    <p class="text-sm mt-1" style="color:rgba(0, 127, 157,.6)"><?= e($s['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Mis canjes -->
<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <h2 class="font-display text-xl sm:text-2xl font-bold text-navy">✅ <?= t('my_redemptions') ?></h2>
    <div class="gold-rule mt-3 mb-6"></div>

    <?php if (!$myRedemptions): ?>
        <div class="bg-white rounded-2xl border border-nude p-8 text-center text-navy/60 text-sm">
            <?= t('no_redemptions') ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm border border-nude overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-page text-left">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">Código</th>
                            <th class="px-4 py-3 font-semibold text-navy">Descuento</th>
                            <th class="px-4 py-3 font-semibold text-navy text-right">Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myRedemptions as $r): ?>
                            <tr class="border-t" style="border-color:#F5EDE4">
                                <td class="px-4 py-3 font-bold text-navy"><?= e($r['coupons']['code'] ?? '—') ?></td>
                                <td class="px-4 py-3" style="color:#A8861E;font-weight:700">
                                    <?= ($r['coupons']['discount_type'] ?? '') === 'percent'
                                        ? '-' . (0 + ($r['coupons']['discount_value'] ?? 0)) . '%'
                                        : '-' . format_cop($r['coupons']['discount_value'] ?? 0) ?>
                                </td>
                                <td class="px-4 py-3 text-right" style="color:rgba(0, 127, 157,.6)">
                                    <?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($r['redeemed_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
