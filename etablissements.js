/**
 * Views/assets/js/etablissements.js — Module 3 : validation côté client (JavaScript)
 * Formulaires concernés : <form data-etab-form="etablissement | membre | suspension">
 * Le serveur (PHP) revalide TOUJOURS les données : ce script améliore seulement l'expérience.
 */
(function () {
    'use strict';

    var RE = {
        nomEtab: /^[\p{L}\p{N}][\p{L}\p{N}' .,\-]{2,149}$/u,
        personne: /^[\p{L}][\p{L}' \-]{1,99}$/u,
        agrement: /^[A-Z]{2,3}-[0-9]{4,6}$/,
        tel: /^[0-9]{8}$/,
        email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/
    };

    function val(form, name) {
        var el = form.elements[name];
        return el ? el.value.trim() : null;
    }

    var validators = {
        etablissement: function (form) {
            var errors = [];
            var nom = val(form, 'nom'), type = val(form, 'type'), agr = val(form, 'numero_agrement');
            var adresse = val(form, 'adresse'), ville = val(form, 'ville');
            var tel = val(form, 'telephone').replace(/\s+/g, ''), email = val(form, 'email');

            if (!RE.nomEtab.test(nom)) { errors.push("Le nom de l'établissement doit contenir 3 à 150 caractères."); }
            if (type === '') { errors.push("Choisissez un type d'établissement."); }
            if (!RE.agrement.test(agr.toUpperCase())) { errors.push("Numéro d'agrément invalide (ex : HO-12345)."); }
            if (adresse.length < 5 || adresse.length > 255) { errors.push("L'adresse doit contenir entre 5 et 255 caractères."); }
            if (ville === '') { errors.push('Choisissez une ville.'); }
            if (!RE.tel.test(tel)) { errors.push('Le téléphone doit contenir exactement 8 chiffres.'); }
            if (!RE.email.test(email)) { errors.push('Adresse e-mail invalide.'); }

            var lat = val(form, 'latitude'), lng = val(form, 'longitude');
            if (lat === null || lat === '' || lng === '') {
                errors.push("Choisissez la position de l'établissement sur la carte.");
            }
            return errors;
        },

        membre: function (form) {
            var errors = [];
            var nom = val(form, 'nom'), prenom = val(form, 'prenom'), fonction = val(form, 'fonction');
            var email = val(form, 'email'), tel = val(form, 'telephone').replace(/\s+/g, '');

            if (!RE.personne.test(prenom)) { errors.push('Prénom invalide (2 à 100 caractères, lettres uniquement).'); }
            if (!RE.personne.test(nom)) { errors.push('Nom invalide (2 à 100 caractères, lettres uniquement).'); }
            if (fonction === '') { errors.push('Choisissez une fonction.'); }
            if (!RE.email.test(email)) { errors.push('Adresse e-mail invalide.'); }
            if (tel !== '' && !RE.tel.test(tel)) { errors.push('Le téléphone, s\'il est renseigné, doit contenir 8 chiffres.'); }
            return errors;
        },

        suspension: function (form) {
            var errors = [];
            var motif = val(form, 'motif');
            if (motif.length < 10 || motif.length > 255) {
                errors.push('Le motif de suspension doit contenir entre 10 et 255 caractères.');
            }
            return errors;
        }
    };

    function showErrors(form, errors) {
        var box = form.querySelector('.js-errors');
        if (!box) { return; }
        box.textContent = '';
        errors.forEach(function (msg) {
            var line = document.createElement('div');
            line.textContent = msg; // textContent : aucune injection HTML possible
            box.appendChild(line);
        });
        box.hidden = errors.length === 0;
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-etab-form]').forEach(function (form) {
            var type = form.getAttribute('data-etab-form');

            // Numéro d'agrément saisi en majuscules automatiquement.
            var agr = form.elements.numero_agrement;
            if (agr) {
                agr.addEventListener('input', function () { agr.value = agr.value.toUpperCase(); });
            }

            form.addEventListener('submit', function (event) {
                var check = validators[type];
                var errors = check ? check(form) : [];
                showErrors(form, errors);
                if (errors.length > 0) { event.preventDefault(); }
            });
        });
    });
})();
