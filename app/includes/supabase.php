<?php
/**
 * Óptica Tu Visión — Cliente de la API REST de Supabase (vía cURL)
 *
 * Reglas de seguridad:
 *  - Las claves de API van solo en el servidor (este archivo), jamás en el HTML.
 *  - La clave SERVICE_ROLE se usa solo en endpoints del panel (/api/admin).
 *  - El navegador nunca habla directo con Supabase: siempre pasa por PHP.
 */

require_once __DIR__ . '/config.php';

/**
 * Petición genérica a Supabase (PostgREST o Auth).
 *
 * @param string $method   GET | POST | PATCH | DELETE | PUT
 * @param string $path     Ej: 'rest/v1/products' o 'auth/v1/token'
 * @param array  $body     Cuerpo JSON (opcional)
 * @param array  $query    Parámetros de URL (opcional)
 * @param bool   $service  Usar clave service_role (solo panel/admin)
 * @param string $authToken Token de acceso del usuario (opcional)
 */
function supabase_request(
    string $method,
    string $path,
    ?array $body = null,
    array $query = [],
    bool $service = false,
    ?string $authToken = null
): array {
    if (SUPABASE_URL === '') {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'SUPABASE_URL no configurada (falta .env)'];
    }
    if ($service && SUPABASE_SERVICE_KEY === '') {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'SUPABASE_SERVICE_KEY no configurada (funciones administrativas no disponibles)'];
    }
    $apiKey = $service
        ? SUPABASE_SERVICE_KEY
        : (SUPABASE_PUBLISHABLE_KEY !== '' ? SUPABASE_PUBLISHABLE_KEY : SUPABASE_ANON_KEY);
    if (!$service && $apiKey === '') {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'Configura SUPABASE_PUBLISHABLE_KEY o SUPABASE_ANON_KEY en .env'];
    }
    $url = rtrim(SUPABASE_URL, '/') . '/' . ltrim($path, '/');
    if ($query) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
    }

    $headers = [
        'apikey: ' . $apiKey,
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    if ($service) {
        if (strpos(SUPABASE_SERVICE_KEY, 'sb_secret_') !== 0) {
            $headers[] = 'Authorization: Bearer ' . SUPABASE_SERVICE_KEY;
        }
    } elseif ($authToken !== null && $authToken !== '') {
        $headers[] = 'Authorization: Bearer ' . $authToken;
    } elseif (SUPABASE_ANON_KEY !== '') {
        $headers[] = 'Authorization: Bearer ' . SUPABASE_ANON_KEY;
    }
    if (in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
        $headers[] = 'Prefer: return=representation';
    }

    $caBundle = env('CURL_CA_BUNDLE', (string) ini_get('curl.cainfo'));
    if ($caBundle === '' && !empty($_SERVER['DOCUMENT_ROOT'])) {
        $xamppBundle = dirname(rtrim((string) $_SERVER['DOCUMENT_ROOT'], '\\/'))
            . DIRECTORY_SEPARATOR . 'apache'
            . DIRECTORY_SEPARATOR . 'bin'
            . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt';
        if (is_readable($xamppBundle)) {
            $caBundle = $xamppBundle;
        }
    }

    $retryAfter = null;
    $ch = curl_init();
    $curlOptions = [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        // Fallo rápido: si Supabase no responde, la página sigue sin datos en vez de colgar 30s
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_ENCODING       => '',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $headerLine) use (&$retryAfter): int {
            if (stripos($headerLine, 'Retry-After:') === 0) {
                $value = trim(substr($headerLine, strlen('Retry-After:')));
                if (ctype_digit($value)) {
                    $retryAfter = (int) $value;
                } else {
                    $retryAt = strtotime($value);
                    $retryAfter = $retryAt === false ? null : max(0, $retryAt - time());
                }
            }
            return strlen($headerLine);
        },
    ];
    if ($caBundle !== '') {
        $curlOptions[CURLOPT_CAINFO] = $caBundle;
    }
    curl_setopt_array($ch, $curlOptions);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }

    $response = curl_exec($ch);
    $status   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'Error de red: ' . $curlErr];
    }

    $decoded = json_decode($response, true);
    $ok = $status >= 200 && $status < 300;

    $error = null;
    if (!$ok) {
        // Supabase devuelve { "message": ..., "code": ..., "details": ... }
        $error = $decoded['message'] ?? $decoded['error_description'] ?? $decoded['error'] ?? $decoded['msg'] ?? ('HTTP ' . $status);
        if (is_array($error)) {
            $error = json_encode($error, JSON_UNESCAPED_UNICODE);
        }
    }

    return [
        'ok'          => $ok,
        'status'      => $status,
        'data'        => $decoded,
        'error'       => $error,
        'retry_after' => $retryAfter,
    ];
}

/**
 * Atajo: GET con retorno de datos.
 */
function supabase_get(string $path, array $query = [], bool $service = false, ?string $token = null): array
{
    return supabase_request('GET', $path, null, $query, $service, $token);
}

/**
 * Atajo: POST con retorno de datos.
 */
function supabase_post(string $path, array $body, bool $service = false, ?string $token = null): array
{
    return supabase_request('POST', $path, $body, [], $service, $token);
}

// ---------------------------------------------------------------
// AUTH (Supabase Auth)
// ---------------------------------------------------------------

/**
 * Registrar un nuevo usuario. Devuelve ['ok','status','user','session','error'].
 */
