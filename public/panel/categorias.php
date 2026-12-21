<?php
/**
 * Óptica Tu Visión — Panel: gestión de categorías de productos
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nameEs = trim((string) ($_POST['name_es'] ?? ''));
    $nameEn = trim((string) ($_POST['name_en'] ?? ''));
    $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
    $body = [
        'name_es' => $nameEs,
        'name_en' => $nameEn,
        'slug' => $slug,
        'icon' => trim((string) ($_POST['icon'] ?? '')) ?: null,
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
    ];

    if ($nameEs === '' || $nameEn === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        flash_set('error', 'Completa los nombres de la categoría y usa un slug con letras, números y guiones.');
        redirect(BASE_URL . '/panel/categorias.php?new=1');
    }

    $res = svc_post('rest/v1/categories', $body);
    flash_set($res['ok'] ? 'success' : 'error',
        $res['ok'] ? 'Categoría creada.' : ('Error: ' . ($res['error'] ?? 'desconocido')));
    redirect(BASE_URL . '/panel/categorias.php');
}

$categories = panel_service_configured() ? svc_get('rest/v1/categories', [
    'select' => '*',
    'order' => 'sort_order.asc,name_es.asc',
    'limit' => '500',
]) : [];
$categoryProducts = panel_service_configured() ? svc_get('rest/v1/products', [
    'select' => 'id,category_id,name,image_url',
    'active' => 'eq.true',
    'order' => 'created_at.desc',
    'limit' => '1000',
]) : [];
$categoryProductInfo = [];
foreach ($categoryProducts as $product) {
    $categoryId = (int) ($product['category_id'] ?? 0);
    if ($categoryId < 1) {
        continue;
    }
    if (!isset($categoryProductInfo[$categoryId])) {
        $categoryProductInfo[$categoryId] = [
            'count' => 0,
            'image' => product_photo((string) $product['name'], $product['image_url'] ?? null),
        ];
    }
    $categoryProductInfo[$categoryId]['count']++;
}
$showForm = isset($_GET['new']);

panel_header('Categorías', 'categorias');
?>

<section class="panel-module-heading panel-categories-heading">
    <div class="panel-module-heading-copy">
        <span class="panel-module-heading-icon" aria-hidden="true">▦</span>
        <div>
            <h2>Categorías</h2>
            <p>Organiza y administra las categorías de tus productos.</p>
        </div>
    </div>
    <div class="panel-module-heading-actions">
        <span class="panel-module-count"><?= count($categories) ?> <?= count($categories) === 1 ? 'categoría' : 'categorías' ?></span>
        <a href="?new=1" class="panel-gold-action"><span aria-hidden="true">＋</span> Nueva categoría</a>
    </div>
</section>

<?php if (!$categories): ?>
    <div class="panel-empty-state panel-categories-empty">
        <span aria-hidden="true">🗂️</span>
        <h2>Aún no hay categorías</h2>
        <p>Crea categorías para organizar los productos del catálogo.</p>
        <a href="?new=1" class="panel-gold-action"><span aria-hidden="true">＋</span> Nueva categoría</a>
    </div>
<?php else: ?>
    <div class="panel-category-grid">
        <?php foreach ($categories as $category):
            $categoryInfo = $categoryProductInfo[(int) $category['id']] ?? ['count' => 0, 'image' => null];
        ?>
            <article class="panel-category-card">
                <div class="panel-category-card-media">
                    <?php if ($categoryInfo['image']): ?>
                        <img src="<?= e($categoryInfo['image']) ?>" alt="Productos de <?= e($category['name_es']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="panel-category-icon" aria-hidden="true"><?= e($category['icon'] ?? '🕶️') ?></span>
                    <?php endif; ?>
                    <span class="panel-category-product-count"><?= (int) $categoryInfo['count'] ?> <?= $categoryInfo['count'] === 1 ? 'producto' : 'productos' ?></span>
                </div>
                <div class="panel-category-card-content">
                    <div class="panel-category-card-title">
                        <div>
                            <span class="panel-category-card-label">CATEGORÍA</span>
                            <h2><?= e($category['name_es']) ?></h2>
                            <p><?= e($category['name_en']) ?></p>
                        </div>
                        <span class="panel-category-status">ACTIVA</span>
                    </div>
                    <div class="panel-category-card-meta">
                        <span class="panel-category-order"><span aria-hidden="true">▤</span> Orden <?= (int) $category['sort_order'] ?></span>
                        <code><?= e($category['slug']) ?></code>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($showForm): ?>
    <div class="panel-modal-overlay" data-panel-modal data-close-url="categorias.php">
        <section class="panel-product-modal panel-record-modal" role="dialog" aria-modal="true" aria-labelledby="category-modal-title" tabindex="-1">
            <header class="panel-product-modal-header">
                <span class="panel-product-modal-icon" aria-hidden="true">🗂️</span>
                <div>
                    <p>CATÁLOGO ÓPTICA TU VISIÓN</p>
                    <h2 id="category-modal-title">Nueva categoría</h2>
                </div>
                <a href="categorias.php" class="panel-modal-close" aria-label="Cerrar modal">×</a>
            </header>
            <form method="post" action="categorias.php" class="panel-product-form">
                <?= csrf_field() ?>
                <div class="panel-record-modal-body">
                    <div class="panel-product-fields-grid">
                        <label class="panel-form-field">
                            <span>Nombre en español <b>*</b></span>
                            <input name="name_es" required maxlength="60" placeholder="Lentes deportivos">
                        </label>
                        <label class="panel-form-field">
                            <span>Nombre en inglés <b>*</b></span>
                            <input name="name_en" required maxlength="60" placeholder="Sports glasses">
                        </label>
                        <label class="panel-form-field">
                            <span>Slug <b>*</b></span>
                            <input name="slug" required maxlength="60" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="lentes-deportivos">
                        </label>
                        <label class="panel-form-field">
                            <span>Icono</span>
                            <input name="icon" maxlength="10" placeholder="🕶️">
                        </label>
                        <label class="panel-form-field">
                            <span>Orden</span>
                            <input name="sort_order" type="number" value="0">
                        </label>
                    </div>
                </div>
                <footer class="panel-product-modal-footer">
                    <a href="categorias.php" class="panel-modal-cancel">Cancelar</a>
                    <button type="submit" class="panel-modal-save">Guardar categoría</button>
                </footer>
            </form>
        </section>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
