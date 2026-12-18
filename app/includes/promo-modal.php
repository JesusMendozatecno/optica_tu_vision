<?php
/**
 * Óptica Tu Visión — Ventana modal promocional (diseños en archivo JSON)
 *
 * El superadmin diseña hasta 3 ventanas activas (mínimo 1) desde
 * /panel/promo-ventana.php. Cada ventana es solo una imagen de fondo
 * con el mensaje promocional encima (sin botones y sin scrollbar).
 *
 * Los diseños se guardan en app/data/promo-modals.json (archivo local,
 * fuera de git) y las imágenes subidas en public/assets/img/promotions/.
 *
 * Uso en una página:
 *   require_once dirname(__DIR__) . '/app/includes/promo-modal.php';
 *   promo_modal_render();   // imprime los <dialog> de las ventanas activas
 */

// ---------------------------------------------------------------
// ARCHIVO Y DISEÑOS
// ---------------------------------------------------------------

/** Archivo JSON donde se guardan los diseños. */
function promo_modal_data_file(): string
{
    return dirname(__DIR__) . '/data/promo-modals.json';
}

/** Diseño por defecto (si aún no existe el archivo o está vacío). */
function promo_modal_default_design(): array
{
    return [
        'name'            => 'Promoción principal',
        'active'          => true,
        'image'           => 'img/promotions/cta-ahorrar.jpg',
        'title'           => '¡Hay descuentos para ti!',
        'message'         => 'Regístrate y consulta los cupones disponibles para ahorrar en tus lentes favoritos.',
        'font'            => 'playfair',
        'title_size'      => 40,
        'message_size'    => 17,
        'vpos'            => 'center',
        'halign'          => 'center',
        'title_color'     => '#FFFFFF',
        'message_color'   => '#FFFFFF',
        'overlay'         => '#1E3A5F',
        'overlay_opacity' => 40,
        'bg_color'        => '#1E3A5F',
    ];
}

/** Limita un entero entre mínimo y máximo. */
function promo_modal_clamp($value, int $min, int $max): int
{
    return max($min, min($max, (int) $value));
}

/** Valida un color hexadecimal (#RRGGBB); si no lo es, devuelve el respaldo. */
function promo_modal_color($value, string $fallback): string
{
    $value = trim((string) $value);
    return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? strtoupper($value) : $fallback;
}

/** Normaliza un diseño: aplica valores por defecto y límites de seguridad. */
function promo_modal_normalize(array $d): array
{
    $base = promo_modal_default_design();
    $out  = array_merge($base, array_intersect_key($d, $base));

    // Identificador único (se usa en el DOM y en sessionStorage)
    $id = strtolower(trim((string) ($d['id'] ?? '')));
    $id = trim(preg_replace('/[^a-z0-9\-]+/', '-', $id), '-');
    $out['id'] = $id !== '' ? $id : 'promo-' . bin2hex(random_bytes(3));

    $out['name']   = trim((string) $out['name']);
    $out['title']  = trim((string) $out['title']);
    $out['message'] = trim((string) $out['message']);
    if ($out['name'] === '') {
        $out['name'] = 'Ventana promocional';
    }

    $out['active'] = (bool) $out['active'];

    if (!in_array($out['font'], ['playfair', 'montserrat'], true)) {
        $out['font'] = 'playfair';
    }
    if (!in_array($out['vpos'], ['top', 'center', 'bottom'], true)) {
        $out['vpos'] = 'center';
    }
    if (!in_array($out['halign'], ['left', 'center', 'right'], true)) {
        $out['halign'] = 'center';
    }

    $out['title_size']      = promo_modal_clamp($out['title_size'], 10, 90);
    $out['message_size']    = promo_modal_clamp($out['message_size'], 8, 40);
    $out['overlay_opacity'] = promo_modal_clamp($out['overlay_opacity'], 0, 90);

    $out['title_color']   = promo_modal_color($out['title_color'], '#FFFFFF');
    $out['message_color'] = promo_modal_color($out['message_color'], '#FFFFFF');
    $out['overlay']       = promo_modal_color($out['overlay'], '#1E3A5F');
    $out['bg_color']      = promo_modal_color($out['bg_color'], '#1E3A5F');

    $out['image'] = trim((string) $out['image']);

    return $out;
}

/** Carga todos los diseños (o los por defecto si no hay archivo). */
function promo_modals(): array
{
    $designs = [];
    $file    = promo_modal_data_file();

    if (is_readable($file)) {
        $raw = file_get_contents($file);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $designs = $decoded;
            }
        }
    }

    if (!$designs) {
        return [promo_modal_default_design()];
    }

    $clean = [];
    $used  = [];
    foreach ($designs as $d) {
        if (!is_array($d)) {
            continue;
        }
        $design = promo_modal_normalize($d);
        if (isset($used[$design['id']])) { // id duplicado → regenerarlo
            $design['id'] = 'promo-' . bin2hex(random_bytes(3));
        }
        $used[$design['id']] = true;
        $clean[] = $design;
    }

    return $clean ?: [promo_modal_default_design()];
}

/** Guarda la lista completa de diseños en el archivo JSON. */
function promo_modals_save(array $designs): bool
{
    $file = promo_modal_data_file();
    $dir  = dirname($file);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }

    $json = json_encode(array_values($designs), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return file_put_contents($file, $json . "\n", LOCK_EX) !== false;
}

