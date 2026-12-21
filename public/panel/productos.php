<?php
/**
 * Óptica Tu Visión — Panel: gestión de productos (CRUD)
 * Acciones POST: create | update | toggle | delete
 * Vistas GET: ?new=1 | ?edit=ID
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

$categories = panel_service_configured() ? svc_get('rest/v1/categories', [
    'select' => 'id,name_es,icon,sort_order',
    'order' => 'sort_order.asc',
]) : [];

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
            'discount_price'=> null,
            'image_url'     => trim((string) ($_POST['image_url'] ?? '')) ?: 'assets/img/products/graduados.svg',
            'stock'         => (int) ($_POST['stock'] ?? 0),
            'featured'      => isset($_POST['featured']),
            'active'        => isset($_POST['active']),
        ];

        $uploadError = null;
        $uploadedAbsolutePath = null;
        $imageFile = $_FILES['image_file'] ?? null;
        if (is_array($imageFile) && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadStatus = (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadStatus !== UPLOAD_ERR_OK || empty($imageFile['tmp_name'])) {
                $uploadError = $uploadStatus === UPLOAD_ERR_INI_SIZE || $uploadStatus === UPLOAD_ERR_FORM_SIZE
                    ? 'La imagen supera el tamaño permitido por el servidor.'
                    : 'No se pudo recibir la imagen. Intenta subirla nuevamente.';
            } elseif ((int) ($imageFile['size'] ?? 0) > 5 * 1024 * 1024) {
                $uploadError = 'La imagen no puede superar 5 MB.';
            } else {
                $imageInfo = @getimagesize($imageFile['tmp_name']);
                $imageExtensions = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
                if (!isset($imageExtensions[$mime])) {
                    $uploadError = 'Formato no permitido. Usa una imagen JPG, PNG o WEBP válida.';
                } else {
                    $uploadDirectory = dirname(__DIR__, 2) . '/public/assets/img/products/uploads';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
                        $uploadError = 'No se pudo crear la carpeta de imágenes de productos.';
                    } else {
                        $imageName = 'product-' . bin2hex(random_bytes(12)) . '.' . $imageExtensions[$mime];
                        $uploadedAbsolutePath = $uploadDirectory . '/' . $imageName;
                        if (!move_uploaded_file($imageFile['tmp_name'], $uploadedAbsolutePath)) {
                            $uploadError = 'No se pudo guardar la imagen en el servidor.';
                            $uploadedAbsolutePath = null;
                        } else {
                            $body['image_url'] = 'assets/img/products/uploads/' . $imageName;
                        }
                    }
                }
            }
        }

        $validationError = null;
        if ($body['name'] === '' || $body['price'] <= 0) {
            $validationError = 'El nombre y un precio mayor a 0 son obligatorios.';
        } elseif ($body['stock'] < 0) {
            $validationError = 'El stock no puede ser negativo.';
        } elseif ($uploadError !== null) {
            $validationError = $uploadError;
        }

        if ($validationError !== null) {
            if ($uploadedAbsolutePath !== null && is_file($uploadedAbsolutePath)) {
                unlink($uploadedAbsolutePath);
            }
            flash_set('error', $validationError);
            redirect(BASE_URL . '/panel/productos.php' . ($action === 'update' ? '?edit=' . $id : '?new=1'));
        }

        $res = $action === 'create'
            ? svc_post('rest/v1/products', $body)
            : svc_patch('rest/v1/products', $body, ['id' => 'eq.' . $id]);
        if (!$res['ok']) {
            if ($uploadedAbsolutePath !== null && is_file($uploadedAbsolutePath)) {
                unlink($uploadedAbsolutePath);
            }
            flash_set('error', 'Error: ' . ($res['error'] ?? 'desconocido'));
            redirect(BASE_URL . '/panel/productos.php' . ($action === 'update' ? '?edit=' . $id : '?new=1'));
        }
        flash_set('success', $action === 'create' ? 'Producto creado.' : 'Producto actualizado.');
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
$products = panel_service_configured() ? svc_get('rest/v1/products', [
    'select' => '*,categories(name_es,slug)',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];
$priceContext = load_price_context();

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

<!-- ===== Lista de productos ===== -->
<div class="panel-products-toolbar">
    <label class="panel-products-search">
        <span aria-hidden="true">⌕</span>
        <span class="sr-only">Buscar productos</span>
        <input id="product-search" type="search" placeholder="Buscar por nombre, marca o categoría…" autocomplete="off">
    </label>
    <label class="sr-only" for="product-category-filter">Filtrar por categoría</label>
    <select id="product-category-filter" class="panel-filter-select">
        <option value="">Todas las categorías</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['name_es']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="product-status-filter">Filtrar por estado</label>
    <select id="product-status-filter" class="panel-filter-select">
        <option value="">Todos los estados</option>
        <option value="active">Activos</option>
        <option value="inactive">Inactivos</option>
    </select>
    <a href="?new=1" class="panel-primary-action"><span aria-hidden="true">＋</span> Nuevo producto</a>
</div>
<p id="products-result-count" class="panel-results-count" aria-live="polite">
    <?= count($products) ?> productos
</p>

<?php if (!$products): ?>
    <div class="panel-empty-state">
        <span aria-hidden="true">🕶️</span>
        <h2>Aún no hay productos</h2>
        <p>Registra el primer producto para que aparezca en el catálogo.</p>
        <a href="?new=1" class="panel-primary-action">＋ Nuevo producto</a>
    </div>
<?php else: ?>
    <div id="product-card-grid" class="panel-product-grid">
        <?php foreach ($products as $p):
            $categoryName = (string) ($p['categories']['name_es'] ?? '');
            $isActive = !empty($p['active']);
            $price = compute_discount($p, $priceContext['promotions'], $priceContext['discounts']);
        ?>
            <article class="panel-product-card" data-product-card
                     data-search="<?= e(mb_strtolower(trim(($p['name'] ?? '') . ' ' . ($p['brand'] ?? '') . ' ' . $categoryName))) ?>"
                     data-category="<?= (int) ($p['category_id'] ?? 0) ?>"
                     data-status="<?= $isActive ? 'active' : 'inactive' ?>">
                <div class="panel-product-card-media">
                    <img src="<?= e(product_photo((string) $p['name'], $p['image_url'] ?? null)) ?>"
                         alt="<?= e($p['name']) ?>" loading="lazy">
                    <span class="panel-product-category"><?= e($categoryName ?: 'Sin categoría') ?></span>
                    <?php if (!empty($p['featured'])): ?>
                        <span class="panel-product-featured" aria-label="Producto destacado">★ Destacado</span>
                    <?php endif; ?>
                </div>
                <div class="panel-product-card-content">
                    <div class="panel-product-card-title">
                        <div>
                            <p class="panel-product-brand"><?= e($p['brand'] ?: 'Óptica Tu Visión') ?></p>
                            <h2><?= e($p['name']) ?></h2>
                        </div>
                        <span class="panel-status <?= $isActive ? 'is-active' : 'is-inactive' ?>">
                            <?= $isActive ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </div>
                    <div class="panel-product-card-meta">
                        <div class="panel-product-price">
                            <?php if ($price['has_discount']): ?>
                                <span class="price-old"><?= format_cop($price['original']) ?></span>
                                <strong><?= format_cop($price['final']) ?></strong>
                            <?php else: ?>
                                <strong><?= format_cop($price['original']) ?></strong>
                            <?php endif; ?>
                        </div>
                        <span class="panel-product-stock"><span aria-hidden="true">⬡</span> Stock: <?= (int) $p['stock'] ?></span>
                    </div>
                    <div class="panel-product-card-actions">
                        <a href="?edit=<?= (int) $p['id'] ?>" class="panel-card-action panel-card-action-primary">
                            <span aria-hidden="true">✎</span> Editar
                        </a>
                        <form method="post" action="productos.php" onsubmit="return confirm('¿Cambiar el estado de este producto?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>">
                            <button type="submit" class="panel-card-action">
                                <?= $isActive ? 'Pausar' : 'Activar' ?>
                            </button>
                        </form>
                        <form method="post" action="productos.php" onsubmit="return confirm('¿Eliminar este producto? Esta acción no se puede deshacer.')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="panel-card-action panel-card-action-danger" aria-label="Eliminar <?= e($p['name']) ?>" title="Eliminar producto">
                                <span aria-hidden="true">⌫</span>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div id="products-filter-empty" class="panel-empty-state" hidden>
        <span aria-hidden="true">⌕</span>
        <h2>No hay resultados</h2>
        <p>Prueba con otro nombre, categoría o estado.</p>
    </div>
<?php endif; ?>

<?php if ($creating || $editing): ?>
    <?php
    $modalTitle = $editing ? 'Editar producto' : 'Nuevo producto';
    $modalImage = product_photo((string) ($editing['name'] ?? ''), $editing['image_url'] ?? 'assets/img/products/graduados.svg');
    $discountPreview = $editing
        ? compute_discount($editing, $priceContext['promotions'], $priceContext['discounts'])
        : null;
    ?>
    <div class="panel-modal-overlay" data-product-modal>
        <section class="panel-product-modal" role="dialog" aria-modal="true" aria-labelledby="product-modal-title" tabindex="-1">
            <header class="panel-product-modal-header">
                <span class="panel-product-modal-icon" aria-hidden="true">◇</span>
                <div>
                    <p>CATÁLOGO ÓPTICA TU VISIÓN</p>
                    <h2 id="product-modal-title"><?= e($modalTitle) ?></h2>
                </div>
                <a href="productos.php" class="panel-modal-close" aria-label="Cerrar modal">×</a>
            </header>

            <form method="post" action="productos.php" enctype="multipart/form-data" id="product-form" class="panel-product-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

                <div class="panel-product-modal-body">
                    <aside class="panel-product-image-pane">
                        <div class="panel-product-preview-frame">
                            <img id="product-image-preview" src="<?= e($modalImage) ?>" alt="Vista previa del producto">
                            <span class="panel-product-preview-camera" aria-hidden="true">⌕</span>
                        </div>
                        <label for="product-image-upload" class="panel-upload-button">
                            <span aria-hidden="true">▧</span> Cambiar imagen
                        </label>
                        <input id="product-image-upload" type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        <p>JPG, PNG o WEBP<br>Hasta 5 MB</p>
                    </aside>

                    <div class="panel-product-fields">
                        <div class="panel-product-fields-grid">
                            <label class="panel-form-field">
                                <span>Nombre <b>*</b></span>
                                <input id="product-name" type="text" name="name" required maxlength="120" value="<?= e($editing['name'] ?? '') ?>" placeholder="Ej. Armazón clásico">
                            </label>
                            <label class="panel-form-field">
                                <span>Marca</span>
                                <input type="text" name="brand" maxlength="60" value="<?= e($editing['brand'] ?? '') ?>" placeholder="Marca del producto">
                            </label>
                            <label class="panel-form-field">
                                <span>Categoría</span>
                                <select name="category_id">
                                    <option value="">Sin categoría</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($editing['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                            <?= e($c['icon'] ?? '') ?> <?= e($c['name_es']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="panel-form-field">
                                <span>Imagen (URL o ruta alternativa)</span>
                                <input type="text" name="image_url" value="<?= e($editing['image_url'] ?? 'assets/img/products/graduados.svg') ?>" placeholder="/assets/img/producto.jpg">
                            </label>
                            <label class="panel-form-field">
                                <span>Precio con IVA incluido (COP) <b>*</b></span>
                                <input type="number" name="price" required min="1" step="1000" value="<?= e($editing['price'] ?? '') ?>" placeholder="245000">
                            </label>
                            <label class="panel-form-field">
                                <span>Precio con descuento aplicado</span>
                                <input type="text" readonly value="<?= $discountPreview && $discountPreview['has_discount'] ? e(format_cop($discountPreview['final'])) : ($editing ? 'Sin descuento vigente' : 'Se calcula al asignar un descuento') ?>">
                                <small>Se actualiza automáticamente según los descuentos vigentes aplicables a este producto.</small>
                            </label>
                            <label class="panel-form-field">
                                <span>Stock disponible</span>
                                <input type="number" name="stock" min="0" value="<?= e($editing['stock'] ?? 0) ?>">
                            </label>
                            <div class="panel-product-options">
                                <label><input type="checkbox" name="featured" <?= !empty($editing['featured']) ? 'checked' : '' ?>><span>Destacado en inicio</span></label>
                                <label><input type="checkbox" name="active" <?= ($editing['active'] ?? true) ? 'checked' : '' ?>><span>Producto activo</span></label>
                            </div>
                            <label class="panel-form-field panel-form-field-wide">
                                <span>Descripción (Español)</span>
                                <textarea name="description_es" rows="3" placeholder="Describe el producto…"><?= e($editing['description_es'] ?? '') ?></textarea>
                            </label>
                            <label class="panel-form-field panel-form-field-wide">
                                <span>Descripción (Inglés)</span>
                                <textarea name="description_en" rows="3" placeholder="Product description…"><?= e($editing['description_en'] ?? '') ?></textarea>
                            </label>
                        </div>
                    </div>
                </div>

                <footer class="panel-product-modal-footer">
                    <a href="productos.php" class="panel-modal-cancel">Cancelar</a>
                    <button type="submit" class="panel-modal-save"><span aria-hidden="true">▣</span> Guardar producto</button>
                </footer>
            </form>
        </section>
    </div>
<?php endif; ?>

<script>
(function () {
    const search = document.getElementById('product-search');
    const category = document.getElementById('product-category-filter');
    const status = document.getElementById('product-status-filter');
    const cards = Array.from(document.querySelectorAll('[data-product-card]'));
    const count = document.getElementById('products-result-count');
    const noResults = document.getElementById('products-filter-empty');

    function filterProducts() {
        const query = search ? search.value.trim().toLocaleLowerCase() : '';
        const categoryId = category ? category.value : '';
        const selectedStatus = status ? status.value : '';
        let visible = 0;
        cards.forEach(function (card) {
            const matches = (!query || card.dataset.search.indexOf(query) !== -1)
                && (!categoryId || card.dataset.category === categoryId)
                && (!selectedStatus || card.dataset.status === selectedStatus);
            card.hidden = !matches;
            if (matches) visible += 1;
        });
        if (count) count.textContent = visible + (visible === 1 ? ' producto' : ' productos');
        if (noResults) noResults.hidden = visible !== 0;
    }

    [search, category, status].forEach(function (control) {
        if (control) control.addEventListener(control === search ? 'input' : 'change', filterProducts);
    });

    const modalOverlay = document.querySelector('[data-product-modal]');
    if (modalOverlay) {
        const modal = modalOverlay.querySelector('[role="dialog"]');
        const closeUrl = 'productos.php';
        document.body.classList.add('panel-modal-open');
        const focusable = Array.from(modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])'));
        const initialFocus = document.getElementById('product-name') || focusable[0];
        if (initialFocus) initialFocus.focus();

        modalOverlay.addEventListener('click', function (event) {
            if (event.target === modalOverlay) window.location.href = closeUrl;
        });
        modal.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                window.location.href = closeUrl;
            } else if (event.key === 'Tab' && focusable.length) {
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    const upload = document.getElementById('product-image-upload');
    const preview = document.getElementById('product-image-preview');
    if (upload && preview) {
        let previewUrl = null;
        upload.addEventListener('change', function () {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            if (!upload.files || !upload.files[0]) return;
            previewUrl = URL.createObjectURL(upload.files[0]);
            preview.src = previewUrl;
        });
    }
})();
</script>

<?php panel_footer(); ?>
