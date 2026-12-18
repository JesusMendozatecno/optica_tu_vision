<?php
/**
 * Óptica Tu Visión — Panel: diseño de la ventana modal promocional (solo SUPERADMIN)
 *
 * Aquí se crean y modifican las ventanas de promoción que aparecen en el
 * inicio: solo imagen de fondo + mensaje promocional (sin botones y sin
 * scrollbar). Se pueden tener mínimo 1 y máximo 3 ventanas activas.
 *
 * Acciones POST: create | save | toggle | delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
require_once dirname(__DIR__, 2) . '/app/includes/promo-modal.php';
panel_require_staff();

if (!is_super()) {
    flash_set('error', 'Esta sección es exclusiva del superadmin.');
    redirect(BASE_URL . '/panel/index.php');
}

/** Devuelve el índice de un diseño por su id (o -1). */
function promo_modal_index_of(array $designs, string $id): int
{
    foreach ($designs as $i => $d) {
        if ($d['id'] === $id) {
            return $i;
        }
    }

    return -1;
}

/** Campos del formulario → array de diseño (sin id ni active). */
function promo_modal_from_post(): array
{
    return promo_modal_normalize([
        'name'            => (string) ($_POST['name'] ?? ''),
        'title'           => (string) ($_POST['title'] ?? ''),
        'message'         => (string) ($_POST['message'] ?? ''),
        'image'           => (string) ($_POST['image_current'] ?? ''),
        'font'            => (string) ($_POST['font'] ?? 'playfair'),
        'title_size'      => (int) ($_POST['title_size'] ?? 40),
        'message_size'    => (int) ($_POST['message_size'] ?? 17),
        'vpos'            => (string) ($_POST['vpos'] ?? 'center'),
        'halign'          => (string) ($_POST['halign'] ?? 'center'),
        'title_color'     => (string) ($_POST['title_color'] ?? '#FFFFFF'),
        'message_color'   => (string) ($_POST['message_color'] ?? '#FFFFFF'),
        'overlay'         => (string) ($_POST['overlay'] ?? '#1E3A5F'),
        'overlay_opacity' => (int) ($_POST['overlay_opacity'] ?? 40),
        'bg_color'        => (string) ($_POST['bg_color'] ?? '#1E3A5F'),
    ]);
}

