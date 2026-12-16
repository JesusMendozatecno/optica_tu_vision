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

    // --- Mostrar u ocultar contraseña ---
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;

        const visibleIcon = button.querySelector('[data-eye-visible]');
        const hiddenIcon = button.querySelector('[data-eye-hidden]');

        button.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            const label = showPassword ? button.dataset.hideLabel : button.dataset.showLabel;

            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            visibleIcon?.classList.toggle('hidden', showPassword);
            hiddenIcon?.classList.toggle('hidden', !showPassword);
        });
    });

    // --- Validaciones del registro ---
    const registerForm = document.querySelector('[data-register-form]');
    if (registerForm) {
        const phone = registerForm.querySelector('#phone');
        const password = registerForm.querySelector('#password');
        const confirmation = registerForm.querySelector('#confirm_password');
        if (!phone || !password || !confirmation) return;

        const validatePhone = () => {
            const digits = phone.value.replace(/\D/g, '');
            const validFormat = /^\+?[0-9().\s-]{7,20}$/.test(phone.value);
            phone.setCustomValidity(
                phone.value && (!validFormat || digits.length < 7 || digits.length > 15)
                    ? registerForm.dataset.phoneError
                    : ''
            );
        };

        const validatePasswordMatch = () => {
            confirmation.setCustomValidity(
                confirmation.value && confirmation.value !== password.value
                    ? registerForm.dataset.passwordMatchError
                    : ''
            );
        };

        phone.addEventListener('input', validatePhone);
        password.addEventListener('input', validatePasswordMatch);
        confirmation.addEventListener('input', validatePasswordMatch);
        validatePhone();
        validatePasswordMatch();
    }
});
