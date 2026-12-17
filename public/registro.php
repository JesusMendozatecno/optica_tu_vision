<?php
/**
 * Óptica Tu Visión — Registro (destino del QR)
 * Flujo: QR → /index.php (inicio) → /registro.php → /index.php con descuento de bienvenida
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

// ¿Ya inició sesión? → al inicio
if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$errors    = [];
$authDebug = null; // error real de Supabase para mostrarlo en la consola del navegador

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    $terms    = isset($_POST['terms']);
    $phoneDigits = preg_replace('/\D+/', '', $phone);

    // Validaciones (cliente + servidor)
    if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirm === '') {
        $errors[] = t('err_required');
    }
    if ($fullName !== '' && preg_match('/\A.{2,100}\z/u', $fullName) !== 1) {
        $errors[] = t('err_fullname');
    }
    if ($email !== '' && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $errors[] = t('err_email');
    }
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = t('err_password');
    }
    if ($password !== '' && $confirm !== '' && $password !== $confirm) {
        $errors[] = t('err_match');
    }
    if ($phone !== '' && (
        preg_match('/\A\+?[0-9().\s-]{7,20}\z/u', $phone) !== 1
        || strlen($phoneDigits) < 7
        || strlen($phoneDigits) > 15
    )) {
        $errors[] = t('err_phone');
    }
    if (!$terms) {
        $errors[] = t('err_terms');
    }

    // Registro en Supabase Auth
    if (!$errors) {
        if (SUPABASE_URL === '') {
            $errors[] = t('err_not_config');
        } else {
            $result = auth_signup($email, $password, [
                'full_name' => $fullName,
                'phone'     => $phone,
            ]);

            if ($result['ok']) {
                $session = $result['session'];
                if ($session && !empty($session['access_token'])) {
                    // Confirmación de correo desactivada → sesión directa
                    $userId  = $session['user']['id'] ?? ($result['user']['id'] ?? '');
                    $profile = fetch_profile($userId, $session['access_token']);
                    $p       = $profile['profile'] ?? [];

                    login_user([
                        'id'    => $userId,
                        'name'  => $p['full_name'] ?? $fullName,
                        'email' => $email,
                        'role'  => $p['role'] ?? 'cliente',
                    ], $session['access_token']);

                    flash_set('success', t('success_registered'));
                    redirect(BASE_URL . '/index.php');
                } else {
                    // Confirmación de correo activada
                    flash_set('success', t('reg_check_email'));
                    redirect(BASE_URL . '/login.php');
                }
            } else {
                $authError = auth_error_message($result['error']);
                $authDebug = [
                    'context' => 'registro',
                    'status'  => (int) ($result['status'] ?? 0),
                    'error'   => (string) ($result['error'] ?? 'unknown error'),
                ];
                if (($result['status'] ?? 0) === 0 || ($result['status'] ?? 0) >= 500) {
                    error_log(
                        'Supabase signup failed (HTTP ' . ($result['status'] ?? 'unknown') . '): '
                        . ($result['error'] ?? 'unknown error')
                    );
                }
                $errors[] = $authError;
            }
        }
    }
}

$pageTitle  = t('btn_register') . ' · ' . OPTICA_NAME;
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="hero-gradient py-10 sm:py-16">
    <div class="max-w-md mx-auto px-4">

        <!-- Encabezado -->
        <div class="text-center mb-6">
            <img src="<?= asset('img/logo-placeholder.svg') ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-12 mx-auto mb-3">
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-navy"><?= t('btn_register') ?></h1>
            <div class="gold-rule mt-3 mx-auto"></div>
            <p class="text-navy/60 text-sm mt-3"><?= t('hero_eyebrow') ?> 🎟️</p>
        </div>

        <!-- Tarjeta del formulario -->
        <div class="bg-white rounded-2xl shadow-xl border border-nude p-6 sm:p-8">

            <?= flash_render() ?>

            <?php if ($errors): ?>
                <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm mb-5" role="alert">
                    ⚠️
                    <ul class="list-disc ml-5 mt-1">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php if ($authDebug !== null): ?>
                    <script>
                        console.error('[Óptica Tu Visión] Error real de autenticación:', <?= json_encode($authDebug, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                    </script>
                <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="" data-register-form
                  data-phone-error="<?= e(t('err_phone')) ?>"
                  data-password-match-error="<?= e(t('err_match')) ?>">
                <?= csrf_field() ?>

                <div class="space-y-4">
                    <div>
                        <label for="full_name" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_fullname') ?> *</label>
                        <input type="text" id="full_name" name="full_name" required minlength="2" maxlength="100" autocomplete="name"
                               value="<?= e($_POST['full_name'] ?? '') ?>"
                               placeholder="Ana García"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_email') ?> *</label>
                        <input type="email" id="email" name="email" required maxlength="254" autocomplete="email"
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="tu@correo.com"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_phone') ?> *</label>
                        <input type="tel" id="phone" name="phone" required minlength="7" maxlength="20"
                               inputmode="tel" autocomplete="tel"
                               title="<?= e(t('err_phone')) ?>"
                               value="<?= e($_POST['phone'] ?? '') ?>"
                               placeholder="+57 300 123 4567"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_password') ?> *</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required minlength="6"
                                   autocomplete="new-password" aria-describedby="password-requirement"
                                   placeholder="••••••••"
                                   class="w-full border border-navy/20 rounded-xl pl-4 pr-12 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                            <button type="button" data-password-toggle="password"
                                    data-show-label="<?= e(t('show_password')) ?>"
                                    data-hide-label="<?= e(t('hide_password')) ?>"
                                    aria-label="<?= e(t('show_password')) ?>" aria-pressed="false"
                                    title="<?= e(t('show_password')) ?>"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-navy/60 hover:text-navy focus:outline-none focus:ring-2 focus:ring-gold rounded-r-xl">
                                <svg data-eye-visible aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg data-eye-hidden aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.3 0 9.8 7 9.8 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.6 8 2.2 12 2.2 12s3.5 7 9.8 7a10 10 0 0 0 3.2-.5"/>
                                </svg>
                            </button>
                        </div>
                        <p id="password-requirement" class="text-xs text-navy/50 mt-1"><?= t('err_password') ?></p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_confirm') ?> *</label>
                        <div class="relative">
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                                   autocomplete="new-password" placeholder="••••••••"
                                   class="w-full border border-navy/20 rounded-xl pl-4 pr-12 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                            <button type="button" data-password-toggle="confirm_password"
                                    data-show-label="<?= e(t('show_password')) ?>"
                                    data-hide-label="<?= e(t('hide_password')) ?>"
                                    aria-label="<?= e(t('show_password')) ?>" aria-pressed="false"
                                    title="<?= e(t('show_password')) ?>"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-navy/60 hover:text-navy focus:outline-none focus:ring-2 focus:ring-gold rounded-r-xl">
                                <svg data-eye-visible aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg data-eye-hidden aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.3 0 9.8 7 9.8 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.6 8 2.2 12 2.2 12s3.5 7 9.8 7a10 10 0 0 0 3.2-.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label class="flex items-start gap-2 text-xs text-navy/70">
                        <input type="checkbox" name="terms" <?= isset($_POST['terms']) ? 'checked' : '' ?> class="mt-0.5 accent-gold" required>
                        <span><?= t('reg_terms') ?> (<a href="<?= BASE_URL ?>/privacidad.php" class="text-golddark font-semibold hover:underline" target="_blank"><?= t('privacy') ?></a>) *</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-gold text-white font-semibold py-3.5 rounded-xl hover:bg-golddark transition shadow-lg mt-6">
                    ✨ <?= t('reg_submit') ?>
                </button>
            </form>

            <p class="text-center text-sm text-navy/70 mt-5">
                <?= t('reg_have_account') ?>
                <a href="<?= BASE_URL ?>/login.php" class="text-golddark font-semibold hover:underline"><?= t('btn_login') ?> →</a>
            </p>
        </div>

        <!-- Volver al inicio -->
        <p class="text-center mt-5">
            <a href="<?= BASE_URL ?>/index.php" class="text-sm text-navy/60 hover:text-navy">← <?= t('nav_home') ?></a>
        </p>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
