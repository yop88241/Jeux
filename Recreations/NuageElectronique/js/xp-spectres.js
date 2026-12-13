/* Instrument : spectres d'émission et d'absorption, Soleil, échantillons mystères. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Spectres' }, ctx, st, sale = true;
  var A = 380, B = 760;
  var LAMPES = ['H', 'He', 'Ne', 'Hg', 'Li', 'Na', 'K'];
  var NOMS = { H: 'Hydrogène', He: 'Hélium', Ne: 'Néon', Hg: 'Mercure', Li: 'Lithium', Na: 'Sodium', K: 'Potassium' };
  var ZALC = { Li: 3, Na: 11, K: 19 };

  /* Raies d'émission visibles d'une lampe : [nm dans l'air, intensité 0–1, source]. */
  function emission(l) {
    if (l === 'H') {
      var out = []; for (var n = 3; n <= 7; n++) out.push([P.nmAir(P.HC / (P.ryM(1, 'H') * (0.25 - 1 / (n * n)))), [1, 0.6, 0.35, 0.25, 0.15][n - 3]]);
      return out;
    }
    if (ZALC[l]) {
      var fond = Object.keys(P.ALC[ZALC[l]].niv)[0];
      return P.raiesAlcalin(ZALC[l]).filter(function (r) { return r.nm > 300; }).map(function (r) { return [r.nm, r.bas === fond ? 1 : 0.45]; });
    }
    var L = D.LAMPES[l].raies, mx = Math.max.apply(null, L.map(function (r) { return r[1]; }));
    return L.map(function (r) { return [r[0], Math.max(0.12, Math.log10(1 + r[1]) / Math.log10(1 + mx))]; });
  }
  /* Raies d'absorption d'un gaz froid : seules celles qui partent du niveau fondamental. */
  function absorption(l) {
    if (ZALC[l]) { var fond = Object.keys(P.ALC[ZALC[l]].niv)[0]; return P.raiesAlcalin(ZALC[l]).filter(function (r) { return r.bas === fond; }).map(function (r) { return [r.nm, 1]; }); }
    if (l === 'Hg') return [[D.LAMPES.Hg.raies[0][0], 1]];
    return [];
  }
  var ECLIPSE = function () { return [[P.nmAir(P.HC / (P.ryM(1, 'H') * 5 / 36)), 1], [587.562, 0.8], [P.nmAir(P.HC / (P.ryM(1, 'H') * 3 / 16)), 0.5], [P.nmAir(P.HC / (P.ryM(1, 'H') * 21 / 100)), 0.3]]; };

  function etat() {
    var s = ctx.S.xp.spec;
    if (!s) s = ctx.S.xp.spec = { mode: 'emission', lampe: 'Na', comp: '', myst: '', reussis: 0, essais: 0, ident: {} };
    return s;
  }
  function nouveauMystere() { var l; do { l = LAMPES[Math.floor(Math.random() * LAMPES.length)]; } while (l === st.myst); st.myst = l; st.comp = ''; }
  X.monte = function (c) {
    ctx = c; st = etat();
    if (!st.myst) nouveauMystere();
    c.centre.innerHTML = '<div class="xp-tete"><h2 id="sp-titre"></h2><p id="sp-sous"></p></div><canvas id="sp-vue" class="xp-scene"></canvas><div id="sp-liste" class="bilan"></div>';
    c.droite.innerHTML = '<div class="liste-choix" id="sp-modes"></div><div id="sp-cmd"></div><div id="sp-texte" class="bilan"></div>';
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.mode) st.mode = b.dataset.mode;
      else if (b.dataset.lampe) st.lampe = b.dataset.lampe;
      else if (b.dataset.comp !== undefined) { st.comp = b.dataset.comp; compare(); }
      else if (b.dataset.devine) devine(b.dataset.devine);
      else if (b.id === 'sp-autre') nouveauMystere();
      else return;
      sale = true; ctx.sauve(true);
      ctx.evt({ t: 'spectre', mode: st.mode, lampe: st.lampe, comp: st.comp });
    });
    sale = true;
  };
  X.demonte = function () {};
  function compare() {
    if (st.mode === 'soleil' && st.comp) {
      var lam = emission(st.comp), n = 0;
      D.FRAUNHOFER.forEach(function (f) { if (lam.some(function (r) { return Math.abs(r[0] - f[2]) < 0.06; })) { if (!st.ident[f[0]]) n++; st.ident[f[0]] = st.comp; } });
      if (n) ctx.annonce(n + (n > 1 ? ' raies solaires identifiées.' : ' raie solaire identifiée.'), 'gain');
      ctx.evt({ t: 'soleil', ident: Object.keys(st.ident).length, ids: st.ident });
    }
    if (st.mode === 'eclipse' && st.comp) ctx.evt({ t: 'eclipse', comp: st.comp });
  }
  function devine(l) {
    st.essais++;
    var ok = l === st.myst;
    if (ok) { st.reussis++; ctx.annonce('Exact : c’était ' + NOMS[l].toLowerCase() + '.', 'gain'); nouveauMystere(); }
    else ctx.refus('Ce n’est pas ' + NOMS[l].toLowerCase() + '. Compare les raies avec une lampe.');
    ctx.evt({ t: 'mystere', ok: ok, reussis: st.reussis });
  }
  X.image = function () {
    if (!sale) return; sale = false;
    var modes = [['emission', 'Lampes : spectres d’émission'], ['absorption', 'Gaz froid : spectres d’absorption'], ['soleil', 'Spectre du Soleil'], ['eclipse', 'Éclipse de 1868'], ['mystere', 'Échantillon mystère']];
    ctx.droite.querySelector('#sp-modes').innerHTML = modes.map(function (m) { return '<button type="button" data-mode="' + m[0] + '" aria-pressed="' + (m[0] === st.mode) + '">' + m[1] + '</button>'; }).join('');
    var cmd = '', tx = '', haut = [], bas = [], titre, sous, typeHaut = 'emission';
    function boutonsLampes(attr, actif, vide) {
      return '<div class="choix lampes" role="group">' + (vide ? '<button type="button" data-' + attr + '="" aria-pressed="' + (!actif) + '">aucune</button>' : '') +
        LAMPES.map(function (l) { return '<button type="button" data-' + attr + '="' + l + '" aria-pressed="' + (l === actif) + '">' + l + '</button>'; }).join('') + '</div>';
    }
    if (st.mode === 'emission' || st.mode === 'absorption') {
      cmd = '<h3>Gaz</h3>' + boutonsLampes('lampe', st.lampe);
      if (st.mode === 'emission') { titre = 'Lampe à ' + NOMS[st.lampe].toLowerCase(); sous = 'Le gaz chaud, excité par une décharge, émet des raies brillantes.'; haut = emission(st.lampe); }
      else {
        titre = 'Lumière blanche à travers du ' + NOMS[st.lampe].toLowerCase() + ' froid'; sous = 'Les atomes au repos n’absorbent que les raies qui partent de leur niveau fondamental.'; haut = absorption(st.lampe); typeHaut = 'absorption'; bas = emission(st.lampe);
        if (!haut.length) tx += '<p class="note">' + (st.lampe === 'H' ? 'L’hydrogène froid n’absorbe aucune raie visible : les raies de Balmer partent du niveau n = 2, vide au repos. Ses raies d’absorption (série de Lyman) sont dans l’ultraviolet. Dans une étoile chaude, n = 2 est peuplé : les raies de Balmer apparaissent en absorption.' : 'Ce gaz froid n’absorbe aucune raie visible : ses raies de résonance sont dans l’ultraviolet.') + '</p>';
        else if (st.lampe === 'Hg') tx += '<p class="note">Le mercure froid absorbe à 253,65 nm, dans l’ultraviolet, hors de cette fenêtre.</p>';
      }
    } else if (st.mode === 'soleil') {
      titre = 'Spectre du Soleil'; sous = 'Fraunhofer compte des centaines de raies sombres ; on les identifie en les comparant aux lampes.';
      haut = D.FRAUNHOFER.map(function (f) { return [f[2], 1, f[0]]; }); typeHaut = 'absorption';
      cmd = '<h3>Lampe de comparaison</h3>' + boutonsLampes('comp', st.comp, true);
      if (st.comp) bas = emission(st.comp);
    } else if (st.mode === 'eclipse') {
      titre = 'Protubérance solaire, 18 août 1868'; sous = 'Pendant une éclipse totale, le bord du Soleil montre des raies brillantes. Une raie jaune intrigue les astronomes.';
      haut = ECLIPSE(); cmd = '<h3>Lampe de comparaison</h3>' + boutonsLampes('comp', st.comp, true); if (st.comp) bas = emission(st.comp);
    } else {
      titre = 'Échantillon mystère'; sous = 'Identifie le gaz de cette lampe en comparant ses raies à celles des lampes connues.';
      haut = emission(st.myst); cmd = '<h3>Lampe de comparaison</h3>' + boutonsLampes('comp', st.comp, true) + '<h3>Ta réponse</h3><div class="choix lampes" role="group">' +
        LAMPES.map(function (l) { return '<button type="button" data-devine="' + l + '">' + l + '</button>'; }).join('') + '</div><button type="button" class="bouton discret" id="sp-autre">Autre échantillon</button>';
      if (st.comp) bas = emission(st.comp);
      tx += '<p class="calcul">Réussis : ' + st.reussis + ' sur ' + st.essais + ' essais</p>';
    }
    ctx.centre.querySelector('#sp-titre').textContent = titre;
    ctx.centre.querySelector('#sp-sous').textContent = sous;
    ctx.droite.querySelector('#sp-cmd').innerHTML = cmd;
    dessine(haut, typeHaut, bas);
    var liste = haut.filter(function (r) { return r[0] >= A && r[0] <= B; }).sort(function (a, b) { return a[0] - b[0]; });
    if (st.mode === 'soleil') {
      ctx.centre.querySelector('#sp-liste').innerHTML = '<div class="tab-cadre"><table><thead><tr><th>Raie</th><th>λ (nm)</th><th>Élément</th></tr></thead><tbody>' + D.FRAUNHOFER.map(function (f) {
        var id = st.ident[f[0]];
        return '<tr' + (id ? ' class="actif"' : '') + '><td>' + O.h(f[0]) + '</td><td>' + O.fr(f[2], 3) + '</td><td>' + (id ? O.h(f[1]) + ' (comparaison : ' + id + ')' : '?') + '</td></tr>';
      }).join('') + '</tbody></table></div><p class="note">Raies identifiées : ' + Object.keys(st.ident).length + ' sur ' + D.FRAUNHOFER.length + '. Celles du fer, du magnésium et du calcium ionisé n’ont pas de lampe ici ; A, B et a viennent de l’oxygène de l’atmosphère terrestre. Source : ' + O.lien('fraunhofer') + '.</p>';
    } else {
      ctx.centre.querySelector('#sp-liste').innerHTML = st.mode === 'mystere' ? '' : '<p class="calcul">' + (liste.length ? liste.map(function (r) { return O.fr(r[0], 2); }).join(' · ') + ' nm (air)' : 'aucune raie entre 380 et 760 nm') + '</p>';
    }
    if (st.mode === 'eclipse') tx += '<p class="note">La raie jaune est à 587,56 nm. Les raies D du sodium sont à 589,00 et 589,59 nm. En 1868, Janssen puis Lockyer l’observent ; Lockyer l’attribue à un élément inconnu sur Terre, l’hélium. Ramsay isole l’hélium sur Terre en 1895 (' + O.lien('helium') + ').</p>';
    tx += '<p class="note">Lampes He, Ne, Hg : ' + O.lien('lampes') + ' ' + O.src('mesure') + '. H : calcul exact. Li, Na, K : niveaux mesurés du NIST. Intensités indicatives ' + O.src('illustratif') + '. Lois de Kirchhoff : ' + O.lien('kirchhoff') + '.</p>';
    ctx.droite.querySelector('#sp-texte').innerHTML = tx;
  }
  function dessine(haut, typeHaut, bas) {
    var c = ctx.centre.querySelector('#sp-vue'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, m = 14, bh = (h - 70) / 2;
    function X_(nm) { return m + (w - 2 * m) * (nm - A) / (B - A); }
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    function bande(y, lignes, type, titre) {
      if (type === 'absorption') {
        for (var x = 0; x < w - 2 * m; x++) { g.fillStyle = P.couleur(A + (B - A) * x / (w - 2 * m)); g.fillRect(m + x, y, 1, bh); }
        lignes.forEach(function (r) { if (r[0] < A || r[0] > B) return; g.fillStyle = 'rgba(9,12,13,' + (0.55 + 0.45 * r[1]).toFixed(2) + ')'; g.fillRect(X_(r[0]) - 1.2, y, 2.4, bh); });
      } else {
        g.fillStyle = '#000'; g.fillRect(m, y, w - 2 * m, bh);
        lignes.forEach(function (r) { if (r[0] < A || r[0] > B) return; var col = P.couleur(r[0]); g.globalAlpha = 0.35 + 0.65 * r[1]; g.shadowColor = col; g.shadowBlur = 8; g.fillStyle = col; g.fillRect(X_(r[0]) - 1.2, y, 2.4, bh); g.shadowBlur = 0; g.globalAlpha = 1; });
      }
      g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.textAlign = 'left'; g.fillText(titre, m, y - 6);
    }
    bande(22, haut, typeHaut, st.mode === 'mystere' ? 'échantillon inconnu' : st.mode === 'soleil' ? 'Soleil' : st.mode === 'eclipse' ? 'protubérance' : (typeHaut === 'absorption' ? 'lumière transmise' : 'émission'));
    if (bas.length || st.mode === 'absorption') bande(42 + bh, bas, 'emission', st.mode === 'absorption' ? 'le même gaz, chaud : émission' : 'lampe de comparaison : ' + (NOMS[st.comp] || '').toLowerCase());
    g.font = '10px ' + S.police; g.textAlign = 'center';
    for (var t = 400; t <= 750; t += 50) { g.fillStyle = S.craie2; g.fillText(t + ' nm', X_(t), h - 8); }
  }
  root.Instruments.spectres = X;
})(window);