// ---------------------------------------------------------------
// Acciones POST
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action  = (string) ($_POST['action'] ?? '');
    $designs = promo_modals();
    $id      = (string) ($_POST['id'] ?? '');

    if ($action === 'create') {
        $design = promo_modal_from_post();
        $design['id']     = 'promo-' . bin2hex(random_bytes(4));
        $design['active'] = false; // se activa desde la lista (respeta el máximo de 3)

        // Imagen subida o URL externa
        if (!empty($_FILES['image']['name'])) {
            $upload = promo_modal_store_image($_FILES['image']);
            if (!$upload['ok']) {
                flash_set('error', $upload['error']);
                redirect(BASE_URL . '/panel/promo-ventana.php?new=1');
            }
            $design['image'] = $upload['path'];
        } elseif (trim((string) ($_POST['image_url'] ?? '')) !== '') {
            $design['image'] = trim((string) $_POST['image_url']);
        }

        if ($design['title'] === '' && $design['message'] === '') {
            flash_set('error', 'Escribe al menos el título o el mensaje de la promoción.');
            redirect(BASE_URL . '/panel/promo-ventana.php?new=1');
        }

        $designs[] = $design;
        if (!promo_modals_save($designs)) {
            flash_set('error', 'No se pudo guardar el archivo de diseños.');
            redirect(BASE_URL . '/panel/promo-ventana.php?new=1');
        }

        flash_set('success', 'Ventana creada. Actívala desde la lista para que se muestre en el inicio.');
        redirect(BASE_URL . '/panel/promo-ventana.php');
    }

    if ($action === 'save') {
        $index = promo_modal_index_of($designs, $id);
        if ($index < 0) {
            flash_set('error', 'No se encontró la ventana solicitada.');
            redirect(BASE_URL . '/panel/promo-ventana.php');
        }

        $wasActive = !empty($designs[$index]['active']);
        $nowActive = ($_POST['active'] ?? '') === '1';

        // Reglas: mínimo 1 activa, máximo 3 activas
        if ($nowActive && !$wasActive && !promo_modal_can_activate($designs, $id)) {
            flash_set('error', 'Ya hay 3 ventanas activas. Desactiva una antes de activar esta.');
            redirect(BASE_URL . '/panel/promo-ventana.php?edit=' . rawurlencode($id));
        }
        if (!$nowActive && $wasActive && !promo_modal_can_deactivate($designs, $id)) {
            flash_set('error', 'Debe haber al menos 1 ventana activa en el inicio.');
            redirect(BASE_URL . '/panel/promo-ventana.php?edit=' . rawurlencode($id));
        }

        $design = promo_modal_from_post();
        $design['id']     = $id;
        $design['active'] = $nowActive;

        // Imagen: subida nueva > URL escrita > la actual
        if (!empty($_FILES['image']['name'])) {
            $upload = promo_modal_store_image($_FILES['image']);
            if (!$upload['ok']) {
                flash_set('error', $upload['error']);
                redirect(BASE_URL . '/panel/promo-ventana.php?edit=' . rawurlencode($id));
            }
            $design['image'] = $upload['path'];
        } elseif (trim((string) ($_POST['image_url'] ?? '')) !== '') {
            $design['image'] = trim((string) $_POST['image_url']);
        }

        if ($design['title'] === '' && $design['message'] === '') {
            flash_set('error', 'Escribe al menos el título o el mensaje de la promoción.');
            redirect(BASE_URL . '/panel/promo-ventana.php?edit=' . rawurlencode($id));
        }

        $designs[$index] = $design;
        if (!promo_modals_save($designs)) {
            flash_set('error', 'No se pudo guardar el archivo de diseños.');
            redirect(BASE_URL . '/panel/promo-ventana.php?edit=' . rawurlencode($id));
        }

        flash_set('success', 'Cambios guardados correctamente.');
        redirect(BASE_URL . '/panel/promo-ventana.php');
    }

    if ($action === 'toggle') {
        $index = promo_modal_index_of($designs, $id);
        if ($index < 0) {
            flash_set('error', 'No se encontró la ventana solicitada.');
            redirect(BASE_URL . '/panel/promo-ventana.php');
        }

        $nowActive = ($_POST['active'] ?? '') === '1';

        if ($nowActive && !promo_modal_can_activate($designs, $id)) {
            flash_set('error', 'Ya hay 3 ventanas activas. Desactiva una antes de activar otra.');
        } elseif (!$nowActive && !promo_modal_can_deactivate($designs, $id)) {
            flash_set('error', 'Debe haber al menos 1 ventana activa en el inicio.');
        } else {
            $designs[$index]['active'] = $nowActive;
            if (promo_modals_save($designs)) {
                flash_set('success', $nowActive ? 'Ventana activada: ya se muestra en el inicio.' : 'Ventana desactivada.');
            } else {
                flash_set('error', 'No se pudo guardar el archivo de diseños.');
            }
        }

        redirect(BASE_URL . '/panel/promo-ventana.php');
    }

    if ($action === 'delete') {
        $index = promo_modal_index_of($designs, $id);
        if ($index < 0) {
            flash_set('error', 'No se encontró la ventana solicitada.');
            redirect(BASE_URL . '/panel/promo-ventana.php');
        }

        if (!empty($designs[$index]['active']) && !promo_modal_can_deactivate($designs, $id)) {
            flash_set('error', 'No puedes eliminar la única ventana activa. Activa otra primero.');
            redirect(BASE_URL . '/panel/promo-ventana.php');
        }

        array_splice($designs, $index, 1);
        if (!$designs) {
            $designs = [promo_modal_default_design()]; // nunca quedarse sin ventanas
        }
        if (!promo_modals_save($designs)) {
            flash_set('error', 'No se pudo guardar el archivo de diseños.');
            redirect(BASE_URL . '/panel/promo-ventana.php');
        }

        flash_set('success', 'Ventana eliminada.');
        redirect(BASE_URL . '/panel/promo-ventana.php');
    }

    flash_set('error', 'Acción no reconocida.');
    redirect(BASE_URL . '/panel/promo-ventana.php');
}

