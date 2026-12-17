<?php
/**
 * Óptica Tu Visión — Inicio de sesión
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

// ¿Ya inició sesión? → al inicio (o al panel si es staff)
if (is_logged_in()) {
    redirect(has_role('empleado', 'superadmin') ? BASE_URL . '/panel/index.php' : BASE_URL . '/index.php');
}

$errors    = [];
$authDebug = null; // error real de Supabase para mostrarlo en la consola del navegador

// --- Límite de intentos (fuerza bruta básica) ---
$attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
$blocked  = (int) $attempts['until'] > time();

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked) {
    verify_csrf();

    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = t('err_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('err_email');
    }

    if (!$errors) {
        if (SUPABASE_URL === '') {
            $errors[] = t('err_not_config');
        } else {
            $result = auth_login($email, $password);

            if ($result['ok'] && !empty($result['session']['access_token'])) {
                $session = $result['session'];
                $userId  = $session['user']['id'] ?? '';
                $profile = fetch_profile($userId, $session['access_token']);
                $p       = $profile['profile'] ?? [];

                login_user([
                    'id'    => $userId,
                    'name'  => $p['full_name'] ?? ($session['user']['user_metadata']['full_name'] ?? $email),
                    'email' => $email,
                    'role'  => $p['role'] ?? 'cliente',
                ], $session['access_token']);

                flash_set('success', t('success_login'));

                // El staff va directo al panel
                redirect(($p['role'] ?? 'cliente') !== 'cliente'
                    ? BASE_URL . '/panel/index.php'
                    : BASE_URL . '/index.php');
            }

            $status = (int) ($result['status'] ?? 0);
            $authDebug = [
                'context' => 'login',
                'status'  => $status,
                'error'   => (string) ($result['error'] ?? 'unknown error'),
            ];
            if ($status === 0 || $status >= 500) {
                error_log(
                    'Supabase login failed (HTTP ' . $status . '): '
                    . ($result['error'] ?? 'unknown error')
                );
                $errors[] = t('err_auth_connection');
            } else {
                // Credenciales inválidas → contar intento
                $attempts['count'] = ($attempts['count'] ?? 0) + 1;
                if ($attempts['count'] >= 5) {
                    $attempts = ['count' => 0, 'until' => time() + 60];
                }
                $_SESSION['login_attempts'] = $attempts;

                $errors[] = t('err_credentials');
            }
        }
    }
}

$pageTitle  = t('login_title') . ' · ' . OPTICA_NAME;
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="hero-gradient py-10 sm:py-16">
    <div class="max-w-md mx-auto px-4">

        <div class="text-center mb-6">
            <img src="<?= asset('img/logo-placeholder.svg') ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-12 mx-auto mb-3">
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-navy"><?= t('login_title') ?></h1>
            <div class="gold-rule mt-3 mx-auto"></div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl border border-nude p-6 sm:p-8">

            <?= flash_render() ?>

            <?php if ($blocked): ?>
                <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm mb-5" role="alert">
                    ⏱️ <?= t('err_too_many') ?>
                </div>
            <?php endif; ?>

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

            <form method="post" action="" novalidate>
                <?= csrf_field() ?>

                <div class="space-y-4">
                    <div>
                        <label for="email" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_email') ?> *</label>
                        <input type="email" id="email" name="email" required
                               value="<?= e($_POST['email'] ?? '') ?>"
                               placeholder="tu@correo.com"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-navy mb-1.5"><?= t('reg_password') ?> *</label>
                        <input type="password" id="password" name="password" required
                               placeholder="••••••••"
                               class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                    </div>
                </div>

                <div class="text-right mt-2">
                    <a href="<?= BASE_URL ?>/recuperar.php" class="text-xs text-golddark font-semibold hover:underline">
                        🔑 <?= t('forgot') ?>
                    </a>
                </div>

                <button type="submit" <?= $blocked ? 'disabled' : '' ?>
                        class="w-full bg-gold text-white font-semibold py-3.5 rounded-xl hover:bg-golddark transition shadow-lg mt-5 disabled:opacity-50">
                    <?= t('login_submit') ?> →
                </button>
            </form>

            <p class="text-center text-sm text-navy/70 mt-5">
                <?= t('reg_no_account') ?>
                <a href="<?= BASE_URL ?>/registro.php" class="text-golddark font-semibold hover:underline"><?= t('btn_register') ?> →</a>
            </p>
        </div>

        <p class="text-center mt-5">
            <a href="<?= BASE_URL ?>/index.php" class="text-sm text-navy/60 hover:text-navy">← <?= t('nav_home') ?></a>
        </p>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
