/* Instrument : tableau périodique (Z = 1 à 36) et ionisations successives. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Tableau' }, ctx, st, sale = true;

  /* Position (période, groupe) des 36 premiers éléments. */
  function place(Z) {
    if (Z === 1) return [1, 1]; if (Z === 2) return [1, 18];
    if (Z <= 10) return [2, Z <= 4 ? Z - 2 : Z + 8];
    if (Z <= 18) return [3, Z <= 12 ? Z - 10 : Z];
    return [4, Z - 18];
  }
  function eiSlater(Z) {
    if (Z > P.ZATOME) return null;
    return P.energie(Z, P.fondamental(Z - 1)).E - P.energie(Z, P.fondamental(Z)).E;
  }
  var PROPS = {
    ei: { nom: 'Énergie d’ionisation', unite: 'eV', src: 'mesure', val: function (Z) { return P.EL[Z].ei; }, f: function (v) { return O.fr(v, 2); }, sources: ['nistIE'] },
    eis: { nom: 'Énergie d’ionisation selon Slater', unite: 'eV', src: 'slater', val: eiSlater, f: function (v) { return O.fr(v, 2); }, sources: ['slater'] },
    eil: { nom: 'Énergie d’ionisation selon le calcul LDA', unite: 'eV', src: 'lda', val: function (Z) { return Z === 1 ? null : D.EI_LDA[Z]; }, f: function (v) { return O.fr(v, 2); }, sources: ['ks', 'pz'] },
    chi: { nom: 'Électronégativité de Pauling', unite: '', src: 'mesure', val: function (Z) { return D.CHI[Z]; }, f: function (v) { return O.fr(v, 2); }, sources: ['chi', 'pauling'] },
    remp: { nom: 'Rayon atomique empirique', unite: 'pm', src: 'mesure', val: function (Z) { return D.R_EMP[Z]; }, f: function (v) { return v; }, sources: ['rayons'] },
    rcalc: { nom: 'Rayon atomique calculé (Clementi, 1967)', unite: 'pm', src: 'modele', val: function (Z) { return D.R_CALC[Z]; }, f: function (v) { return v; }, sources: ['rayons'] },
    ka: { nom: 'Énergie de la raie Kα1', unite: 'eV', src: 'mesure', val: function (Z) { return D.KA1[Z] || null; }, f: function (v) { return v >= 1000 ? O.fr(v / 1000, 2) + 'k' : O.fr(v, 0); }, sources: ['xdb'] },
    celib: { nom: 'Électrons célibataires', unite: '', src: 'mesure', val: function (Z) { var t = P.lireTerme(P.EL[Z].terme); return Math.round(2 * t.S); }, f: function (v) { return v; }, sources: ['nistIE', 'hund'] }
  };

  function etat() {
    var s = ctx.S.xp.tab;
    if (!s) s = ctx.S.xp.tab = { prop: 'ei', Z: 11, succ: 0 };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat();
    c.centre.innerHTML =
      '<div class="xp-tete"><h2 id="tb-titre"></h2><p id="tb-sous"></p></div>' +
      '<div class="tp-cadre"><div class="tp" id="tb-grille"></div></div>' +
      '<div class="xp-graphe"><div class="spectre-tete"><h3 id="tb-gt"></h3><span id="tb-gs"></span></div><canvas id="tb-courbe"></canvas></div>';
    c.droite.innerHTML =
      '<h3>Propriété affichée</h3><div class="liste-choix" id="tb-props"></div>' +
      '<h3>Ionisations successives</h3><div class="choix" role="group" aria-label="Élément" id="tb-succ"></div>' +
      '<div id="tb-fiche" class="bilan"></div>';
    c.centre.addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-z]'); if (!b) return;
      st.Z = +b.dataset.z; sale = true; ctx.sauve(true); ctx.evt({ t: 'tabZ', Z: st.Z });
    });
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.prop) { st.prop = b.dataset.prop; st.succ = 0; ctx.evt({ t: 'tab', prop: st.prop }); }
      else if (b.dataset.succ !== undefined) { st.succ = +b.dataset.succ; if (st.succ) ctx.evt({ t: 'succ', Z: st.succ }); }
      else return;
      sale = true; ctx.sauve(true);
    });
    sale = true;
    ctx.evt({ t: 'tab', prop: st.prop });
  };
  X.demonte = function () {};

  X.image = function () {
    if (!sale) return; sale = false;
    var pr = PROPS[st.prop], vals = [], Z;
    for (Z = 1; Z <= 36; Z++) { var v = pr.val(Z); if (v !== null && v !== undefined) vals.push(v); }
    var mn = Math.min.apply(null, vals), mx = Math.max.apply(null, vals);
    ctx.centre.querySelector('#tb-titre').textContent = pr.nom + (pr.unite ? ' (' + pr.unite + ')' : '');
    ctx.centre.querySelector('#tb-sous').innerHTML = 'Données : ' + pr.sources.map(O.lien).join(', ') + '. ' + O.src(pr.src);
    var html = '';
    for (Z = 1; Z <= 36; Z++) {
      var pl = place(Z), v2 = pr.val(Z), t = v2 === null || v2 === undefined ? null : (v2 - mn) / (mx - mn || 1);
      var fond = t === null ? 'var(--ardoise-2)' : O.rampe(t), clair = t !== null && t > 0.55;
      html += '<button type="button" data-z="' + Z + '" class="tp-case' + (Z === st.Z ? ' actuel' : '') + (clair ? ' clair' : '') + '" style="grid-row:' + pl[0] + ';grid-column:' + pl[1] + ';background:' + fond + '" aria-label="' + P.EL[Z].nom + '">' +
        '<small>' + Z + '</small><b>' + P.EL[Z].s + '</b><em>' + (t === null ? '—' : pr.f(v2)) + '</em></button>';
    }
    ctx.centre.querySelector('#tb-grille').innerHTML = html;
    ctx.droite.querySelector('#tb-props').innerHTML = Object.keys(PROPS).map(function (k) {
      return '<button type="button" data-prop="' + k + '" aria-pressed="' + (k === st.prop && !st.succ) + '">' + PROPS[k].nom + '</button>';
    }).join('');
    ctx.droite.querySelector('#tb-succ').innerHTML = [[0, 'aucun'], [11, 'Na'], [12, 'Mg'], [13, 'Al'], [14, 'Si']].map(function (x) {
      return '<button type="button" data-succ="' + x[0] + '" aria-pressed="' + (x[0] === st.succ) + '">' + x[1] + '</button>';
    }).join('');
    if (st.succ) courbeSucc(); else courbe(pr);
    fiche();
  };

  function axes(g, w, h, gx, gy, gw, gh, ymin, ymax, log, S) {
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.textAlign = 'right';
    var ticks = log ? [0, 1, 2, 3, 4].filter(function (e) { return e >= ymin && e <= ymax; }) : O.reglette(ymin, ymax, 4);
    ticks.forEach(function (t) {
      var y = gy + gh - gh * (t - ymin) / (ymax - ymin);
      g.fillStyle = 'rgba(237,234,224,0.1)'; g.fillRect(gx, y, gw, 1);
      g.fillStyle = S.craie2; g.fillText(log ? (t === 0 ? '1' : '10' + P.exposant(t)) : O.fr(t, t % 1 ? 1 : 0), gx - 5, y + 3);
    });
  }
  function courbe(pr) {
    var c = ctx.centre.querySelector('#tb-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 40, gy = 10, gw = w - gx - 10, gh = h - gy - 24;
    ctx.centre.querySelector('#tb-gt').textContent = pr.nom + ' en fonction de Z';
    ctx.centre.querySelector('#tb-gs').textContent = 'les gaz nobles sont marqués d’un trait';
    var pts = []; for (var Z = 1; Z <= 36; Z++) { var v = pr.val(Z); if (v !== null && v !== undefined) pts.push([Z, v]); }
    var vs = pts.map(function (q) { return q[1]; }), mn = Math.min.apply(null, vs), mx = Math.max.apply(null, vs);
    var log = st.prop === 'ka', y0 = log ? Math.floor(Math.log10(mn)) : 0, y1 = log ? Math.ceil(Math.log10(mx)) : mx * 1.08;
    axes(g, w, h, gx, gy, gw, gh, y0, y1, log, S);
    function X_(z) { return gx + gw * (z - 0.5) / 36; }
    function Y_(v) { return gy + gh - gh * ((log ? Math.log10(v) : v) - y0) / (y1 - y0); }
    [2, 10, 18, 36].forEach(function (z) { g.fillStyle = 'rgba(242,194,75,0.25)'; g.fillRect(X_(z), gy, 1, gh); });
    g.textAlign = 'center'; g.fillStyle = S.craie2;
    [1, 10, 20, 30, 36].forEach(function (z) { g.fillText('Z = ' + z, X_(z), gy + gh + 14); });
    g.beginPath(); var debut = true, prec = 0;
    pts.forEach(function (q) { if (!debut && q[0] !== prec + 1) debut = true; if (debut) { g.moveTo(X_(q[0]), Y_(q[1])); debut = false; } else g.lineTo(X_(q[0]), Y_(q[1])); prec = q[0]; });
    g.strokeStyle = S.t1; g.lineWidth = 1.5; g.stroke();
    pts.forEach(function (q) {
      g.fillStyle = q[0] === st.Z ? S.sodium : S.t1; g.beginPath(); g.arc(X_(q[0]), Y_(q[1]), q[0] === st.Z ? 4.5 : 2.5, 0, 2 * Math.PI); g.fill();
    });
    if (st.prop === 'eis' || st.prop === 'eil') {
      g.beginPath(); debut = true;
      for (Z = st.prop === 'eil' ? 2 : 1; Z <= (st.prop === 'eis' ? 20 : 36); Z++) { var m = P.EL[Z].ei; if (debut) { g.moveTo(X_(Z), Y_(m)); debut = false; } else g.lineTo(X_(Z), Y_(m)); }
      g.strokeStyle = S.craie2; g.setLineDash([4, 3]); g.stroke(); g.setLineDash([]);
      g.fillStyle = S.craie2; g.textAlign = 'left'; g.fillText('pointillés : mesure NIST', gx + 6, gy + 10);
    }
  }
  function courbeSucc() {
    var c = ctx.centre.querySelector('#tb-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 40, gy = 10, gw = w - gx - 10, gh = h - gy - 24;
    var L = D.EI_SUCC[st.succ], n = L.length;
    ctx.centre.querySelector('#tb-gt').textContent = 'Ionisations successives de ' + P.EL[st.succ].nom.toLowerCase();
    ctx.centre.querySelector('#tb-gs').textContent = 'barres claires : valeurs calculées ou semi-empiriques du NIST';
    axes(g, w, h, gx, gy, gw, gh, 0, 4, true, S);
    var bw = gw / n, fond = P.fondamental(st.succ), sautes = 0;
    for (var k = 0; k < n; k++) {
      var v = L[k][0], hh = gh * Math.log10(v) / 4, x = gx + k * bw;
      /* électron retiré à l'étape k : le plus externe de l'ion */
      var o = P.fondamental(st.succ - k), ext = null; P.ORDRE.forEach(function (id) { if (o[id] > 0) ext = id; });
      var saut = k > 0 && v / L[k - 1][0] > 2.5;
      g.fillStyle = L[k][1] ? 'rgba(116,220,192,0.45)' : S.t1;
      if (saut) { g.fillStyle = L[k][1] ? 'rgba(242,194,75,0.5)' : S.sodium; sautes++; }
      g.fillRect(x + 3, gy + gh - hh, bw - 6, hh);
      g.fillStyle = S.craie2; g.font = '10px ' + S.police; g.textAlign = 'center';
      g.fillText((k + 1) + (k ? 'ᵉ' : 'ʳᵉ'), x + bw / 2, gy + gh + 13);
      g.fillStyle = S.craie; g.fillText(ext, x + bw / 2, gy + gh - hh - 4);
    }
    void fond; void sautes;
  }

  function fiche() {
    var Z = st.Z, e = P.EL[Z], f = P.fondamentalNeutre(Z), el = ctx.droite.querySelector('#tb-fiche');
    var html = '<h3>' + e.nom + ' <span class="faible">Z = ' + Z + '</span></h3><dl class="fiche">' +
      '<dt>Configuration</dt><dd>' + P.config(f) + '</dd>' +
      '<dt>Terme fondamental</dt><dd>' + e.terme + '</dd>' +
      (D.EXCEPTIONS[Z] ? '<dt>Klechkowski prévoit</dt><dd>' + P.config(P.fondamental(Z)) + '</dd>' : '');
    Object.keys(PROPS).forEach(function (k) {
      var v = PROPS[k].val(Z);
      html += '<dt>' + PROPS[k].nom + '</dt><dd>' + (v === null || v === undefined ? '—' : PROPS[k].f(v) + (PROPS[k].unite ? ' ' + PROPS[k].unite : '')) + '</dd>';
    });
    html += '</dl>';
    if (D.EXCEPTIONS[Z]) html += '<p class="note">Exception à la règle de Klechkowski : une sous-couche 3d à moitié ou entièrement remplie.</p>';
    if (st.succ) {
      var L = D.EI_SUCC[st.succ];
      html += '<h3>' + P.EL[st.succ].nom + ' : ionisations</h3><div class="tab-cadre"><table><thead><tr><th>Rang</th><th>Ion formé</th><th>Énergie</th></tr></thead><tbody>' +
        L.map(function (x, k) { return '<tr><td>' + (k + 1) + '</td><td>' + P.espece(st.succ, st.succ - k - 1) + '</td><td>' + O.eV(x[0]) + (x[1] ? ' (calc.)' : '') + '</td></tr>'; }).join('') +
        '</tbody></table></div><p class="note">Source : ' + O.lien('nistASD') + '. « calc. » : valeur semi-empirique ou théorique.</p>';
    }
    el.innerHTML = html;
  }

  root.Instruments.tableau = X;
})(window);
