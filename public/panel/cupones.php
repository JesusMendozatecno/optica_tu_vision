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
$coupons = supabase_configured() ? svc_get('rest/v1/coupons', [
    'select' => '*',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

$showForm = isset($_GET['new']);

panel_header('Cupones', 'cupones');
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(30,58,95,.6)"><?= count($coupons) ?> cupones creados</p>
    <?php if (!$showForm): ?>
        <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow">
            + Nuevo cupón
        </a>
    <?php endif; ?>
</div>

<?php if (!supabase_configured()): ?>
    <div class="bg-amber-50 border border-amber-300 text-amber-800 rounded-xl px-4 py-3 text-sm mb-6">
        ⚠️ Configura Supabase (<code>docs/setup-supabase.md</code>) para gestionar cupones reales.
    </div>
<?php endif; ?>

<!-- ===== Formulario nuevo cupón ===== -->
<?php if ($showForm): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display text-lg font-bold text-navy">🎟️ Nuevo cupón</h2>
            <a href="cupones.php" class="text-sm font-semibold text-golddark hover:underline">✕ Cerrar</a>
        </div>

        <form method="post" action="cupones.php" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Código *</label>
                <input type="text" name="code" required maxlength="30" placeholder="AHORRA15"
                       pattern="[A-Za-z0-9]+" title="Solo letras y números"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm font-bold uppercase focus:border-gold outline-none bg-page/50">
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
                <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="15"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Límite de usos (vacío = ilimitado)</label>
                <input type="number" name="max_uses" min="1" placeholder="100"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Vigente desde</label>
                <input type="date" name="starts_at"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Expira</label>
                <input type="date" name="expires_at"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>

            <div class="md:col-span-3 flex gap-3">
                <button type="submit" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">💾 Crear cupón</button>
                <a href="cupones.php" class="px-6 py-3 rounded-xl border border-navy/20 font-semibold text-navy hover:bg-nudelight transition">Cancelar</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- ===== Lista de cupones ===== -->
<?php if (!$coupons): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        Aún no hay cupones. Crea el primero con el botón "+ Nuevo cupón".
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($coupons as $c):
            $expired = !empty($c['expires_at']) && strtotime($c['expires_at']) < time();
            $exhausted = !empty($c['max_uses']) && (int) $c['used_count'] >= (int) $c['max_uses'];
            $status = empty($c['active']) ? 'off' : ($expired ? 'expired' : ($exhausted ? 'out' : 'ok'));
        ?>
            <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 relative overflow-hidden">
                <!-- Código -->
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-lg tracking-wider text-navy bg-page px-3 py-1.5 rounded-lg border border-dashed" style="border-color:#C9A227">
                        <?= e($c['code']) ?>
                    </span>
                    <span class="text-xs font-bold px-2 py-1 rounded-full
                        <?= $status === 'ok' ? 'bg-green-100 text-green-700' : ($status === 'off' ? 'bg-gray-100 text-gray-500' : 'bg-red-100 text-red-600') ?>">
                        <?= ['ok' => 'ACTIVO', 'off' => 'INACTIVO', 'expired' => 'VENCIDO', 'out' => 'AGOTADO'][$status] ?>
                    </span>
                </div>

                <!-- Descuento -->
                <p class="text-3xl font-bold mt-3" style="color:#A8861E">
                    <?= $c['discount_type'] === 'percent' ? '-' . (0 + $c['discount_value']) . '%' : '-' . format_cop($c['discount_value']) ?>
                </p>

                <!-- Detalles -->
                <div class="text-xs mt-3 space-y-1" style="color:rgba(30,58,95,.6)">
                    <p>👥 Usos: <strong><?= (int) $c['used_count'] ?><?= $c['max_uses'] ? ' / ' . (int) $c['max_uses'] : ' / ∞' ?></strong></p>
                    <?php if (!empty($c['starts_at'])): ?>
                        <p>📅 Desde: <?= date('d/m/Y', strtotime($c['starts_at'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($c['expires_at'])): ?>
                        <p>⏳ Expira: <?= date('d/m/Y', strtotime($c['expires_at'])) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Acciones -->
                <div class="flex gap-2 mt-4">
                    <form method="post" action="cupones.php" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="active" value="<?= empty($c['active']) ? '1' : '0' ?>">
                        <button type="submit" class="w-full text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                            <?= empty($c['active']) ? '▶️ Activar' : '⏸️ Desactivar' ?>
                        </button>
                    </form>
                    <form method="post" action="cupones.php" onsubmit="return confirm('¿Eliminar el cupón <?= e($c['code']) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
