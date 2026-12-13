/* L'Agora : petits conforts. Tout fonctionne sans ce script. */
(function () {
  'use strict';

  // « Répondre » sous un message : vise ce message sans recharger la page.
  var formulaire = document.querySelector('#repondre form');
  if (formulaire) {
    var cible = formulaire.querySelector('input[name="reponse_a"]');
    var bandeau = formulaire.querySelector('.cible-reponse');
    var zone = formulaire.querySelector('textarea');
    document.addEventListener('click', function (ev) {
      var lien = ev.target.closest ? ev.target.closest('[data-repondre]') : null;
      if (lien && cible && bandeau) {
        ev.preventDefault();
        cible.value = lien.getAttribute('data-repondre');
        bandeau.querySelector('span').textContent = '#' + cible.value + ' de ' + lien.getAttribute('data-pseudo');
        bandeau.hidden = false;
        document.getElementById('repondre').scrollIntoView({ block: 'start' });
        if (zone) { zone.focus(); }
        return;
      }
      var annuler = ev.target.closest ? ev.target.closest('[data-annuler-reponse]') : null;
      if (annuler && cible && bandeau) {
        ev.preventDefault();
        cible.value = '0';
        bandeau.hidden = true;
      }
    });
  }

  // Brouillons : un message en cours d'écriture survit à une page fermée par erreur.
  Array.prototype.forEach.call(document.querySelectorAll('form[data-brouillon]'), function (f) {
    var zone = f.querySelector('textarea');
    if (!zone) { return; }
    var cle = 'agora-brouillon-' + f.getAttribute('data-brouillon');
    try {
      var garde = window.localStorage.getItem(cle);
      if (garde && !zone.value) { zone.value = garde; }
      zone.addEventListener('input', function () {
        try { window.localStorage.setItem(cle, zone.value); } catch (e) { /* stockage refusé : tant pis */ }
      });
      f.addEventListener('submit', function () {
        try { window.localStorage.removeItem(cle); } catch (e) { /* idem */ }
      });
    } catch (e) { /* pas de stockage local ici */ }
  });
})();
