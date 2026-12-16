<?php
/**
 * Óptica Tu Visión — Detalle de producto
 * Ficha + precio con descuento + reseñas (solo estrellas) + WhatsApp
 * Parámetro: ?id=N
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';

$id = (int) ($_GET['id'] ?? 0);
$isStaff = has_role('empleado', 'superadmin');

// --- Cargar producto (Supabase o demo sin .env) ---
$raw = $id > 0 ? fetch_product_raw($id) : null;
$product = null;

if (supabase_configured()) {
    if ($raw && (!empty($raw['active']) || $isStaff)) {
        $ctx     = load_catalog_context();
        $product = normalize_product($raw, $ctx);
    }
} else {
    // Demo sin configurar: buscar en los datos de ejemplo
    foreach (static_demo_products() as $demo) {
        if ($demo['id'] === $id) {
            $product = $demo;
            break;
        }
    }
}

if (!$product) {
    http_response_code(404);
    $pageTitle = t('404_title');
    $activePage = '';
    include dirname(__DIR__) . '/app/includes/header.php';
    ?>
    <section class="hero-gradient min-h-[50vh] flex items-center">
        <div class="max-w-3xl mx-auto px-4 text-center py-16">
            <p class="font-display text-7xl font-bold text-gold">404</p>
            <h1 class="title-fluid font-display font-bold text-navy mt-4"><?= t('404_title') ?></h1>
            <div class="gold-rule mt-5 mx-auto"></div>
            <a href="<?= BASE_URL ?>/catalogo.php" class="inline-block mt-8 bg-gold text-white font-semibold px-7 py-3.5 rounded-xl hover:bg-golddark transition">
                🛍️ <?= t('nav_catalog') ?>
            </a>
        </div>
    </section>
    <?php
    include dirname(__DIR__) . '/app/includes/footer.php';
    exit;
}

$reviews  = fetch_reviews($id);

// --- Resumen de reseñas (promedio + distribución) ---
$dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$sum  = 0;
foreach ($reviews as $r) {
    $rating = (int) $r['rating'];
    if ($rating >= 1 && $rating <= 5) {
        $dist[$rating]++;
        $sum += $rating;
    }
}
$count   = count($reviews);
$average = $count > 0 ? round($sum / $count, 1) : 0;

// --- ¿El usuario ya reseñó? ---
$userId     = current_user()['id'] ?? null;
$alreadyReviewed = false;
if ($userId) {
    foreach ($reviews as $r) {
        if (($r['user_id'] ?? '') === $userId) {
            $alreadyReviewed = true;
            break;
        }
    }
}

// --- Procesar nueva reseña (solo estrellas) ---
$errors   = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])) {
    verify_csrf();

    if (!is_logged_in()) {
        flash_set('error', t('login_to_review'));
        redirect(BASE_URL . '/login.php');
    }

    $rating = (int) ($_POST['rating'] ?? 0);

    if ($rating < 1 || $rating > 5) {
        $errors[] = t('your_rating') . ': 1–5';
    } elseif ($alreadyReviewed) {
        $errors[] = t('already_reviewed');
    } elseif (!isset($_SESSION['access_token'])) {
        $errors[] = t('err_credentials');
    } else {
        $res = supabase_request('POST', 'rest/v1/reviews', [
            'product_id' => $id,
            'user_id'    => $userId,
            'rating'     => $rating,
        ], [], false, $_SESSION['access_token']);

        if ($res['ok']) {
            flash_set('success', t('review_success'));
            redirect(BASE_URL . '/producto.php?id=' . $id);
        } elseif (stripos((string) $res['error'], 'duplicate') !== false) {
            $errors[] = t('already_reviewed');
        } else {
            $errors[] = t('err_generic');
        }
    }
}

// --- Productos relacionados (misma categoría) ---
$related = [];
if (supabase_configured()) {
    $related = array_slice(get_catalog_products(['cat' => $product['cat'], 'order' => 'rating']), 0, 4);
    $related = array_values(array_filter($related, fn($r) => $r['id'] !== $id));
} else {
    $related = array_values(array_filter(static_demo_products(), fn($r) => $r['cat'] === $product['cat'] && $r['id'] !== $id));
    $related = array_slice($related, 0, 4);
}

// --- Precio con descuento para WhatsApp ---
$waMessage = t('wa_product') . "\n" .
    $product['name'] . ' (' . $product['brand'] . ")\n" .
    ($product['has_discount']
        ? format_cop($product['final']) . ' (antes ' . format_cop($product['price']) . ', ahorras ' . format_cop($product['savings']) . ')'
        : format_cop($product['final']));

// --- SEO ---
$pageTitle  = $product['name'] . ' · ' . OPTICA_NAME;
$pageDesc   = $product['description'] !== '' ? mb_substr($product['description'], 0, 155) : t('hero_subtitle');
$activePage = 'catalog';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<!-- Migas de pan -->
<div class="bg-white border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-3 text-sm text-navy/60">
        <a href="<?= BASE_URL ?>/index.php" class="hover:text-golddark">🏠 <?= t('nav_home') ?></a>
        <span class="mx-2">›</span>
        <a href="<?= BASE_URL ?>/catalogo.php" class="hover:text-golddark"><?= t('nav_catalog') ?></a>
        <span class="mx-2">›</span>
        <span class="text-navy font-medium"><?= e($product['name']) ?></span>
    </div>
</div>

<section class="max-w-7xl mx-auto px-4 py-8 sm:py-12">
    <div class="grid lg:grid-cols-2 gap-8 lg:gap-12">

        <!-- ===== Imagen + badge ===== -->
        <div class="relative">
            <div class="bg-white rounded-3xl shadow-lg overflow-hidden border border-nude">
                <?php if ($product['has_discount']): ?>
                    <span class="badge-discount absolute top-4 left-4 z-10 px-4 py-1.5 rounded-full">-<?= $product['percent'] ?>%</span>
                <?php endif; ?>
                <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" class="w-full object-cover" style="aspect-ratio:1/1;max-width:520px;margin-inline:auto">
            </div>
        </div>

        <!-- ===== Información ===== -->
        <div>
            <p class="text-xs uppercase tracking-widest" style="color:#C9A227;font-weight:700"><?= e($product['brand']) ?></p>
            <h1 class="font-display text-2xl sm:text-4xl font-bold text-navy mt-2 leading-tight"><?= e($product['name']) ?></h1>

            <!-- Estrellas promedio -->
            <div class="flex items-center gap-2 mt-3">
                <?= star_rating($average, 18) ?>
                <span class="text-sm font-semibold text-navy"><?= $count > 0 ? $average : '—' ?></span>
                <span class="text-sm" style="color:rgba(30,58,95,.5)">(<?= $count ?> <?= t('reviews_count') ?>)</span>
            </div>

            <div class="gold-rule mt-4"></div>

            <!-- Precio con descuento -->
            <div class="mt-5 bg-page rounded-2xl p-5 border border-nude">
                <?php if ($product['has_discount']): ?>
                    <div class="flex items-baseline gap-3 flex-wrap">
                        <span class="price-old text-lg"><?= format_cop($product['price']) ?></span>
                        <span class="text-3xl font-bold" style="color:#A8861E"><?= format_cop($product['final']) ?></span>
                    </div>
                    <p class="text-sm font-semibold mt-1" style="color:#16A34A">
                        ✅ <?= t('save') ?> <?= format_cop($product['savings']) ?> (<?= $product['percent'] ?>%)
                    </p>
                    <?php if ($product['discount_label']): ?>
                        <p class="text-xs mt-1" style="color:rgba(30,58,95,.6)">🎟️ <?= e($product['discount_label']) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-3xl font-bold text-navy"><?= format_cop($product['final']) ?></span>
                    <p class="text-xs mt-1" style="color:rgba(30,58,95,.6)">IVA <?= t('details') ? 'incluido' : '' ?></p>
                <?php endif; ?>

                <!-- Stock -->
                <p class="mt-3 text-sm font-semibold <?= $product['stock'] > 0 ? '' : 'text-red-600' ?>">
                    <?php if ($product['stock'] > 0): ?>
                        ✅ <?= t('in_stock') ?> (<?= (int) $product['stock'] ?>)
                    <?php else: ?>
                        ❌ <?= t('out_stock') ?>
                    <?php endif; ?>
                </p>
            </div>

            <!-- Descripción -->
            <?php if ($product['description']): ?>
                <div class="mt-5">
                    <h2 class="font-display text-lg font-bold text-navy"><?= t('details') ?></h2>
                    <p class="text-navy/70 text-sm leading-relaxed mt-2"><?= nl2br(e($product['description'])) ?></p>
                </div>
            <?php endif; ?>

            <!-- CTA WhatsApp (simula compra) -->
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="<?= e(whatsapp_link($waMessage)) ?>" target="_blank" rel="noopener"
                   class="flex-1 min-w-[220px] text-center font-semibold px-6 py-4 rounded-xl shadow-lg transition text-white"
                   style="background:#25D366"
                   onmouseover="this.style.filter='brightness(.92)'" onmouseout="this.style.filter='none'">
                    💬 <?= t('btn_whatsapp') ?>
                </a>
                <a href="<?= BASE_URL ?>/catalogo.php<?= $product['cat'] ? '?cat=' . e($product['cat']) : '' ?>"
                   class="text-center font-semibold px-6 py-4 rounded-xl border-2 border-navy text-navy hover:bg-nudelight transition">
                    🛍️ <?= t('nav_catalog') ?>
                </a>
            </div>
        </div>
    </div>

    <!-- ===== RESEÑAS (solo estrellas) ===== -->
    <div class="mt-12 sm:mt-16 grid lg:grid-cols-3 gap-8">
        <!-- Resumen -->
        <div class="bg-white rounded-2xl border border-nude p-6 h-fit">
            <h2 class="font-display text-xl font-bold text-navy">⭐ <?= t('reviews_title') ?></h2>
            <div class="gold-rule mt-2 mb-4"></div>

            <div class="text-center">
                <p class="text-5xl font-bold text-navy"><?= $count > 0 ? $average : '—' ?></p>
                <?= star_rating($average, 20) ?>
                <p class="text-sm mt-1" style="color:rgba(30,58,95,.5)"><?= $count ?> <?= t('reviews_count') ?> · <?= t('rating_of') ?></p>
            </div>

            <!-- Barras por estrella -->
            <div class="mt-5 space-y-2">
                <?php for ($i = 5; $i >= 1; $i--):
                    $pct = $count > 0 ? round($dist[$i] / $count * 100) : 0; ?>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-3 text-navy/60 font-semibold"><?= $i ?>★</span>
                        <div class="flex-1 h-2 rounded-full overflow-hidden" style="background:#F5EDE4">
                            <div class="h-full rounded-full" style="width:<?= $pct ?>%;background:#C9A227"></div>
                        </div>
                        <span class="w-6 text-right" style="color:rgba(30,58,95,.5)"><?= $pct ?>%</span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Lista + formulario -->
        <div class="lg:col-span-2">
            <!-- Formulario calificar (solo estrellas) -->
            <div class="bg-white rounded-2xl border border-nude p-6">
                <h3 class="font-display text-lg font-bold text-navy">✍️ <?= t('write_review') ?></h3>

                <?php if ($errors): ?>
                    <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm mt-3" role="alert">
                        ⚠️ <?= e($errors[0]) ?>
                    </div>
                <?php endif; ?>

                <?php if (!is_logged_in()): ?>
                    <p class="text-sm mt-3" style="color:rgba(30,58,95,.6)">
                        🔒 <?= t('login_to_review') ?>
                        <a href="<?= BASE_URL ?>/login.php" class="text-golddark font-semibold hover:underline"><?= t('btn_login') ?> →</a>
                    </p>
                <?php elseif ($alreadyReviewed): ?>
                    <p class="text-sm mt-3" style="color:#16A34A">✅ <?= t('already_reviewed') ?></p>
                <?php else: ?>
                    <form method="post" action="" class="mt-3">
                        <?= csrf_field() ?>

                        <p class="text-sm font-semibold text-navy mb-2"><?= t('your_rating') ?> *</p>
                        <!-- Estrellas 5→1 (estilo peer) -->
                        <div class="flex flex-row-reverse justify-end gap-1 mb-4">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" class="peer sr-only" required>
                                <label for="star<?= $i ?>"
                                       class="text-4xl cursor-pointer transition text-gray-300 peer-checked:text-gold peer-hover:text-gold hover:scale-110"
                                       title="<?= $i ?> ★">★</label>
                            <?php endfor; ?>
                        </div>

                        <button type="submit" name="review_submit" value="1"
                                class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow-lg">
                            ⭐ <?= t('write_review') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Lista de reseñas -->
            <div class="mt-6 space-y-4">
                <h3 class="font-display text-lg font-bold text-navy">💬 <?= t('reviews_title') ?></h3>

                <?php if (!$reviews): ?>
                    <div class="bg-page rounded-2xl border border-nude p-6 text-center text-navy/60 text-sm">
                        <?= t('no_reviews') ?>
                    </div>
                <?php else: foreach ($reviews as $r): ?>
                    <div class="bg-white rounded-2xl border border-nude p-5">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white text-sm" style="background:#1E3A5F">
                                    <?= e(mb_strtoupper(mb_substr($r['profiles']['full_name'] ?? 'U', 0, 1))) ?>
                                </div>
                                <div>
                                    <p class="font-semibold text-navy text-sm"><?= e($r['profiles']['full_name'] ?? t('btn_account')) ?></p>
                                    <p class="text-xs" style="color:rgba(30,58,95,.5)"><?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y', strtotime($r['created_at'])) ?></p>
                                </div>
                            </div>
                            <?= star_rating((int) $r['rating'], 16) ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== Relacionados ===== -->
    <?php if ($related): ?>
        <div class="mt-14">
            <h2 class="font-display text-xl sm:text-2xl font-bold text-navy">💜 <?= t('related_title') ?></h2>
            <div class="gold-rule mt-3 mb-6"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <?php foreach ($related as $r) {
                    render_product_card($r);
                } ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Datos estructurados JSON-LD (SEO) -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Product",
  "name": <?= json_encode($product['name'], JSON_UNESCAPED_UNICODE) ?>,
  "brand": { "@type": "Brand", "name": <?= json_encode($product['brand'], JSON_UNESCAPED_UNICODE) ?> },
  "image": <?= json_encode($product['image']) ?>,
  "description": <?= json_encode($product['description'], JSON_UNESCAPED_UNICODE) ?>,
  "offers": {
    "@type": "Offer",
    "priceCurrency": "COP",
    "price": <?= json_encode((string) $product['final']) ?>,
    "availability": "https://schema.org/<?= $product['stock'] > 0 ? 'InStock' : 'OutOfStock' ?>"
  }<?php if ($count > 0): ?>,
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": <?= json_encode((string) $average) ?>,
    "reviewCount": <?= (int) $count ?>
  }<?php endif; ?>
}
</script>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
