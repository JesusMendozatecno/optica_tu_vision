<?php
/**
 * Óptica Tu Visión — Panel: DESCUENTOS (solo SUPERADMIN)
 * Requisito explícito del cliente (SPEC §11): el superadmin crea,
 * edita y desactiva descuentos por producto o para todo el catálogo.
 *
 * Acciones POST: create | toggle | delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

$products = panel_service_configured() ? svc_get('rest/v1/products', [
    'select' => 'id,name,price',
    'order'  => 'name.asc',
    'limit'  => '500',
]) : [];
$productNamesById = [];
foreach ($products as $product) {
    $productNamesById[(int) $product['id']] = (string) $product['name'];
}

// ---------------------------------------------------------------
// Procesar acciones POST
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $applyToAll = ($_POST['apply_to_all'] ?? '') === '1';
        $selectedProductIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['product_ids'] ?? [])),
            static function (int $id): bool {
                return $id > 0;
            }
        )));
        $availableProductIds = array_map(static function (array $product): int {
            return (int) $product['id'];
        }, $products);
        $invalidProductIds = array_diff($selectedProductIds, $availableProductIds);
        $body = [
            'title'          => trim((string) ($_POST['title'] ?? '')),
            'discount_type'  => ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
            'discount_value' => (float) ($_POST['discount_value'] ?? 0),
            'product_id'     => null,
            'applies_to_all' => $applyToAll,
            'starts_at'      => ($_POST['starts_at'] ?? '') !== '' ? date('c', strtotime($_POST['starts_at'])) : null,
            'expires_at'     => ($_POST['expires_at'] ?? '') !== '' ? date('c', strtotime($_POST['expires_at'])) : null,
            'active'         => true,
            'created_by'     => current_user()['id'] ?? null,
        ];

        if ($body['title'] === '') {
            flash_set('error', 'El título del descuento es obligatorio.');
        } elseif (!$applyToAll && !$selectedProductIds) {
            flash_set('error', 'Selecciona al menos un producto o aplica el descuento a todo el catálogo.');
        } elseif ($invalidProductIds) {
            flash_set('error', 'La selección contiene productos no válidos. Actualiza la página e inténtalo de nuevo.');
        } elseif ($body['discount_value'] <= 0) {
            flash_set('error', 'El valor del descuento debe ser mayor a 0.');
        } elseif ($body['discount_type'] === 'percent' && $body['discount_value'] > 100) {
            flash_set('error', 'Un porcentaje no puede superar 100%.');
        } elseif (!empty($body['starts_at']) && !empty($body['expires_at']) && strtotime($body['expires_at']) <= strtotime($body['starts_at'])) {
            flash_set('error', 'La fecha de expiración debe ser posterior a la de inicio.');
        } else {
            $res = svc_post('rest/v1/admin_discounts', $body);
            $legacySchema = false;
            if (!$res['ok'] && stripos((string) ($res['error'] ?? ''), 'applies_to_all') !== false) {
                $legacyBody = $body;
                unset($legacyBody['applies_to_all']);
                $res = svc_post('rest/v1/admin_discounts', $legacyBody);
                $legacySchema = $res['ok'];
                if ($legacySchema) {
                    $body = $legacyBody;
                }
            }
            if (!$res['ok']) {
                flash_set('error', 'Error: ' . ($res['error'] ?? 'No se pudo crear el descuento.'));
            } elseif (!$applyToAll) {
                $discountId = (int) ($res['data'][0]['id'] ?? 0);
                $productLinks = array_map(static function (int $productId) use ($discountId): array {
                    return ['discount_id' => $discountId, 'product_id' => $productId];
                }, $selectedProductIds);
                $linksRes = $discountId > 0
                    ? svc_post('rest/v1/admin_discount_products', $productLinks)
                    : ['ok' => false, 'status' => 0, 'error' => 'No se recibió el identificador del descuento.'];

                if ($linksRes['ok']) {
                    flash_set(
                        'success',
                        $legacySchema
                            ? 'Descuento creado y aplicado a los productos seleccionados. Ejecuta el SQL de actualización para habilitar el alcance explícito.'
                            : 'Descuento creado y aplicado a los productos seleccionados.'
                    );
                } elseif (
                    (int) ($linksRes['status'] ?? 0) === 404
                    && stripos((string) ($linksRes['error'] ?? ''), 'admin_discount_products') !== false
                ) {
                    $createdDiscountIds = [$discountId];
                    $fallbackFailed = false;
                    $fallbackError = '';
                    $fallbackFailureMethod = 'PATCH';
                    $fallbackFailureResponse = null;
                    $scopeBody = ['product_id' => $selectedProductIds[0]];
                    if (array_key_exists('applies_to_all', $body)) {
                        $scopeBody['applies_to_all'] = true;
                    }
                    $scopeRes = svc_patch('rest/v1/admin_discounts', $scopeBody, ['id' => 'eq.' . $discountId]);
                    if (!$scopeRes['ok']) {
                        $fallbackFailed = true;
                        $fallbackError = (string) ($scopeRes['error'] ?? 'No se pudo guardar el alcance del descuento.');
                        $fallbackFailureResponse = $scopeRes;
                    }

                    if (!$fallbackFailed) {
                        foreach (array_slice($selectedProductIds, 1) as $productId) {
                            $productBody = $body;
                            $productBody['product_id'] = $productId;
                            if (array_key_exists('applies_to_all', $productBody)) {
                                $productBody['applies_to_all'] = true;
                            }
                            $productRes = svc_post('rest/v1/admin_discounts', $productBody);
                            if (!$productRes['ok'] || empty($productRes['data'][0]['id'])) {
                                $fallbackFailed = true;
                                $fallbackFailureMethod = 'POST';
                                $fallbackError = (string) ($productRes['error'] ?? 'No se pudo guardar un producto seleccionado.');
                                $fallbackFailureResponse = $productRes;
                                break;
                            }
                            $createdDiscountIds[] = (int) $productRes['data'][0]['id'];
                        }
                    }

                    if ($fallbackFailed) {
                        foreach ($createdDiscountIds as $createdDiscountId) {
                            $cleanup = svc_delete('rest/v1/admin_discounts', ['id' => 'eq.' . $createdDiscountId]);
                            if (!$cleanup['ok']) {
                                panel_record_data_error('DELETE', 'rest/v1/admin_discounts', $cleanup);
                            }
                        }
                        panel_record_data_error(
                            $fallbackFailureMethod,
                            'rest/v1/admin_discounts',
                            $fallbackFailureResponse ?? ['status' => 0, 'error' => $fallbackError]
                        );
                        flash_set('error', 'No se pudo guardar el descuento: ' . $fallbackError);
                    } elseif (count($selectedProductIds) === 1) {
                        flash_set('success', 'Descuento creado y aplicado al producto seleccionado.');
                    } else {
                        flash_set('success', 'Descuento guardado para todos los productos seleccionados. Ejecuta database/schema.sql y database/rls.sql para guardarlos como un único registro.');
                    }
                } else {
                    if ($discountId > 0) {
                        $cleanup = svc_delete('rest/v1/admin_discounts', ['id' => 'eq.' . $discountId]);
                        if (!$cleanup['ok']) {
                            panel_record_data_error('DELETE', 'rest/v1/admin_discounts', $cleanup);
                        }
                    }
                    panel_record_data_error('POST', 'rest/v1/admin_discount_products', $linksRes);
                    flash_set('error', 'No se pudieron asociar los productos al descuento: ' . ($linksRes['error'] ?? 'Error desconocido'));
                }
            } else {
                flash_set('success', 'Descuento creado y aplicado a todo el catálogo.');
            }
        }
        redirect(BASE_URL . '/panel/descuentos.php');

    } elseif ($action === 'toggle') {
        $id     = (int) ($_POST['id'] ?? 0);
        $active = $_POST['active'] === '1';
        $res    = svc_patch('rest/v1/admin_discounts', ['active' => $active], ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Descuento actualizado.' : 'Error al actualizar.');
        redirect(BASE_URL . '/panel/descuentos.php');

    } elseif ($action === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/admin_discounts', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Descuento eliminado.' : 'Error al eliminar.');
        redirect(BASE_URL . '/panel/descuentos.php');
    }
}

// ---------------------------------------------------------------
// Datos
// ---------------------------------------------------------------
$discounts = panel_service_configured() ? svc_get('rest/v1/admin_discounts', [
    'select' => '*',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

$discountProducts = [];
$discountProductsTableMissing = false;
if (panel_service_configured() && $discounts) {
    $discountIds = array_map(static function (array $discount): int {
        return (int) $discount['id'];
    }, $discounts);
    $linksRes = supabase_request('GET', 'rest/v1/admin_discount_products', null, [
        'select' => 'discount_id,product_id',
        'discount_id' => 'in.(' . implode(',', $discountIds) . ')',
    ], true);
    if ($linksRes['ok'] && is_array($linksRes['data'])) {
        foreach ($linksRes['data'] as $link) {
            $discountProducts[(int) $link['discount_id']][] = (int) $link['product_id'];
        }
    } elseif (
        (int) ($linksRes['status'] ?? 0) === 404
        && stripos((string) ($linksRes['error'] ?? ''), 'admin_discount_products') !== false
    ) {
        $discountProductsTableMissing = true;
    } else {
        panel_record_data_error('GET', 'rest/v1/admin_discount_products', $linksRes);
    }
}

$showForm = isset($_GET['new']);

panel_header('Descuentos', 'descuentos');
?>

<?php if ($discountProductsTableMissing): ?>
    <div class="panel-data-notice" role="status">
        La base de datos aún no tiene habilitada la selección de varios productos por descuento.
        Ejecuta <code>database/schema.sql</code> y luego <code>database/rls.sql</code> para habilitarla.
        Mientras tanto, cada producto seleccionado se guarda como un descuento individual.
    </div>
<?php endif; ?>

<!-- Introducción del módulo -->
<div class="bg-white rounded-2xl shadow-sm border border-nude p-5 mb-6 relative overflow-hidden">
    <div class="absolute top-0 left-0 w-1.5 h-full" style="background:#C9A227"></div>
    <div class="flex flex-wrap items-center justify-between gap-4 pl-3">
        <div>
            <h2 class="font-display text-xl font-bold text-navy">💰 Centro de descuentos</h2>
            <p class="text-sm mt-1" style="color:rgba(0, 127, 157,.6)">
                Crea descuentos para <strong>todo el catálogo</strong> o selecciona uno o varios productos.
                En cada producto se aplica el descuento más reciente que lo incluya.
            </p>
        </div>
        <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow shrink-0">
            + Nuevo descuento
        </a>
    </div>
</div>

<!-- ===== Formulario nuevo descuento ===== -->
<?php if ($showForm): ?>
    <div class="panel-modal-overlay" data-panel-modal data-close-url="descuentos.php">
        <section class="panel-product-modal panel-record-modal" role="dialog" aria-modal="true" aria-labelledby="discount-modal-title" tabindex="-1">
            <header class="panel-product-modal-header">
                <span class="panel-product-modal-icon" aria-hidden="true">%</span>
                <div>
                    <p>ADMINISTRACIÓN DE PROMOCIONES</p>
                    <h2 id="discount-modal-title">Nuevo descuento</h2>
                </div>
                <a href="descuentos.php" class="panel-modal-close" aria-label="Cerrar modal">×</a>
            </header>
            <form method="post" action="descuentos.php" class="panel-product-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

                <div class="panel-record-modal-body">
                    <div class="panel-product-fields-grid">
                        <label class="panel-form-field panel-form-field-wide">
                            <span>Título del descuento <b>*</b></span>
                            <input type="text" name="title" required maxlength="120" placeholder="Ej. Descuento de Navidad">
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
                            <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="Ej. 20">
                        </label>
                        <label class="panel-form-field">
                            <span>Vigente desde</span>
                            <input type="date" name="starts_at">
                        </label>
                        <label class="panel-form-field">
                            <span>Expira</span>
                            <input type="date" name="expires_at">
                        </label>
                        <div class="panel-form-field panel-form-field-wide">
                            <span>Productos a los que se aplica <b>*</b></span>
                            <div class="panel-discount-scope-actions">
                                <label class="panel-select-all">
                                    <input type="checkbox" name="apply_to_all" value="1" data-apply-to-all>
                                    <span>Aplicar a todo el catálogo</span>
                                </label>
                                <button type="button" class="panel-select-all-button" data-select-all-products>
                                    Aplicar a todo
                                </button>
                            </div>
                            <div class="panel-product-picker" data-product-picker>
                                <?php foreach ($products as $p): ?>
                                    <label class="panel-product-picker-item">
                                        <input type="checkbox" name="product_ids[]" value="<?= (int) $p['id'] ?>" data-product-choice>
                                        <span><?= e($p['name']) ?></span>
                                        <small><?= format_cop($p['price']) ?></small>
                                    </label>
                                <?php endforeach; ?>
                                <?php if (!$products): ?>
                                    <p class="text-sm text-navy/60">No hay productos disponibles para seleccionar.</p>
                                <?php endif; ?>
                            </div>
                            <p class="panel-field-hint">Marca “Aplicar a todo el catálogo” o selecciona productos. El descuento más reciente que incluya cada producto reemplaza al anterior.</p>
                        </div>
                    </div>
                </div>
                <footer class="panel-product-modal-footer">
                    <a href="descuentos.php" class="panel-modal-cancel">Cancelar</a>
                    <button type="submit" class="panel-modal-save">Crear descuento</button>
                </footer>
            </form>
        </section>
    </div>
<?php endif; ?>

<!-- ===== Lista de descuentos ===== -->
<?php if (!$discounts): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">💰</div>
        Aún no has creado descuentos. Crea el primero con "+ Nuevo descuento".
    </div>
<?php else: ?>
    <div class="panel-record-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($discounts as $d):
            $expired = !empty($d['expires_at']) && strtotime($d['expires_at']) < time();
            $status  = empty($d['active']) ? 'off' : ($expired ? 'expired' : 'ok');
            $linkedProductIds = $discountProducts[(int) $d['id']] ?? [];
            $scope   = $linkedProductIds
                ? implode(', ', array_map(static function (int $productId) use ($products): string {
                    foreach ($products as $product) {
                        if ((int) $product['id'] === $productId) {
                            return (string) $product['name'];
                        }
                    }
                    return 'Producto #' . $productId;
                }, $linkedProductIds))
                : (!empty($d['product_id'])
                ? ($productNamesById[(int) $d['product_id']] ?? 'Producto #' . (int) $d['product_id'])
                : (!array_key_exists('applies_to_all', $d) || !empty($d['applies_to_all'])
                    ? '🌐 Todo el catálogo'
                    : 'Sin productos asociados'));
        ?>
            <div class="panel-record-card bg-white rounded-2xl shadow-sm border border-nude p-5 <?= $status !== 'ok' ? 'opacity-75' : '' ?>">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="font-semibold text-navy leading-tight"><?= e($d['title']) ?></h3>
                    <span class="text-xs font-bold px-2 py-1 rounded-full shrink-0
                        <?= $status === 'ok' ? 'bg-green-100 text-green-700' : ($status === 'off' ? 'bg-gray-100 text-gray-500' : 'bg-red-100 text-red-600') ?>">
                        <?= $status === 'ok' ? 'ACTIVO' : ($status === 'off' ? 'APAGADO' : 'VENCIDO') ?>
                    </span>
                </div>

                <p class="text-3xl font-bold mt-2" style="color:#A8861E">
                    <?= $d['discount_type'] === 'percent' ? '-' . (0 + $d['discount_value']) . '%' : '-' . format_cop($d['discount_value']) ?>
                </p>

                <div class="text-xs mt-3 space-y-1" style="color:rgba(0, 127, 157,.6)">
                    <p>🎯 <?= e($scope) ?></p>
                    <?php if (!empty($d['starts_at'])): ?>
                        <p>📅 Inicia: <?= date('d/m/Y', strtotime($d['starts_at'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($d['expires_at'])): ?>
                        <p>⏳ Expira: <?= date('d/m/Y', strtotime($d['expires_at'])) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex gap-2 mt-4">
                    <form method="post" action="descuentos.php" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <input type="hidden" name="active" value="<?= empty($d['active']) ? '1' : '0' ?>">
                        <button type="submit" class="w-full text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                            <?= empty($d['active']) ? '▶️ Activar' : '⏸️ Desactivar' ?>
                        </button>
                    </form>
                    <form method="post" action="descuentos.php" onsubmit="return confirm('¿Eliminar este descuento?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