// ---------------------------------------------------------------
// REGLAS: mínimo 1 activa, máximo 3 activas
// ---------------------------------------------------------------

/** Diseños marcados como activos (máximo 3, por si acaso). */
function promo_modal_active_designs(): array
{
    $active = array_values(array_filter(promo_modals(), function ($d) {
        return !empty($d['active']);
    }));

    return array_slice($active, 0, 3);
}

/** ¿Se puede activar este diseño? (máximo 3 activas) */
function promo_modal_can_activate(array $designs, string $id): bool
{
    foreach ($designs as $d) {
        if ($d['id'] === $id && !empty($d['active'])) {
            return true; // ya estaba activo
        }
    }

    return count(promo_modal_active_designs()) < 3;
}

/** ¿Se puede desactivar este diseño? (mínimo 1 activa) */
function promo_modal_can_deactivate(array $designs, string $id): bool
{
    foreach ($designs as $d) {
        if ($d['id'] === $id && empty($d['active'])) {
            return false; // ya estaba inactivo
        }
    }

    return count(promo_modal_active_designs()) > 1;
}

// ---------------------------------------------------------------
// IMÁGENES
// ---------------------------------------------------------------

/**
 * Guarda la imagen subida en public/assets/img/promotions/.
 * Devuelve ['ok' => true, 'path' => 'img/promotions/archivo.jpg']
 * o      ['ok' => false, 'error' => 'mensaje'].
 */
function promo_modal_store_image(array $file): array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE || $error === UPLOAD_ERR_OK && empty($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'no-file'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No se pudo subir el archivo (código ' . $error . ').'];
    }
    if (($file['size'] ?? 0) > 6 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'La imagen no puede superar 6 MB.'];
    }

    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $map = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif'];
    if (!isset($map[$ext])) {
        return ['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG, WEBP o GIF.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'El archivo no es una imagen válida.'];
    }

    $dir = dirname(__DIR__, 2) . '/public/assets/img/promotions';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'No se pudo crear la carpeta de imágenes.'];
    }

    $name = 'promo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $map[$ext];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['ok' => false, 'error' => 'No se pudo guardar la imagen en el servidor.'];
    }

    return ['ok' => true, 'path' => 'img/promotions/' . $name];
}

/** URL final de la imagen del diseño (externa o archivo local). */
function promo_modal_image_url(array $design): string
{
    $img = trim((string) ($design['image'] ?? ''));
    if ($img === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $img) || strpos($img, 'data:') === 0) {
        return $img;
    }
    if (strpos($img, 'assets/') === 0) {
        $img = substr($img, 7);
    }
    if (strpos($img, '/') !== 0) {
        return asset($img);
    }

    return BASE_URL . $img;
}

// ---------------------------------------------------------------
// RENDER (página principal)
// ---------------------------------------------------------------

/** Familia tipográfica según el diseño. */
function promo_modal_font_family(string $font): string
{
    return $font === 'montserrat'
        ? "'Montserrat', Arial, sans-serif"
        : "'Playfair Display', Georgia, serif";
}

/** Justificación vertical del texto. */
function promo_modal_justify(string $vpos): string
{
    return ['top' => 'flex-start', 'bottom' => 'flex-end'][$vpos] ?? 'center';
}

/** Alineación horizontal del texto. */
function promo_modal_align(string $halign): string
{
    return ['left' => 'flex-start', 'right' => 'flex-end'][$halign] ?? 'center';
}

/**
 * Imprime los <dialog> de las ventanas activas (mínimo 1, máximo 3).
 * Solo imagen de fondo + mensaje promocional + botón de cerrar (X).
 */
function promo_modal_render(): void
{
    foreach (promo_modal_active_designs() as $design) {
        $id     = 'promo-modal-' . $design['id'];
        $url    = promo_modal_image_url($design);
        $title  = $design['title'] !== '' ? $design['title'] : $design['name'];
        ?>
<dialog class="promo-modal"
        id="<?= e($id) ?>"
        data-promo-modal
        aria-labelledby="<?= e($id) ?>-title"
        style="background-color: <?= e($design['bg_color']) ?>; font-family: <?= e(promo_modal_font_family($design['font'])) ?>;">
    <div class="promo-modal-image" <?= $url !== '' ? 'style="background-image: url(\'' . e($url) . '\');"' : '' ?> aria-hidden="true"></div>
    <div class="promo-modal-overlay" aria-hidden="true"
         style="background-color: <?= e($design['overlay']) ?>; opacity: <?= number_format($design['overlay_opacity'] / 100, 2, '.', '') ?>;"></div>
    <div class="promo-modal-text"
         style="justify-content: <?= promo_modal_justify($design['vpos']) ?>; align-items: <?= promo_modal_align($design['halign']) ?>; text-align: <?= e($design['halign']) ?>;">
        <h2 id="<?= e($id) ?>-title" style="color: <?= e($design['title_color']) ?>; font-size: <?= (int) $design['title_size'] ?>px;">
            <?= e($title) ?>
        </h2>
        <?php if ($design['message'] !== ''): ?>
            <p style="color: <?= e($design['message_color']) ?>; font-size: <?= (int) $design['message_size'] ?>px;">
                <?= e($design['message']) ?>
            </p>
        <?php endif; ?>
    </div>
    <button type="button" class="promo-modal-close" data-promo-close aria-label="<?= e(t('promo_modal_close', 'Cerrar promoción')) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18"/>
        </svg>
    </button>
</dialog>
        <?php
    }
}
