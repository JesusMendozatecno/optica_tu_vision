<?php
/**
 * Óptica Tu Visión — Catálogo: consultas a Supabase + motor de descuentos
 *
 * Regla de negocio (SPEC §10.2): los descuentos NO son acumulables.
 * Se evalúa en este orden y se aplica SOLO el mejor:
 *   1. Promoción vigente (por categoría o total)
 *   2. El descuento más reciente del superadmin que aplique al producto
 * (El cupón del cliente se valida aparte en "Mis descuentos")
 */

require_once __DIR__ . '/bootstrap.php';

/** ¿Supabase está configurado (existe .env con claves)? */
function supabase_configured(): bool
{
    return SUPABASE_URL !== '' && (SUPABASE_PUBLISHABLE_KEY !== '' || SUPABASE_ANON_KEY !== '');
}

/** URL de imagen del producto (acepta rutas relativas o absolutas). */
function product_image(?string $url): string
{
    $url = (string) $url;
    if ($url === '') {
        return asset('img/products/graduados.svg');
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    return BASE_URL . '/' . ltrim($url, '/');
}

/**
 * Fotos reales de producto (nombre → archivo en public/assets/img/products).
 * Se usan como respaldo mientras image_url apunte al SVG de categoría;
 * si el producto tiene imagen propia en la BD, esa tiene prioridad.
 */
function local_product_photos(): array
{
    return [
        'Armazón Ejecutivo Titanio'  => 'armazon-gris-humo.jpg',
        'Armazón Infantil Flexible'  => 'armazon-rosa.jpg',
        'Armazón Redondo Vintage'    => 'armazon-humo-caja.jpg',
        'Armazón Clásico Azul'       => 'armazon-gris-oliva.jpg',
        'Armazón Ultraliviano AirFlex' => 'armazon-transparente.jpg',
        'Armazón Clásico Dorado'     => 'armazon-rosa-caja.jpg',
        'Lente Deportivo Pro'        => 'solar-clipon-negro.jpg',
        'Lente Solar Oversize'       => 'solar-clipon-amarillo.jpg',
        'Estuche Rígido Clásico'     => 'estuches-lentes.jpg',
    ];
}

/**
 * Imagen final del producto: la de la BD, o la foto real si la BD
 * aún apunta al SVG de categoría (o no tiene imagen).
 */
function product_photo(string $name, ?string $url): string
{
    $u = (string) $url;
    if ($u === '' || preg_match('#\.svg$#i', $u)) {
        $file = local_product_photos()[$name] ?? null;
        if ($file !== null && is_file(dirname(__DIR__, 2) . '/public/assets/img/products/' . $file)) {
            return asset('img/products/' . $file);
        }
    }
    return product_image($u);
}

// ============================================================
// CONSULTAS
// ============================================================

/** Categorías ordenadas. */
function fetch_categories(): array
{
    if (!supabase_configured()) {
        return [];
    }
    $res = supabase_get('rest/v1/categories', ['select' => '*', 'order' => 'sort_order.asc']);
    return ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
}

/** Todas las promociones vigentes (con fechas activas). */
function fetch_active_promotions(): array
{
    if (!supabase_configured()) {
        return [];
    }
    $res = supabase_get('rest/v1/promotions', [
        'select' => '*',
        'active' => 'eq.true',
        'order'  => 'starts_at.asc',
    ]);
    if (!$res['ok'] || !is_array($res['data'])) {
        return [];
    }
    $now = time();
    return array_values(array_filter($res['data'], function ($p) use ($now) {
        return strtotime($p['starts_at']) <= $now && strtotime($p['expires_at']) >= $now;
    }));
}

/** Cupones vigentes para mostrar como ofertas públicas en la página de inicio. */
function fetch_home_coupons(): array
{
    if (!supabase_configured() || SUPABASE_SERVICE_KEY === '') {
        return [];
    }

    $res = supabase_request('GET', 'rest/v1/coupons', null, [
        'select' => 'code,discount_type,discount_value,starts_at,expires_at,max_uses,used_count',
        'active' => 'eq.true',
        'order' => 'expires_at.asc.nullslast',
        'limit' => '12',
    ], true);
    if (!$res['ok'] || !is_array($res['data'])) {
        error_log(sprintf(
            'Home coupons query failed (HTTP %d): %s',
            (int) ($res['status'] ?? 0),
            trim((string) ($res['error'] ?? 'Unknown Supabase error'))
        ));
        return [];
    }

    $now = time();
    return array_values(array_filter($res['data'], function ($coupon) use ($now) {
        $notStarted = empty($coupon['starts_at']) || strtotime($coupon['starts_at']) <= $now;
        $notExpired = empty($coupon['expires_at']) || strtotime($coupon['expires_at']) >= $now;
        $notUsedUp = empty($coupon['max_uses'])
            || (int) ($coupon['used_count'] ?? 0) < (int) $coupon['max_uses'];
        return $notStarted && $notExpired && $notUsedUp;
    }));
}

/** Descuentos generales del superadmin vigentes. */
function fetch_active_admin_discounts(): array
{
    if (!supabase_configured()) {
        return [];
    }
    $res = supabase_get('rest/v1/admin_discounts', [
        'select' => '*',
        'active' => 'eq.true',
        'order'  => 'created_at.desc',
    ]);
    if (!$res['ok'] || !is_array($res['data'])) {
        return [];
    }

    $discountIds = array_map(static function (array $discount): int {
        return (int) $discount['id'];
    }, $res['data']);
    if ($discountIds) {
        $discountIndexes = [];
        foreach ($res['data'] as $index => $discount) {
            $discountIndexes[(int) $discount['id']] = $index;
        }
        $links = supabase_get('rest/v1/admin_discount_products', [
            'select' => 'discount_id,product_id',
            'discount_id' => 'in.(' . implode(',', $discountIds) . ')',
        ]);
        if ($links['ok'] && is_array($links['data'])) {
            foreach ($links['data'] as $link) {
                $discountId = (int) $link['discount_id'];
                if (isset($discountIndexes[$discountId])) {
                    $res['data'][$discountIndexes[$discountId]]['_product_ids'][] = (int) $link['product_id'];
                }
            }
        } else {
            error_log(sprintf(
                'Could not load admin discount product links (HTTP %d): %s',
                (int) ($links['status'] ?? 0),
                trim((string) ($links['error'] ?? 'Unknown Supabase error'))
            ));
        }
    }

    $now = time();
    return array_values(array_filter($res['data'], function ($d) use ($now) {
        $startOk = empty($d['starts_at']) || strtotime($d['starts_at']) <= $now;
        $endOk   = empty($d['expires_at']) || strtotime($d['expires_at']) >= $now;
        return $startOk && $endOk;
    }));
}

/** Mapa de promedio y cantidad de reseñas por producto: [product_id => ['avg'=>..,'count'=>..]] */
function fetch_ratings_map(): array
{
    $map = [];
    if (!supabase_configured()) {
        return $map;
    }
    $res = supabase_get('rest/v1/reviews', ['select' => 'product_id,rating']);
    if (!$res['ok'] || !is_array($res['data'])) {
        return $map;
    }
    $acc = [];
    foreach ($res['data'] as $r) {
        $pid = (int) $r['product_id'];
        $acc[$pid]['sum']   = ($acc[$pid]['sum'] ?? 0) + (int) $r['rating'];
        $acc[$pid]['count'] = ($acc[$pid]['count'] ?? 0) + 1;
    }
    foreach ($acc as $pid => $a) {
        $map[$pid] = ['avg' => round($a['sum'] / $a['count'], 1), 'count' => $a['count']];
    }
    return $map;
}

/** Productos activos con su categoría embebida. */
function fetch_products_raw(): array
{
    if (!supabase_configured()) {
        return [];
    }
    $res = supabase_get('rest/v1/products', [
        'select' => '*,categories(name_es,name_en,slug,icon)',
        'active' => 'eq.true',
        'order'  => 'created_at.desc',
        'limit'  => '500',
    ]);
    if (!$res['ok'] || !is_array($res['data'])) {
        return [];
    }
    return $res['data'];
}

/** Un solo producto por ID (con categoría). */
function fetch_product_raw(int $id): ?array
{
    if (!supabase_configured()) {
        return null;
    }
    $res = supabase_get('rest/v1/products', [
        'select' => '*,categories(name_es,name_en,slug,icon)',
        'id'     => 'eq.' . $id,
        'active' => 'eq.true',
        'limit'  => '1',
    ]);
    if ($res['ok'] && is_array($res['data']) && $res['data']) {
        return $res['data'][0];
    }
    return null;
}

/** Reseñas de un producto con el nombre del cliente. */
function fetch_reviews(int $productId): array
{
    if (!supabase_configured()) {
        return [];
    }
    $res = supabase_get('rest/v1/reviews', [
        'select'    => '*,profiles(full_name)',
        'product_id'=> 'eq.' . $productId,
        'order'     => 'created_at.desc',
        'limit'     => '100',
    ]);
    return ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
}

// ============================================================
// MOTOR DE DESCUENTOS (no acumulables — SPEC §10.2)
// ============================================================

/** Aplica un valor de descuento a un precio. */
function apply_discount_value(float $price, string $type, float $value): float
{
    $final = $type === 'percent' ? $price * (1 - $value / 100) : $price - $value;
    return max(0, $final);
}

/**
 * Calcula el MEJOR descuento disponible para un producto.
 * @return array{original:float, final:float, has_discount:bool, percent:int, savings:float, label:?string}
 */
function compute_discount(array $product, array $promotions, array $adminDiscounts): array
{
    $original = (float) $product['price'];
    $best     = ['final' => $original, 'label' => null];

    // 1) Promociones vigentes (por categoría o todo el catálogo)
    foreach ($promotions as $pr) {
        if (!empty($pr['category_id']) && (int) $pr['category_id'] !== (int) $product['category_id']) {
            continue;
        }
        $f = apply_discount_value($original, (string) $pr['discount_type'], (float) $pr['discount_value']);
        if ($f < $best['final']) {
            $best = ['final' => $f, 'label' => $pr['title_es'] ?? 'Promoción'];
        }
    }

    // 2) Solo se aplica el descuento más reciente que incluya este producto.
    $currentAdminDiscount = null;
    $currentAdminDiscountKey = [-1, -1];
    foreach ($adminDiscounts as $d) {
        $hasProductLinks = !empty($d['_product_ids']);
        if ($hasProductLinks && !in_array((int) $product['id'], $d['_product_ids'], true)) {
            continue;
        }
        if (!$hasProductLinks && array_key_exists('applies_to_all', $d) && !$d['applies_to_all']) {
            continue;
        }
        if (!$hasProductLinks && !empty($d['product_id']) && (int) $d['product_id'] !== (int) $product['id']) {
            continue;
        }

        $createdAt = strtotime((string) ($d['created_at'] ?? '')) ?: 0;
        $discountKey = [$createdAt, (int) ($d['id'] ?? 0)];
        if ($discountKey > $currentAdminDiscountKey) {
            $currentAdminDiscount = $d;
            $currentAdminDiscountKey = $discountKey;
        }
    }

    if ($currentAdminDiscount !== null) {
        $f = apply_discount_value(
            $original,
            (string) $currentAdminDiscount['discount_type'],
            (float) $currentAdminDiscount['discount_value']
        );
        if ($f < $best['final']) {
            $best = ['final' => $f, 'label' => $currentAdminDiscount['title'] ?? 'Descuento'];
        }
    }

    $final     = round($best['final'], 0);
    $has       = $final < $original;
    $savings   = $has ? $original - $final : 0.0;
    $percent   = $has ? (int) round((1 - $final / $original) * 100) : 0;

    return [
        'original'     => $original,
        'final'        => $final,
        'has_discount' => $has,
        'percent'      => $percent,
        'savings'      => $savings,
        'label'        => $best['label'],
    ];
}

/** Convierte un producto de la BD al formato de tarjeta del sitio. */
function normalize_product(array $p, array $ctx): array
{
    $d      = compute_discount($p, $ctx['promotions'], $ctx['discounts']);
    $rating = $ctx['ratings'][(int) $p['id']] ?? null;

    return [
        'id'            => (int) $p['id'],
        'name'          => (string) $p['name'],
        'brand'         => (string) ($p['brand'] ?? ''),
        'cat'           => (string) ($p['categories']['slug'] ?? 'graduados'),
        'cat_name'      => (string) ($p['categories'][lang_code() === 'en' ? 'name_en' : 'name_es'] ?? ''),
        'image'         => product_photo((string) $p['name'], $p['image_url'] ?? null),
        'price'         => $d['original'],
        'final'         => $d['final'],
        'has_discount'  => $d['has_discount'],
        'percent'       => $d['percent'],
        'savings'       => $d['savings'],
        'discount_label'=> $d['label'],
        'rating'        => $rating['avg'] ?? 0,
        'reviews_count' => $rating['count'] ?? 0,
        'stock'         => (int) ($p['stock'] ?? 0),
        'featured'      => (bool) ($p['featured'] ?? false),
        'description'   => (string) ($p[lang_code() === 'en' ? 'description_en' : 'description_es'] ?? ''),
        'raw'           => $p,
    ];
}

/** Carga promociones y descuentos (una sola vez por página). */
function load_price_context(): array
{
    static $priceContext = null;
    if ($priceContext === null) {
        $priceContext = [
            'promotions' => fetch_active_promotions(),
            'discounts'  => fetch_active_admin_discounts(),
        ];
    }
    return $priceContext;
}

/** Carga el contexto completo del catálogo, incluyendo calificaciones. */
function load_catalog_context(): array
{
    static $ctx = null;
    if ($ctx === null) {
        $ctx = load_price_context();
        $ctx['ratings'] = fetch_ratings_map();
    }
    return $ctx;
}

/**
 * Obtiene productos con filtros (SPEC: buscador, categoría, precio, solo descuento, orden).
 * @param array $filters q, cat, min, max, sale, order, featured, limit, offset
 */
function get_catalog_products(array $filters = []): array
{
    $ctx = load_catalog_context();
    if (supabase_configured()) {
        $items = array_map(fn($p) => normalize_product($p, $ctx), fetch_products_raw());
    } else {
        $items = [];
    }

    // Destacados (home: 8)
    if (!empty($filters['featured'])) {
        $items = array_values(array_filter($items, fn($i) => $i['featured']));
    }

    // Categoría
    if (!empty($filters['cat'])) {
        $items = array_values(array_filter($items, fn($i) => $i['cat'] === $filters['cat']));
    }

    // Buscador por nombre o marca
    if (!empty($filters['q'])) {
        $q = mb_strtolower(trim($filters['q']));
        $items = array_values(array_filter($items, function ($i) use ($q) {
            return mb_strpos(mb_strtolower($i['name']), $q) !== false
                || mb_strpos(mb_strtolower($i['brand']), $q) !== false;
        }));
    }

    // Rango de precio (sobre el precio final con descuento)
    if (isset($filters['min']) && $filters['min'] !== '' && $filters['min'] !== null) {
        $items = array_values(array_filter($items, fn($i) => $i['final'] >= (float) $filters['min']));
    }
    if (isset($filters['max']) && $filters['max'] !== '' && $filters['max'] !== null) {
        $items = array_values(array_filter($items, fn($i) => $i['final'] <= (float) $filters['max']));
    }

    // Solo con descuento
    if (!empty($filters['sale'])) {
        $items = array_values(array_filter($items, fn($i) => $i['has_discount']));
    }

    // Orden
    $order = $filters['order'] ?? 'featured';
    usort($items, function ($a, $b) use ($order) {
        return match ($order) {
            'price_asc'  => $a['final'] <=> $b['final'],
            'price_desc' => $b['final'] <=> $a['final'],
            'rating'     => $b['rating'] <=> $a['rating'],
            'newest'     => $b['id'] <=> $a['id'],
            default      => ($b['featured'] <=> $a['featured']) ?: ($b['rating'] <=> $a['rating']),
        };
    });

    // Límite
    if (!empty($filters['limit'])) {
        $items = array_slice($items, 0, (int) $filters['limit']);
    }

    return $items;
}

// ============================================================
// RENDER: tarjeta de producto (compartida: home + catálogo)
// ============================================================

function render_product_card(array $p, bool $showcase = false): void
{
    ?>
    <article class="<?= $showcase ? 'featured-product-card' : 'card-product bg-white rounded-2xl overflow-hidden shadow-md border relative' ?>" <?= $showcase ? '' : 'style="border-color:#E8D5C4"' ?>>
        <?php if ($showcase && !empty($p['featured'])): ?>
            <span class="featured-product-badge" aria-label="<?= e(t('featured_badge')) ?>">
                <span aria-hidden="true">☆</span> <?= e(t('featured_badge')) ?>
            </span>
        <?php endif; ?>
        <?php if ($p['has_discount']): ?>
            <?php if ($showcase): ?>
                <span class="featured-product-discount">-<?= $p['percent'] ?>%</span>
            <?php else: ?>
            <span class="badge-discount absolute top-3 left-3 z-10 text-xs px-3 py-1 rounded-full">-<?= $p['percent'] ?>%</span>
            <?php endif; ?>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="<?= $showcase ? 'featured-product-image-link' : 'block' ?>">
            <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" class="<?= $showcase ? 'featured-product-image' : 'product-card-image' ?>" loading="lazy">
        </a>

        <div class="<?= $showcase ? 'featured-product-details' : 'p-4' ?>">
            <?php if (!$showcase): ?>
                <p class="text-xs uppercase tracking-wide" style="color:rgba(0, 127, 157,.5)"><?= e($p['brand']) ?></p>
            <?php endif; ?>
            <h3 class="<?= $showcase ? 'featured-product-title' : 'font-semibold leading-tight mt-1' ?>">
                <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="hover:text-golddark transition"><?= e($p['name']) ?></a>
            </h3>

            <?php if (!$showcase): ?>
                <div class="flex items-center gap-1 mt-2 text-sm">
                    <?= star_rating($p['rating']) ?>
                    <span style="color:rgba(0, 127, 157,.5)" class="text-xs">(<?= (int) $p['reviews_count'] ?>)</span>
                </div>
            <?php endif; ?>

            <div class="<?= $showcase ? 'featured-product-price' : 'mt-3 flex items-baseline gap-2 flex-wrap' ?>">
                <?php if ($p['has_discount']): ?>
                    <span class="price-old text-sm"><?= format_cop($p['price']) ?></span>
                    <span class="<?= $showcase ? 'featured-product-current-price' : 'text-xl font-bold' ?>" <?= $showcase ? '' : 'style="color:#A8861E"' ?>><?= format_cop($p['final']) ?></span>
                <?php else: ?>
                    <span class="<?= $showcase ? 'featured-product-current-price' : 'text-xl font-bold text-navy' ?>"><?= format_cop($p['final']) ?></span>
                <?php endif; ?>
            </div>

            <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>"
               class="<?= $showcase ? 'featured-product-link' : 'mt-4 block text-center font-semibold text-sm py-2.5 rounded-xl transition' ?>"
               <?= $showcase ? '' : 'style="background:#F5EDE4;color:#007F9D" onmouseover="this.style.background=\'#C9A227\';this.style.color=\'#fff\'" onmouseout="this.style.background=\'#F5EDE4\';this.style.color=\'#007F9D\'"' ?>>
                <?= t('view_product') ?>
                <?php if ($showcase): ?><span aria-hidden="true">→</span><?php endif; ?>
            </a>
        </div>
    </article>
    <?php
}
