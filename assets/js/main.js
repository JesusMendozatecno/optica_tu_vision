/* ============================================
   Óptica Tu Visión — JavaScript principal
   ============================================ */

document.addEventListener('DOMContentLoaded', () => {

    // --- Menú hamburguesa (móvil) ---
    const btnMenu = document.getElementById('btn-menu');
    const mobileMenu = document.getElementById('mobile-menu');
    if (btnMenu && mobileMenu) {
        btnMenu.addEventListener('click', () => {
            const open = !mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden');
            btnMenu.setAttribute('aria-expanded', String(!open));
        });
    }

    // --- Copiar código de cupón ---
    document.querySelectorAll('[data-copy]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-copy');
            try {
                await navigator.clipboard.writeText(code);
                const original = btn.textContent;
                btn.textContent = '✅ ' + (btn.dataset.copiedLabel || 'Copiado!');
                setTimeout(() => { btn.textContent = original; }, 1800);
            } catch (err) {
                console.error('No se pudo copiar:', err);
            }
        });
    });
});
