<?php
/**
 * Óptica Tu Visión — Panel: mensajes de contacto (staff)
 * Acción POST: delete
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/contact_messages', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Mensaje eliminado.' : 'Error al eliminar.');
    }
    redirect(BASE_URL . '/panel/mensajes.php');
}

$messages = panel_service_configured() ? svc_get('rest/v1/contact_messages', [
    'select' => '*',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

panel_header('Mensajes', 'mensajes');
?>

<div class="mb-5">
    <p class="text-sm" style="color:rgba(0, 127, 157,.6)"><?= count($messages) ?> mensajes recibidos</p>
</div>

<?php if (!$messages): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">✉️</div>
        No hay mensajes del formulario de contacto.
    </div>
<?php else: ?>
    <div class="panel-record-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php foreach ($messages as $m): ?>
            <div class="panel-record-card bg-white rounded-2xl shadow-sm border border-nude p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-navy"><?= e($m['name']) ?></p>
                        <p class="text-xs" style="color:rgba(0, 127, 157,.5)"><?= e($m['email']) ?><?= $m['phone'] ? ' · ' . e($m['phone']) : '' ?></p>
                    </div>
                    <span class="text-xs shrink-0" style="color:rgba(0, 127, 157,.5)"><?= date('d/m/Y', strtotime($m['created_at'])) ?></span>
                </div>

                <p class="text-sm mt-3 leading-relaxed" style="color:rgba(0, 127, 157,.8)"><?= nl2br(e($m['message'])) ?></p>

                <div class="flex gap-2 mt-4">
                    <a href="mailto:<?= e($m['email']) ?>?subject=Re: Tu mensaje — <?= e(OPTICA_NAME) ?>"
                       class="flex-1 text-center text-xs font-semibold px-3 py-2 rounded-lg border border-navy/20 hover:bg-nudelight transition">
                        ✉️ Responder
                    </a>
                    <form method="post" action="mensajes.php" onsubmit="return confirm('¿Eliminar este mensaje?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
