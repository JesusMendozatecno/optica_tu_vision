/**
 * Ventanas modales promocionales (mínimo 1, máximo 3 activas).
 *
 * main.js abre la primera ventana al cargar la página; cuando el visitante
 * la cierra, este script abre la siguiente que aún no se haya visto en esta
 * sesión, y así hasta agotar las activas. Cada ventana se recuerda por su
 * propio identificador en sessionStorage.
 *
 * Las ventanas no tienen botones ni enlaces (solo la X de cerrar) y no
 * generan scrollbar: el CSS (promo-modal.css) se encarga de que toda la
 * ventana con su imagen de fondo quepa en pantalla.
 */
(function () {
    'use strict';

    var dialogs = Array.prototype.slice.call(document.querySelectorAll('dialog[data-promo-modal]'));
    if (!dialogs.length) return;

    var GLOBAL_SEEN_KEY = 'optica-home-promo-seen'; // la que usa main.js

    function seenKey(dialog) {
        return 'optica-promo-seen-' + (dialog.id || '0');
    }

    function isSeen(dialog) {
        try {
            return sessionStorage.getItem(seenKey(dialog)) === '1';
        } catch (error) {
            return false;
        }
    }

    function markSeen(dialog) {
        try {
            sessionStorage.setItem(seenKey(dialog), '1');
        } catch (error) {
            /* sin sessionStorage: se vuelve a mostrar en la próxima visita */
        }
    }

    function anyOpen() {
        return dialogs.some(function (dialog) { return dialog.open; });
    }

    // Abre la primera ventana activa que aún no se haya visto.
    function openFirstUnseen() {
        for (var i = 0; i < dialogs.length; i++) {
            if (!isSeen(dialogs[i])) {
                dialogs[i].showModal();
                return true;
            }
        }
        return false;
    }

    // Al cerrar una ventana, muestra la siguiente pendiente.
    function openNextAfter(closed) {
        var index = dialogs.indexOf(closed);
        for (var i = index + 1; i < dialogs.length; i++) {
            if (!isSeen(dialogs[i])) {
                window.setTimeout(function (dialog) {
                    return function () {
                        if (!anyOpen() && !dialog.open && !isSeen(dialog)) {
                            dialog.showModal();
                        }
                    };
                }(dialogs[i]), 220);
                return;
            }
        }
    }

    dialogs.forEach(function (dialog) {
        // X de cerrar
        var closeButton = dialog.querySelector('[data-promo-close]');
        if (closeButton) {
            closeButton.addEventListener('click', function () { dialog.close(); });
        }

        // Clic fuera del contenido (sobre el fondo del propio dialog)
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });

        // Al mostrarse: registrar la ventana como vista en esta sesión.
        // Al cerrarse: continuar con la siguiente ventana pendiente.
        // (Se usa el evento "toggle", que salta al cambiar el estado open,
        // y "close" como respaldo; openNextAfter está protegido para que
        // no se abra dos veces aunque ambos eventos se disparen.)
        dialog.addEventListener('toggle', function () {
            markSeen(dialog);
            if (!dialog.open) openNextAfter(dialog);
        });

        dialog.addEventListener('close', function () {
            markSeen(dialog);
            openNextAfter(dialog);
        });
    });

    // Si main.js no abrió ninguna (ya vista la promoción global de la sesión),
    // continuar con la primera pendiente después de recargar la página.
    window.addEventListener('load', function () {
        window.setTimeout(function () {
            if (anyOpen()) return;

            var globalSeen = false;
            try {
                globalSeen = sessionStorage.getItem(GLOBAL_SEEN_KEY) === '1';
            } catch (error) {
                return;
            }
            if (!globalSeen) return; // main.js se encarga de abrir la primera

            openFirstUnseen();
        }, 150);
    });
})();
