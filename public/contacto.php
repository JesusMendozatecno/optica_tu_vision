<?php
/**
 * Óptica Tu Visión — Página de contacto
 * Formulario que guarda en contact_messages (Supabase) + datos de la óptica.
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';
require_once dirname(__DIR__) . '/app/includes/catalog.php';

$errors  = [];
$sent    = false;

// --- Procesar formulario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name    = trim((string) ($_POST['name'] ?? ''));
    $email   = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone   = trim((string) ($_POST['phone'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        $errors[] = t('err_required');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('err_email');
    }

    if (!$errors) {
        if (supabase_configured()) {
            $res = supabase_post('rest/v1/contact_messages', [
                'name'    => $name,
                'email'   => $email,
                'phone'   => $phone !== '' ? $phone : null,
                'message' => $message,
            ]);
            if ($res['ok']) {
                $sent = true;
            } else {
                $errors[] = t('err_generic');
            }
        } else {
            // Sin Supabase: confirmar igualmente (demo)
            $sent = true;
        }
    }
}

$pageTitle  = t('contact_title') . ' · ' . OPTICA_NAME;
$pageDesc   = t('hero_subtitle');
$activePage = 'contact';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<!-- Encabezado -->
<section class="hero-gradient border-b" style="border-color:#E8D5C4">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14 text-center">
        <h1 class="title-fluid font-display font-bold text-navy">✉️ <?= t('contact_title') ?></h1>
        <div class="gold-rule mt-4 mx-auto"></div>
        <p class="subtitle-fluid text-navy/70 mt-4 max-w-2xl mx-auto">
            <?= lang_code() === 'es'
                ? 'Escríbenos, llamanos o visítanos. Te asesoramos con gusto.'
                : 'Write us, call us or visit us. We will be happy to help you.' ?>
        </p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 py-10 sm:py-14">
    <div class="grid lg:grid-cols-5 gap-8">

        <!-- ===== Formulario (3 columnas) ===== -->
        <div class="lg:col-span-3">
            <div class="bg-white rounded-2xl shadow-lg border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy">💬 <?= t('write_us') ?></h2>
                <div class="gold-rule mt-2 mb-5"></div>

                <?php if ($sent): ?>
                    <div class="text-center py-8">
                        <div class="text-5xl mb-4">📬</div>
                        <div class="bg-green-50 border border-green-300 text-green-700 rounded-xl px-4 py-3 text-sm font-medium">
                            ✅ <?= t('form_success') ?>
                        </div>
                        <button type="button" onclick="location.reload()"
                                class="mt-6 bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition">
                            ✍️ <?= t('send') ?>
                        </button>
                    </div>
                <?php else: ?>

                    <?php if ($errors): ?>
                        <div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm mb-5" role="alert">
                            ⚠️
                            <ul class="list-disc ml-5 mt-1">
                                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="" novalidate>
                        <?= csrf_field() ?>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-sm font-semibold text-navy mb-1.5"><?= t('contact_name') ?> *</label>
                                <input type="text" id="name" name="name" required maxlength="100"
                                       value="<?= e($_POST['name'] ?? '') ?>" placeholder="Ana García"
                                       class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-semibold text-navy mb-1.5"><?= t('contact_email') ?> *</label>
                                <input type="email" id="email" name="email" required
                                       value="<?= e($_POST['email'] ?? '') ?>" placeholder="tu@correo.com"
                                       class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="phone" class="block text-sm font-semibold text-navy mb-1.5"><?= t('contact_phone') ?></label>
                                <input type="tel" id="phone" name="phone" maxlength="20"
                                       value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+57 300 123 4567"
                                       class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="message" class="block text-sm font-semibold text-navy mb-1.5"><?= t('contact_message') ?> *</label>
                                <textarea id="message" name="message" required rows="5" maxlength="2000"
                                          placeholder="<?= lang_code() === 'es' ? 'Cuéntanos en qué podemos ayudarte...' : 'Tell us how we can help you...' ?>"
                                          class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none transition bg-page/50"><?= e($_POST['message'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full sm:w-auto bg-gold text-white font-semibold px-8 py-3.5 rounded-xl hover:bg-golddark transition shadow-lg mt-5">
                            📩 <?= t('send') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== Datos de contacto (2 columnas) ===== -->
        <div class="lg:col-span-2 space-y-5">
            <!-- WhatsApp directo -->
            <div class="rounded-2xl p-6 text-white shadow-lg" style="background:linear-gradient(135deg,#25D366,#1DA851)">
                <h3 class="font-display text-lg font-bold">💬 WhatsApp</h3>
                <p class="text-sm text-white/90 mt-1">
                    <?= lang_code() === 'es' ? 'La vía más rápida para atenderte.' : 'The fastest way to reach us.' ?>
                </p>
                <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"
                   class="inline-block mt-4 bg-white text-green-700 font-semibold px-5 py-2.5 rounded-xl hover:bg-green-50 transition text-sm">
                    <?= t('btn_whatsapp') ?> →
                </a>
            </div>

            <!-- Información -->
            <div class="bg-white rounded-2xl shadow-sm border border-nude p-6">
                <h3 class="font-display text-lg font-bold text-navy">📍 <?= t('contact_info') ?></h3>
                <div class="gold-rule mt-2 mb-4"></div>

                <!-- Foto de la tienda (publicidad) -->
                <img src="<?= asset('img/store/recepcion.jpg') ?>"
                     alt="<?= e(t('gallery_reception')) ?> — <?= e(OPTICA_NAME) ?>"
                     loading="lazy"
                     class="w-full h-36 object-cover rounded-xl border border-nude mb-4">

                <ul class="space-y-4 text-sm">
                    <li class="flex items-start gap-3">
                        <span class="text-xl">📍</span>
                        <div>
                            <p class="font-semibold text-navy"><?= t('address') ?></p>
                            <p style="color:rgba(30,58,95,.7)"><?= e(OPTICA_ADDRESS) ?></p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="text-xl">🕐</span>
                        <div>
                            <p class="font-semibold text-navy"><?= t('contact_hours') ?></p>
                            <p style="color:rgba(30,58,95,.7)"><?= e(OPTICA_HOURS) ?></p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="text-xl">📞</span>
                        <div>
                            <p class="font-semibold text-navy"><?= t('phone') ?></p>
                            <a href="tel:<?= e(preg_replace('/\s+/', '', OPTICA_PHONE)) ?>" class="hover:text-golddark transition" style="color:rgba(30,58,95,.7)">
                                <?= e(OPTICA_PHONE) ?>
                            </a>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="text-xl">✉️</span>
                        <div>
                            <p class="font-semibold text-navy">Email</p>
                            <a href="mailto:<?= e(OPTICA_EMAIL) ?>" class="hover:text-golddark transition break-all" style="color:rgba(30,58,95,.7)">
                                <?= e(OPTICA_EMAIL) ?>
                            </a>
                        </div>
                    </li>
                </ul>

                <!-- Redes -->
                <div class="flex gap-3 mt-5 pt-5 border-t" style="border-color:#F5EDE4">
                    <a href="<?= e(OPTICA_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="Instagram"
                       class="w-10 h-10 rounded-full flex items-center justify-center bg-nudelight hover:bg-gold hover:text-white transition">📷</a>
                    <a href="<?= e(OPTICA_FACEBOOK) ?>" target="_blank" rel="noopener" aria-label="Facebook"
                       class="w-10 h-10 rounded-full flex items-center justify-center bg-nudelight hover:bg-gold hover:text-white transition">📘</a>
                </div>
            </div>

            <!-- QR -->
            <div class="bg-white rounded-2xl shadow-sm border border-nude p-6 text-center">
                <div class="text-3xl">🔲</div>
                <h3 class="font-display font-bold text-navy mt-2">Escanea y regístrate</h3>
                <p class="text-xs mt-1" style="color:rgba(30,58,95,.6)">
                    <?= lang_code() === 'es' ? 'Pide tu QR impreso en la óptica.' : 'Ask for your printed QR at the store.' ?>
                </p>
            </div>
        </div>
    </div>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
