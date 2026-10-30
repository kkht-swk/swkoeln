document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-newsletter-form]').forEach(form => {
        const button = form.querySelector('button[type="submit"]');
        const label = form.querySelector('[data-newsletter-button-label]');
        const verification = form.querySelector('[data-newsletter-verification]');
        const status = form.querySelector('[data-newsletter-status]');
        let widget;

        if (!window.customElements || !customElements.get('altcha-widget')) {
            status.textContent = 'Die Sicherheitsprüfung konnte nicht geladen werden. Bitte die Seite neu laden.';
            return;
        }
        button.disabled = false;
        status.textContent = '';

        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.classList.add('was-validated');
                form.reportValidity();
                return;
            }

            if (!widget) {
                event.preventDefault();
                verification.hidden = false;
                widget = document.createElement('altcha-widget');
                widget.setAttribute('challenge', verification.dataset.challengeUrl);
                widget.setAttribute('language', 'de');
                widget.setAttribute('name', 'altcha');
                widget.addEventListener('statechange', event => {
                    button.disabled = event.detail.state !== 'verified';
                    status.textContent = event.detail.state === 'verified'
                        ? 'Sicherheitsprüfung abgeschlossen. Jetzt die Anmeldung absenden.'
                        : 'Bitte die Sicherheitsprüfung abschließen.';
                });
                button.disabled = true;
                label.textContent = 'Jetzt anmelden';
                verification.appendChild(widget);
                status.textContent = 'Bitte die Sicherheitsprüfung abschließen.';
                verification.scrollIntoView({ block: 'nearest' });
            } else if (widget.getState() !== 'verified') {
                event.preventDefault();
                status.textContent = 'Bitte die Sicherheitsprüfung erneut abschließen.';
            } else {
                button.disabled = true;
                status.textContent = 'Anmeldung wird gesendet …';
            }
        });
    });
});
