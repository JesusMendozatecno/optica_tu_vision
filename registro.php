<?php
/**
 * Óptica Tu Visión — Registro (destino del QR)
 * Flujo: QR → /index.php (inicio) → /registro.php → /index.php con descuento de bienvenida
 */

require_once __DIR__ . '/includes/bootstrap.php';

// ¿Ya inició sesión? → al inicio
if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$errors = [];

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    $terms    = isset($_POST['terms']);

    // Validaciones (cliente + servidor)
    if ($fullName === '' || $email === '' || $phone === '' || $password === '' || $confirm === '') {
        $errors[] = t('err_required');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('err_email');
    }
    if (strlen($password) < 6) {
        $errors[] = t('err_password');
    }
    if ($password !== $confirm) {
        $errors[] = t('err_match');
    }
    if (preg_replace('/\D/', '', $phone) !== '' && strlen(preg_replace('/\D/', '', $phone)) < 7) {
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
                $errors[] = auth_error_message($result['error']);
            }
        }
    }
}

$pageTitle  = t('btn_register') . ' · ' . OPTICA_NAME;
$activePage = '';

include __DIR__ . '/includes/header.php';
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
            <?php endif; ?>

            <form method="post" action="" novalidate>
                <?= csrf_field() ?>

                <div class="space-y-4">
                    <div>
                        <label for="full_name" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_fullname') ?> *</label>
                        <input type="text" id="full_name" name="full_name" required maxlength="100"
                               value="<?= e($_POST['full_name'] ?? '') ?>"
                               placeholder="Ana García"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_email') ?> *</label>
                        <input type="email" id="email" name="email" required
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="tu@correo.com"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_phone') ?> *</label>
                        <input type="tel" id="phone" name="phone" required maxlength="20"
                               value="<?= e($_POST['phone'] ?? '') ?>"
                               placeholder="+57 300 123 4567"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_password') ?> *</label>
                        <input type="password" id="password" name="password" required minlength="6"
                               placeholder="••••••••"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                        <p class="text-xs text-navy/50 mt-1">Mínimo 6 caracteres</p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_confirm') ?> *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                               placeholder="••••••••"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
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

<?php include __DIR__ . '/includes/footer.php'; ?>