// ---------------------------------------------------------------
// Datos para la vista
// ---------------------------------------------------------------
$designs    = promo_modals();
$activeCount = count(promo_modal_active_designs());

$editing = null;
$isNew   = isset($_GET['new']);
if (isset($_GET['edit'])) {
    $index = promo_modal_index_of($designs, (string) $_GET['edit']);
    if ($index >= 0) {
        $editing = $designs[$index];
    } else {
        flash_set('error', 'No se encontró la ventana solicitada.');
        redirect(BASE_URL . '/panel/promo-ventana.php');
    }
}
if ($isNew) {
    $editing = promo_modal_default_design();
    $editing['id']     = '';
    $editing['active'] = false;
}

$canAdd = count($designs) < 6; // tope práctico de diseños guardados

panel_header('Ventana promocional', 'promo-ventana');
?>

<div class="max-w-5xl">

    <!-- ===== Aviso de reglas ===== -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-4 sm:p-5 mb-6 flex flex-wrap items-center gap-3 justify-between">
        <div class="text-sm text-navy">
            <p class="font-semibold">🖼️ Diseño de la ventana promocional</p>
            <p class="text-xs mt-1" style="color:rgba(30,58,95,.6)">
                La ventana muestra solo la imagen de fondo y el mensaje (sin botones y sin scrollbar).
                Mínimo <b>1</b> activa · máximo <b>3</b> activas · hoy: <b><?= $activeCount ?></b> activa<?= $activeCount === 1 ? '' : 's' ?>.
            </p>
        </div>
        <?php if (!$isNew && !$editing && $canAdd): ?>
            <a href="?new=1" class="bg-gold text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow text-sm">＋ Nueva ventana</a>
        <?php endif; ?>
    </div>

    <?php if ($editing !== null): ?>
        <!-- ===== Editor / creación ===== -->
        <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-lg font-bold text-navy">
                    <?= $isNew ? '✨ Nueva ventana promocional' : '🎨 Editar: ' . e($editing['name']) ?>
                </h2>
                <a href="promo-ventana.php" class="text-sm font-semibold text-golddark hover:underline">✕ Cerrar</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- ---------- Formulario ---------- -->
                <form method="post" action="promo-ventana.php" enctype="multipart/form-data" class="space-y-4" id="promo-design-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $isNew ? 'create' : 'save' ?>">
                    <input type="hidden" name="id" value="<?= e($editing['id']) ?>">
                    <input type="hidden" name="image_current" value="<?= e($editing['image']) ?>">

                    <div>
                        <label class="block text-xs font-semibold text-navy mb-1">Nombre interno *</label>
                        <input type="text" name="name" required maxlength="60" value="<?= e($editing['name']) ?>" placeholder="Ej: Promo lentes de sol"
                               class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-navy mb-1">Título de la promoción</label>
                        <input type="text" name="title" maxlength="90" value="<?= e($editing['title']) ?>" placeholder="¡Hay descuentos para ti!"
                               data-preview="title"
                               class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-navy mb-1">Mensaje promocional</label>
                        <textarea name="message" rows="3" maxlength="300" placeholder="Regístrate y ahorra en tus lentes favoritos."
                                  data-preview="message"
                                  class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50"><?= e($editing['message']) ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Imagen de fondo (JPG/PNG/WEBP, máx. 6 MB)</label>
                            <input type="file" name="image" accept="image/*"
                                   class="w-full text-xs text-navy file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-nudelight file:text-navy file:text-xs file:font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">…o URL de una imagen</label>
                            <input type="url" name="image_url" placeholder="https://… (vacío = mantener la actual)"
                                   class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Letra</label>
                            <select name="font" data-preview="font"
                                    class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                                <option value="playfair" <?= $editing['font'] === 'playfair' ? 'selected' : '' ?>>Playfair Display (elegante)</option>
                                <option value="montserrat" <?= $editing['font'] === 'montserrat' ? 'selected' : '' ?>>Montserrat (moderna)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Posición vertical</label>
                            <select name="vpos" data-preview="vpos"
                                    class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                                <option value="top" <?= $editing['vpos'] === 'top' ? 'selected' : '' ?>>Arriba</option>
                                <option value="center" <?= $editing['vpos'] === 'center' ? 'selected' : '' ?>>Centro</option>
                                <option value="bottom" <?= $editing['vpos'] === 'bottom' ? 'selected' : '' ?>>Abajo</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Alineación</label>
                            <select name="halign" data-preview="halign"
                                    class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                                <option value="left" <?= $editing['halign'] === 'left' ? 'selected' : '' ?>>Izquierda</option>
                                <option value="center" <?= $editing['halign'] === 'center' ? 'selected' : '' ?>>Centro</option>
                                <option value="right" <?= $editing['halign'] === 'right' ? 'selected' : '' ?>>Derecha</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Título (px)</label>
                            <input type="number" name="title_size" min="10" max="90" value="<?= (int) $editing['title_size'] ?>" data-preview="title_size"
                                   class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Mensaje (px)</label>
                            <input type="number" name="message_size" min="8" max="40" value="<?= (int) $editing['message_size'] ?>" data-preview="message_size"
                                   class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Color del título</label>
                            <input type="color" name="title_color" value="<?= e($editing['title_color']) ?>" data-preview="title_color"
                                   class="w-full h-10 rounded-lg border border-navy/20 cursor-pointer bg-page/50">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Color del mensaje</label>
                            <input type="color" name="message_color" value="<?= e($editing['message_color']) ?>" data-preview="message_color"
                                   class="w-full h-10 rounded-lg border border-navy/20 cursor-pointer bg-page/50">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Fondo (respaldo)</label>
                            <input type="color" name="bg_color" value="<?= e($editing['bg_color']) ?>" data-preview="bg_color"
                                   class="w-full h-10 rounded-lg border border-navy/20 cursor-pointer bg-page/50">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Velo sobre la imagen: <span data-preview="overlay_opacity_text"><?= (int) $editing['overlay_opacity'] ?>%</span></label>
                            <input type="range" name="overlay_opacity" min="0" max="90" value="<?= (int) $editing['overlay_opacity'] ?>" data-preview="overlay_opacity"
                                   class="w-full accent-[#C9A227]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-navy mb-1">Color del velo</label>
                            <input type="color" name="overlay" value="<?= e($editing['overlay']) ?>" data-preview="overlay"
                                   class="w-full h-10 rounded-lg border border-navy/20 cursor-pointer bg-page/50">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-navy">
                        <input type="checkbox" name="active" value="1" class="w-4 h-4 accent-[#C9A227]" <?= !empty($editing['active']) ? 'checked' : '' ?>>
                        Mostrar esta ventana en el inicio
                        <span class="text-xs" style="color:rgba(30,58,95,.55)">(mínimo 1 y máximo 3 activas)</span>
                    </label>

                    <div class="flex gap-3 pt-1">
                        <button type="submit" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">💾 Guardar</button>
                        <a href="promo-ventana.php" class="px-6 py-3 rounded-xl border border-navy/20 font-semibold text-navy hover:bg-nudelight transition">Cancelar</a>
                    </div>
                </form>

                <!-- ---------- Vista previa ---------- -->
                <div>
                    <p class="text-xs font-semibold text-navy mb-2">👁️ Vista previa (así se verá en el inicio)</p>
                    <div class="promo-preview" id="promo-preview"
                         style="background-color: <?= e($editing['bg_color']) ?>; font-family: <?= e(promo_modal_font_family($editing['font'])) ?>;">
                        <div class="promo-modal-image" id="promo-preview-image"
                             <?= $editing['image'] !== '' ? 'style="background-image: url(\'' . e(promo_modal_image_url($editing)) . '\');"' : '' ?>></div>
                        <div class="promo-modal-overlay" id="promo-preview-overlay"
                             style="background-color: <?= e($editing['overlay']) ?>; opacity: <?= number_format($editing['overlay_opacity'] / 100, 2, '.', '') ?>;"></div>
                        <div class="promo-modal-text" id="promo-preview-text"
                             style="justify-content: <?= promo_modal_justify($editing['vpos']) ?>; align-items: <?= promo_modal_align($editing['halign']) ?>; text-align: <?= e($editing['halign']) ?>;">
                            <h2 id="promo-preview-title" style="color: <?= e($editing['title_color']) ?>; font-size: <?= (int) $editing['title_size'] ?>px;"><?= e($editing['title'] !== '' ? $editing['title'] : 'Título de la promoción') ?></h2>
                            <p id="promo-preview-message" style="color: <?= e($editing['message_color']) ?>; font-size: <?= (int) $editing['message_size'] ?>px;"><?= e($editing['message']) ?></p>
                        </div>
                        <span class="promo-modal-close" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18"/>
                            </svg>
                        </span>
                    </div>
                    <p class="text-xs mt-3" style="color:rgba(30,58,95,.55)">
                        La ventana no tiene botones ni scroll: siempre se ve completa con su imagen de fondo. La X es solo para cerrarla.
                    </p>
                </div>

            </div>
        </div>

    <?php else: ?>
        <!-- ===== Lista de ventanas ===== -->
        <?php if (!$designs): ?>
            <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
                Aún no hay ventanas. Crea la primera con "+ Nueva ventana".
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($designs as $d): ?>
                    <div class="bg-white rounded-2xl shadow-sm border <?= !empty($d['active']) ? 'border-gold' : 'border-nude' ?> p-4 <?= !empty($d['active']) ? '' : 'opacity-80' ?>">
                        <!-- Miniatura -->
                        <div class="promo-preview" style="background-color: <?= e($d['bg_color']) ?>; font-family: <?= e(promo_modal_font_family($d['font'])) ?>;">
                            <div class="promo-modal-image" <?= $d['image'] !== '' ? 'style="background-image: url(\'' . e(promo_modal_image_url($d)) . '\');"' : '' ?>></div>
                            <div class="promo-modal-overlay" style="background-color: <?= e($d['overlay']) ?>; opacity: <?= number_format($d['overlay_opacity'] / 100, 2, '.', '') ?>;"></div>
                            <div class="promo-modal-text" style="justify-content: <?= promo_modal_justify($d['vpos']) ?>; align-items: <?= promo_modal_align($d['halign']) ?>; text-align: <?= e($d['halign']) ?>; padding: 14px 16px;">
                                <h2 style="color: <?= e($d['title_color']) ?>; font-size: <?= max(13, (int) round($d['title_size'] * 0.45)) ?>px;"><?= e($d['title'] !== '' ? $d['title'] : $d['name']) ?></h2>
                                <p style="color: <?= e($d['message_color']) ?>; font-size: <?= max(9, (int) round($d['message_size'] * 0.55)) ?>px;"><?= e($d['message']) ?></p>
                            </div>
                        </div>

                        <div class="flex items-start justify-between gap-2 mt-3">
                            <h3 class="font-semibold text-sm text-navy"><?= e($d['name']) ?></h3>
                            <span class="text-xs font-bold px-2 py-1 rounded-full shrink-0 <?= !empty($d['active']) ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                                <?= !empty($d['active']) ? 'ACTIVA' : 'INACTIVA' ?>
                            </span>
                        </div>
                        <p class="text-xs mt-1 truncate" style="color:rgba(30,58,95,.55)"><?= e($d['title']) ?></p>

                        <div class="flex gap-2 mt-3">
                            <form method="post" action="promo-ventana.php" class="flex-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= e($d['id']) ?>">
                                <input type="hidden" name="active" value="<?= empty($d['active']) ? '1' : '0' ?>">
                                <button type="submit" class="w-full text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                                    <?= empty($d['active']) ? '▶️ Activar' : '⏸️ Desactivar' ?>
                                </button>
                            </form>
                            <a href="?edit=<?= e(rawurlencode($d['id'])) ?>"
                               class="text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition text-center">✏️ Editar</a>
                            <form method="post" action="promo-ventana.php" onsubmit="return confirm('¿Eliminar esta ventana promocional?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($d['id']) ?>">
                                <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<!-- ===== Vista previa en vivo ===== -->
