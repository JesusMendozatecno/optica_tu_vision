<?php
/**
 * Óptica Tu Visión — Generador de QR (solo staff)
 * Genera el QR que apunta a la PÁGINA DE INICIO (flujo QR → Inicio → Registro → descuento).
 */

require_once dirname(__DIR__) . '/app/includes/bootstrap.php';

// Solo empleados y superadmins
if (!is_logged_in()) {
    redirect(BASE_URL . '/login.php');
}
if (!has_role('empleado', 'superadmin')) {
    redirect(BASE_URL . '/index.php');
}

$qrBaseUrl = current_site_url();
$defaultUrl = $qrBaseUrl . '/index.php';

$pageTitle  = 'Generar QR · ' . OPTICA_NAME;
$activePage = '';

// Reutilizamos el layout del sitio (mismo header/footer)
include dirname(__DIR__) . '/app/includes/header.php';
?>

<section class="max-w-4xl mx-auto px-4 py-10 sm:py-14">
    <div class="text-center mb-8">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-navy">🔲 Generador de QR</h1>
        <div class="gold-rule mt-3 mx-auto"></div>
        <p class="text-navy/60 text-sm mt-3">
            Imprime este QR en la óptica: el cliente lo escanea, llega al <strong>inicio</strong>,
            se <strong>registra</strong> y recibe su <strong>descuento</strong>.
        </p>
    </div>

    <div class="grid md:grid-cols-2 gap-8 items-start">
        <!-- Controles -->
        <div class="bg-white rounded-2xl shadow-lg border border-nude p-6">
            <h2 class="font-display text-lg font-bold text-navy mb-4">⚙️ Configuración</h2>

            <label for="qr-url" class="block text-sm font-semibold text-navy mb-1.5">URL de destino</label>
            <input type="url" id="qr-url" value="<?= e($defaultUrl) ?>"
                   class="w-full border border-navy/20 rounded-xl px-4 py-3 text-sm focus:border-gold outline-none bg-page/50">

            <div class="flex flex-wrap gap-3 mt-5">
                <button type="button" id="btn-generate"
                        class="bg-gold text-white font-semibold px-6 py-3 rounded-xl hover:bg-golddark transition shadow">
                    🔲 Generar QR
                </button>
                <button type="button" id="btn-download"
                        class="bg-navy text-white font-semibold px-6 py-3 rounded-xl hover:bg-navydark transition shadow">
                    ⬇️ Descargar PNG
                </button>
                <button type="button" onclick="window.print()"
                        class="border-2 border-navy text-navy font-semibold px-6 py-3 rounded-xl hover:bg-nudelight transition no-print">
                    🖨️ Imprimir
                </button>
            </div>

            <div class="mt-6 p-4 rounded-xl text-sm" style="background:#F5EDE4;color:rgba(0, 127, 157,.8)">
                💡 <strong>Consejo:</strong> imprime el QR en una tarjeta o vinil y colócalo en el mostrador,
                la entrada o junto a los productos destacados.
            </div>

            <!-- Atajos -->
            <div class="mt-5">
                <p class="text-xs font-semibold text-navy mb-2">Atajos rápidos:</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="qr-shortcut text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition"
                            data-url="<?= e($qrBaseUrl . '/index.php') ?>">🏠 Inicio (recomendado)</button>
                    <button type="button" class="qr-shortcut text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition"
                            data-url="<?= e($qrBaseUrl . '/registro.php') ?>">🎫 Registro</button>
                    <button type="button" class="qr-shortcut text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition"
                            data-url="<?= e($qrBaseUrl . '/catalogo.php') ?>">🛍️ Catálogo</button>
                    <button type="button" class="qr-shortcut text-xs font-semibold px-3 py-1.5 rounded-lg border border-navy/20 hover:bg-nudelight transition"
                            data-url="<?= e(whatsapp_link()) ?>">💬 WhatsApp</button>
                </div>
            </div>
        </div>

        <!-- Vista previa -->
        <div class="bg-white rounded-2xl shadow-lg border border-nude p-6 text-center print:border-0 print:shadow-none">
            <h2 class="font-display text-lg font-bold text-navy mb-4">👁️ Vista previa</h2>

            <div id="qrcode" class="inline-block p-4 bg-white rounded-xl border border-nude"></div>

            <p id="qr-caption" class="text-sm mt-4 font-semibold text-navy break-all"><?= e($defaultUrl) ?></p>
            <p class="text-xs mt-2" style="color:rgba(0, 127, 157,.5)">Escanea con la cámara del celular</p>

            <div class="mt-4 print:block hidden" style="font-family:'Playfair Display',serif">
                <p class="text-lg font-bold text-navy">Óptica Tu Visión 👓</p>
                <p class="text-sm" style="color:#C9A227">Escanea · Regístrate · Recibe tu descuento</p>
            </div>
        </div>
    </div>
</section>

<!-- Librería QR -->
<script src="<?= asset('js/qrcode.min.js') ?>"></script>
<script>
(function () {
    const input   = document.getElementById('qr-url');
    const out     = document.getElementById('qrcode');
    const caption = document.getElementById('qr-caption');
    let qr = null;

    function generate() {
        const url = (input.value || '').trim();
        if (!url) return;
        out.innerHTML = '';
        qr = new QRCode(out, {
            text: url,
            width: 240,
            height: 240,
            colorDark: '#007F9D',   // azul marino de marca
            colorLight: '#FFFFFF',
            correctLevel: QRCode.CorrectLevel.H
        });
        caption.textContent = url;
    }

    document.getElementById('btn-generate').addEventListener('click', generate);

    // Descargar PNG (qrcodejs genera un canvas + img)
    document.getElementById('btn-download').addEventListener('click', function () {
        const canvas = out.querySelector('canvas');
        const img    = out.querySelector('img');
        let dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : null);
        if (!dataUrl) { generate(); return; }
        const a = document.createElement('a');
        a.href = dataUrl;
        a.download = 'qr-optica-tu-vision.png';
        document.body.appendChild(a);
        a.click();
        a.remove();
    });

    // Atajos rápidos
    document.querySelectorAll('.qr-shortcut').forEach(function (btn) {
        btn.addEventListener('click', function () {
            input.value = btn.dataset.url;
            generate();
        });
    });

    // Generar al cargar
    generate();
})();
</script>

<?php include dirname(__DIR__) . '/app/includes/footer.php'; ?>
