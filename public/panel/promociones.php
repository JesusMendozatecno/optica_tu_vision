<?php
/**
 * Óptica Tu Visión — Panel: promociones con fechas (solo SUPERADMIN)
 * Acciones POST: create | toggle | delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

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
$promotions = panel_service_configured() ? svc_get('rest/v1/promotions', [
    'select' => '*,categories(name_es)',
    'order'  => 'created_at.desc',
    'limit'  => '100',
]) : [];

$categories = panel_service_configured() ? svc_get('rest/v1/categories', ['select' => '*', 'order' => 'sort_order.asc']) : [];
$showForm   = isset($_GET['new']);

panel_header('Promociones', 'promociones');
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(0, 127, 157,.6)"><?= count($promotions) ?> promociones creadas</p>
    <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow">
        + Nueva promoción
    </a>
</div>

<!-- ===== Formulario ===== -->
<?php if ($showForm): ?>
    <div class="panel-modal-overlay" data-panel-modal data-close-url="promociones.php">
        <section class="panel-product-modal panel-record-modal" role="dialog" aria-modal="true" aria-labelledby="promotion-modal-title" tabindex="-1">
            <header class="panel-product-modal-header">
                <span class="panel-product-modal-icon" aria-hidden="true">📣</span>
                <div>
                    <p>ADMINISTRACIÓN DE PROMOCIONES</p>
                    <h2 id="promotion-modal-title">Nueva promoción</h2>
                </div>
                <a href="promociones.php" class="panel-modal-close" aria-label="Cerrar modal">×</a>
            </header>
            <form method="post" action="promociones.php" class="panel-product-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

                <div class="panel-record-modal-body">
                    <div class="panel-product-fields-grid">
                        <label class="panel-form-field">
                            <span>Título (Español) <b>*</b></span>
                            <input type="text" name="title_es" required maxlength="120" placeholder="30% en lentes de sol">
                        </label>
                        <label class="panel-form-field">
                            <span>Título (Inglés)</span>
                            <input type="text" name="title_en" maxlength="120" placeholder="30% off sunglasses">
                        </label>
                        <label class="panel-form-field">
                            <span>Descripción (Español)</span>
                            <textarea name="description_es" rows="2"></textarea>
                        </label>
                        <label class="panel-form-field">
                            <span>Descripción (Inglés)</span>
                            <textarea name="description_en" rows="2"></textarea>
                        </label>
                        <label class="panel-form-field">
                            <span>Tipo <b>*</b></span>
                            <select name="discount_type">
                                <option value="percent">Porcentaje (%)</option>
                                <option value="fixed">Monto fijo (COP)</option>
                            </select>
                        </label>
                        <label class="panel-form-field">
                            <span>Valor <b>*</b></span>
                            <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="30">
                        </label>
                        <label class="panel-form-field panel-form-field-wide">
                            <span>Categoría (opcional)</span>
                            <select name="category_id">
                                <option value="0">🌐 Todo el catálogo</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"><?= e($c['icon'] ?? '') ?> <?= e($c['name_es']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="panel-form-field">
                            <span>Inicia <b>*</b></span>
                            <input type="date" name="starts_at" required value="<?= date('Y-m-d') ?>">
                        </label>
                        <label class="panel-form-field">
                            <span>Expira <b>*</b></span>
                            <input type="date" name="expires_at" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                        </label>
                    </div>
                </div>
                <footer class="panel-product-modal-footer">
                    <a href="promociones.php" class="panel-modal-cancel">Cancelar</a>
                    <button type="submit" class="panel-modal-save">Crear promoción</button>
                </footer>
            </form>
        </section>
    </div>
<?php endif; ?>

<!-- ===== Lista ===== -->
<?php if (!$promotions): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        Aún no hay promociones. Crea la primera con "+ Nueva promoción".
    </div>
<?php else: ?>
    <div class="panel-record-grid grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($promotions as $p):
            $now = time();
            $live = !empty($p['active']) && strtotime($p['starts_at']) <= $now && strtotime($p['expires_at']) >= $now;
        ?>
            <div class="panel-record-card bg-white rounded-2xl shadow-sm border border-nude p-5 <?= $live ? '' : 'opacity-75' ?>">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-navy"><?= e($p['title_es']) ?></h3>
                        <p class="text-xs" style="color:rgba(0, 127, 157,.5)"><?= e($p['title_en'] ?? '') ?></p>
                    </div>
                    <span class="text-xs font-bold px-2 py-1 rounded-full shrink-0
                        <?= $live ? 'bg-green-100 text-green-700' : (!empty($p['active']) ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-500') ?>">
                        <?= $live ? 'EN VIVO' : (!empty($p['active']) ? 'PROGRAMADA' : 'APAGADA') ?>
                    </span>
                </div>

                <p class="text-2xl font-bold mt-2" style="color:#A8861E">
                    <?= $p['discount_type'] === 'percent' ? '-' . (0 + $p['discount_value']) . '%' : '-' . format_cop($p['discount_value']) ?>
                </p>

                <div class="text-xs mt-2" style="color:rgba(0, 127, 157,.6)">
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
