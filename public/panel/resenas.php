<?php
/**
 * Óptica Tu Visión — Panel: moderación de reseñas (staff)
 * Acción POST: delete (borrar reseña ofensiva)
 */

require_once dirname(__DIR__, 2) . '/app/panel/layout.php';
panel_require_staff();

// Borrar reseña
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $res = svc_delete('rest/v1/reviews', ['id' => 'eq.' . $id]);
        flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Reseña eliminada.' : 'Error al eliminar.');
    }
    redirect(BASE_URL . '/panel/resenas.php');
}

// Datos: reseñas con producto y cliente
$reviews = supabase_configured() ? svc_get('rest/v1/reviews', [
    'select' => '*,products(name),profiles(full_name,email)',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

panel_header('Reseñas', 'resenas');
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(30,58,95,.6)"><?= count($reviews) ?> reseñas en total</p>
</div>

<?php if (!$reviews): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">⭐</div>
        Aún no hay reseñas de clientes.
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm border border-nude overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-page text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-navy">Cliente</th>
                        <th class="px-4 py-3 font-semibold text-navy">Producto</th>
                        <th class="px-4 py-3 font-semibold text-navy">Calificación</th>
                        <th class="px-4 py-3 font-semibold text-navy hidden md:table-cell">Fecha</th>
                        <th class="px-4 py-3 font-semibold text-navy text-right">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $r): ?>
                        <tr class="border-t hover:bg-page/60" style="border-color:#F5EDE4">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-navy"><?= e($r['profiles']['full_name'] ?? 'Cliente') ?></p>
                                <p class="text-xs" style="color:rgba(30,58,95,.5)"><?= e($r['profiles']['email'] ?? '') ?></p>
                            </td>
                            <td class="px-4 py-3" style="color:rgba(30,58,95,.7)"><?= e($r['products']['name'] ?? '—') ?></td>
                            <td class="px-4 py-3">
                                <span class="text-gold" style="letter-spacing:1px"><?= str_repeat('★', (int) $r['rating']) ?><span class="text-gray-300"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell" style="color:rgba(30,58,95,.6)">
                                <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="resenas.php" class="inline" onsubmit="return confirm('¿Borrar esta reseña?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="text-xs font-semibold px-3 py-1.5 rounded-lg text-red-600 border border-red-200 hover:bg-red-50 transition">🗑️ Borrar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
