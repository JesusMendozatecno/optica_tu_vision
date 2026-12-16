<?php
/**
 * Óptica Tu Visión — Catálogo con buscador, filtros y orden
 * Parámetros GET: q, cat, min, max, sale, order, page
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';

// --- Parámetros de filtro ---
$q     = trim((string) ($_GET['q'] ?? ''));
$cat   = trim((string) ($_GET['cat'] ?? ''));
$min   = preg_replace('/[^\d.]/', '', (string) ($_GET['min'] ?? ''));
$max   = preg_replace('/[^\d.]/', '', (string) ($_GET['max'] ?? ''));
$sale  = isset($_GET['sale']) && $_GET['sale'] === '1';
$order = (string) ($_GET['order'] ?? 'featured');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

$validOrders = ['featured', 'price_asc', 'price_desc', 'newest', 'rating'];
if (!in_array($order, $validOrders, true)) {
    $order = 'featured';
}

// --- Consulta con filtros ---
$filters = [
    'q'     => $q,
    'cat'   => $cat,
    'min'   => $min,
    'max'   => $max,
    'sale'  => $sale,
    'order' => $order,
];
$allItems  = get_catalog_products($filters);
$total     = count($allItems);
$totalPages = max(1, (int) ceil($total / $perPage));
$page      = min($page, $totalPages);
$items     = array_slice($allItems, ($page - 1) * $perPage, $perPage);

// --- Categorías para el filtro ---
$dbCategories = fetch_categories();
$categories = $dbCategories ?: [
    ['slug' => 'graduados',  'name_es' => 'Lentes con graduación', 'name_en' => 'Prescription glasses', 'icon' => '👓'],
    ['slug' => 'sol',        'name_es' => 'Lentes de sol',        'name_en' => 'Sunglasses',           'icon' => '🕶️'],
    ['slug' => 'contacto',   'name_es' => 'Lentes de contacto',   'name_en' => 'Contact lenses',       'icon' => '👁️'],
    ['slug' => 'accesorios', 'name_es' => 'Accesorios',           'name_en' => 'Accessories',          'icon' => '🧰'],
];

// --- SEO ---
$pageTitle  = t('nav_catalog') . ' · ' . OPTICA_NAME;
$pageDesc   = t('hero_subtitle');
$activePage = 'catalog';

// URL base para limpiar filtros
$baseUrl = BASE_URL . '/catalogo.php';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<!-- Encabezado -->
<section class="bg-white border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-8 sm:py-10">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-navy">🛍️ <?= t('nav_catalog') ?></h1>
        <div class="gold-rule mt-3"></div>
        <p class="text-navy/60 text-sm mt-2" id="results-count">
            <?= (int) $total ?> <?= t('results') ?>
        </p>

        <!-- Buscador + filtros (auto-ajustable) -->
        <form method="get" action="<?= $baseUrl ?>" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <!-- Buscador -->
            <div class="lg:col-span-2">
                <label for="q" class="block text-xs font-semibold text-navy mb-1"><?= t('search_placeholder') ?></label>
                <input type="search" id="q" name="q" value="<?= e($q) ?>"
                       placeholder="<?= e(t('search_placeholder')) ?>"
                       class="w-full border border-navy/20 rounded-xl px-4 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
            </div>

            <!-- Categoría -->
            <div>
                <label for="cat" class="block text-xs font-semibold text-navy mb-1"><?= t('filter_category') ?></label>
                <select id="cat" name="cat" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                    <option value=""><?= t('all') ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'selected' : '' ?>>
                            <?= $c['icon'] ?> <?= e(lang_code() === 'en' ? ($c['name_en'] ?? $c['name_es']) : $c['name_es']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Precio -->
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="min" class="block text-xs font-semibold text-navy mb-1">Min $</label>
                    <input type="number" id="min" name="min" value="<?= e($min) ?>" min="0" step="1000"
                           placeholder="0" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                </div>
                <div>
                    <label for="max" class="block text-xs font-semibold text-navy mb-1">Max $</label>
                    <input type="number" id="max" name="max" value="<?= e($max) ?>" min="0" step="1000"
                           placeholder="999999" class="w-full border border-navy/20 rounded-xl px-3 py-2.5 text-sm focus:border-gold outline-none bg-page/50">
                </div>
            </div>

            <button type="submit" class="bg-gold text-white font-semibold text-sm py-2.5 rounded-xl hover:bg-golddark transition">
                🔍 <?= t('apply') ?>
            </button>

            <!-- Fila 2: orden + solo descuento + limpiar -->
            <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap items-center gap-4 pt-1">
                <div class="flex items-center gap-2">
                    <label for="order" class="text-xs font-semibold text-navy"><?= t('order') ?>:</label>
                    <select id="order" name="order" onchange="this.form.submit()"
                            class="border border-navy/20 rounded-lg px-3 py-1.5 text-xs focus:border-gold outline-none bg-page/50">
                        <option value="featured"   <?= $order === 'featured'   ? 'selected' : '' ?>><?= t('order_featured') ?></option>
                        <option value="price_asc"  <?= $order === 'price_asc'  ? 'selected' : '' ?>><?= t('order_price_asc') ?></option>
                        <option value="price_desc" <?= $order === 'price_desc' ? 'selected' : '' ?>><?= t('order_price_desc') ?></option>
                        <option value="newest"     <?= $order === 'newest'     ? 'selected' : '' ?>><?= t('order_newest') ?></option>
                        <option value="rating"     <?= $order === 'rating'     ? 'selected' : '' ?>><?= t('order_rating') ?></option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-navy cursor-pointer">
                    <input type="checkbox" name="sale" value="1" <?= $sale ? 'checked' : '' ?>
                           onchange="this.form.submit()" class="accent-gold">
                    🏷️ <?= t('filter_discount') ?>
                </label>

                <?php if ($q || $cat || $min || $max || $sale || $order !== 'featured'): ?>
                    <a href="<?= $baseUrl ?>" class="text-xs font-semibold text-golddark hover:underline">
                        ✕ <?= t('clear_filters') ?>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<!-- Grid de productos -->
<section class="max-w-7xl mx-auto px-4 py-10">
    <?php if (!$items): ?>
        <div class="bg-white rounded-2xl border border-nude p-12 text-center">
            <div class="text-5xl mb-4">🔍</div>
            <p class="text-navy/70 font-medium"><?= t('no_results') ?></p>
            <a href="<?= $baseUrl ?>" class="inline-block mt-4 bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition">
                <?= t('clear_filters') ?>
            </a>
        </div>
    <?php else: ?>
        <!-- Auto-ajustable: 1 → 2 → 3 → 4 columnas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
            <?php foreach ($items as $p) {
                render_product_card($p);
            } ?>
        </div>

        <!-- Paginación -->
        <?php if ($totalPages > 1): ?>
            <nav class="flex items-center justify-center gap-2 mt-10" aria-label="Paginación">
                <?php
                $qs = $_GET;
                // Helper para construir URL manteniendo filtros
                $pageUrl = function (int $p) use ($qs) {
                    $qs['page'] = $p;
                    return BASE_URL . '/catalogo.php?' . http_build_query($qs);
                };
                ?>
                <?php if ($page > 1): ?>
                    <a href="<?= e($pageUrl($page - 1)) ?>" class="px-4 py-2 rounded-lg border border-navy/20 text-sm font-semibold hover:bg-nudelight transition">← <?= t('prev') ?></a>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++): ?>
                    <a href="<?= e($pageUrl($i)) ?>"
                       class="w-10 h-10 flex items-center justify-center rounded-lg text-sm font-semibold transition <?= $i === $page ? 'bg-gold text-white' : 'border border-navy/20 hover:bg-nudelight' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= e($pageUrl($page + 1)) ?>" class="px-4 py-2 rounded-lg border border-navy/20 text-sm font-semibold hover:bg-nudelight transition"><?= t('next') ?> →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