function auth_signup(string $email, string $password, array $metadata = []): array
{
    $payload = [
        'email'    => $email,
        'password' => $password,
    ];
    if ($metadata !== []) {
        $payload['data'] = $metadata;
    }

    $res = supabase_post('auth/v1/signup', $payload);
    return [
        'ok'      => $res['ok'],
        'status'  => $res['status'],
        'user'    => $res['data']['user'] ?? null,
        'session' => $res['data']['session'] ?? null,
        'error'   => $res['error'],
        'retry_after' => $res['retry_after'] ?? null,
    ];
}

/**
 * Iniciar sesión (grant_type=password). Devuelve access_token y user.
 */
function auth_login(string $email, string $password): array
{
    $res = supabase_request('POST', 'auth/v1/token?grant_type=password', [
        'email'    => $email,
        'password' => $password,
    ]);
    return [
        'ok'      => $res['ok'],
        'status'  => $res['status'],         // HTTP real (sin esto, todo fallo parecía "status 0" = error de red)
        'session' => $res['data'] ?? null,   // access_token, refresh_token, user
        'error'   => $res['error'],
        'retry_after' => $res['retry_after'] ?? null,
    ];
}

/**
 * Recuperar contraseña: envía email de reseteo desde Supabase Auth.
 */
function auth_recover(string $email, string $redirectTo): array
{
    $res = supabase_post('auth/v1/recover', [
        'email'     => $email,
        'redirect_to' => $redirectTo,
    ]);
    return ['ok' => $res['ok'], 'status' => $res['status'], 'error' => $res['error']];
}

/**
 * Obtiene el perfil (tabla profiles) de un usuario por su ID.
 * Usa el token del usuario para respetar las políticas RLS.
 */
function fetch_profile(string $userId, ?string $token = null): array
{
    $res = supabase_get('rest/v1/profiles', [
        'id'     => 'eq.' . $userId,
        'select' => '*',
        'limit'  => '1',
    ], false, $token);

    $profile = null;
    if (is_array($res['data']) && isset($res['data'][0])) {
        $profile = $res['data'][0];
    }
    return ['ok' => $res['ok'], 'profile' => $profile, 'error' => $res['error']];
}

/**
 * Traduce errores comunes de Supabase Auth a mensajes del sitio.
 */
function auth_error_message(?string $error): string
{
    $raw = (string) $error;
    if (
        stripos($raw, 'Error de red') !== false
        || stripos($raw, 'SSL certificate') !== false
        || stripos($raw, 'OpenSSL verify result') !== false
        || stripos($raw, 'unable to get local issuer certificate') !== false
    ) {
        return t('err_auth_connection', 'No se pudo conectar con Supabase. Inténtalo nuevamente en unos minutos.');
    }
    if (
        stripos($raw, 'invalid api key') !== false
        || stripos($raw, 'no api key found') !== false
        || stripos($raw, 'api key is required') !== false
        || stripos($raw, 'configura SUPABASE_PUBLISHABLE_KEY') !== false
    ) {
        return t('err_supabase_key', 'Supabase rechazó la clave pública. Revisa SUPABASE_PUBLISHABLE_KEY en .env.');
    }
    if (stripos($raw, 'email not confirmed') !== false) {
        return t('err_email_not_confirmed', 'Confirma tu correo electrónico antes de iniciar sesión.');
    }
    if (
        stripos($raw, 'already registered') !== false
        || stripos($raw, 'already exists') !== false
        || stripos($raw, 'user exists') !== false
    ) {
        return t('err_email_taken', 'Este correo ya está registrado.');
    }
    if (
        stripos($raw, 'signup is disabled') !== false
        || stripos($raw, 'signups not allowed') !== false
        || stripos($raw, 'email provider is disabled') !== false
    ) {
        return t('err_signup_disabled', 'El registro por correo está deshabilitado en Supabase.');
    }
    if (
        stripos($raw, 'email address not authorized') !== false
        || stripos($raw, 'email_address_not_authorized') !== false
        || stripos($raw, 'confirmation email') !== false
        || stripos($raw, 'failed to send email') !== false
        || stripos($raw, 'smtp') !== false
    ) {
        return t('err_email_delivery', 'Supabase no pudo enviar el correo de confirmación. Revisa la configuración de correo.');
    }
    if (stripos($raw, 'email rate limit exceeded') !== false) {
        return t(
            'err_email_rate_limit',
            'Supabase alcanzó el límite de correos de confirmación. Espera antes de volver a registrarte o configura un SMTP propio.'
        );
    }
    if (stripos($raw, 'database error saving new user') !== false || stripos($raw, 'database error') !== false) {
        return t('err_signup_profile', 'Supabase no pudo crear el perfil. Revisa la tabla profiles y su trigger de registro.');
    }
    if (stripos($raw, 'invalid email') !== false || stripos($raw, 'email is invalid') !== false) {
        return t('err_email', 'Ingresa un correo válido.');
    }
    if (stripos($raw, 'password') !== false) {
        return t('err_password', 'La contraseña debe tener al menos 6 caracteres.');
    }
    if (
        stripos($raw, 'rate limit') !== false
        || stripos($raw, 'too many') !== false
        || stripos($raw, 'too many requests') !== false
    ) {
        return t('err_too_many', 'Demasiados intentos. Espera un minuto.');
    }
    return t('err_generic', 'Ocurrió un error. Inténtalo de nuevo.');
}
