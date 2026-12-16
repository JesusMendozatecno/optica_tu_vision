<?php
/**
 * Óptica Tu Visión — Catálogo: consultas a Supabase + motor de descuentos
 *
 * Regla de negocio (SPEC §10.2): los descuentos NO son acumulables.
 * Se evalúa en este orden y se aplica SOLO el mejor:
 *   1. discount_price del producto
 *   2. Promoción vigente (por categoría o total)
 *   3. Descuento general del superadmin (por producto o total)
 * (El cupón del cliente se valida aparte en "Mis descuentos")
 */

require_once __DIR__ . '/bootstrap.php';

/** ¿Supabase está configurado (existe .env con claves)? */
function supabase_configured(): bool
{
    return SUPABASE_URL !== '' && (SUPABASE_PUBLISHABLE_KEY !== '' || SUPABASE_ANON_KEY !== '');
}

/**
 * Productos de EJEMPLO en formato normalizado (para cuando no hay .env).
 * Mismo formato que normalize_product() para reutilizar el mismo HTML.
 */
function static_demo_products(): array
{
    $items = [
        ['id' => 1, 'name' => 'Armazón Clásico Dorado',  'brand' => 'VistaLuxe',  'cat' => 'graduados',  'price' => 189000, 'sale' => 149000, 'rating' => 4.8, 'reviews_count' => 24, 'img' => 'armazon-rosa-caja.jpg'],
        ['id' => 2, 'name' => 'Armazón Ultraliviano',    'brand' => 'AirFlex',    'cat' => 'graduados',  'price' => 210000, 'sale' => null,   'rating' => 4.6, 'reviews_count' => 12, 'img' => 'armazon-transparente.jpg'],
        ['id' => 3, 'name' => 'Armazón Clásico Azul',    'brand' => 'VistaLuxe',  'cat' => 'graduados',  'price' => 165000, 'sale' => null,   'rating' => 4.4, 'reviews_count' => 9,  'img' => 'armazon-gris-oliva.jpg'],
        ['id' => 4, 'name' => 'Armazón Redondo Vintage', 'brand' => 'RetroOptics','cat' => 'graduados',  'price' => 175000, 'sale' => 139000, 'rating' => 4.7, 'reviews_count' => 16, 'img' => 'armazon-humo-caja.jpg'],
        ['id' => 5, 'name' => 'Armazón Infantil Flexible','brand' => 'KidVision',  'cat' => 'graduados',  'price' => 98000,  'sale' => null,   'rating' => 4.9, 'reviews_count' => 21, 'img' => 'armazon-rosa.jpg'],
        ['id' => 6, 'name' => 'Armazón Ejecutivo Titanio','brand' => 'ProFrame',   'cat' => 'graduados',  'price' => 289000, 'sale' => 245000, 'rating' => 4.8, 'reviews_count' => 31, 'img' => 'armazon-gris-humo.jpg'],
        ['id' => 7, 'name' => 'Lente Solar Oversize',    'brand' => 'UrbanShade', 'cat' => 'sol',        'price' => 145000, 'sale' => null,   'rating' => 4.6, 'reviews_count' => 14, 'img' => 'solar-clipon-amarillo.jpg'],
        ['id' => 8, 'name' => 'Lente Deportivo Pro',     'brand' => 'SportOptic', 'cat' => 'sol',        'price' => 198000, 'sale' => 165000, 'rating' => 4.7, 'reviews_count' => 19, 'img' => 'solar-clipon-negro.jpg'],
        ['id' => 9, 'name' => 'Estuche Rígido Clásico',  'brand' => 'ProFrame',   'cat' => 'accesorios', 'price' => 35000,  'sale' => null,   'rating' => 4.8, 'reviews_count' => 26, 'img' => 'estuches-lentes.jpg'],
    ];

    return array_map(function ($p) {
        $final      = $p['sale'] ?? $p['price'];
        $has        = $p['sale'] !== null;
        $catNames   = [
            'graduados'  => ['Lentes con graduación', 'Prescription glasses'],
            'sol'        => ['Lentes de sol', 'Sunglasses'],
            'contacto'   => ['Lentes de contacto', 'Contact lenses'],
            'accesorios' => ['Accesorios', 'Accessories'],
        ];
        $idx = lang_code() === 'en' ? 1 : 0;

        return [
            'id'             => $p['id'],
            'name'           => $p['name'],
            'brand'          => $p['brand'],
            'cat'            => $p['cat'],
            'cat_name'       => $catNames[$p['cat']][$idx] ?? '',
            'image'          => !empty($p['img'])
                ? asset('img/products/' . $p['img'])
                : asset('img/products/' . $p['cat'] . '.svg'),
            'price'          => (float) $p['price'],
            'final'          => (float) $final,
            'has_discount'   => $has,
            'percent'        => $has ? (int) round((1 - $final / $p['price']) * 100) : 0,
            'savings'        => $has ? $p['price'] - $final : 0,
            'discount_label' => null,
            'rating'         => $p['rating'],
            'reviews_count'  => $p['reviews_count'],
            'stock'          => 10,
            'featured'       => true,
            'description'    => lang_code() === 'en'
                ? 'Sample product — replace it from the admin panel with your real catalog.'
                : 'Producto de ejemplo — reemplázalo desde el panel de administración con tu catálogo real.',
            'raw'            => [],
        ];
    }, $items);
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
    return ($res['ok'] && is_array($res['data'])) ? $res['data'] : [];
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

    // 1) Precio con descuento directo del producto
    if (!empty($product['discount_price'])) {
        $f = (float) $product['discount_price'];
        if ($f < $best['final']) {
            $best = ['final' => $f, 'label' => null];
        }
    }

    // 2) Promociones vigentes (por categoría o todo el catálogo)
    foreach ($promotions as $pr) {
        if (!empty($pr['category_id']) && (int) $pr['category_id'] !== (int) $product['category_id']) {
            continue;
        }
        $f = apply_discount_value($original, (string) $pr['discount_type'], (float) $pr['discount_value']);
        if ($f < $best['final']) {
            $best = ['final' => $f, 'label' => $pr['title_es'] ?? 'Promoción'];
        }
    }

    // 3) Descuentos del superadmin (por producto o catálogo completo)
    foreach ($adminDiscounts as $d) {
        if (!empty($d['product_id']) && (int) $d['product_id'] !== (int) $product['id']) {
            continue;
        }
        $f = apply_discount_value($original, (string) $d['discount_type'], (float) $d['discount_value']);
        if ($f < $best['final']) {
            $best = ['final' => $f, 'label' => $d['title'] ?? 'Descuento'];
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

/** Carga promociones + descuentos + reseñas (una sola vez por página). */
function load_catalog_context(): array
{
    static $ctx = null;
    if ($ctx === null) {
        $ctx = [
            'promotions' => fetch_active_promotions(),
            'discounts'  => fetch_active_admin_discounts(),
            'ratings'    => fetch_ratings_map(),
        ];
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
        $items = static_demo_products(); // demo sin .env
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

function render_product_card(array $p): void
{
    ?>
    <article class="card-product bg-white rounded-2xl overflow-hidden shadow-md border relative" style="border-color:#E8D5C4">
        <?php if ($p['has_discount']): ?>
            <span class="badge-discount absolute top-3 left-3 z-10 text-xs px-3 py-1 rounded-full">-<?= $p['percent'] ?>%</span>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="block">
            <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" class="w-full object-cover" style="aspect-ratio:1/1" loading="lazy">
        </a>

        <div class="p-4">
            <p class="text-xs uppercase tracking-wide" style="color:rgba(30,58,95,.5)"><?= e($p['brand']) ?></p>
            <h3 class="font-semibold leading-tight mt-1">
                <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>" class="hover:text-golddark transition"><?= e($p['name']) ?></a>
            </h3>

            <div class="flex items-center gap-1 mt-2 text-sm">
                <?= star_rating($p['rating']) ?>
                <span style="color:rgba(30,58,95,.5)" class="text-xs">(<?= (int) $p['reviews_count'] ?>)</span>
            </div>

            <div class="mt-3 flex items-baseline gap-2 flex-wrap">
                <?php if ($p['has_discount']): ?>
                    <span class="price-old text-sm"><?= format_cop($p['price']) ?></span>
                    <span class="text-xl font-bold" style="color:#A8861E"><?= format_cop($p['final']) ?></span>
                <?php else: ?>
                    <span class="text-xl font-bold text-navy"><?= format_cop($p['final']) ?></span>
                <?php endif; ?>
            </div>

            <a href="<?= BASE_URL ?>/producto.php?id=<?= $p['id'] ?>"
               class="mt-4 block text-center font-semibold text-sm py-2.5 rounded-xl transition"
               style="background:#F5EDE4;color:#1E3A5F"
               onmouseover="this.style.background='#C9A227';this.style.color='#fff'"
               onmouseout="this.style.background='#F5EDE4';this.style.color='#1E3A5F'">
                <?= t('view_product') ?>
            </a>
        </div>
    </article>
    <?php
}
