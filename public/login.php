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
$waitSeconds = max(0, (int) ($attempts['until'] ?? 0) - time());
$blocked  = $waitSeconds > 0;
if ($blocked) {
    $authDebug = [
        'context' => 'login',
        'source' => 'local_session_limit',
        'status' => null,
        'error' => 'Login blocked by the local session rate limit.',
        'remaining_seconds' => $waitSeconds,
        'occurred_at' => gmdate(DATE_ATOM),
    ];
}

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked) {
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
            $authDebug = [
                'context' => 'login',
                'source' => 'configuration',
                'endpoint' => 'auth/v1/token',
                'status' => null,
                'error' => 'SUPABASE_URL is not configured.',
                'occurred_at' => gmdate(DATE_ATOM),
            ];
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
            $authErrorText = (string) ($result['error'] ?? '');
            $authDebug = [
                'context' => 'login',
                'source' => $status === 429 ? 'supabase_rate_limit' : 'supabase_auth',
                'endpoint' => 'auth/v1/token',
                'status'  => $status,
                'error'   => $authErrorText !== '' ? $authErrorText : 'unknown error',
                'occurred_at' => gmdate(DATE_ATOM),
            ];
            if ($status === 0 || $status >= 500) {
                error_log(
                    'Supabase login failed (HTTP ' . $status . '): '
                    . ($authErrorText !== '' ? $authErrorText : 'unknown error')
                );
                $errors[] = t('err_auth_connection');
            } elseif (stripos($authErrorText, 'invalid login credentials') !== false) {
                $attempts['count'] = ($attempts['count'] ?? 0) + 1;
                if ($attempts['count'] >= 5) {
                    $attempts = ['count' => 0, 'until' => time() + 60];
                }
                $_SESSION['login_attempts'] = $attempts;

                $errors[] = t('err_credentials');
            } else {
                if ($status === 429) {
                    $retryAfter = (int) ($result['retry_after'] ?? 0);
                    $cooldown = max(60, min(3600, $retryAfter));
                    $attempts = ['count' => 0, 'until' => time() + $cooldown];
                    $_SESSION['login_attempts'] = $attempts;
                    $waitSeconds = $cooldown;
                    $blocked = true;
                } else {
                    error_log(
                        'Supabase login failed (HTTP ' . $status . '): '
                        . ($authErrorText !== '' ? $authErrorText : 'unknown error')
                    );
                    $errors[] = auth_error_message($authErrorText);
                }
            }
        }
    }
}

if ($errors && $authDebug === null) {
    $authDebug = [
        'context' => 'login',
        'source' => 'form_validation',
        'status' => null,
        'error' => implode(' | ', $errors),
        'occurred_at' => gmdate(DATE_ATOM),
    ];
}

$pageTitle  = t('login_title') . ' · ' . OPTICA_NAME;
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="login-page">
    <div class="login-panel">
        <header class="login-heading">
            <?php $logoFile = __DIR__ . '/assets/img/logo.png'; ?>
            <img src="<?= e(asset('img/logo.png') . (is_file($logoFile) ? '?v=' . filemtime($logoFile) : '')) ?>" alt="<?= e(OPTICA_NAME) ?>" class="login-brand">
            <h1><?= e(t('login_title')) ?></h1>
            <span class="login-heading-rule" aria-hidden="true"></span>
        </header>

        <div class="login-card">
            <?= flash_render() ?>

            <?php if ($blocked): ?>
                <div class="login-alert" role="alert">
                    ⏱️ <?= e(sprintf(t('err_too_many_wait', 'Demasiados intentos. Espera %d segundos antes de volver a intentar.'), $waitSeconds)) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="login-alert" role="alert">
                    <ul>
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($authDebug !== null): ?>
                <script>
                    console.error('[Óptica Tu Visión] Diagnóstico de acceso (sin contraseñas ni claves):', <?= json_encode($authDebug, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                </script>
            <?php endif; ?>

            <form method="post" action="" class="login-form">
                <?= csrf_field() ?>

                <div class="login-field">
                    <span class="login-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6"/>
                        </svg>
                    </span>
                    <div class="login-field-content">
                        <label for="email"><?= e(t('reg_email')) ?> *</label>
                        <input class="login-input" type="email" id="email" name="email" required autocomplete="email"
                               value="<?= e($_POST['email'] ?? '') ?>" placeholder="tu@correo.com">
                    </div>
                </div>

                <div class="login-field">
                    <span class="login-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                            <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <circle cx="12" cy="15.5" r="1"/>
                            <path stroke-linecap="round" d="M12 16.5v2"/>
                        </svg>
                    </span>
                    <div class="login-field-content">
                        <label for="password"><?= e(t('reg_password')) ?> *</label>
                        <div class="login-password-wrap">
                            <input class="login-input" type="password" id="password" name="password" required
                                   autocomplete="current-password" placeholder="••••••••">
                            <button type="button" class="login-password-toggle" data-password-toggle="password"
                                    data-show-label="<?= e(t('show_password')) ?>"
                                    data-hide-label="<?= e(t('hide_password')) ?>"
                                    aria-label="<?= e(t('show_password')) ?>" aria-pressed="false"
                                    title="<?= e(t('show_password')) ?>">
                                <svg data-eye-visible aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12 18.25 18.75 12 18.75 2.25 12 2.25 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg data-eye-hidden aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="hidden">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.3 0 9.8 7 9.8 7s-3.5 7-9.8 7a10 10 0 0 1-3.2-.5M6.2 6.2C3.6 8 2.2 12 2.2 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="login-forgot">
                    <a href="<?= BASE_URL ?>/recuperar.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="8" cy="15" r="5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m11.5 11.5 9-9M17 6l3 3m-6 0 3 3"/>
                        </svg>
                        <?= e(t('forgot')) ?>
                    </a>
                </div>

                <button type="submit" class="login-submit" <?= $blocked ? 'disabled' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                    </svg>
                    <?= e(t('login_submit')) ?>
                    <span aria-hidden="true">→</span>
                </button>
            </form>

            <div class="login-register-prompt">
                <span><?= e(t('reg_no_account')) ?></span>
                <a href="<?= BASE_URL ?>/registro.php"><?= e(t('btn_register')) ?> →</a>
            </div>
        </div>

        <p class="login-back">
            <a href="<?= BASE_URL ?>/index.php">← <?= e(t('nav_home')) ?></a>
        </p>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
