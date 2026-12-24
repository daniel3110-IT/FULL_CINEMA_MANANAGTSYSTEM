/**
 * menu.js – Ein-/Ausklappbare Hauptnavigation (mobil).
 * - Button [data-menu-toggle] schaltet [data-menu-liste] um
 * - aria-expanded bleibt synchron
 * - Escape und Klick außerhalb schließen das Menü
 * Eigenbau ohne jQuery/Bundler (ES-Modul).
 */
export function menuInit(root = document) {
    const button = root.querySelector('[data-menu-toggle]');
    const liste = root.querySelector('[data-menu-liste]');
    if (!button || !liste) return;

    const setOpen = (open) => {
        liste.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', String(open));
    };

    button.addEventListener('click', () => {
        setOpen(!liste.classList.contains('is-open'));
    });

    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape') setOpen(false);
    });

    document.addEventListener('click', (ev) => {
        if (!liste.classList.contains('is-open')) return;
        if (!liste.contains(ev.target) && ev.target !== button && !button.contains(ev.target)) {
            setOpen(false);
        }
    });
}
