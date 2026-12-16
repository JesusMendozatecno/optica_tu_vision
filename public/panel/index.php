<?php
/**
 * Óptica Tu Visión — Panel: inicio de clientes + Dashboard de estadísticas (staff)
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_login();

// ======================================================================
// PANEL DE INICIO DEL CLIENTE — bienvenida, galería de la tienda y accesos
// ======================================================================
if (is_client()) {
    $user = current_user();
    panel_header('Mi inicio', 'inicio');

    $gallery = [
        ['img' => 'recepcion.jpg',    'key' => 'gallery_reception'],
        ['img' => 'sala.jpg',         'key' => 'gallery_showroom'],
        ['img' => 'cabina.jpg',       'key' => 'gallery_exam'],
        ['img' => 'optometrista.jpg', 'key' => 'gallery_optometrist'],
    ];
    ?>

    <!-- ===== Bienvenida ===== -->
    <div class="rounded-3xl text-white p-6 sm:p-8 mb-6 relative overflow-hidden" style="background:linear-gradient(135deg,#1E3A5F 0%,#2E5E9E 100%)">
        <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full" style="background:rgba(201,162,39,.25)"></div>
        <p class="text-sm uppercase tracking-wider" style="color:rgba(201,162,39,.95)">Panel del cliente</p>
        <h2 class="font-display text-2xl sm:text-3xl font-bold mt-1 relative">👋 Hola, <?= e($user['name'] ?? 'cliente') ?></h2>
        <p class="mt-2 max-w-2xl relative" style="color:rgba(255,255,255,.85)">
            Gracias por registrar tu cuenta en Óptica Tu Visión. Aquí encuentras las fotos de nuestra tienda,
            tus descuentos y todo para ahorrar en tus lentes.
        </p>
        <div class="flex flex-wrap gap-3 mt-5 relative">
            <a href="<?= BASE_URL ?>/descuentos.php" class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow-lg">
                🎟️ Mis descuentos
            </a>
            <a href="<?= BASE_URL ?>/catalogo.php" class="bg-white text-navy font-semibold px-6 py-3 rounded-xl hover:bg-nude transition shadow-lg">
                🛍️ Ver catálogo
            </a>
        </div>
    </div>

    <!-- ===== Galería de la tienda (publicidad) ===== -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5 sm:p-6 mb-6">
        <h2 class="font-display text-lg sm:text-xl font-bold text-navy">🏪 <?= t('gallery_title') ?></h2>
        <div class="gold-rule mt-2 mb-1"></div>
        <p class="text-sm" style="color:rgba(30,58,95,.6)"><?= t('gallery_sub') ?></p>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 mt-5">
            <?php foreach ($gallery as $g): ?>
                <figure class="group">
                    <div class="rounded-2xl overflow-hidden shadow-md" style="background:#F5EDE4">
                        <img src="<?= asset('img/store/' . $g['img']) ?>"
                             alt="<?= e(t($g['key'])) ?> — <?= e(OPTICA_NAME) ?>"
                             loading="lazy"
                             class="w-full h-32 sm:h-44 object-cover group-hover:scale-105 transition-transform duration-500">
                    </div>
                    <figcaption class="text-center text-navy font-semibold text-xs mt-2">
                        <?= e(t($g['key'])) ?>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ===== Tarjetas informativas ===== -->
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
            <div class="text-2xl">🎟️</div>
            <h3 class="font-display font-bold text-navy mt-2">Tu descuento al registrarte</h3>
            <p class="text-sm mt-1" style="color:rgba(30,58,95,.65)">
                Con tu cuenta activa ves los cupones en <strong>Mis descuentos</strong>. El mejor descuento
                se aplica solo, sin acumularse.
            </p>
            <a href="<?= BASE_URL ?>/descuentos.php" class="inline-block mt-3 text-sm font-semibold text-golddark hover:underline">
                Ver mis cupones →
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
            <div class="text-2xl">⭐</div>
            <h3 class="font-display font-bold text-navy mt-2">Reseñas con estrellas</h3>
            <p class="text-sm mt-1" style="color:rgba(30,58,95,.65)">
                ¿Ya compraste? Valida tu compra y califica el producto con estrellas para
                ayudar a otros clientes.
            </p>
            <a href="<?= BASE_URL ?>/catalogo.php" class="inline-block mt-3 text-sm font-semibold text-golddark hover:underline">
                Calificar productos →
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
            <div class="text-2xl">💬</div>
            <h3 class="font-display font-bold text-navy mt-2">Consulta por WhatsApp</h3>
            <p class="text-sm mt-1" style="color:rgba(30,58,95,.65)">
                Te asesoramos sobre lentes, promociones y el mejor precio para ti.
                ¡Respuesta rápida!
            </p>
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="inline-block mt-3 text-sm font-semibold text-golddark hover:underline">
                Escribir ahora →
            </a>
        </div>
    </div>

    <?php
    panel_footer();
    exit;
}

// ======================================================================
// DASHBOARD DE ESTADÍSTICAS (staff)
// ======================================================================
panel_require_staff();

// --- Estadísticas (clave service_role tras validar sesión) ---
$stats = [
    'clientes'  => 0, 'productos' => 0, 'resenas' => 0,
    'cupones'   => 0, 'mensajes'  => 0, 'promos'  => 0,
];
$recentReviews = [];
$recentClients = [];
$topProducts   = [];
$activePromos  = [];

if (supabase_configured()) {
    $stats['clientes']  = svc_count('profiles');
    $stats['productos'] = svc_count('products', ['active' => 'eq.true']);
    $stats['resenas']   = svc_count('reviews');
    $stats['cupones']   = svc_count('coupons', ['active' => 'eq.true']);
    $stats['mensajes']  = svc_count('contact_messages');
    $stats['promos']    = svc_count('promotions', ['active' => 'eq.true']);

    // Últimas 5 reseñas con producto
    $recentReviews = svc_get('rest/v1/reviews', [
        'select' => '*,products(name),profiles(full_name)',
        'order'  => 'created_at.desc',
        'limit'  => '5',
    ]);

    // Últimos 5 clientes
    $recentClients = svc_get('rest/v1/profiles', [
        'select' => 'full_name,email,role,created_at',
        'order'  => 'created_at.desc',
        'limit'  => '5',
    ]);

    // Top productos por número de reseñas (para gráfico)
    $allReviews = svc_get('rest/v1/reviews', ['select' => 'product_id,rating']);
    $byProduct  = [];
    foreach ($allReviews as $r) {
        $pid = (int) $r['product_id'];
        $byProduct[$pid]['count'] = ($byProduct[$pid]['count'] ?? 0) + 1;
        $byProduct[$pid]['sum']   = ($byProduct[$pid]['sum'] ?? 0) + (int) $r['rating'];
    }
    if ($byProduct) {
        uasort($byProduct, fn($a, $b) => $b['count'] <=> $a['count']);
        $topIds = array_slice(array_keys($byProduct), 0, 5);
        $names  = svc_get('rest/v1/products', [
            'select' => 'id,name',
            'id'     => 'in.(' . implode(',', $topIds) . ')',
        ]);
        $nameMap = array_column($names, 'name', 'id');
        foreach ($topIds as $pid) {
            $topProducts[] = [
                'name'  => $nameMap[$pid] ?? ('#' . $pid),
                'count' => $byProduct[$pid]['count'],
                'avg'   => round($byProduct[$pid]['sum'] / $byProduct[$pid]['count'], 1),
            ];
        }
    }

    // Promociones vigentes
    $activePromos = svc_get('rest/v1/promotions', [
        'select' => 'title_es,discount_type,discount_value,expires_at',
        'active' => 'eq.true',
        'order'  => 'expires_at.asc',
        'limit'  => '4',
    ]);
}

$cards = [
    ['icon' => '👥', 'label' => 'Clientes',      'value' => $stats['clientes'],  'color' => '#1E3A5F'],
    ['icon' => '🕶️', 'label' => 'Productos',     'value' => $stats['productos'], 'color' => '#C9A227'],
    ['icon' => '⭐', 'label' => 'Reseñas',       'value' => $stats['resenas'],   'color' => '#2E5E9E'],
    ['icon' => '🎟️', 'label' => 'Cupones activos','value' => $stats['cupones'],  'color' => '#A8861E'],
    ['icon' => '📣', 'label' => 'Promociones',   'value' => $stats['promos'],    'color' => '#1E3A5F'],
    ['icon' => '✉️', 'label' => 'Mensajes',      'value' => $stats['mensajes'],  'color' => '#C9A227'],
];

panel_header('Dashboard', 'dashboard');
?>

<?php if (!supabase_configured()): ?>
    <div class="bg-amber-50 border border-amber-300 text-amber-800 rounded-xl px-4 py-3 text-sm mb-6">
        ⚠️ <strong>Supabase no está configurado.</strong> Copia <code>.env.example</code> a <code>.env</code> y sigue
        <code>docs/setup-supabase.md</code> para ver datos reales.
    </div>
<?php endif; ?>

<!-- ===== Tarjetas de estadísticas (auto-ajustables) ===== -->
<div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
    <?php foreach ($cards as $c): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-nude p-4 sm:p-5">
            <div class="text-2xl"><?= $c['icon'] ?></div>
            <p class="text-2xl sm:text-3xl font-bold mt-1" style="color:<?= $c['color'] ?>"><?= (int) $c['value'] ?></p>
            <p class="text-xs sm:text-sm" style="color:rgba(30,58,95,.6)"><?= e($c['label']) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<!-- ===== Filas de información ===== -->
<div class="grid lg:grid-cols-2 gap-6 mt-6">

    <!-- Últimas reseñas -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
        <h2 class="font-display text-lg font-bold text-navy mb-4">⭐ Últimas reseñas</h2>
        <?php if (!$recentReviews): ?>
            <p class="text-sm" style="color:rgba(30,58,95,.5)">Aún no hay reseñas.</p>
        <?php else: foreach ($recentReviews as $r): ?>
            <div class="flex items-center justify-between gap-3 py-2.5 border-b last:border-0" style="border-color:#F5EDE4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-navy truncate"><?= e($r['profiles']['full_name'] ?? 'Cliente') ?></p>
                    <p class="text-xs truncate" style="color:rgba(30,58,95,.5)"><?= e($r['products']['name'] ?? 'Producto') ?></p>
                </div>
                <span class="text-gold shrink-0" style="letter-spacing:1px"><?= str_repeat('★', (int) $r['rating']) ?><span class="text-gray-300"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Top productos más reseñados (gráfico de barras) -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
        <h2 class="font-display text-lg font-bold text-navy mb-4">📊 Productos más reseñados</h2>
        <?php if (!$topProducts): ?>
            <p class="text-sm" style="color:rgba(30,58,95,.5)">Sin datos suficientes todavía.</p>
        <?php else:
            $max = max(array_column($topProducts, 'count'));
            foreach ($topProducts as $t): ?>
                <div class="mb-3">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="font-medium text-navy truncate pr-2"><?= e($t['name']) ?></span>
                        <span style="color:rgba(30,58,95,.5)"><?= (int) $t['count'] ?> reseñas · ★ <?= $t['avg'] ?></span>
                    </div>
                    <div class="h-2.5 rounded-full overflow-hidden" style="background:#F5EDE4">
                        <div class="h-full rounded-full" style="width:<?= $max > 0 ? round($t['count'] / $max * 100) : 0 ?>%;background:linear-gradient(90deg,#C9A227,#A8861E)"></div>
                    </div>
                </div>
            <?php endforeach;
        endif; ?>
    </div>

    <!-- Nuevos clientes -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
        <h2 class="font-display text-lg font-bold text-navy mb-4">👥 Últimos clientes</h2>
        <?php if (!$recentClients): ?>
            <p class="text-sm" style="color:rgba(30,58,95,.5)">Aún no hay clientes registrados.</p>
        <?php else: foreach ($recentClients as $c): ?>
            <div class="flex items-center justify-between gap-3 py-2.5 border-b last:border-0" style="border-color:#F5EDE4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-navy truncate"><?= e($c['full_name']) ?></p>
                    <p class="text-xs truncate" style="color:rgba(30,58,95,.5)"><?= e($c['email']) ?></p>
                </div>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full shrink-0
                    <?= $c['role'] === 'superadmin' ? 'bg-gold text-white' : ($c['role'] === 'empleado' ? 'bg-navy text-white' : 'bg-nudelight text-navy') ?>">
                    <?= e($c['role']) ?>
                </span>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Promociones vigentes -->
    <div class="bg-white rounded-2xl shadow-sm border border-nude p-5">
        <h2 class="font-display text-lg font-bold text-navy mb-4">📣 Promociones vigentes</h2>
        <?php if (!$activePromos): ?>
            <p class="text-sm" style="color:rgba(30,58,95,.5)">No hay promociones activas.</p>
        <?php else: foreach ($activePromos as $p): ?>
            <div class="flex items-center justify-between gap-3 py-2.5 border-b last:border-0" style="border-color:#F5EDE4">
                <p class="text-sm font-medium text-navy truncate"><?= e($p['title_es']) ?></p>
                <span class="text-sm font-bold shrink-0" style="color:#A8861E">
                    <?= $p['discount_type'] === 'percent' ? '-' . (0 + $p['discount_value']) . '%' : '-' . format_cop($p['discount_value']) ?>
                </span>
            </div>
        <?php endforeach; endif; ?>

        <a href="<?= BASE_URL ?>/panel/promociones.php" class="inline-block mt-4 text-sm font-semibold text-golddark hover:underline">
            Gestionar promociones →
        </a>
    </div>
</div>

<?php panel_footer(); ?>
