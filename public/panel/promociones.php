<?php
/**
 * Óptica Tu Visión — Panel: promociones con fechas (solo SUPERADMIN)
 * Acciones POST: create | toggle | delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

if (!is_super()) {
    flash_set('error', 'Esta sección es exclusiva del superadmin.');
    redirect(BASE_URL . '/panel/index.php');
}

// ---------------------------------------------------------------
// Acciones POST
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $body = [
            'title_es'       => trim((string) ($_POST['title_es'] ?? '')),
            'title_en'       => trim((string) ($_POST['title_en'] ?? '')),
            'description_es' => trim((string) ($_POST['description_es'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'discount_type'  => ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
            'discount_value' => (float) ($_POST['discount_value'] ?? 0),
            'category_id'    => $categoryId > 0 ? $categoryId : null,
            'starts_at'      => date('c', strtotime((string) ($_POST['starts_at'] ?? ''))),
            'expires_at'     => date('c', strtotime((string) ($_POST['expires_at'] ?? ''))),
            'active'         => true,
            'created_by'     => current_user()['id'] ?? null,
        ];

        $validStart = $_POST['starts_at'] ?? '';
        $validEnd   = $_POST['expires_at'] ?? '';

        if ($body['title_es'] === '') {
            flash_set('error', 'El título (español) es obligatorio.');
        } elseif ($body['discount_value'] <= 0) {
            flash_set('error', 'El valor del descuento debe ser mayor a 0.');
        } elseif ($validStart === '' || $validEnd === '') {
            flash_set('error', 'Las fechas de inicio y expiración son obligatorias.');
        } elseif (strtotime($validEnd) <= strtotime($validStart)) {
            flash_set('error', 'La fecha de expiración debe ser posterior a la de inicio.');
        } else {
            $res = svc_post('rest/v1/promotions', $body);
            flash_set($res['ok'] ? 'success' : 'error',
                $res['ok'] ? 'Promoción creada y visible en la home.' : ('Error: ' . ($res['error'] ?? '')));
        }
        redirect(BASE_URL . '/panel/promociones.php');

    } elseif ($action === 'toggle') {
        $id     = (int) ($_POST['id'] ?? 0);
        $active = $_POST['active'] === '1';
        $res    = svc_patch('rest/v1/promotions', ['active' => $active], ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Promoción actualizada.' : 'Error al actualizar.');
        redirect(BASE_URL . '/panel/promociones.php');

    } elseif ($action === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/promotions', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Promoción eliminada.' : 'Error al eliminar.');
        redirect(BASE_URL . '/panel/promociones.php');
    }
}

// ---------------------------------------------------------------
// Datos
// ---------------------------------------------------------------
$promotions = supabase_configured() ? svc_get('rest/v1/promotions', [
    'select' => '*,categories(name_es)',
    'order'  => 'created_at.desc',
    'limit'  => '100',
]) : [];

$categories = supabase_configured() ? svc_get('rest/v1/categories', ['select' => '*', 'order' => 'sort_order.asc']) : [];
$showForm   = isset($_GET['new']);

panel_header('Promociones', 'promociones');
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(30,58,95,.6)"><?= count($promotions) ?> promociones creadas</p>
    <?php if (!$showForm): ?>
        <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow">
            + Nueva promoción
        </a>
    <?php endif; ?>
</div>

<!-- ===== Formulario ===== -->
<?php if ($showForm): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display text-lg font-bold text-navy">📣 Nueva promoción</h2>
            <a href="promociones.php" class="text-sm font-semibold text-golddark hover:underline">✕ Cerrar</a>
        </div>

        <form method="post" action="promociones.php" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Título (Español) *</label>
                <input type="text" name="title_es" required maxlength="120" placeholder="30% en lentes de sol"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Título (Inglés)</label>
                <input type="text" name="title_en" maxlength="120" placeholder="30% off sunglasses"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Descripción (Español)</label>
                <textarea name="description_es" rows="2" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Descripción (Inglés)</label>
                <textarea name="description_en" rows="2" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Tipo *</label>
                <select name="discount_type" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    <option value="percent">Porcentaje (%)</option>
                    <option value="fixed">Monto fijo (COP)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Valor *</label>
                <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="30"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Categoría (opcional)</label>
                <select name="category_id" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    <option value="0">🌐 Todo el catálogo</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= $c['icon'] ?? '' ?> <?= e($c['name_es']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-navy mb-1">Inicia *</label>
                    <input type="date" name="starts_at" required value="<?= date('Y-m-d') ?>"
                           class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-navy mb-1">Expira *</label>
                    <input type="date" name="expires_at" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>"
                           class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                </div>
            </div>

            <div class="md:col-span-2 flex gap-3">
                <button type="submit" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">💾 Crear promoción</button>
                <a href="promociones.php" class="px-6 py-3 rounded-xl border border-navy/20 font-semibold text-navy hover:bg-nudelight transition">Cancelar</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- ===== Lista ===== -->
<?php if (!$promotions): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        Aún no hay promociones. Crea la primera con "+ Nueva promoción".
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($promotions as $p):
            $now = time();
            $live = !empty($p['active']) && strtotime($p['starts_at']) <= $now && strtotime($p['expires_at']) >= $now;
        ?>
            <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 <?= $live ? '' : 'opacity-75' ?>">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-navy"><?= e($p['title_es']) ?></h3>
                        <p class="text-xs" style="color:rgba(30,58,95,.5)"><?= e($p['title_en'] ?? '') ?></p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-full shrink-0
                        <?= $live ? 'bg-green-100 text-green-700' : (!empty($p['active']) ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-500') ?>">
                        <?= $live ? 'EN VIVO' : (!empty($p['active']) ? 'PROGRAMADA' : 'APAGADA') ?>
                    </span>
                </div>

                <p class="text-2xl font-bold mt-2" style="color:#A8861E">
                    <?= $p['discount_type'] === 'percent' ? '-' . (0 + $p['discount_value']) . '%' : '-' . format_cop($p['discount_value']) ?>
                </p>

                <div class="text-xs mt-2" style="color:rgba(30,58,95,.6)">
                    <p>🗂️ <?= e($p['categories']['name_es'] ?? 'Todo el catálogo') ?></p>
                    <p>📅 <?= date('d/m/Y', strtotime($p['starts_at'])) ?> → <?= date('d/m/Y', strtotime($p['expires_at'])) ?></p>
                </div>

                <div class="flex gap-2 mt-4">
                    <form method="post" action="promociones.php" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="active" value="<?= empty($p['active']) ? '1' : '0' ?>">
                        <button type="submit" class="w-full text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                            <?= empty($p['active']) ? '▶️ Activar' : '⏸️ Desactivar' ?>
                        </button>
                    </form>
                    <form method="post" action="promociones.php" onsubmit="return confirm('¿Eliminar esta promoción?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
