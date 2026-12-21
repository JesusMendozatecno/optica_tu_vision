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
$signupWaitSeconds = max(0, (int) ($_SESSION['signup_rate_limit_until'] ?? 0) - time());
if ($signupWaitSeconds > 0) {
    $errors[] = sprintf(
        t('err_signup_cooldown', 'El registro está en pausa. Intenta de nuevo en %d segundos.'),
        $signupWaitSeconds
    );
    $authDebug = [
        'context' => 'registro',
        'source' => 'local_signup_cooldown',
        'endpoint' => 'auth/v1/signup',
        'status' => 429,
        'error' => 'Signup paused after Supabase email rate limit.',
        'remaining_seconds' => $signupWaitSeconds,
        'occurred_at' => gmdate(DATE_ATOM),
    ];
} else {
    unset($_SESSION['signup_rate_limit_until']);
}

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    unset($_SESSION['flash']);

    $firstName = trim((string) ($_POST['first_name'] ?? ''));
    $lastName  = trim((string) ($_POST['last_name'] ?? ''));
    $fullName  = trim($firstName . ' ' . $lastName);
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phoneInput = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    $terms    = isset($_POST['terms']);
    $phoneDigits = preg_replace('/\D+/', '', $phoneInput);
    if (strlen($phoneDigits) === 12 && substr($phoneDigits, 0, 2) === '57') {
        $phoneDigits = substr($phoneDigits, 2);
    }
    $phoneIsValid = preg_match('/\A3[0-9]{9}\z/', $phoneDigits) === 1;
    $phone = $phoneIsValid ? '+57' . $phoneDigits : $phoneInput;

    // Validaciones (cliente + servidor)
    if ($firstName === '' || $lastName === '' || $email === '' || $phoneInput === '' || $password === '' || $confirm === '') {
        $errors[] = t('err_required');
    }
    if (
        ($firstName !== '' && preg_match('/\A.{1,50}\z/u', $firstName) !== 1)
        || ($lastName !== '' && preg_match('/\A.{1,50}\z/u', $lastName) !== 1)
        || ($fullName !== '' && preg_match('/\A.{2,100}\z/u', $fullName) !== 1)
    ) {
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
    if ($phoneInput !== '' && !$phoneIsValid) {
        $errors[] = t('err_phone');
    }
    if (!$terms) {
        $errors[] = t('err_terms');
    }

    // Registro en Supabase Auth
    if (!$errors) {
        if (SUPABASE_URL === '') {
            $errors[] = t('err_not_config');
            $authDebug = [
                'context' => 'registro',
                'source' => 'configuration',
                'endpoint' => 'auth/v1/signup',
                'status' => null,
                'error' => 'SUPABASE_URL is not configured.',
                'occurred_at' => gmdate(DATE_ATOM),
            ];
        } else {
            $result = auth_signup($email, $password, [
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'full_name'  => $fullName,
                'phone'      => $phone,
            ]);

            if ($result['ok']) {
                unset($_SESSION['signup_rate_limit_until']);
                $session = $result['session'];
                $userIdentities = $result['user']['identities'] ?? null;
                if (is_array($userIdentities) && $userIdentities === []) {
                    $errors[] = t('err_email_taken');
                } elseif ($session && !empty($session['access_token'])) {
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
                    flash_set('error', t('err_email_confirmation_required'));
                    redirect(BASE_URL . '/login.php');
                }
            } else {
                $authError = auth_error_message($result['error']);
                $status = (int) ($result['status'] ?? 0);
                $authDebug = [
                    'context' => 'registro',
                    'source' => 'supabase_auth',
                    'endpoint' => 'auth/v1/signup',
                    'status'  => $status,
                    'error'   => (string) ($result['error'] ?? 'unknown error'),
                    'retry_after_seconds' => $result['retry_after'] ?? null,
                    'occurred_at' => gmdate(DATE_ATOM),
                ];
                if ($status === 429) {
                    $retryAfter = (int) ($result['retry_after'] ?? 0);
                    $signupWaitSeconds = max(60, min(3600, $retryAfter));
                    $_SESSION['signup_rate_limit_until'] = time() + $signupWaitSeconds;
                    $errors[] = sprintf(
                        t('err_signup_cooldown', 'El registro está en pausa. Intenta de nuevo en %d segundos.'),
                        $signupWaitSeconds
                    );
                } else {
                    $errors[] = $authError;
                }
                if ($status === 0 || $status >= 500) {
                    error_log(
                        'Supabase signup failed (HTTP ' . $status . '): '
                        . ($result['error'] ?? 'unknown error')
                    );
                }
            }
        }
    }
}

