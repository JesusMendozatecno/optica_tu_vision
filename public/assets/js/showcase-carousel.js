/**
 * Carrusel de productos del inicio.
 * Se mueve solo cada pocos segundos (como las fotos de presentación)
 * y tiene dos botones a los lados para moverlo manualmente.
 * También permite deslizar con el dedo en móvil.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-showcase-carousel]').forEach(function (carousel) {
        var viewport = carousel.querySelector('.featured-showcase-viewport');
        var track = carousel.querySelector('.featured-showcase-track');
        var slides = track ? Array.prototype.slice.call(track.children) : [];
        var previousButton = carousel.querySelector('[data-showcase-previous]');
        var nextButton = carousel.querySelector('[data-showcase-next]');

        if (!viewport || !track || slides.length < 2) return;

        var index = 0;
        var rotationTimer = null;
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var maxOffset = function () {
            return Math.max(0, track.scrollWidth - viewport.clientWidth);
        };

        // Desplazamiento de una diapositiva (limitado al final del carrusel)
        var offsetFor = function (i) {
            return Math.min(slides[i].offsetLeft, maxOffset());
        };

        // Primer índice que llega al final visible: a partir de ahí se reinicia
        var lastVisibleIndex = function () {
            var max = maxOffset();
            for (var i = 0; i < slides.length; i++) {
                if (offsetFor(i) >= max - 1) return i;
            }
            return slides.length - 1;
        };

        var showSlide = function (i, animate) {
            index = i;
            if (!animate || reducedMotion) {
                track.style.transition = 'none';
            }
            track.style.transform = 'translate3d(' + (-offsetFor(index)) + 'px, 0, 0)';
            if (!animate || reducedMotion) {
                void track.offsetHeight; // fuerza el reflow para aplicar sin animación
                track.style.transition = '';
            }
        };

        var goTo = function (direction) {
            var last = lastVisibleIndex();
            var next = index + direction;
            var animate = true;

            if (next > last) {
                next = 0;
                animate = false; // llegó al final: vuelve al inicio de un salto
            } else if (next < 0) {
                next = last;
                animate = false; // retrocedió del inicio: va a la última vista
            }

            showSlide(next, animate);
        };

        // --- Rotación automática (como las fotos de presentación) ---
        var stopRotation = function () {
            window.clearInterval(rotationTimer);
            rotationTimer = null;
        };

        var startRotation = function () {
            stopRotation();
            if (reducedMotion || document.hidden || carousel.matches(':hover') || carousel.contains(document.activeElement)) {
                return;
            }
            rotationTimer = window.setInterval(function () { goTo(1); }, 4500);
        };

        // --- Botones a los lados ---
        if (previousButton) {
            previousButton.addEventListener('click', function () {
                goTo(-1);
                startRotation();
            });
        }
        if (nextButton) {
            nextButton.addEventListener('click', function () {
                goTo(1);
                startRotation();
            });
        }

        // --- Ocultar botones si no hay nada que mover ---
        var updateArrows = function () {
            var display = maxOffset() > 0 ? '' : 'none';
            if (previousButton) previousButton.style.display = display;
            if (nextButton) nextButton.style.display = display;
        };

        // --- Pausar al pasar el mouse o al enfocar un botón ---
        carousel.addEventListener('mouseenter', stopRotation);
        carousel.addEventListener('mouseleave', startRotation);
        carousel.addEventListener('focusin', stopRotation);
        carousel.addEventListener('focusout', function (event) {
            if (!carousel.contains(event.relatedTarget)) startRotation();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stopRotation();
            else startRotation();
        });

        // --- Deslizar con el dedo (móvil) ---
        var touchStartX = null;
        viewport.addEventListener('touchstart', function (event) {
            touchStartX = event.changedTouches[0].clientX;
        }, { passive: true });
        viewport.addEventListener('touchend', function (event) {
            if (touchStartX === null) return;
            var delta = event.changedTouches[0].clientX - touchStartX;
            touchStartX = null;
            if (Math.abs(delta) < 40) return;
            goTo(delta < 0 ? 1 : -1);
            startRotation();
        }, { passive: true });

        // --- Recalcular al cambiar el tamaño de la pantalla ---
        var resizeTimer;
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () {
                var last = lastVisibleIndex();
                showSlide(Math.min(index, last), false);
                updateArrows();
            }, 150);
        });

        showSlide(0, false);
        updateArrows();
        startRotation();
    });
})();
