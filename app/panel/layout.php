<?php
/**
 * Óptica Tu Visión — Layout y helpers del panel de administración
 * Uso:  require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
 *       panel_require_staff();
 *       panel_header('Título', 'clave');  ...  panel_footer();
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/catalog.php';

/** Exige sesión con rol empleado o superadmin. */
function panel_require_staff(): void
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
    if (!has_role('empleado', 'superadmin')) {
        redirect(BASE_URL . '/index.php');
    }
}

/** Exige sesión (cualquier rol) — usado por el panel de inicio de clientes. */
function panel_require_login(): void
{
    if (!is_logged_in()) {
        redirect(BASE_URL . '/login.php');
    }
}

/** ¿Es cliente (y no staff)? */
function is_client(): bool
{
    return !has_role('empleado', 'superadmin');
}

/** ¿Es superadmin? */
function is_super(): bool
{
    return has_role('superadmin');
}

/** Admin reads and writes require the server-side service role key. */
function panel_service_configured(): bool
{
    return SUPABASE_URL !== '' && SUPABASE_SERVICE_KEY !== '';
}

function panel_record_data_error(string $method, string $path, array $response): void
{
    $status = (int) ($response['status'] ?? 0);
    $error = trim((string) ($response['error'] ?? 'Unknown Supabase error'));
    error_log(sprintf('Admin Supabase %s %s failed (HTTP %d): %s', $method, $path, $status, $error));
    $GLOBALS['panel_data_error'] = true;
    if ($status === 401) {
        $GLOBALS['panel_data_auth_error'] = true;
    }
}

// ---------------------------------------------------------------
// Operaciones CRUD con la clave service_role (tras validar sesión)
// ---------------------------------------------------------------

function svc_get(string $path, array $query = []): array
{
    $r = supabase_request('GET', $path, null, $query, true);
    if (!$r['ok'] || !is_array($r['data'])) {
        panel_record_data_error('GET', $path, $r);
        return [];
    }

    return $r['data'];
}

function svc_post(string $path, array $body): array
{
    return supabase_request('POST', $path, $body, [], true);
}

function svc_patch(string $path, array $body, array $query = []): array
{
    return supabase_request('PATCH', $path, $body, $query, true);
}

function svc_delete(string $path, array $query = []): array
{
    return supabase_request('DELETE', $path, null, $query, true);
}

/** Cuenta filas de una tabla con filtros. */
function svc_count(string $table, array $query = []): int
{
    $q = array_merge(['select' => 'id'], $query);
    $r = supabase_request('GET', 'rest/v1/' . $table, null, $q, true);
    if (!$r['ok'] || !is_array($r['data'])) {
        panel_record_data_error('GET', 'rest/v1/' . $table, $r);
        return 0;
    }

    return count($r['data']);
}

// ---------------------------------------------------------------
// Sidebar / menú del panel
// ---------------------------------------------------------------

function panel_nav_items(): array
{
    $items = [
        ['key' => 'dashboard',  'icon' => '📊', 'label' => 'Dashboard',   'url' => BASE_URL . '/panel/index.php',     'roles' => ['empleado', 'superadmin']],
        ['key' => 'productos',  'icon' => '🕶️', 'label' => 'Productos',   'url' => BASE_URL . '/panel/productos.php', 'roles' => ['empleado', 'superadmin']],
        ['key' => 'categorias', 'icon' => '🗂️', 'label' => 'Categorías',  'url' => BASE_URL . '/panel/categorias.php','roles' => ['empleado', 'superadmin']],
        ['key' => 'cupones',    'icon' => '🎟️', 'label' => 'Cupones',     'url' => BASE_URL . '/panel/cupones.php',   'roles' => ['empleado', 'superadmin']],
        ['key' => 'descuentos', 'icon' => '💰', 'label' => 'Descuentos',  'url' => BASE_URL . '/panel/descuentos.php','roles' => ['empleado', 'superadmin']],
        ['key' => 'promociones','icon' => '📣', 'label' => 'Promociones', 'url' => BASE_URL . '/panel/promociones.php','roles' => ['empleado', 'superadmin']],
        ['key' => 'promo-ventana','icon' => '🖼️', 'label' => 'Ventana promo', 'url' => BASE_URL . '/panel/promo-ventana.php','roles' => ['empleado', 'superadmin']],
        ['key' => 'resenas',    'icon' => '⭐', 'label' => 'Reseñas',     'url' => BASE_URL . '/panel/resenas.php',   'roles' => ['empleado', 'superadmin']],
        ['key' => 'clientes',   'icon' => '👥', 'label' => 'Usuarios',    'url' => BASE_URL . '/panel/clientes.php',  'roles' => ['empleado', 'superadmin']],
        ['key' => 'mensajes',   'icon' => '✉️', 'label' => 'Mensajes',    'url' => BASE_URL . '/panel/mensajes.php',  'roles' => ['empleado', 'superadmin']],
        ['key' => 'qr',         'icon' => '🔲', 'label' => 'Generar QR',  'url' => BASE_URL . '/qr.php',              'roles' => ['empleado', 'superadmin']],
        // Panel de inicio del cliente
        ['key' => 'inicio',     'icon' => '🏠', 'label' => 'Mi inicio',   'url' => BASE_URL . '/panel/index.php',     'roles' => ['cliente']],
        ['key' => 'catalogo',   'icon' => '🕶️', 'label' => 'Catálogo',   'url' => BASE_URL . '/catalogo.php',        'roles' => ['cliente']],
        ['key' => 'mis',        'icon' => '🎟️', 'label' => 'Mis descuentos', 'url' => BASE_URL . '/descuentos.php',  'roles' => ['cliente']],
    ];

    return array_values(array_filter($items, fn($i) => has_role(...$i['roles'])));
}