<link rel="stylesheet" href="<?= e(asset('css/promo-modal.css') . '?v=' . filemtime(dirname(__DIR__) . '/assets/css/promo-modal.css')) ?>">
<script>
(function () {
    'use strict';
    var form = document.getElementById('promo-design-form');
    var preview = document.getElementById('promo-preview');
    if (!form || !preview) return;

    var image = document.getElementById('promo-preview-image');
    var overlay = document.getElementById('promo-preview-overlay');
    var text = document.getElementById('promo-preview-text');
    var title = document.getElementById('promo-preview-title');
    var message = document.getElementById('promo-preview-message');

    var justify = { top: 'flex-start', center: 'center', bottom: 'flex-end' };
    var align = { left: 'flex-start', center: 'center', right: 'flex-end' };
    var fonts = { playfair: "'Playfair Display', Georgia, serif", montserrat: "'Montserrat', Arial, sans-serif" };

    function value(name) {
        var field = form.elements[name];
        return field ? field.value : '';
    }

    function update() {
        preview.style.backgroundColor = value('bg_color');
        preview.style.fontFamily = fonts[value('font')] || fonts.playfair;

        overlay.style.backgroundColor = value('overlay');
        overlay.style.opacity = String((parseInt(value('overlay_opacity'), 10) || 0) / 100);
        var opacityText = form.querySelector('[data-preview="overlay_opacity_text"]');
        if (opacityText) opacityText.textContent = (parseInt(value('overlay_opacity'), 10) || 0) + '%';

        var vpos = value('vpos');
        var halign = value('halign');
        text.style.justifyContent = justify[vpos] || 'center';
        text.style.alignItems = align[halign] || 'center';
        text.style.textAlign = halign || 'center';

        title.textContent = value('title') || 'Título de la promoción';
        title.style.color = value('title_color');
        title.style.fontSize = (parseInt(value('title_size'), 10) || 40) + 'px';

        message.textContent = value('message');
        message.style.color = value('message_color');
        message.style.fontSize = (parseInt(value('message_size'), 10) || 17) + 'px';

        // Imagen subida o URL escrita
        var urlField = form.elements['image_url'];
        if (urlField && urlField.value.trim()) {
            image.style.backgroundImage = 'url(' + urlField.value.trim() + ')';
        }
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);

    // Vista previa de la imagen recién elegida (sin subirla todavía)
    var fileField = form.elements['image'];
    if (fileField) {
        fileField.addEventListener('change', function () {
            var file = fileField.files && fileField.files[0];
            if (file) image.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')';
        });
    }
})();
</script>

<?php panel_footer(); ?>
