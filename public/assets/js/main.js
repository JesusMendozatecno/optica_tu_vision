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

    // --- Carrusel de fotos de la óptica ---
    document.querySelectorAll('[data-store-carousel]').forEach(carousel => {
        const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
        const indicators = Array.from(carousel.querySelectorAll('[data-carousel-indicator]'));
        const previousButton = carousel.querySelector('[data-carousel-previous]');
        const nextButton = carousel.querySelector('[data-carousel-next]');
        if (slides.length < 2) return;

        let activeIndex = 0;
        let rotationTimer;
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const showSlide = index => {
            activeIndex = (index + slides.length) % slides.length;
            slides.forEach((slide, slideIndex) => {
                const isActive = slideIndex === activeIndex;
                slide.classList.toggle('opacity-100', isActive);
                slide.classList.toggle('opacity-0', !isActive);
                slide.classList.toggle('pointer-events-none', !isActive);
                slide.setAttribute('aria-hidden', String(!isActive));
            });
            indicators.forEach((indicator, indicatorIndex) => {
                const isActive = indicatorIndex === activeIndex;
                indicator.classList.toggle('bg-gold', isActive);
                indicator.classList.toggle('bg-white/70', !isActive);
                indicator.classList.toggle('hover:bg-white', !isActive);
                indicator.setAttribute('aria-pressed', String(isActive));
            });
        };

        const stopRotation = () => {
            window.clearInterval(rotationTimer);
        };

        const startRotation = () => {
            stopRotation();
            if (reducedMotion || document.hidden || carousel.matches(':hover') || carousel.contains(document.activeElement)) return;
            rotationTimer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
        };

        previousButton?.addEventListener('click', () => {
            showSlide(activeIndex - 1);
            startRotation();
        });
        nextButton?.addEventListener('click', () => {
            showSlide(activeIndex + 1);
            startRotation();
        });
        indicators.forEach(indicator => {
            indicator.addEventListener('click', () => {
                showSlide(Number(indicator.dataset.carouselIndicator));
                startRotation();
            });
        });

        carousel.addEventListener('mouseenter', stopRotation);
        carousel.addEventListener('mouseleave', startRotation);
        carousel.addEventListener('focusin', stopRotation);
        carousel.addEventListener('focusout', event => {
            if (!carousel.contains(event.relatedTarget)) startRotation();
        });
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stopRotation();
            else startRotation();
        });

        showSlide(activeIndex);
        startRotation();
    });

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
