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

  // Billet : le champ « autre passion » ne sert que si on choisit « Une autre… ».
  Array.prototype.forEach.call(document.querySelectorAll('select[name="passion"]'), function (choix) {
    var libre = choix.form && choix.form.querySelector('.passion-libre');
    if (!libre) { return; }
    var regler = function () { libre.hidden = choix.value !== '-1'; if (!libre.hidden && document.activeElement === choix) { libre.focus(); } };
    choix.addEventListener('change', regler);
    if (!libre.value) { regler(); } else { choix.value = '-1'; }
  });

  // Images : les grandes photos sont réduites dans le navigateur avant l'envoi (le serveur les réencode de toute façon).
  // Sans ce script, ou sur un navigateur trop ancien, l'envoi se fait tel quel.
  var COTE = 2048;
  function reduire(fichier) {
    if (!window.createImageBitmap || !/^image\/(jpeg|png|webp)$/.test(fichier.type)) { return Promise.resolve(fichier); }
    return createImageBitmap(fichier).then(function (bmp) {
      var k = Math.min(1, COTE / Math.max(bmp.width, bmp.height));
      if (k === 1 && fichier.size < 1.5e6) { return fichier; }
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * k);
      c.height = Math.round(bmp.height * k);
      var ctx = c.getContext('2d');
      if (fichier.type !== 'image/png') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height); }
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      var type = fichier.type === 'image/png' ? 'image/png' : 'image/jpeg';
      return new Promise(function (ok) {
        c.toBlob(function (b) {
          ok(b && b.size < fichier.size ? new File([b], fichier.name.replace(/\.\w+$/, '') + (type === 'image/png' ? '.png' : '.jpg'), { type: type }) : fichier);
        }, type, 0.88);
      });
    }).catch(function () { return fichier; });
  }
  function apercu(conteneur, fichier) {
    if (!window.createImageBitmap) { return; }
    createImageBitmap(fichier).then(function (bmp) {
      var c = document.createElement('canvas');
      var k = 144 / Math.min(bmp.width, bmp.height);
      c.width = 144; c.height = 144;
      c.getContext('2d').drawImage(bmp, (144 - bmp.width * k) / 2, (144 - bmp.height * k) / 2, bmp.width * k, bmp.height * k);
      c.setAttribute('role', 'img');
      c.setAttribute('aria-label', 'Aperçu de ' + fichier.name);
      conteneur.appendChild(c);
    }).catch(function () {});
  }
  Array.prototype.forEach.call(document.querySelectorAll('input[type=file][data-poids]'), function (champ) {
    var max = parseInt(champ.getAttribute('data-max') || '1', 10);
    var poids = parseInt(champ.getAttribute('data-poids'), 10);
    var zone = document.createElement('div');
    zone.className = 'apercus';
    var avis = document.createElement('p');
    avis.className = 'erreur';
    avis.hidden = true;
    champ.insertAdjacentElement('afterend', zone);
    zone.insertAdjacentElement('afterend', avis);
    var bouton = champ.form ? champ.form.querySelector('button.bouton') : null;
    champ.addEventListener('change', function () {
      zone.textContent = '';
      avis.hidden = true;
      var liste = Array.prototype.slice.call(champ.files || []);
      if (liste.length > max) {
        avis.textContent = max + ' image' + (max > 1 ? 's' : '') + ' au plus.';
        avis.hidden = false;
        champ.value = '';
        return;
      }
      if (!liste.length || !window.DataTransfer) { liste.forEach(function (f) { apercu(zone, f); }); return; }
      if (bouton) { bouton.disabled = true; }
      Promise.all(liste.map(reduire)).then(function (prets) {
        try {
          var dt = new DataTransfer();
          prets.forEach(function (f) { dt.items.add(f); });
          champ.files = dt.files;
        } catch (e) { prets = liste; }
        var lourds = prets.filter(function (f) { return f.size > poids; });
        if (lourds.length) {
          avis.textContent = 'Trop lourd pour le serveur (' + Math.floor(poids / 1048576) + ' Mo au plus par image) : ' + lourds.map(function (f) { return f.name; }).join(', ');
          avis.hidden = false;
        }
        prets.forEach(function (f) { apercu(zone, f); });
        if (bouton) { bouton.disabled = false; }
      });
    });
  });

  // Conversation privée : on arrive sur le dernier message.
  var conv = document.querySelector('.conversation:not(.extrait-conversation)');
  if (conv) { conv.scrollTop = conv.scrollHeight; }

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
