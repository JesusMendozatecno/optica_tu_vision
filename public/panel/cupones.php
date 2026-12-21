<?php
/**
 * Óptica Tu Visión — Panel: gestión de cupones (CRUD)
 * Acciones POST: create | toggle | delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

// ---------------------------------------------------------------
// Procesar acciones POST
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['code'] ?? '')));
        $body = [
            'code'           => $code,
            'discount_type'  => ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
            'discount_value' => (float) ($_POST['discount_value'] ?? 0),
            'max_uses'       => ($_POST['max_uses'] ?? '') !== '' ? (int) $_POST['max_uses'] : null,
            'starts_at'      => ($_POST['starts_at'] ?? '') !== '' ? date('c', strtotime($_POST['starts_at'])) : null,
            'expires_at'     => ($_POST['expires_at'] ?? '') !== '' ? date('c', strtotime($_POST['expires_at'])) : null,
            'active'         => true,
            'created_by'     => current_user()['id'] ?? null,
        ];

        if ($code === '') {
            flash_set('error', 'El código del cupón es obligatorio (solo letras y números).');
        } elseif ($body['discount_value'] <= 0) {
            flash_set('error', 'El valor del descuento debe ser mayor a 0.');
        } elseif ($body['discount_type'] === 'percent' && $body['discount_value'] > 100) {
            flash_set('error', 'Un porcentaje no puede superar 100%.');
        } else {
            $res = svc_post('rest/v1/coupons', $body);
            flash_set($res['ok'] ? 'success' : 'error',
                $res['ok'] ? "Cupón {$code} creado." : ('Error: ' . ($res['error'] ?? '')));
        }
        redirect(BASE_URL . '/panel/cupones.php');

    } elseif ($action === 'toggle') {
        $id     = (int) ($_POST['id'] ?? 0);
        $active = $_POST['active'] === '1';
        $res    = svc_patch('rest/v1/coupons', ['active' => $active], ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Cupón actualizado.' : 'Error al actualizar.');
        redirect(BASE_URL . '/panel/cupones.php');

    } elseif ($action === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/coupons', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Cupón eliminado.' : 'Error al eliminar.');
        redirect(BASE_URL . '/panel/cupones.php');
    }
}

// ---------------------------------------------------------------
// Datos
// ---------------------------------------------------------------
$coupons = panel_service_configured() ? svc_get('rest/v1/coupons', [
    'select' => '*',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

$showForm = isset($_GET['new']);

panel_header('Cupones', 'cupones');
?>

<section class="panel-module-heading panel-coupons-heading">
    <div class="panel-module-heading-copy">
        <span class="panel-module-heading-icon" aria-hidden="true">%</span>
        <div>
            <h2>Cupones y beneficios</h2>
            <p>Administra códigos, vigencias y usos de tus cupones.</p>
        </div>
    </div>
    <div class="panel-module-heading-actions">
        <span class="panel-module-count"><?= count($coupons) ?> <?= count($coupons) === 1 ? 'cupón' : 'cupones' ?></span>
        <a href="?new=1" class="panel-gold-action"><span aria-hidden="true">＋</span> Nuevo cupón</a>
    </div>
</section>

<!-- ===== Formulario nuevo cupón ===== -->
<?php if ($showForm): ?>
    <div class="panel-modal-overlay" data-panel-modal data-close-url="cupones.php">
        <section class="panel-product-modal panel-record-modal" role="dialog" aria-modal="true" aria-labelledby="coupon-modal-title" tabindex="-1">
            <header class="panel-product-modal-header">
                <span class="panel-product-modal-icon" aria-hidden="true">🎟</span>
                <div>
                    <p>ADMINISTRACIÓN DE CUPONES</p>
                    <h2 id="coupon-modal-title">Nuevo cupón</h2>
                </div>
                <a href="cupones.php" class="panel-modal-close" aria-label="Cerrar modal">×</a>
            </header>
            <form method="post" action="cupones.php" class="panel-product-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

                <div class="panel-record-modal-body">
                    <div class="panel-product-fields-grid">
                        <label class="panel-form-field">
                            <span>Código <b>*</b></span>
                            <input type="text" name="code" required maxlength="30" placeholder="AHORRA15"
                                   pattern="[A-Za-z0-9]+" title="Solo letras y números">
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
                            <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="15">
                        </label>
                        <label class="panel-form-field">
                            <span>Límite de usos (vacío = ilimitado)</span>
                            <input type="number" name="max_uses" min="1" placeholder="100">
                        </label>
                        <label class="panel-form-field">
                            <span>Vigente desde</span>
                            <input type="date" name="starts_at">
                        </label>
                        <label class="panel-form-field">
                            <span>Expira</span>
                            <input type="date" name="expires_at">
                        </label>
                    </div>
                </div>
                <footer class="panel-product-modal-footer">
                    <a href="cupones.php" class="panel-modal-cancel">Cancelar</a>
                    <button type="submit" class="panel-modal-save">Crear cupón</button>
                </footer>
            </form>
        </section>
    </div>
<?php endif; ?>

<!-- ===== Lista de cupones ===== -->
<?php if (!$coupons): ?>
    <div class="panel-empty-state panel-coupons-empty">
        <span aria-hidden="true">🎟️</span>
        <h2>Aún no hay cupones</h2>
        <p>Crea el primero para ofrecer descuentos a tus clientes.</p>
        <a href="?new=1" class="panel-gold-action"><span aria-hidden="true">＋</span> Nuevo cupón</a>
    </div>
<?php else: ?>
    <div class="panel-coupon-grid">
        <?php foreach ($coupons as $c):
            $expired = !empty($c['expires_at']) && strtotime($c['expires_at']) < time();
            $exhausted = !empty($c['max_uses']) && (int) $c['used_count'] >= (int) $c['max_uses'];
            $status = empty($c['active']) ? 'off' : ($expired ? 'expired' : ($exhausted ? 'out' : 'ok'));
            $usagePercent = !empty($c['max_uses'])
                ? min(100, (int) round(((int) $c['used_count'] / (int) $c['max_uses']) * 100))
                : null;
            $statusLabels = ['ok' => 'ACTIVO', 'off' => 'INACTIVO', 'expired' => 'VENCIDO', 'out' => 'AGOTADO'];
        ?>
            <article class="panel-coupon-card is-<?= e($status) ?>">
                <header class="panel-coupon-card-header">
                    <span class="panel-coupon-ticket" aria-hidden="true">%</span>
                    <div class="panel-coupon-code">
                        <span>CÓDIGO DEL CUPÓN</span>
                        <strong><?= e($c['code']) ?></strong>
                    </div>
                    <span class="panel-coupon-status"><?= e($statusLabels[$status]) ?></span>
                </header>

                <div class="panel-coupon-discount">
                    <strong><?= $c['discount_type'] === 'percent' ? '-' . (0 + $c['discount_value']) . '%' : '-' . format_cop($c['discount_value']) ?></strong>
                    <span><?= $c['discount_type'] === 'percent' ? 'de descuento' : 'de descuento fijo' ?></span>
                </div>

                <div class="panel-coupon-usage">
                    <div>
                        <span>Usos</span>
                        <strong><?= (int) $c['used_count'] ?><?= $c['max_uses'] ? ' / ' . (int) $c['max_uses'] : ' / Ilimitados' ?></strong>
                    </div>
                    <?php if ($usagePercent !== null): ?>
                        <div class="panel-coupon-progress" role="progressbar" aria-label="Usos del cupón" aria-valuenow="<?= $usagePercent ?>" aria-valuemin="0" aria-valuemax="100">
                            <span style="width:<?= $usagePercent ?>%"></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="panel-coupon-dates">
                    <div><span>Válido desde</span><strong><?= !empty($c['starts_at']) ? date('d/m/Y', strtotime($c['starts_at'])) : 'Inmediato' ?></strong></div>
                    <div><span>Válido hasta</span><strong><?= !empty($c['expires_at']) ? date('d/m/Y', strtotime($c['expires_at'])) : 'Sin vencimiento' ?></strong></div>
                </div>

                <footer class="panel-coupon-actions">
                    <form method="post" action="cupones.php" class="panel-coupon-toggle">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="active" value="<?= empty($c['active']) ? '1' : '0' ?>">
                        <button type="submit" class="panel-coupon-action panel-coupon-action-toggle">
                            <?= empty($c['active']) ? '▶ Activar cupón' : 'Ⅱ Pausar cupón' ?>
                        </button>
                    </form>
                    <form method="post" action="cupones.php" onsubmit="return confirm('¿Eliminar el cupón <?= e($c['code']) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="panel-coupon-action panel-coupon-action-delete" aria-label="Eliminar cupón <?= e($c['code']) ?>" title="Eliminar cupón">⌫</button>
                    </form>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
