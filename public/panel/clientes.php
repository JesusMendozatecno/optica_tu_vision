<?php
/**
 * Óptica Tu Visión — Panel: clientes (staff)
 * Cambio de rol: solo SUPERADMIN
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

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
    redirect(BASE_URL . '/panel/clientes.php');
}

// Datos
$clients = supabase_configured() ? svc_get('rest/v1/profiles', [
    'select' => '*',
    'order'  => 'created_at.desc',
    'limit'  => '500',
]) : [];

$counts = ['cliente' => 0, 'empleado' => 0, 'superadmin' => 0];
foreach ($clients as $c) {
    $role = $c['role'] ?? 'cliente';
    $counts[$role] = ($counts[$role] ?? 0) + 1;
}

panel_header('Clientes', 'clientes');
?>

<!-- Resumen -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold text-navy"><?= count($clients) ?></p>
        <p class="text-xs" style="color:rgba(30,58,95,.6)">Total usuarios</p>
    </div>
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold" style="color:#1E3A5F"><?= $counts['cliente'] ?? 0 ?></p>
        <p class="text-xs" style="color:rgba(30,58,95,.6)">Clientes</p>
    </div>
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold" style="color:#C9A227"><?= $counts['empleado'] ?? 0 ?></p>
        <p class="text-xs" style="color:rgba(30,58,95,.6)">Empleados</p>
    </div>
    <div class="bg-white rounded-2xl border border-nude p-4">
        <p class="text-2xl font-bold" style="color:#A8861E"><?= $counts['superadmin'] ?? 0 ?></p>
        <p class="text-xs" style="color:rgba(30,58,95,.6)">Superadmins</p>
    </div>
</div>

<?php if (!$clients): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">👥</div>
        Aún no hay usuarios registrados.
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-page text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-navy">Usuario</th>
                        <th class="px-4 py-3 font-semibold text-navy hidden md:table-cell">Teléfono</th>
                        <th class="px-4 py-3 font-semibold text-navy hidden md:table-cell">Registro</th>
                        <th class="px-4 py-3 font-semibold text-navy">Puntos</th>
                        <th class="px-4 py-3 font-semibold text-navy">Rol</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                        <tr class="border-t hover:bg-page/60" style="border-color:#F5EDE4">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-white text-sm shrink-0"
                                         style="background:<?= ($c['role'] ?? '') === 'superadmin' ? '#C9A227' : '#1E3A5F' ?>">
                                        <?= e(mb_strtoupper(mb_substr($c['full_name'] ?? 'U', 0, 1))) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-navy truncate"><?= e($c['full_name']) ?></p>
                                        <p class="text-xs truncate" style="color:rgba(30,58,95,.5)"><?= e($c['email'] ?? '') ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell" style="color:rgba(30,58,95,.7)"><?= e($c['phone'] ?? '—') ?></td>
                            <td class="px-4 py-3 hidden md:table-cell" style="color:rgba(30,58,95,.6)"><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                            <td class="px-4 py-3 font-semibold" style="color:#A8861E"><?= (int) ($c['points'] ?? 0) ?></td>
                            <td class="px-4 py-3">
                                <?php if (is_super()): ?>
                                    <form method="post" action="clientes.php" class="flex items-center gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="role">
                                        <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                        <select name="role" onchange="this.form.submit()"
                                                class="border border-navy/20 rounded-lg px-2 py-1.5 text-xs focus:border-gold outline-none bg-page/50">
                                            <option value="cliente"    <?= ($c['role'] ?? '') === 'cliente'    ? 'selected' : '' ?>>Cliente</option>
                                            <option value="empleado"   <?= ($c['role'] ?? '') === 'empleado'   ? 'selected' : '' ?>>Empleado</option>
                                            <option value="superadmin" <?= ($c['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs font-bold px-2 py-1 rounded-full
                                        <?= ($c['role'] ?? '') === 'superadmin' ? 'bg-gold text-white' : (($c['role'] ?? '') === 'empleado' ? 'bg-navy text-white' : 'bg-nudelight text-navy') ?>">
                                        <?= e($c['role'] ?? 'cliente') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
