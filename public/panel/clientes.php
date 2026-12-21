<?php
/**
 * Óptica Tu Visión — Panel: usuarios (staff)
 * Agrupados por rol: Clientes | Empleados | Superadmins (solo visible para superadmin)
 * Cambio de rol: solo SUPERADMIN
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

// Roles que puede ver cada quien
$canSeeSuper = is_super();
$visibleRoles = $canSeeSuper ? ['cliente', 'empleado', 'superadmin'] : ['cliente', 'empleado'];

// Pestaña activa
$rol = (string) ($_GET['rol'] ?? 'cliente');
if (!in_array($rol, $visibleRoles, true)) {
    $rol = 'cliente';
}

// Cambiar rol (solo superadmin)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!is_super()) {
        flash_set('error', 'Solo el superadmin puede cambiar roles.');
        redirect(BASE_URL . '/panel/clientes.php');
    }
    if (($_POST['action'] ?? '') === 'role') {
        $id   = (string) ($_POST['id'] ?? '');
        $role = (string) ($_POST['role'] ?? 'cliente');
        if (!in_array($role, ['cliente', 'empleado', 'superadmin'], true)) {
            $role = 'cliente';
        }
        $me = current_user()['id'] ?? '';
        if ($id === $me && $role !== 'superadmin') {
            flash_set('error', 'No puedes quitar tu propio rol de superadmin.');
        } else {
            $res = svc_patch('rest/v1/profiles', ['role' => $role], ['id' => 'eq.' . $id]);
            flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Rol actualizado.' : 'Error al actualizar.');
        }
    }
    redirect(BASE_URL . '/panel/clientes.php?rol=' . urlencode($rol));
}

// Datos: los empleados nunca reciben cuentas superadmin
$query = [
    'select' => 'id,full_name,role,created_at,phone,points',
    'order'  => 'created_at.desc',
    'limit'  => '500',
];
if (!$canSeeSuper) {
    $query['role'] = 'in.(cliente,empleado)';
}
$users = panel_service_configured() ? svc_get('rest/v1/profiles', $query) : [];

$groups = ['cliente' => [], 'empleado' => [], 'superadmin' => []];
foreach ($users as $u) {
    $r = $u['role'] ?? 'cliente';
    if (isset($groups[$r])) {
        $groups[$r][] = $u;
    }
}
$total = 0;
foreach ($visibleRoles as $r) {
    $total += count($groups[$r]);
}

$tabLabels = [
    'cliente'    => ['icon' => '👤', 'label' => 'Clientes'],
    'empleado'   => ['icon' => '🧑‍💼', 'label' => 'Empleados'],
    'superadmin' => ['icon' => '🛡️', 'label' => 'Superadmins'],
];
$list = $groups[$rol];

panel_header('Usuarios', 'clientes');
?>

<!-- Resumen -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold text-navy"><?= $total ?></p>
        <p class="text-xs" style="color:rgba(0, 127, 157,.6)">Total usuarios</p>
    </div>
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold" style="color:#007F9D"><?= count($groups['cliente']) ?></p>
        <p class="text-xs" style="color:rgba(0, 127, 157,.6)">Clientes</p>
    </div>
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold" style="color:#C9A227"><?= count($groups['empleado']) ?></p>
        <p class="text-xs" style="color:rgba(0, 127, 157,.6)">Empleados</p>
    </div>
    <?php if ($canSeeSuper): ?>
        <div class="bg-white rounded-2xl border border-nude p-4">
            <p class="text-2xl font-bold" style="color:#A8861E"><?= count($groups['superadmin']) ?></p>
            <p class="text-xs" style="color:rgba(0, 127, 157,.6)">Superadmins</p>
        </div>
    <?php endif; ?>
</div>

<!-- Pestañas por rol -->
<nav class="flex flex-wrap gap-2 mb-6" aria-label="Filtrar usuarios por rol">
    <?php foreach ($visibleRoles as $r): ?>
        <a href="clientes.php?rol=<?= e($r) ?>"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold transition
                  <?= $rol === $r ? 'bg-gold text-white shadow' : 'bg-white text-navy border border-nude hover:bg-nudelight' ?>">
            <span aria-hidden="true"><?= $tabLabels[$r]['icon'] ?></span>
            <?= e($tabLabels[$r]['label']) ?>
            <span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $rol === $r ? 'bg-white/25 text-white' : 'bg-nudelight text-navy' ?>"><?= count($groups[$r]) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$list): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">👥</div>
        No hay <?= e(mb_strtolower($tabLabels[$rol]['label'])) ?> registrados.
    </div>
<?php else: ?>
    <div class="panel-record-grid">
        <?php foreach ($list as $c):
            $role = $c['role'] ?? 'cliente';
        ?>
            <article class="panel-record-card panel-client-card">
                <header class="panel-client-card-header">
                    <div class="panel-client-avatar" data-role="<?= e($role) ?>">
                        <?= e(mb_strtoupper(mb_substr($c['full_name'] ?? 'U', 0, 1))) ?>
                    </div>
                    <div class="panel-client-identity">
                        <h2><?= e($c['full_name'] ?? 'Usuario') ?></h2>
                        <p>Registrado <?= e(date('d/m/Y', strtotime($c['created_at']))) ?></p>
                    </div>
                    <span class="panel-role-badge" data-role="<?= e($role) ?>"><?= e($role) ?></span>
                </header>
                <div class="panel-client-metrics">
                    <div>
                        <span>Teléfono</span>
                        <strong><?= e($c['phone'] ?? '—') ?></strong>
                    </div>
                    <div>
                        <span>Puntos</span>
                        <strong><?= (int) ($c['points'] ?? 0) ?></strong>
                    </div>
                </div>
                <?php if (is_super()): ?>
                    <form method="post" action="clientes.php?rol=<?= e($rol) ?>" class="panel-client-role-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="role">
                        <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                        <label for="client-role-<?= e($c['id']) ?>">Cambiar rol</label>
                        <select id="client-role-<?= e($c['id']) ?>" name="role" onchange="this.form.submit()">
                            <option value="cliente" <?= $role === 'cliente' ? 'selected' : '' ?>>Cliente</option>
                            <option value="empleado" <?= $role === 'empleado' ? 'selected' : '' ?>>Empleado</option>
                            <option value="superadmin" <?= $role === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
                        </select>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
