<?php
/**
 * Óptica Tu Visión — Políticas de privacidad
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

$pageTitle  = t('privacy') . ' · ' . OPTICA_NAME;
$pageDesc   = lang_code() === 'es'
    ? 'Políticas de privacidad de Óptica Tu Visión: cómo usamos y protegemos tus datos.'
    : 'Privacy policies of Óptica Tu Visión: how we use and protect your data.';
$activePage = '';

include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="bg-white border-b" style="border-color:#E8D5C4">
    <div class="max-w-4xl mx-auto px-4 py-10 sm:py-14 text-center">
        <h1 class="title-fluid font-display font-bold text-navy">🔒 <?= t('privacy') ?></h1>
        <div class="gold-rule mt-4 mx-auto"></div>
        <p class="text-sm mt-4" style="color:rgba(0, 127, 157,.6)">
            <?= lang_code() === 'es' ? 'Última actualización' : 'Last updated' ?>: <?= date(lang_code() === 'es' ? 'd/m/Y' : 'm/d/Y') ?>
        </p>
    </div>
</section>

<section class="max-w-4xl mx-auto px-4 py-10 sm:py-14">
    <article class="prose-custom space-y-8 text-sm sm:text-base leading-relaxed" style="color:rgba(0, 127, 157,.85)">

        <?php if (lang_code() === 'es'): ?>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">1. ¿Qué datos recopilamos?</h2>
                <p>Cuando te registras en <strong>Óptica Tu Visión</strong> recopilamos únicamente los datos necesarios para prestarte servicio:</p>
                <ul class="list-disc ml-6 mt-2 space-y-1">
                    <li>Nombre completo</li>
                    <li>Correo electrónico</li>
                    <li>Número de teléfono</li>
                    <li>Contraseña (almacenada de forma cifrada, nunca en texto plano)</li>
                </ul>
                <p class="mt-3">Si nos escribes desde el formulario de contacto, guardamos tu nombre, correo, teléfono y mensaje para poder responderte.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">2. ¿Para qué usamos tus datos?</h2>
                <ul class="list-disc ml-6 space-y-1">
                    <li>Crearte tu cuenta y permitirte iniciar sesión.</li>
                    <li>Mostrarte los descuentos y cupones disponibles para ti.</li>
                    <li>Recibir tus reseñas de productos (solo tu nombre y calificación con estrellas).</li>
                    <li>Responderte cuando nos contactes.</li>
                    <li>Mejorar la experiencia del sitio.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">3. ¿Compartimos tus datos?</h2>
                <p><strong>No vendemos ni compartimos tu información personal con terceros.</strong> Los datos se almacenan de forma segura en la nube (Supabase) y solo el personal autorizado de la óptica puede acceder a ellos para atenderte.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">4. Seguridad</h2>
                <ul class="list-disc ml-6 space-y-1">
                    <li>Tus contraseñas se guardan cifradas; nadie (ni siquiera nosotros) puede leerlas.</li>
                    <li>La conexión al sitio utiliza cifrado HTTPS.</li>
                    <li>Aplicamos límites de intentos de acceso para proteger tu cuenta.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">5. Tus derechos</h2>
                <p>Puedes solicitar en cualquier momento:</p>
                <ul class="list-disc ml-6 mt-2 space-y-1">
                    <li>Acceder a tus datos.</li>
                    <li>Corregir información incorrecta.</li>
                    <li>Eliminar tu cuenta y tus datos.</li>
                </ul>
                <p class="mt-3">Para ello, escríbenos a <a href="mailto:<?= e(OPTICA_EMAIL) ?>" class="text-golddark font-semibold hover:underline"><?= e(OPTICA_EMAIL) ?></a> o por <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="text-golddark font-semibold hover:underline">WhatsApp</a>.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">6. Cookies</h2>
                <p>Este sitio usa únicamente <strong>cookies técnicas necesarias</strong> para mantener tu sesión activa y recordar tu idioma. No usamos cookies de publicidad ni de seguimiento de terceros.</p>
            </div>

            <div class="bg-nudelight rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-lg font-bold text-navy mb-2">📧 Contacto</h2>
                <p>Si tienes dudas sobre esta política, contáctanos:</p>
                <p class="mt-2">
                    <strong><?= e(OPTICA_NAME) ?></strong><br>
                    <?= e(OPTICA_ADDRESS) ?><br>
                    <?= e(OPTICA_EMAIL) ?> · <?= e(OPTICA_PHONE) ?>
                </p>
            </div>

        <?php else: ?>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">1. What data do we collect?</h2>
                <p>When you sign up to <strong>Óptica Tu Visión</strong> we only collect the data needed to provide you with our service:</p>
                <ul class="list-disc ml-6 mt-2 space-y-1">
                    <li>Full name</li>
                    <li>Email address</li>
                    <li>Phone number</li>
                    <li>Password (stored encrypted, never in plain text)</li>
                </ul>
                <p class="mt-3">If you write to us through the contact form, we store your name, email, phone and message so we can reply.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">2. How do we use your data?</h2>
                <ul class="list-disc ml-6 space-y-1">
                    <li>To create your account and let you log in.</li>
                    <li>To show you the discounts and coupons available to you.</li>
                    <li>To receive your product reviews (only your name and star rating).</li>
                    <li>To reply when you contact us.</li>
                    <li>To improve the site experience.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">3. Do we share your data?</h2>
                <p><strong>We do not sell or share your personal information with third parties.</strong> Data is stored securely in the cloud (Supabase) and only authorized store staff can access it to assist you.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">4. Security</h2>
                <ul class="list-disc ml-6 space-y-1">
                    <li>Your passwords are stored encrypted; no one (not even us) can read them.</li>
                    <li>The site connection uses HTTPS encryption.</li>
                    <li>We apply login attempt limits to protect your account.</li>
                </ul>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">5. Your rights</h2>
                <p>You may request at any time:</p>
                <ul class="list-disc ml-6 mt-2 space-y-1">
                    <li>Access to your data.</li>
                    <li>Correction of incorrect information.</li>
                    <li>Deletion of your account and data.</li>
                </ul>
                <p class="mt-3">To do so, write to <a href="mailto:<?= e(OPTICA_EMAIL) ?>" class="text-golddark font-semibold hover:underline"><?= e(OPTICA_EMAIL) ?></a> or via <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="text-golddark font-semibold hover:underline">WhatsApp</a>.</p>
            </div>

            <div class="bg-white rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold text-navy mb-3">6. Cookies</h2>
                <p>This site only uses <strong>essential technical cookies</strong> to keep your session active and remember your language. We do not use advertising or third-party tracking cookies.</p>
            </div>

            <div class="bg-nudelight rounded-2xl border border-nude p-6 sm:p-8">
                <h2 class="font-display text-lg font-bold text-navy mb-2">📧 Contact</h2>
                <p>If you have questions about this policy, contact us:</p>
                <p class="mt-2">
                    <strong><?= e(OPTICA_NAME) ?></strong><br>
                    <?= e(OPTICA_ADDRESS) ?><br>
                    <?= e(OPTICA_EMAIL) ?> · <?= e(OPTICA_PHONE) ?>
                </p>
            </div>

        <?php endif; ?>
    </article>
</section>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