if ($errors && $authDebug === null) {
    $authDebug = [
        'context' => 'registro',
        'source' => 'form_validation',
        'status' => null,
        'error' => implode(' | ', $errors),
        'occurred_at' => gmdate(DATE_ATOM),
    ];
}

$pageTitle  = t('btn_register') . ' · ' . OPTICA_NAME;
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="register-page">
    <div class="register-panel">
        <header class="register-heading">
            <h1><?= e(t('btn_register')) ?></h1>
            <span class="register-heading-rule" aria-hidden="true"></span>
            <p class="register-subtitle">
                <span aria-hidden="true">🎟</span>
                <?= e(t('hero_eyebrow')) ?>
            </p>
        </header>

        <div class="register-card">
            <?= flash_render() ?>

            <?php if ($errors): ?>
                <div class="register-alert" role="alert">
                    <span aria-hidden="true">⚠️</span>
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

            <form method="post" action="" class="register-form" data-register-form
                  data-phone-error="<?= e(t('err_phone')) ?>"
                  data-password-match-error="<?= e(t('err_match')) ?>">
                <?= csrf_field() ?>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="first_name"><?= e(t('reg_first_name')) ?> *</label>
                        <input class="register-input" type="text" id="first_name" name="first_name" required minlength="1" maxlength="50" autocomplete="given-name"
                               value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="Ej. Ana">
                    </div>
                </div>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="last_name"><?= e(t('reg_last_name')) ?> *</label>
                        <input class="register-input" type="text" id="last_name" name="last_name" required minlength="1" maxlength="50" autocomplete="family-name"
                               value="<?= e($_POST['last_name'] ?? '') ?>" placeholder="Ej. García">
                    </div>
                </div>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="m4 7 8 6 8-6"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="email"><?= e(t('reg_email')) ?> *</label>
                        <input class="register-input" type="email" id="email" name="email" required maxlength="254" autocomplete="email"
                               value="<?= e($_POST['email'] ?? '') ?>" placeholder="tu@correo.com">
                    </div>
                </div>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6.6 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-2.6a1 1 0 0 0-.8-1l-4-1a1 1 0 0 0-1 .3l-1.8 2.2a14 14 0 0 1-6.3-6.3l2.2-1.8a1 1 0 0 0 .3-1l-1-4a1 1 0 0 0-1-.8Z"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="phone"><?= e(t('reg_phone')) ?> *</label>
                        <div class="register-phone-wrap">
                            <span class="register-phone-prefix" aria-hidden="true">+57</span>
                            <input class="register-input" type="tel" id="phone" name="phone" required minlength="10" maxlength="20"
                                   inputmode="tel" autocomplete="tel-national" title="<?= e(t('err_phone')) ?>"
                                   value="<?= e($_POST['phone'] ?? '') ?>" placeholder="300 123 4567">
                        </div>
                    </div>
                </div>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <circle cx="12" cy="15.5" r="1"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="password"><?= e(t('reg_password')) ?> *</label>
                        <div class="register-password-wrap">
                            <input class="register-input" type="password" id="password" name="password" required minlength="6"
                                   autocomplete="new-password" aria-describedby="password-requirement" placeholder="••••••••">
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
                        <p id="password-requirement" class="register-hint"><?= e(t('err_password')) ?></p>
                    </div>
                </div>

                <div class="register-field">
                    <span class="register-field-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <circle cx="12" cy="15.5" r="1"/>
                        </svg>
                    </span>
                    <div class="register-field-content">
                        <label for="confirm_password"><?= e(t('reg_confirm')) ?> *</label>
                        <div class="register-password-wrap">
                            <input class="register-input" type="password" id="confirm_password" name="confirm_password" required minlength="6"
                                   autocomplete="new-password" placeholder="••••••••">
                            <button type="button" class="login-password-toggle" data-password-toggle="confirm_password"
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

                <label class="register-terms">
                    <input type="checkbox" name="terms" <?= isset($_POST['terms']) ? 'checked' : '' ?> required>
                    <span><?= e(t('reg_terms')) ?> (<a href="<?= BASE_URL ?>/privacidad.php" target="_blank"><?= e(t('privacy')) ?></a>) *</span>
                </label>

                <button type="submit" class="register-submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M19 8v6M16 11h6"/>
                    </svg>
                    <?= e(t('reg_submit')) ?>
                    <span aria-hidden="true">›</span>
                </button>
            </form>

            <p class="register-login-prompt">
                <?= e(t('reg_have_account')) ?>
                <a href="<?= BASE_URL ?>/login.php"><?= e(t('btn_login')) ?> →</a>
            </p>
        </div>

        <p class="register-back">
            <a href="<?= BASE_URL ?>/index.php">← <?= e(t('nav_home')) ?></a>
        </p>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
