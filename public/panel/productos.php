<?php
/**
 * Óptica Tu Visión — Panel: gestión de productos (CRUD)
 * Acciones POST: create | update | toggle | delete
 * Vistas GET: ?new=1 | ?edit=ID
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

$categories = supabase_configured() ? svc_get('rest/v1/categories', ['select' => '*', 'order' => 'sort_order.asc']) : [];

// ---------------------------------------------------------------
// Procesar acciones POST (PRG: redirigir para evitar reenvíos)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $body = [
            'category_id'   => ((int) ($_POST['category_id'] ?? 0)) ?: null,
            'name'          => trim((string) ($_POST['name'] ?? '')),
            'brand'         => trim((string) ($_POST['brand'] ?? '')),
            'description_es'=> trim((string) ($_POST['description_es'] ?? '')),
            'description_en'=> trim((string) ($_POST['description_en'] ?? '')),
            'price'         => (float) ($_POST['price'] ?? 0),
            'discount_price'=> ($_POST['discount_price'] ?? '') !== '' ? (float) $_POST['discount_price'] : null,
            'image_url'     => trim((string) ($_POST['image_url'] ?? '')) ?: 'assets/img/products/graduados.svg',
            'stock'         => (int) ($_POST['stock'] ?? 0),
            'featured'      => isset($_POST['featured']),
            'active'        => isset($_POST['active']),
        ];

        if ($body['name'] === '' || $body['price'] <= 0) {
            flash_set('error', 'El nombre y un precio mayor a 0 son obligatorios.');
        } elseif ($body['discount_price'] !== null && $body['discount_price'] >= $body['price']) {
            flash_set('error', 'El precio con descuento debe ser menor al precio normal.');
        } else {
            $res = $action === 'create'
                ? svc_post('rest/v1/products', $body)
                : svc_patch('rest/v1/products', $body, ['id' => 'eq.' . $id]);
            flash_set($res['ok'] ? 'success' : 'error',
                $res['ok'] ? ($action === 'create' ? 'Producto creado.' : 'Producto actualizado.')
                           : ('Error: ' . ($res['error'] ?? 'desconocido')));
        }
        redirect(BASE_URL . '/panel/productos.php');

    } elseif ($action === 'toggle') {
        $id     = (int) ($_POST['id'] ?? 0);
        $active = $_POST['active'] === '1';
        $res    = svc_patch('rest/v1/products', ['active' => $active], ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? ($active ? 'Producto activado.' : 'Producto desactivado.') : 'Error al actualizar.');
        redirect(BASE_URL . '/panel/productos.php');

    } elseif ($action === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/products', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Producto eliminado.' : 'Error al eliminar.');
        redirect(BASE_URL . '/panel/productos.php');
    }
}

// ---------------------------------------------------------------
// Datos
// ---------------------------------------------------------------
$products = supabase_configured() ? svc_get('rest/v1/products', [
    'select' => '*,categories(name_es,slug)',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

$editing = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($products as $p) {
        if ((int) $p['id'] === $editId) {
            $editing = $p;
            break;
        }
    }
}
$creating = isset($_GET['new']);

panel_header('Productos', 'productos');
?>

<!-- Botón nuevo -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(30,58,95,.6)"><?= count($products) ?> productos en total</p>
    <?php if (!$creating && !$editing): ?>
        <a href="?new=1" class="bg-gold text-white font-semibold text-sm px-5 py-2.5 rounded-xl hover:bg-golddark transition shadow">
            + Nuevo producto
        </a>
    <?php endif; ?>
</div>

<?php if (!supabase_configured()): ?>
    <div class="bg-amber-50 border border-amber-300 text-amber-800 rounded-xl px-4 py-3 text-sm mb-6">
        ⚠️ Configura Supabase (<code>docs/setup-supabase.md</code>) para gestionar productos reales.
    </div>
<?php endif; ?>

<!-- ===== Formulario crear / editar ===== -->
<?php if ($creating || $editing): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display text-lg font-bold text-navy">
                <?= $editing ? '✏️ Editar producto' : '➕ Nuevo producto' ?>
            </h2>
            <a href="productos.php" class="text-sm font-semibold text-golddark hover:underline">✕ Cerrar</a>
        </div>

        <form method="post" action="productos.php" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Nombre *</label>
                <input type="text" name="name" required maxlength="120" value="<?= e($editing['name'] ?? '') ?>"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Marca</label>
                <input type="text" name="brand" maxlength="60" value="<?= e($editing['brand'] ?? '') ?>"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Categoría</label>
                <select name="category_id" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    <option value="">— Sin categoría —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($editing['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['icon'] ?? '') ?> <?= e($c['name_es']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Imagen (ruta o URL)</label>
                <input type="text" name="image_url" value="<?= e($editing['image_url'] ?? 'assets/img/products/graduados.svg') ?>"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Precio COP (IVA incluido) *</label>
                <input type="number" name="price" required min="0" step="1000" value="<?= e($editing['price'] ?? '') ?>"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Precio con descuento (opcional)</label>
                <input type="number" name="discount_price" min="0" step="1000" value="<?= e($editing['discount_price'] ?? '') ?>"
                       placeholder="Dejar vacío = sin descuento directo"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-navy mb-1">Stock</label>
                <input type="number" name="stock" min="0" value="<?= e($editing['stock'] ?? 0) ?>"
                       class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>
            <div class="flex items-end gap-6 pb-2">
                <label class="flex items-center gap-2 text-sm font-medium text-navy cursor-pointer">
                    <input type="checkbox" name="featured" class="accent-gold" <?= !empty($editing['featured']) ? 'checked' : '' ?>>
                    ⭐ Destacado (home)
                </label>
                <label class="flex items-center gap-2 text-sm font-medium text-navy cursor-pointer">
                    <input type="checkbox" name="active" class="accent-gold" <?= ($editing['active'] ?? true) ? 'checked' : '' ?>>
                    ✅ Activo
                </label>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-navy mb-1">Descripción (Español)</label>
                <textarea name="description_es" rows="2" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50"><?= e($editing['description_es'] ?? '') ?></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-navy mb-1">Descripción (Inglés)</label>
                <textarea name="description_en" rows="2" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50"><?= e($editing['description_en'] ?? '') ?></textarea>
            </div>

            <div class="md:col-span-2 flex gap-3">
                <button type="submit" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">
                    💾 Guardar
                </button>
                <a href="productos.php" class="px-6 py-3 rounded-xl border border-navy/20 font-semibold text-navy hover:bg-nudelight transition">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- ===== Lista de productos ===== -->
<?php if (!$products): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        Aún no hay productos en la base de datos.
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-page text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-navy">Producto</th>
                        <th class="px-4 py-3 font-semibold text-navy hidden sm:table-cell">Categoría</th>
                        <th class="px-4 py-3 font-semibold text-navy">Precio</th>
                        <th class="px-4 py-3 font-semibold text-navy hidden md:table-cell">Stock</th>
                        <th class="px-4 py-3 font-semibold text-navy">Estado</th>
                        <th class="px-4 py-3 font-semibold text-navy text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr class="border-t hover:bg-page/60" style="border-color:#F5EDE4">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="<?= e(product_photo((string) $p['name'], $p['image_url'] ?? null)) ?>" alt="" class="w-10 h-10 rounded-lg object-cover bg-nudelight">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-navy truncate"><?= e($p['name']) ?></p>
                                        <p class="text-xs" style="color:rgba(30,58,95,.5)"><?= e($p['brand'] ?? '') ?><?= !empty($p['featured']) ? ' · ⭐' : '' ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell" style="color:rgba(30,58,95,.7)"><?= e($p['categories']['name_es'] ?? '—') ?></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <?php if (!empty($p['discount_price'])): ?>
                                    <span class="price-old text-xs"><?= format_cop($p['price']) ?></span><br>
                                    <span class="font-bold" style="color:#A8861E"><?= format_cop($p['discount_price']) ?></span>
                                <?php else: ?>
                                    <span class="font-bold text-navy"><?= format_cop($p['price']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell"><?= (int) $p['stock'] ?></td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold px-2 py-1 rounded-full <?= !empty($p['active']) ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600' ?>">
                                    <?= !empty($p['active']) ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2 flex-wrap">
                                    <a href="?edit=<?= (int) $p['id'] ?>" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition">✏️ Editar</a>
                                    <form method="post" action="productos.php" class="inline" onsubmit="return confirm('¿Cambiar estado del producto?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="active" value="<?= !empty($p['active']) ? '0' : '1' ?>">
                                        <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                                            <?= !empty($p['active']) ? '⏸️ Desactivar' : '▶️ Activar' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="productos.php" class="inline" onsubmit="return confirm('¿Eliminar este producto? Esta acción no se puede deshacer.')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
