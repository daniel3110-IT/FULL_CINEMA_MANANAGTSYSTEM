/**
 * validate.js – client-seitige Formularprüfung (Spiegel der Server-Regeln).
 * Dient nur der sofortigen Rückmeldung; die verbindliche Prüfung erfolgt
 * immer server-seitig (Prepared Statements + Validierung in den Seiten).
 *
 * Nutzung: <form data-validate> mit Feldern, die required/minlength/type
 * setzen. Fehlermeldungen erscheinen unter dem Feld (.ch-form__fehler).
 */
export function validateInit(root = document) {
    root.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            let firstInvalid = null;

            form.querySelectorAll('.ch-field').forEach((field) => {
                const input = field.querySelector('input, textarea, select');
                const existing = field.querySelector('.ch-form__fehler');
                if (existing) existing.remove();
                if (!input) return;

                const message = checkInput(input);
                input.classList.toggle('is-invalid', message !== null);
                if (message !== null) {
                    const p = document.createElement('p');
                    p.className = 'ch-form__fehler';
                    p.id = input.id + '-fehler';
                    p.textContent = message;
                    p.setAttribute('role', 'alert');
                    input.setAttribute('aria-describedby', p.id);
                    field.appendChild(p);
                    firstInvalid ??= input;
                }
            });

            if (firstInvalid !== null) {
                ev.preventDefault();
                firstInvalid.focus();
            }
        });
    });
}

/** Gibt eine Fehlermeldung zurück oder null, wenn das Feld ok ist. */
function checkInput(input) {
    const value = input.value.trim();

    if (input.required && value === '') {
        return 'Bitte dieses Feld ausfüllen.';
    }
    if (input.type === 'email' && value !== '' && !input.checkValidity()) {
        return 'Bitte eine gültige E-Mail-Adresse angeben.';
    }
    const min = parseInt(input.getAttribute('minlength') || '0', 10);
    if (min > 0 && value !== '' && value.length < min) {
        return `Mindestens ${min} Zeichen.`;
    }
    if (input.type === 'password' && input.name.startsWith('passwort')
        && value !== '' && value.length < 10 && input.name !== 'passwort_alt') {
        return 'Das Passwort muss mindestens 10 Zeichen lang sein.';
    }
    return null;
}
