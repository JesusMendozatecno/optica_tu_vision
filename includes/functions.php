<?php
/**
 * Óptica Tu Visión — Utilidades generales
 */

require_once __DIR__ . '/config.php';

/**
 * Escapa texto para HTML (seguridad XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Formato de precio en pesos colombianos: 149000 → "$ 149.000"
 */
function format_cop($amount): string
{
    return '$ ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Responde JSON y termina la ejecución (usado por /api).
 */
function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirección segura dentro del sitio.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Código de idioma actual: 'es' | 'en'
 */
function lang_code(): string
{
    return $GLOBALS['lang'] ?? 'es';
}

/**
 * Traduce una clave del archivo de idioma actual.
 */
function t(string $key, string $default = ''): string
{
    return $GLOBALS['texts'][$key] ?? $default;
}

/**
 * Usuario en sesión (o null).
 * Estructura: ['id' => ..., 'name' => ..., 'email' => ..., 'role' => ...]
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * ¿Hay usuario autenticado?
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

/**
 * ¿El usuario actual tiene uno de los roles indicados?
 */
function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'] ?? '', $roles, true);
}

/**
 * Exige login; si no, redirige al login.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
}

/**
 * Exige un rol específico (empleado o superadmin); si no, redirige al inicio.
 */
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * Renderiza estrellas (1 a 5) a partir de un promedio.
 * Devuelve HTML con ★ doradas y ★ vacías.
 */
function star_rating(float $avg, int $size = 14): string
{
    $html = '<span class="stars text-gold inline-flex" aria-label="' . number_format($avg, 1) . ' de 5 estrellas">';
    for ($i = 1; $i <= 5; $i++) {
        $fill = $avg >= $i - 0.25 ? 'text-gold' : 'text-gray-300';
        $html .= '<span class="' . $fill . '" style="font-size:' . $size . 'px">★</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * URL absoluta de un asset (CSS, JS, imágenes).
 */
function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

/**
 * Enlace de WhatsApp con mensaje prellenado.
 */
function whatsapp_link(string $message = ''): string
{
    $text = $message !== '' ? $message : t('wa_default', 'Hola, me interesa información de sus productos y descuentos.');
    return 'https://wa.me/' . OPTICA_WHATSAPP . '?text=' . rawurlencode($text);
}
