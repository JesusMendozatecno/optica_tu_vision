/**
 * Carrusel de productos del inicio.
 * Movimiento continuo e infinito: al llegar al final no salta al principio,
 * sigue mostrando los productos de forma fluida. Para eso se clona la lista
 * completa una vez al inicio y otra vez al final; cuando la posición queda
 * fuera de la zona central se reposiciona con un cambio instantáneo que es
 * visualmente idéntico (el contenido de los clones es una copia exacta),
 * así que no se percibe ningún salto brusco.
 *
 * Se mueve solo cada pocos segundos, tiene dos botones a los lados
 * y permite deslizar con el dedo en móvil.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-showcase-carousel]').forEach(function (carousel) {
        var viewport = carousel.querySelector('.featured-showcase-viewport');
        var track = carousel.querySelector('.featured-showcase-track');
        var previousButton = carousel.querySelector('[data-showcase-previous]');
        var nextButton = carousel.querySelector('[data-showcase-next]');

        if (!viewport || !track) return;

        var originals = Array.prototype.slice.call(track.children);
        var count = originals.length;
        if (count < 2) return;

        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // --- Clones: una copia completa al inicio y otra al final ---
        // (son copias exactas: al cambiar de una a otra no se nota el cambio)
        var stripIds = function (root) {
            if (root.id) root.removeAttribute('id');
            Array.prototype.forEach.call(root.querySelectorAll('[id]'), function (el) {
                el.removeAttribute('id');
            });
        };
        var frontClones = document.createDocumentFragment();
        originals.forEach(function (slide) {
            var clone = slide.cloneNode(true);
            stripIds(clone);
            frontClones.appendChild(clone);
        });
        track.insertBefore(frontClones, track.firstChild);
        originals.forEach(function (slide) {
            var clone = slide.cloneNode(true);
            stripIds(clone);
            track.appendChild(clone);
        });

        // --- Métricas (se recalculan al cambiar el tamaño) ---
        var step = 0;      // desplazamiento por diapositiva
        var period = 0;    // ancho de una vuelta completa (count diapositivas)
        var validMax = 0;  // posición máxima con contenido a la derecha
        var realMax = 0;   // recorrido útil sin clones (0 = no se mueve)
        var pos = 0;       // posición lógica actual
        var animating = false;
        var queue = [];    // movimientos pedidos durante una animación
        var finishTimer = null;
        var rotationTimer = null;

        var applyTransform = function (p, animate) {
            if (!animate || reducedMotion) {
                track.style.transition = 'none';
            }
            track.style.transform = 'translate3d(' + (-p) + 'px, 0, 0)';
            if (!animate || reducedMotion) {
                void track.offsetHeight; // fuerza el reflow para aplicar sin animación
                track.style.transition = '';
            }
        };

        var measure = function () {
            step = originals[1].offsetLeft - originals[0].offsetLeft;
            var last = originals[count - 1];
            var realSpan = last.offsetLeft + last.offsetWidth - originals[0].offsetLeft;
            realMax = Math.max(0, Math.round(realSpan - viewport.clientWidth));
            period = count * step;
            validMax = Math.max(0, track.scrollWidth - viewport.clientWidth);
        };

        // Zona central permitida: [period, 2 * period]. Cualquier posición de
        // esa zona ± una vuelta sigue siendo válida y visualmente idéntica.
        var snapIntoZone = function () {
            if (pos > 2 * period) {
                pos -= period;
                applyTransform(pos, false);
            } else if (pos < period) {
                pos += period;
                applyTransform(pos, false);
            }
        };

        var finish = function () {
            if (!animating) return;
            animating = false;
            window.clearTimeout(finishTimer);
            snapIntoZone();
            if (queue.length) doMove(queue.shift());
        };

        var doMove = function (direction) {
            if (realMax <= 0 || step <= 0) return;

            var target = pos + direction * step;
            // Defensa: mantenerse dentro del contenido disponible.
            if (target < 0) target = 0;
            if (target > validMax) target = validMax;

            pos = target;
            animating = true;
            applyTransform(pos, true);

            if (reducedMotion) {
                finish(); // sin transición: el reposicionamiento es inmediato
            } else {
                window.clearTimeout(finishTimer);
                finishTimer = window.setTimeout(finish, 800);
            }
        };

        var requestMove = function (direction) {
            if (realMax <= 0 || step <= 0) return;
            if (animating) {
                if (queue.length < 3) queue.push(direction);
                return;
            }
            doMove(direction);
        };

        track.addEventListener('transitionend', function (event) {
            if (event.target === track && event.propertyName === 'transform') {
                finish();
            }
        });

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
            rotationTimer = window.setInterval(function () { requestMove(1); }, 4500);
        };

        // --- Botones a los lados ---
        if (previousButton) {
            previousButton.addEventListener('click', function () {
                requestMove(-1);
                startRotation();
            });
        }
        if (nextButton) {
            nextButton.addEventListener('click', function () {
                requestMove(1);
                startRotation();
            });
        }

        // --- Ocultar botones si no hay nada que mover ---
        var updateArrows = function () {
            var display = realMax > 0 ? '' : 'none';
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
            requestMove(delta < 0 ? 1 : -1);
            startRotation();
        }, { passive: true });

        // --- Recalcular al cambiar el tamaño de la pantalla ---
        var resizeTimer;
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () {
                animating = false;
                queue.length = 0;
                window.clearTimeout(finishTimer);
                measure();
                // Recolocar sobre la nueva cuadrícula dentro de la zona central.
                var p = Math.round(pos / step) * step;
                while (p > 2 * period) p -= period;
                while (p < period) p += period;
                if (p > validMax) p = validMax;
                if (p < 0) p = 0;
                pos = p;
                applyTransform(pos, false);
                updateArrows();
            }, 150);
        });

        // --- Arranque ---
        measure();
        pos = period; // primera vista (los clones del inicio son idénticos)
        applyTransform(pos, false);
        updateArrows();
        startRotation();
    });
})();
