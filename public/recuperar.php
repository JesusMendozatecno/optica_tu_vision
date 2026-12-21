<?php
/**
 * Óptica Tu Visión — Recuperar contraseña (envía correo vía Supabase Auth)
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$sent  = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('err_email');
    }

    if (!$errors) {
        if (
            SUPABASE_URL === ''
            || (SUPABASE_PUBLISHABLE_KEY === '' && SUPABASE_ANON_KEY === '')
        ) {
            $errors[] = t('err_not_config');
        } else {
            // Nota: Supabase responde OK aunque el correo no exista (por seguridad)
            $result = auth_recover($email, SITE_URL . '/login.php');
            if ($result['ok']) {
                $sent = true;
            } else {
                $status = (int) ($result['status'] ?? 0);
                $errors[] = $status === 0 || $status >= 500
                    ? t('err_auth_connection')
                    : auth_error_message($result['error']);
                if ($status === 0 || $status >= 500) {
                    error_log(
                        'Supabase password recovery failed (HTTP ' . $status . '): '
                        . ($result['error'] ?? 'unknown error')
                    );
                }
            }
        }
    }
}

$pageTitle  = t('recover_title') . ' · ' . OPTICA_NAME;
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="hero-gradient py-10 sm:py-16">
    <div class="max-w-md mx-auto px-4">

        <div class="text-center mb-6">
            <?php $logoFile = __DIR__ . '/assets/img/logo.png'; ?>
            <img src="<?= e(asset('img/logo.png') . (is_file($logoFile) ? '?v=' . filemtime($logoFile) : '')) ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-12 mx-auto mb-3">
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-navy">🔑 <?= t('recover_title') ?></h1>
            <div class="gold-rule mt-3 mx-auto"></div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl border border-nude p-6 sm:p-8">

            <?php if ($sent): ?>
                <div class="text-center py-6">
                    <div class="text-5xl mb-4">📬</div>
                    <div class="bg-green-50 border border-green-300 text-green-700 rounded-xl px-4 py-3 text-sm font-medium">
                        ✅ <?= t('recover_sent') ?>
                    </div>
                    <a href="<?= BASE_URL ?>/login.php" class="inline-block mt-6 bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition">
                        → <?= t('btn_login') ?>
                    </a>
                </div>
            <?php else: ?>

                <?php if ($errors): ?>
                    <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm mb-5" role="alert">
                        ⚠️ <?= e($errors[0]) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="" novalidate>
                    <?= csrf_field() ?>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_email') ?> *</label>
                        <input type="email" id="email" name="email" required
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="tu@correo.com"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <button type="submit"
                            class="w-full bg-gold text-white font-semibold py-3.5 rounded-xl hover:bg-golddark transition shadow-lg mt-6">
                        📩 <?= t('recover_send') ?>
                    </button>
                </form>

                <p class="text-center text-sm text-navy/70 mt-5">
                    <a href="<?= BASE_URL ?>/login.php" class="text-golddark font-semibold hover:underline">← <?= t('btn_login') ?></a>
                </p>

            <?php endif; ?>
        </div>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
