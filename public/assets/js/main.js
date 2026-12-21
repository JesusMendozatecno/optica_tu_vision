/* ============================================
   Óptica Tu Visión — JavaScript principal
   ============================================ */

document.addEventListener('DOMContentLoaded', () => {

    // --- Promoción de bienvenida en la página principal ---
    const promoModal = document.querySelector('[data-promo-modal]');
    if (promoModal instanceof HTMLDialogElement) {
        const promoStorageKey = 'optica-home-promo-seen';
        let hasSeenPromo = false;
        try {
            hasSeenPromo = sessionStorage.getItem(promoStorageKey) === '1';
        } catch (error) {
            console.warn('No se pudo consultar el estado de la promoción:', error);
        }

        if (!hasSeenPromo) {
            promoModal.showModal();
            try {
                sessionStorage.setItem(promoStorageKey, '1');
            } catch (error) {
                console.warn('No se pudo guardar el estado de la promoción:', error);
            }
        }

        // El cierre (X y clic fuera) lo gestiona promo-modal.js
    }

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

    // --- Navegación móvil por secciones de la página principal ---
    const sectionNavigation = document.querySelector('.home-section-navigation');
    if (sectionNavigation) {
        const sections = Array.from(document.querySelectorAll(
            'body.home-page main > .home-hero, ' +
            'body.home-page main > .featured-showcase, ' +
            'body.home-page main > .home-categories, ' +
            'body.home-page main > .home-coupons, ' +
            'body.home-page main > .home-promotions, ' +
            'body.home-page main > .home-location, ' +
            'body.home-page main > .home-signup, ' +
            'body.home-page > .home-benefits-section'
        ));
        const previousButton = sectionNavigation.querySelector('[data-home-section-previous]');
        const nextButton = sectionNavigation.querySelector('[data-home-section-next]');

        if (sections.length && previousButton && nextButton) {
            const currentSectionIndex = () => {
                const headerHeight = document.querySelector('body.home-page > header')?.getBoundingClientRect().height ?? 0;
                const snapLine = headerHeight + 2;
                const activeIndex = sections.findIndex(section => {
                    const bounds = section.getBoundingClientRect();
                    return bounds.top <= snapLine && bounds.bottom > snapLine;
                });

                if (activeIndex >= 0) return activeIndex;

                return sections.reduce((nearestIndex, section, index) => {
                    const nearestDistance = Math.abs(sections[nearestIndex].getBoundingClientRect().top - snapLine);
                    const sectionDistance = Math.abs(section.getBoundingClientRect().top - snapLine);
                    return sectionDistance < nearestDistance ? index : nearestIndex;
                }, 0);
            };

            const updateNavigation = () => {
                const activeIndex = currentSectionIndex();
                previousButton.disabled = activeIndex === 0;
                nextButton.disabled = activeIndex === sections.length - 1;
            };

            const navigateSection = direction => {
                const destination = sections[currentSectionIndex() + direction];
                if (!destination) return;

                destination.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start',
                });
            };

            previousButton.addEventListener('click', () => navigateSection(-1));
            nextButton.addEventListener('click', () => navigateSection(1));
            window.addEventListener('scroll', updateNavigation, { passive: true });
            window.addEventListener('resize', updateNavigation);
            updateNavigation();
        }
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

        const formatPhone = () => {
            const currentValue = phone.value;
            const cursorPosition = phone.selectionStart ?? currentValue.length;
            let digits = currentValue.replace(/\D/g, '');
            let digitsBeforeCursor = currentValue.slice(0, cursorPosition).replace(/\D/g, '').length;

            if (digits.length === 12 && digits.startsWith('57')) {
                digits = digits.slice(2);
                digitsBeforeCursor = Math.max(0, digitsBeforeCursor - 2);
            }

            digits = digits.slice(0, 10);
            digitsBeforeCursor = Math.min(digitsBeforeCursor, digits.length);
            let formatted = digits;
            if (digits.length > 6) {
                formatted = digits.slice(0, 3) + ' ' + digits.slice(3, 6) + ' ' + digits.slice(6);
            } else if (digits.length > 3) {
                formatted = digits.slice(0, 3) + ' ' + digits.slice(3);
            }

            if (currentValue !== formatted) {
                phone.value = formatted;
                if (phone === document.activeElement) {
                    let nextCursor = 0;
                    let digitsAtCursor = 0;
                    while (nextCursor < formatted.length && digitsAtCursor < digitsBeforeCursor) {
                        if (/\d/.test(formatted[nextCursor])) digitsAtCursor++;
                        nextCursor++;
                    }
                    if (formatted[nextCursor] === ' ') nextCursor++;
                    phone.setSelectionRange(nextCursor, nextCursor);
                }
            }

            phone.setCustomValidity(
                phone.value && !/^3\d{9}$/.test(digits)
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

        phone.addEventListener('input', formatPhone);
        password.addEventListener('input', validatePasswordMatch);
        confirmation.addEventListener('input', validatePasswordMatch);
        formatPhone();
        validatePasswordMatch();
    }
});
