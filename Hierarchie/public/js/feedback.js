// Retours visuels de l'application (amélioration facultative : sans JavaScript, tout fonctionne).
//   1. Après un clic sur un bouton d'envoi : le bouton affiche « Envoi en cours… » et se
//      désactive, ce qui évite aussi le double envoi.
//   2. Confirmation avant une action grave : <form data-confirm="Question ?">.
//   3. Retour arrière du navigateur : les boutons retrouvent leur état normal.
(function () {
    'use strict';

    var BUSY_LABEL = 'Envoi en cours…';

    function submitButtons(form) {
        return form.querySelectorAll('button[type="submit"], button:not([type])');
    }

    function resetForm(form) {
        form.removeAttribute('data-submitting');

        Array.prototype.forEach.call(submitButtons(form), function (button) {
            if (button.hasAttribute('data-label')) {
                button.textContent = button.getAttribute('data-label');
                button.removeAttribute('data-label');
            }

            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        var question = form.getAttribute('data-confirm');

        if (question && !window.confirm(question)) {
            event.preventDefault();
            return;
        }

        // Seuls les envois qui modifient des données (POST) affichent l'indicateur
        if ((form.getAttribute('method') || '').toLowerCase() !== 'post') {
            return;
        }

        // Deuxième clic pendant l'envoi : ignoré
        if (form.getAttribute('data-submitting') === '1') {
            event.preventDefault();
            return;
        }

        form.setAttribute('data-submitting', '1');

        var buttons = submitButtons(form);

        Array.prototype.forEach.call(buttons, function (button) {
            button.setAttribute('data-label', button.textContent);
            button.textContent = BUSY_LABEL;
            button.setAttribute('aria-busy', 'true');
        });

        // Désactivation juste après le départ du formulaire (sinon le navigateur pourrait l'ignorer)
        setTimeout(function () {
            Array.prototype.forEach.call(buttons, function (button) {
                button.disabled = true;
            });
        }, 0);
    });

    // Retour arrière : la page peut revenir du cache du navigateur avec des boutons bloqués
    window.addEventListener('pageshow', function () {
        Array.prototype.forEach.call(document.querySelectorAll('form[data-submitting]'), resetForm);
    });
})();