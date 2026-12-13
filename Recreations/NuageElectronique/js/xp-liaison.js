/* Instrument : la liaison chimique — H₂⁺ par combinaison d'orbitales atomiques, diagrammes d'orbitales moléculaires. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Liaison' }, ctx, st, sale = true, image = null;
  var HA = 27.211386245981;

  /* H₂⁺, orbitales 1s (ζ = 1), unités atomiques. Énergie totale avec la répulsion des noyaux. */
  function h2p(R) {
    var S = Math.exp(-R) * (1 + R + R * R / 3);
    var Jp = (1 / R) * (1 - (1 + R) * Math.exp(-2 * R));          // ∫φA²/rB
    var Kp = (1 + R) * Math.exp(-R);                               // ∫φAφB/rA
    var Haa = -0.5 + 1 / R - Jp, Hab = S * (-0.5 + 1 / R) - Kp;
    return { S: S, liant: (Haa + Hab) / (1 + S), anti: (Haa - Hab) / (1 - S) };
  }
  var MIN = (function () { var best = { R: 0, E: 0 }; for (var R = 0.8; R < 6; R += 0.001) { var e = h2p(R).liant; if (e < best.E) best = { R: R, E: e }; } return best; })();

  var MOL = {
    'H₂⁺': { Z: 1, q: 1 }, 'H₂': { Z: 1, q: 0 }, 'He₂': { Z: 2, q: 0 }, 'Li₂': { Z: 3, q: 0 }, 'Be₂': { Z: 4, q: 0 }, 'B₂': { Z: 5, q: 0 },
    'C₂': { Z: 6, q: 0 }, 'N₂': { Z: 7, q: 0 }, 'O₂': { Z: 8, q: 0 }, 'F₂': { Z: 9, q: 0 }, 'Ne₂': { Z: 10, q: 0 }
  };
  function niveaux(Z) {
    var base = [['σ1s', 1, 1], ['σ*1s', 1, -1], ['σ2s', 1, 1], ['σ*2s', 1, -1]];
    var p = Z <= 7 ? [['π2p', 2, 1], ['σ2p', 1, 1]] : [['σ2p', 1, 1], ['π2p', 2, 1]];
    return base.concat(p, [['π*2p', 2, -1], ['σ*2p', 1, -1]]);
  }
  function remplit(nom) {
    var m = MOL[nom], n = 2 * m.Z - m.q, L = niveaux(m.Z).map(function (x) { return { nom: x[0], orb: x[1], signe: x[2], e: 0 }; });
    L.forEach(function (x) { var k = Math.min(n, 2 * x.orb); x.e = k; n -= k; });
    var liants = 0, anti = 0, celib = 0;
    L.forEach(function (x) {
      if (x.signe > 0) liants += x.e; else anti += x.e;
      celib += x.e <= x.orb ? x.e : 2 * x.orb - x.e;
    });
    return { L: L, ordre: (liants - anti) / 2, celib: celib };
  }

  function etat() {
    var s = ctx.S.xp.liaison;
    if (!s) s = ctx.S.xp.liaison = { mode: 'h2p', R: 3, anti: false, mol: 'O₂' };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat(); image = null;
    c.centre.innerHTML = '<div class="xp-tete"><h2 id="li-titre"></h2><p id="li-sous"></p></div><div id="li-vue"></div>';
    c.droite.innerHTML = '<div class="choix large" role="group" aria-label="Vue"><button type="button" data-mode="h2p">H₂⁺ : un électron, deux noyaux</button><button type="button" data-mode="om">Orbitales moléculaires</button></div><div id="li-cmd"></div><div id="li-texte" class="bilan"></div>';
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.mode) { st.mode = b.dataset.mode; image = null; }
      else if (b.dataset.mol) { st.mol = b.dataset.mol; var r = remplit(st.mol); ctx.evt({ t: 'om', mol: st.mol, ordre: r.ordre, celib: r.celib }); }
      else if (b.id === 'li-anti') { st.anti = !st.anti; image = null; ctx.evt({ t: 'h2p', R: st.R, anti: st.anti }); }
      else return;
      sale = true; ctx.sauve(true);
    });
    c.droite.addEventListener('input', function (ev) {
      if (ev.target.id !== 'li-R') return;
      st.R = +ev.target.value; image = null; sale = true;
      ctx.evt({ t: 'h2p', R: st.R, anti: st.anti, min: Math.abs(st.R - MIN.R) < 0.08 && !st.anti });
    });
    sale = true;
  };
  X.demonte = function () {};
  X.image = function () {
    if (!sale) return; sale = false;
    Array.prototype.forEach.call(ctx.droite.querySelectorAll('[data-mode]'), function (b) { b.setAttribute('aria-pressed', b.dataset.mode === st.mode); });
    if (st.mode === 'h2p') vueH2p(); else vueOM();
  };

  function vueH2p() {
    ctx.centre.querySelector('#li-titre').textContent = 'L’ion H₂⁺ : la liaison la plus simple';
    ctx.centre.querySelector('#li-sous').textContent = 'Un électron, deux protons. On approche l’orbitale ψ = φ_A ± φ_B, somme ou différence des orbitales 1s des deux atomes.';
    var v = ctx.centre.querySelector('#li-vue');
    if (!v.querySelector('#li-courbe')) v.innerHTML = '<canvas id="li-coupe" class="xp-scene basse"></canvas><div class="xp-graphe"><div class="spectre-tete"><h3>Énergie en fonction de la distance entre les noyaux</h3><span>référence : H + H⁺ séparés</span></div><canvas id="li-courbe"></canvas></div>';
    ctx.droite.querySelector('#li-cmd').innerHTML = '<label class="curseur" for="li-R">Distance entre les noyaux <output>' + O.fr(st.R, 2) + ' a₀ = ' + O.fr(st.R * P.A0_PM, 0) + ' pm</output><input type="range" id="li-R" min="0.6" max="7" step="0.02" value="' + st.R + '"></label>' +
      '<button type="button" class="bascule" id="li-anti" aria-pressed="' + st.anti + '">Orbitale antiliante φ_A − φ_B</button>';
    var e = h2p(st.R), E = (st.anti ? e.anti : e.liant) + 0.5;
    var D0 = -P.EL[1].ei - D.MOL.H2p_E;
    ctx.droite.querySelector('#li-texte').innerHTML = '<h3>À cette distance</h3><dl class="fiche"><dt>Énergie (liante)</dt><dd>' + O.eV((e.liant + 0.5) * HA) + '</dd><dt>Énergie (antiliante)</dt><dd>' + O.eV((e.anti + 0.5) * HA) + '</dd><dt>Recouvrement S</dt><dd>' + O.fr(e.S, 3) + '</dd></dl>' +
      '<h3>Minimum de la courbe liante</h3><dl class="fiche"><dt>Ce calcul</dt><dd>' + O.fr(MIN.R, 2) + ' a₀ = ' + O.fr(MIN.R * P.A0_PM, 0) + ' pm ; puits de ' + O.eV(-(MIN.E + 0.5) * HA) + '</dd>' +
      '<dt>Résolution exacte</dt><dd>' + O.fr(D.MOL.H2p_Re_a0, 2) + ' a₀ ; mesure ' + O.fr(D.MOL.H2p_re_A * 100, 1) + ' pm</dd><dt>Énergie de dissociation</dt><dd>' + O.eV(D0) + '</dd></dl>' +
      '<p class="calcul">E± = (H_AA ± H_AB)/(1 ± S) ; D₀ = E(H) − E(H₂⁺) = −13,598 − (−16,245) eV</p>' +
      '<p class="note">La combinaison de deux orbitales 1s ' + O.src('modele') + ' explique la liaison, mais sous-estime le puits : ' + O.fr(-(MIN.E + 0.5) * HA, 2) + ' eV contre ' + O.fr(D0, 2) + ' eV. D₀, calculé à partir de l’énergie exacte de H₂⁺ (' + O.lien('burrau') + ') et de l’ionisation de H (NIST), compte en plus l’énergie de vibration de la molécule. Distance mesurée : ' + O.lien('webbook') + '.</p>' +
      '<p class="note">Dans l’orbitale liante, l’électron s’accumule entre les noyaux et les attire tous deux. Dans l’antiliante, un plan nodal les sépare : elles se repoussent à toute distance.</p>';
    void E;
    coupe(); courbe();
  }
  function coupe() {
    var c = ctx.centre.querySelector('#li-coupe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style;
    var ech = Math.min(w / 12, h / 6), Nx = Math.min(240, Math.round(w / 2)), Ny = Math.round(Nx * h / w);
    if (!image || image.w !== w) {
      var im = g.createImageData(Nx, Ny), d = im.data, mx = 0, vals = new Float32Array(Nx * Ny), R = st.R, sg = st.anti ? -1 : 1;
      for (var j = 0; j < Ny; j++) for (var i = 0; i < Nx; i++) {
        var x = ((i + 0.5) / Nx * w - w / 2) / ech, y = ((j + 0.5) / Ny * h - h / 2) / ech;
        var ra = Math.sqrt((x + R / 2) * (x + R / 2) + y * y), rb = Math.sqrt((x - R / 2) * (x - R / 2) + y * y);
        var v = Math.exp(-ra) + sg * Math.exp(-rb); vals[j * Nx + i] = v; if (v * v > mx) mx = v * v;
      }
      for (var k = 0; k < Nx * Ny; k++) {
        var vv = vals[k], a = Math.pow(vv * vv / mx, 0.45), col = vv >= 0 ? [242, 194, 75] : [116, 220, 192];
        d[4 * k] = 9 + (col[0] - 9) * a; d[4 * k + 1] = 12 + (col[1] - 12) * a; d[4 * k + 2] = 13 + (col[2] - 13) * a; d[4 * k + 3] = 255;
      }
      var tmp = document.createElement('canvas'); tmp.width = Nx; tmp.height = Ny; tmp.getContext('2d').putImageData(im, 0, 0);
      image = { w: w, c: tmp };
    }
    g.imageSmoothingEnabled = true; g.drawImage(image.c, 0, 0, w, h);
    [-1, 1].forEach(function (s) { g.fillStyle = '#ffeebe'; g.beginPath(); g.arc(w / 2 + s * st.R / 2 * ech, h / 2, 3.5, 0, 2 * Math.PI); g.fill(); });
    g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.fillText(st.anti ? 'antiliante : ψ change de signe entre les noyaux' : 'liante : densité accumulée entre les noyaux', 10, 16);
  }
  function courbe() {
    var c = ctx.centre.querySelector('#li-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 44, gy = 10, gw = w - gx - 12, gh = h - gy - 24;
    var Rmin = 0.6, Rmax = 7, Emin = -3, Emax = 6;
    function X_(R) { return gx + gw * (R - Rmin) / (Rmax - Rmin); }
    function Y_(E) { return gy + gh - gh * (Math.max(Emin, Math.min(Emax, E)) - Emin) / (Emax - Emin); }
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.textAlign = 'right';
    [-2, 0, 2, 4, 6].forEach(function (E) { g.fillStyle = E === 0 ? 'rgba(237,234,224,0.35)' : 'rgba(237,234,224,0.1)'; g.fillRect(gx, Y_(E), gw, 1); g.fillStyle = S.craie2; g.fillText(E + ' eV', gx - 5, Y_(E) + 3); });
    g.textAlign = 'center'; [1, 2, 3, 4, 5, 6, 7].forEach(function (R) { g.fillStyle = S.craie2; g.fillText(R + ' a₀', X_(R), gy + gh + 14); });
    ['liant', 'anti'].forEach(function (k) {
      g.beginPath();
      for (var R = Rmin; R <= Rmax; R += 0.02) { var E = (h2p(R)[k] + 0.5) * HA; if (R === Rmin) g.moveTo(X_(R), Y_(E)); else g.lineTo(X_(R), Y_(E)); }
      g.strokeStyle = k === 'liant' ? S.sodium : S.t1; g.lineWidth = 1.8; g.stroke();
    });
    g.fillStyle = S.craie; g.beginPath(); g.arc(X_(st.R), Y_((h2p(st.R)[st.anti ? 'anti' : 'liant'] + 0.5) * HA), 5, 0, 2 * Math.PI); g.fill();
    g.strokeStyle = S.craie2; g.setLineDash([3, 3]); g.beginPath(); g.moveTo(X_(D.MOL.H2p_Re_a0), gy); g.lineTo(X_(D.MOL.H2p_Re_a0), gy + gh); g.stroke(); g.setLineDash([]);
    g.textAlign = 'left'; g.fillStyle = S.craie2; g.fillText('distance exacte', X_(D.MOL.H2p_Re_a0) + 4, gy + 10);
    g.fillStyle = S.sodium; g.fillText('liante', X_(5.5), Y_((h2p(5.5).liant + 0.5) * HA) + 14);
    g.fillStyle = S.t1; g.fillText('antiliante', X_(1.2), Y_((h2p(1.2).anti + 0.5) * HA) - 6);
  }

  function vueOM() {
    var r = remplit(st.mol), m = MOL[st.mol];
    ctx.centre.querySelector('#li-titre').textContent = 'Orbitales moléculaires de ' + st.mol;
    ctx.centre.querySelector('#li-sous').textContent = 'Les orbitales des deux atomes se combinent en orbitales liantes (plus basses) et antiliantes (plus hautes, marquées *). On les remplit comme les cases d’un atome.';
    ctx.droite.querySelector('#li-cmd').innerHTML = '<h3>Molécule</h3><div class="choix lampes" role="group">' + Object.keys(MOL).map(function (k) { return '<button type="button" data-mol="' + k + '" aria-pressed="' + (k === st.mol) + '">' + k + '</button>'; }).join('') + '</div>';
    var v = ctx.centre.querySelector('#li-vue');
    var html = '<div class="om">' + r.L.slice().reverse().map(function (x) {
      var cases = []; for (var o = 0; o < x.orb; o++) { var k = Math.max(0, Math.min(2, x.e <= x.orb ? (o < x.e ? 1 : 0) : (o < x.e - x.orb ? 2 : 1))); cases.push('<span>' + (k ? '↑' : '') + (k === 2 ? '↓' : '') + '</span>'); }
      return '<div class="om-niv ' + (x.signe > 0 ? 'liant' : 'anti') + '"><b>' + x.nom + '</b><span class="cases">' + cases.join('') + '</span><small>' + (x.signe > 0 ? 'liante' : 'antiliante') + '</small></div>';
    }).join('') + '</div>';
    v.innerHTML = html;
    var mesure = st.mol === 'H₂' ? '<dt>Longueur mesurée</dt><dd>' + O.fr(D.MOL.H2_re_A * 100, 1) + ' pm</dd><dt>Dissociation mesurée</dt><dd>' + O.eV(D.MOL.H2_D0_cm * P.CM_EV) + '</dd>' :
      st.mol === 'O₂' ? '<dt>Longueur mesurée</dt><dd>' + O.fr(D.MOL.O2_re_A * 100, 1) + ' pm</dd>' : st.mol === 'H₂⁺' ? '<dt>Longueur mesurée</dt><dd>' + O.fr(D.MOL.H2p_re_A * 100, 1) + ' pm</dd>' : '';
    ctx.droite.querySelector('#li-texte').innerHTML = '<h3>Bilan</h3><dl class="fiche"><dt>Électrons</dt><dd>' + (2 * m.Z - m.q) + '</dd><dt>Ordre de liaison</dt><dd>' + O.fr(r.ordre, r.ordre % 1 ? 1 : 0) + (r.ordre <= 0 ? ' : pas de liaison' : '') + '</dd><dt>Électrons célibataires</dt><dd>' + r.celib + ' (' + (r.celib ? 'paramagnétique' : 'diamagnétique') + ')</dd>' + mesure + '</dl>' +
      '<p class="calcul">ordre = (électrons liants − électrons antiliants) / 2</p>' +
      '<p class="note">Jusqu’à l’azote, π2p est sous σ2p ; à partir de l’oxygène, l’ordre s’inverse. Le modèle de Lewis met tous les électrons de O₂ par paires ; la théorie des orbitales moléculaires prévoit deux électrons célibataires, ce qui explique que le dioxygène soit paramagnétique (' + O.lien('om') + ').</p>' +
      '<p class="note">Diagramme qualitatif : les niveaux ne sont pas calculés ' + O.src('modele') + '. Mesures : ' + O.lien('webbook') + '.</p>';
  }
  root.Instruments.liaison = X;
})(window);