/** Abre el HTML del panel con sidebar y topbar. */
function panel_header(string $title, string $active): void
{
    $user = current_user();
    $tailwindCssPath = dirname(__DIR__, 2) . '/public/assets/css/tailwind.css';
    $stylesCssPath = dirname(__DIR__, 2) . '/public/assets/css/styles.css';
    ?>
<!DOCTYPE html>
<html lang="<?= e(lang_code()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · Panel · <?= e(OPTICA_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(asset('css/tailwind.css') . '?v=' . filemtime($tailwindCssPath)) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/styles.css') . '?v=' . filemtime($stylesCssPath)) ?>">
</head>
<body class="panel-app bg-page text-navy font-sans antialiased">

<div class="flex min-h-screen">

    <!-- ===== SIDEBAR ===== -->
    <aside id="panel-sidebar" class="hidden lg:flex flex-col w-64 shrink-0 bg-navy text-white fixed inset-y-0 left-0 z-40 overflow-y-auto">
        <!-- Marca -->
        <div class="panel-brand px-5 py-6 text-center">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center justify-center gap-2">
                <?php $logoFile = dirname(__DIR__, 2) . '/public/assets/img/logo.png'; ?>
                <img src="<?= e(asset('img/logo.png') . (is_file($logoFile) ? '?v=' . filemtime($logoFile) : '')) ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-11 w-auto mx-auto">
            </a>
            <p class="text-xs mt-3 tracking-wide" style="color:rgba(201, 162, 39,.95)"><?= is_client() ? '🎟️ Mi panel de descuentos' : '🧑‍💼 Panel de administración' ?></p>
        </div>

        <!-- Navegación -->
        <nav class="flex-1 p-3 space-y-1" aria-label="Panel">
            <?php foreach (panel_nav_items() as $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition
                          <?= $active === $item['key'] ? 'bg-gold text-white shadow' : 'text-white/80 hover:bg-white/10' ?>">
                    <span><?= $item['icon'] ?></span> <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Pie del sidebar -->
        <div class="p-3 border-t border-white/10 space-y-1">
            <a href="<?= BASE_URL ?>/logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-white/70 hover:bg-white/10 transition">
                🚪 Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- ===== CONTENIDO ===== -->
    <div class="flex-1 lg:ml-64 min-w-0 flex flex-col">

        <!-- Topbar -->
        <header class="panel-topbar bg-white shadow-sm sticky top-0 z-30">
            <div class="panel-topbar-inner px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                <div class="panel-topbar-lead flex items-center gap-3">
                    <!-- Hamburguesa móvil -->
                    <button id="btn-panel-menu" type="button" class="lg:hidden p-2 rounded-lg border border-navy/20" aria-label="Menú" aria-controls="panel-sidebar" aria-expanded="false">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <h1 class="panel-topbar-title font-display text-lg sm:text-xl font-bold text-navy truncate"><?= e($title) ?></h1>
                </div>

                <div class="panel-topbar-actions flex items-center gap-2 shrink-0">
                    <a href="<?= BASE_URL ?>/index.php" class="panel-topbar-site" aria-label="Ver sitio público">
                        <span aria-hidden="true">↗</span><span class="panel-topbar-site-label">Ver sitio</span>
                    </a>
                    <span class="hidden sm:inline text-sm text-navy/60 truncate max-w-[120px]">👋 <?= e($user['name'] ?? '') ?></span>
                    <span class="panel-topbar-badge text-xs font-bold px-2.5 py-1 rounded-full
                        <?= is_super() ? 'bg-gold text-white' : (is_client() ? 'bg-nudelight text-navy border border-nude' : 'bg-navy text-white') ?>">
                        <?= is_super() ? 'SUPERADMIN' : (is_client() ? 'CLIENTE' : 'EMPLEADO') ?>
                    </span>
                </div>
            </div>
        </header>

        <!-- Contenido de la página -->
        <main id="panel-main" class="p-4 sm:p-6 flex-1">
        <?php if (!is_client() && !panel_service_configured()): ?>
            <div class="panel-data-notice" role="alert">
                <strong>Supabase no está completamente configurado para el panel.</strong>
                Verifica <code>SUPABASE_URL</code> y <code>SUPABASE_SERVICE_KEY</code> en
                <code>.env</code> y <code>docs/setup-supabase.md</code>.
            </div>
        <?php elseif (!is_client() && !empty($GLOBALS['panel_data_error'])): ?>
            <div class="panel-data-notice" role="alert">
                <?php if (!empty($GLOBALS['panel_data_auth_error'])): ?>
                    Supabase rechazó la clave del panel. Confirma que <code>SUPABASE_SERVICE_KEY</code> sea una clave secreta válida del mismo proyecto que <code>SUPABASE_URL</code> y que se haya copiado completa.
                <?php else: ?>
                    No se pudieron cargar algunos datos de Supabase. Revisa la configuración y los registros del servidor para ver el detalle.
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php flash_render(); ?>
    <?php
}

/** Cierra el HTML del panel. */
function panel_footer(): void
{
    ?>
    </main>

    <footer class="panel-footer">
        <span class="panel-footer-line" aria-hidden="true"></span>
        <p>© <?= date('Y') ?> <?= e(OPTICA_NAME) ?> <span class="panel-footer-sep" aria-hidden="true">|</span> <?= is_client() ? 'Panel del cliente' : 'Panel de Administración' ?></p>
        <span class="panel-footer-line" aria-hidden="true"></span>
    </footer>
    </div>
</div>

<!-- Overlay para cerrar el sidebar en móvil -->
<div id="panel-overlay" class="hidden fixed inset-0 bg-black/50 z-30 lg:hidden"></div>

<script src="<?= e(asset('js/main.js') . '?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/js/main.js')) ?>"></script>
<script>
// Sidebar del panel (móvil): mostrar/ocultar
(function () {
    const btn = document.getElementById('btn-panel-menu');
    const sidebar = document.getElementById('panel-sidebar');
    const overlay = document.getElementById('panel-overlay');
    if (!btn || !sidebar) return;

    function open() {
        sidebar.classList.remove('hidden');
        sidebar.classList.add('flex');
        overlay.classList.remove('hidden');
        document.body.classList.add('panel-menu-open');
        btn.setAttribute('aria-expanded', 'true');
    }
    function close() {
        sidebar.classList.add('hidden');
        sidebar.classList.remove('flex');
        overlay.classList.add('hidden');
        document.body.classList.remove('panel-menu-open');
        btn.setAttribute('aria-expanded', 'false');
    }
    btn.addEventListener('click', () => {
        sidebar.classList.contains('hidden') ? open() : close();
    });
    if (overlay) overlay.addEventListener('click', close);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });
})();
</script>
<script>
(function () {
    const overlay = document.querySelector('[data-panel-modal]');
    if (!overlay) return;

    const modal = overlay.querySelector('[role="dialog"]');
    const closeUrl = overlay.dataset.closeUrl || window.location.pathname;
    const focusable = Array.from(modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])'));
    const applyToAll = overlay.querySelector('[data-apply-to-all]');
    const productChoices = Array.from(overlay.querySelectorAll('[data-product-choice]'));
    const applyAllButton = overlay.querySelector('[data-select-all-products]');

    document.body.classList.add('panel-modal-open');
    const firstFormControl = modal.querySelector('form input:not([type="hidden"]), form select, form textarea, form button');
    if (firstFormControl) firstFormControl.focus();
    else if (focusable[0]) focusable[0].focus();

    function syncProductChoices() {
        productChoices.forEach(function (choice) {
            choice.disabled = Boolean(applyToAll && applyToAll.checked);
            if (choice.disabled) choice.checked = false;
        });
    }

    if (applyToAll) applyToAll.addEventListener('change', syncProductChoices);
    if (applyAllButton && applyToAll) {
        applyAllButton.addEventListener('click', function () {
            applyToAll.checked = true;
            syncProductChoices();
        });
    }
    syncProductChoices();

    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) window.location.href = closeUrl;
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
})();
</script>
</body>
</html>
    <?php
}
