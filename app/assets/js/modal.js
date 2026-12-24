/**
 * modal.js – barrierearmes Modal (role="dialog", Fokus-Falle, Escape).
 * Nutzung:
 *   <button data-modal-open="#info">Öffnen</button>
 *   <div class="ch-modal" id="info" hidden>…<div class="ch-modal__dialog">…</div></div>
 */
export function modalInit(root = document) {
    let lastFocus = null;

    const close = (modal) => {
        modal.hidden = true;
        document.removeEventListener('keydown', onKey, true);
        lastFocus?.focus();
    };

    function onKey(ev) {
        const modal = ev.target.closest?.('.ch-modal:not([hidden])');
        if (!modal) return;
        if (ev.key === 'Escape') {
            close(modal);
        }
        if (ev.key === 'Tab') {
            // Fokus-Falle: Tab nur innerhalb des Dialogs
            const focusables = modal.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (ev.shiftKey && document.activeElement === first) {
                ev.preventDefault();
                last.focus();
            } else if (!ev.shiftKey && document.activeElement === last) {
                ev.preventDefault();
                first.focus();
            }
        }
    }

    root.addEventListener('click', (ev) => {
        const opener = ev.target.closest('[data-modal-open]');
        if (opener) {
            const modal = document.querySelector(opener.getAttribute('data-modal-open'));
            if (modal) {
                lastFocus = opener;
                modal.hidden = false;
                modal.setAttribute('role', 'dialog');
                modal.setAttribute('aria-modal', 'true');
                modal.querySelector('.ch-modal__dialog input, .ch-modal__dialog button, .ch-modal__dialog a')?.focus();
                document.addEventListener('keydown', onKey, true);
            }
        }
        const closer = ev.target.closest('[data-modal-close]');
        if (closer) {
            const modal = closer.closest('.ch-modal');
            if (modal) close(modal);
        }
        // Klick auf dunklen Hintergrund schließt
        if (ev.target.classList?.contains('ch-modal')) {
            close(ev.target);
        }
    });
}
