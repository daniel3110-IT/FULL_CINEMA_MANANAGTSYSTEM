/**
 * toast.js – kleine, flüchtige Meldungen unten rechts.
 * Nutzung: import { toast } from './toast.js'; toast('Gespeichert', 'success')
 */
let area = null;

function areaElement() {
    if (!area) {
        area = document.createElement('div');
        area.className = 'ch-toast-area';
        area.setAttribute('aria-live', 'polite');
        document.body.appendChild(area);
    }
    return area;
}

export function toast(message, type = 'info', timeout = 4000) {
    const el = document.createElement('div');
    el.className = 'ch-toast' + (type === 'success' ? ' ch-toast--success' : type === 'error' ? ' ch-toast--error' : '');
    el.setAttribute('role', 'status');
    el.textContent = message;
    areaElement().appendChild(el);
    setTimeout(() => el.remove(), timeout);
}
