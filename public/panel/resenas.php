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
$reviews = panel_service_configured() ? svc_get('rest/v1/reviews', [
    'select' => '*,products(name),profiles(full_name)',
    'order'  => 'created_at.desc',
    'limit'  => '200',
]) : [];

panel_header('Reseñas', 'resenas');
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <p class="text-sm" style="color:rgba(0, 127, 157,.6)"><?= count($reviews) ?> reseñas en total</p>
</div>

<?php if (!$reviews): ?>
    <div class="bg-white rounded-2xl border border-nude p-10 text-center text-navy/60">
        <div class="text-4xl mb-3">⭐</div>
        Aún no hay reseñas de clientes.
    </div>
<?php else: ?>
    <div class="panel-record-grid">
        <?php foreach ($reviews as $r): ?>
            <article class="panel-record-card panel-review-card">
                <div class="panel-review-rating" aria-label="<?= (int) $r['rating'] ?> de 5 estrellas">
                    <?= str_repeat('★', (int) $r['rating']) ?><span><?= str_repeat('★', 5 - (int) $r['rating']) ?></span>
                </div>
                <p class="panel-review-product"><?= e($r['products']['name'] ?? 'Producto eliminado') ?></p>
                <h2><?= e($r['profiles']['full_name'] ?? 'Cliente') ?></h2>
                <p class="panel-review-date"><?= e(date('d/m/Y · H:i', strtotime($r['created_at']))) ?></p>
                <form method="post" action="resenas.php" onsubmit="return confirm('¿Borrar esta reseña?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="panel-card-action panel-card-action-danger">
                        <span aria-hidden="true">⌫</span> Eliminar reseña
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php panel_footer(); ?>
