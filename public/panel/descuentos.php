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

// Solo superadmin
if (!is_super()) {
    flash_set('error', 'Esta sección es exclusiva del superadmin.');
    redirect(BASE_URL . '/panel/index.php');
}

// ---------------------------------------------------------------
// Procesar acciones POST
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $body = [
            'title'          => trim((string) ($_POST['title'] ?? '')),
            'discount_type'  => ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent',
            'discount_value' => (float) ($_POST['discount_value'] ?? 0),
            'product_id'     => $productId > 0 ? $productId : null, // NULL = todo el catálogo
            'starts_at'      => ($_POST['starts_at'] ?? '') !== '' ? date('c', strtotime($_POST['starts_at'])) : null,
            'expires_at'     => ($_POST['expires_at'] ?? '') !== '' ? date('c', strtotime($_POST['expires_at'])) : null,
            'active'         => true,
            'created_by'     => current_user()['id'] ?? null,
        ];

        if ($body['title'] === '') {
            flash_set('error', 'El título del descuento es obligatorio.');
        } elseif ($body['discount_value'] <= 0) {
            flash_set('error', 'El valor del descuento debe ser mayor a 0.');
        } elseif ($body['discount_type'] === 'percent' && $body['discount_value'] > 100) {
            flash_set('error', 'Un porcentaje no puede superar 100%.');
        } elseif (!empty($body['starts_at']) && !empty($body['expires_at']) && strtotime($body['expires_at']) <= strtotime($body['starts_at'])) {
            flash_set('error', 'La fecha de expiración debe ser posterior a la de inicio.');
        } else {
            $res = svc_post('rest/v1/admin_discounts', $body);
            flash_set($res['ok'] ? 'success' : 'error',
                $res['ok'] ? 'Descuento creado y aplicado.' : ('Error: ' . ($res['error'] ?? '')));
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
$discounts = supabase_configured() ? svc_get('rest/v1/admin_discounts', [
    'select' => '*,products(name)',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

$products = supabase_configured() ? svc_get('rest/v1/products', [
    'select' => 'id,name,price,discount_price',
    'order'  => 'name.asc',
    'limit'  => '500',
]) : [];

$showForm = isset($_GET['new']);

panel_header('Descuentos', 'descuentos');
?>

<!-- Introducción del módulo -->
<div class="bg-white rounded-2xl shadow-sm border border-nude p-5 mb-6 relative overflow-hidden">
    <div class="absolute top-0 left-0 w-1.5 h-full" style="background:#C9A227"></div>
    <div class="flex flex-wrap items-center justify-between gap-4 pl-3">
        <div>
            <h2 class="font-display text-xl font-bold text-navy">💰 Centro de descuentos</h2>
            <p class="text-sm mt-1" style="color:rgba(30,58,95,.6)">
                Crea descuentos para <strong>todo el catálogo</strong> o para un <strong>producto específico</strong>.
                Recuerda: los descuentos <strong>no se acumulan</strong> — siempre se aplica el mejor.
            </p>
        </div>
        <?php if (!$showForm): ?>
            <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow shrink-0">
                + Nuevo descuento
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!supabase_configured()): ?>
    <div class="bg-amber-50 border border-amber-300 text-amber-800 rounded-xl px-4 py-3 text-sm mb-6">
        ⚠️ Configura Supabase (<code>docs/setup-supabase.md</code>) para crear descuentos reales.
    </div>
<?php endif; ?>

<!-- ===== Formulario nuevo descuento ===== -->
<?php if ($showForm): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display text-lg font-bold text-navy">➕ Nuevo descuento</h2>
            <a href="descuentos.php" class="text-sm font-semibold text-golddark hover:underline">✕ Cerrar</a>
        </div>

        <form method="post" action="descuentos.php" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-navy mb-1">Título del descuento *</label>
                <input type="text" name="title" required maxlength="120" placeholder="Ej: Descuento de Navidad 2026"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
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
                <input type="number" name="discount_value" required min="0.01" step="0.01" placeholder="Ej: 20 (para 20%)"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-navy mb-1">Alcance</label>
                <select name="product_id" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    <option value="0">🌐 Todo el catálogo</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>">
                            👓 <?= e($p['name']) ?> — <?= format_cop($p['price']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs mt-1" style="color:rgba(30,58,95,.5)">Elige un producto para aplicar el descuento solo a él, o déjalo en "Todo el catálogo".</p>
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

            <div class="md:col-span-2 flex gap-3">
                <button type="submit" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">💾 Crear descuento</button>
                <a href="descuentos.php" class="px-6 py-3 rounded-xl border border-navy/20 font-semibold text-navy hover:bg-nudelight transition">Cancelar</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- ===== Lista de descuentos ===== -->
<?php if (!$discounts): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">💰</div>
        Aún no has creado descuentos. Crea el primero con "+ Nuevo descuento".
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($discounts as $d):
            $expired = !empty($d['expires_at']) && strtotime($d['expires_at']) < time();
            $status  = empty($d['active']) ? 'off' : ($expired ? 'expired' : 'ok');
            $scope   = !empty($d['product_id'])
                ? ($d['products']['name'] ?? 'Producto #' . (int) $d['product_id'])
                : '🌐 Todo el catálogo';
        ?>
            <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 <?= $status !== 'ok' ? 'opacity-75' : '' ?>">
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

                <div class="text-xs mt-3 space-y-1" style="color:rgba(30,58,95,.6)">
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
