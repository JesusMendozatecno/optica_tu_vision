<?php
/**
 * Óptica Tu Visión — Layout y helpers del panel de administración
 * Uso:  require_once __DIR__ . '/layout.php';  panel_require_staff();
 *       panel_header('Título', 'clave');  ...  panel_footer();
 */

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/catalog.php';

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

// ---------------------------------------------------------------
// Operaciones CRUD con la clave service_role (tras validar sesión)
// ---------------------------------------------------------------

function svc_get(string $path, array $query = []): array
{
    $r = supabase_request('GET', $path, null, $query, true);
    return ($r['ok'] && is_array($r['data'])) ? $r['data'] : [];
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
    return ($r['ok'] && is_array($r['data'])) ? count($r['data']) : 0;
}

// ---------------------------------------------------------------
// Sidebar / menú del panel
// ---------------------------------------------------------------

function panel_nav_items(): array
{
    $items = [
        ['key' => 'dashboard',  'icon' => '📊', 'label' => 'Dashboard',   'url' => BASE_URL . '/panel/index.php',     'roles' => ['empleado', 'superadmin']],
        ['key' => 'productos',  'icon' => '🕶️', 'label' => 'Productos',   'url' => BASE_URL . '/panel/productos.php', 'roles' => ['empleado', 'superadmin']],
        ['key' => 'cupones',    'icon' => '🎟️', 'label' => 'Cupones',     'url' => BASE_URL . '/panel/cupones.php',   'roles' => ['empleado', 'superadmin']],
        ['key' => 'descuentos', 'icon' => '💰', 'label' => 'Descuentos',  'url' => BASE_URL . '/panel/descuentos.php','roles' => ['superadmin']],
        ['key' => 'promociones','icon' => '📣', 'label' => 'Promociones', 'url' => BASE_URL . '/panel/promociones.php','roles' => ['superadmin']],
        ['key' => 'resenas',    'icon' => '⭐', 'label' => 'Reseñas',     'url' => BASE_URL . '/panel/resenas.php',   'roles' => ['empleado', 'superadmin']],
        ['key' => 'clientes',   'icon' => '👥', 'label' => 'Clientes',    'url' => BASE_URL . '/panel/clientes.php',  'roles' => ['empleado', 'superadmin']],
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
    ?>
<!DOCTYPE html>
<html lang="<?= e(lang_code()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · Panel · <?= e(OPTICA_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="<?= file_exists(dirname(__DIR__, 2) . '/assets/js/tailwindcss.js') ? asset('js/tailwindcss.js') : 'https://cdn.tailwindcss.com' ?>"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { navy:'#1E3A5F', navydark:'#16293F', gold:'#C9A227', golddark:'#A8861E',
                          nude:'#E8D5C4', nudelight:'#F5EDE4', page:'#FAF7F2', bluelight:'#2E5E9E' },
                fontFamily: { display:['"Playfair Display"','Georgia','serif'], sans:['Montserrat','system-ui','sans-serif'] },
            } },
        };
    </script>
    <link rel="stylesheet" href="<?= asset('css/styles.css') ?>">
</head>
<body class="bg-page text-navy font-sans antialiased">

<div class="flex min-h-screen">

    <!-- ===== SIDEBAR ===== -->
    <aside id="panel-sidebar" class="hidden lg:flex lg:flex-col w-64 shrink-0 bg-navy text-white fixed inset-y-0 left-0 z-40 overflow-y-auto">
        <!-- Marca -->
        <div class="p-5 border-b border-white/10">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-2">
                <img src="<?= asset('img/logo.png') ?>" alt="<?= e(OPTICA_NAME) ?>" class="h-9 w-auto">
            </a>
            <p class="text-xs mt-2" style="color:rgba(201,162,39,.9)"><?= is_client() ? '🎟️ Mi panel de descuentos' : '🧑‍💼 Panel de administración' ?></p>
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
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-white/70 hover:bg-white/10 transition">
                ← Volver al sitio
            </a>
            <a href="<?= BASE_URL ?>/logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-white/70 hover:bg-white/10 transition">
                🚪 Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- ===== CONTENIDO ===== -->
    <div class="flex-1 lg:ml-64 min-w-0 flex flex-col">

        <!-- Topbar -->
        <header class="bg-white shadow-sm sticky top-0 z-30">
            <div class="px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <!-- Hamburguesa móvil -->
                    <button id="btn-panel-menu" type="button" class="lg:hidden p-2 rounded-lg border border-navy/20" aria-label="Menú">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <h1 class="font-display text-lg sm:text-xl font-bold text-navy truncate"><?= e($title) ?></h1>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="hidden sm:inline text-sm text-navy/60 truncate max-w-[120px]">👋 <?= e($user['name'] ?? '') ?></span>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full
                        <?= is_super() ? 'bg-gold text-white' : (is_client() ? 'bg-nudelight text-navy border border-nude' : 'bg-navy text-white') ?>">
                        <?= is_super() ? 'SUPERADMIN' : (is_client() ? 'CLIENTE' : 'EMPLEADO') ?>
                    </span>
                </div>
            </div>
        </header>

        <!-- Contenido de la página -->
        <main class="p-4 sm:p-6 flex-1">
        <?php flash_render(); ?>
    <?php
}

/** Cierra el HTML del panel. */
function panel_footer(): void
{
    ?>
    </main>

    <footer class="px-6 py-4 text-center text-xs" style="color:rgba(30,58,95,.5)">
        © <?= date('Y') ?> <?= e(OPTICA_NAME) ?> · <?= is_client() ? 'Panel del cliente' : 'Panel administrativo' ?>
    </footer>
    </div>
</div>

<!-- Overlay para cerrar el sidebar en móvil -->
<div id="panel-overlay" class="hidden fixed inset-0 bg-black/50 z-30 lg:hidden"></div>

<script src="<?= asset('js/main.js') ?>"></script>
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
    }
    function close() {
        sidebar.classList.add('hidden');
        sidebar.classList.remove('flex');
        overlay.classList.add('hidden');
    }
    btn.addEventListener('click', () => {
        sidebar.classList.contains('hidden') ? open() : close();
    });
    if (overlay) overlay.addEventListener('click', close);
})();
</script>
</body>
</html>
    <?php
}
