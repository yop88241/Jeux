/* Instrument : spectroscopie de photoélectrons. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Photoélectrons' }, ctx, st, sale = true, eclairs = [];
  function etat() {
    var s = ctx.S.xp.pes;
    if (!s) s = ctx.S.xp.pes = { Z: 10, src: 'uv', hv: 30 };
    return s;
  }
  function hv() { return st.src === 'uv' ? st.hv : D.SOURCES_X[st.src]; }
  /* Énergie de liaison de chaque sous-couche occupée : E(ion avec un trou) − E(atome). */
  function liaisons(Z) {
    var occ = P.fondamental(Z), E0 = P.energie(Z, occ), out = [];
    P.SOUS.forEach(function (id) {
      if (!(occ[id] > 0)) return;
      var o = P.copie(occ); o[id]--; if (!o[id]) delete o[id];
      var E1 = P.energie(Z, o);
      out.push({ id: id, k: occ[id], BE: E1.E - E0.E, src: P.pire(E0.src, E1.src) });
    });
    return out;
  }
  X.monte = function (c) {
    ctx = c; st = etat();
    c.centre.innerHTML =
      '<div class="xp-tete"><h2>Spectroscopie de photoélectrons</h2><p>Un photon d’énergie hν arrache un électron ; on mesure son énergie cinétique, d’où son énergie de liaison.</p></div>' +
      '<canvas id="pe-scene" class="xp-scene basse"></canvas>' +
      '<div class="xp-graphe"><div class="spectre-tete"><h3>Nombre d’électrons en fonction de l’énergie de liaison</h3><span>échelle logarithmique</span></div><canvas id="pe-spectre"></canvas></div>';
    c.droite.innerHTML = '<h3>Atome</h3><div class="tableau" id="pe-el"></div><h3>Source de photons</h3><div class="liste-choix" id="pe-src"></div>' +
      '<label class="curseur" for="pe-hv" id="pe-hvl">Énergie des photons UV <output id="pe-hvv"></output><input type="range" id="pe-hv" min="4" max="120" step="0.5"></label><div id="pe-texte" class="bilan"></div>';
    var I = c.droite.querySelector('#pe-hv'); I.value = st.hv;
    I.addEventListener('input', function () { st.hv = +I.value; sale = true; signale(); });
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.z) st.Z = +b.dataset.z; else if (b.dataset.src) st.src = b.dataset.src; else return;
      sale = true; ctx.sauve(true); signale();
    });
    sale = true; signale();
  };
  X.demonte = function () {};
  function signale() {
    var L = liaisons(st.Z), e = hv(), vus = L.filter(function (x) { return x.BE < e; });
    var pos = []; vus.forEach(function (x) { if (!pos.some(function (p) { return Math.abs(p - x.BE) / x.BE < 0.01; })) pos.push(x.BE); });
    ctx.evt({ t: 'pes', Z: st.Z, hv: e, pics: pos.length, src: st.src });
  }
  X.image = function (dt) {
    if (sale) { sale = false; commandes(); spectre(); }
    scene(dt);
  };
  function commandes() {
    var html = '';
    for (var Z = 1; Z <= 20; Z++) html += '<button type="button" data-z="' + Z + '" class="' + (Z === st.Z ? 'actuel' : '') + '"><b>' + P.EL[Z].s + '</b><small>' + Z + '</small></button>';
    ctx.droite.querySelector('#pe-el').innerHTML = html;
    ctx.droite.querySelector('#pe-src').innerHTML = [['uv', 'Lampe UV accordable'], ['Mg', 'Rayons X : Mg Kα, 1 253,7 eV'], ['Al', 'Rayons X : Al Kα, 1 486,7 eV']].map(function (x) {
      return '<button type="button" data-src="' + x[0] + '" aria-pressed="' + (x[0] === st.src) + '">' + x[1] + '</button>';
    }).join('');
    ctx.droite.querySelector('#pe-hvl').hidden = st.src !== 'uv';
    ctx.droite.querySelector('#pe-hvv').textContent = O.eV(st.hv);
    var L = liaisons(st.Z), e = hv(), mes = D.PES_MES[st.Z];
    var lignes = L.slice().reverse().map(function (x) {
      var m = mes && mes[x.id] ? mes[x.id] : (x.id === externe(st.Z) ? P.EL[st.Z].ei : null);
      return '<tr' + (x.BE < e ? '' : ' class="eteint"') + '><td>' + x.id + '</td><td>' + x.k + '</td><td>' + O.eV(x.BE) + '</td><td>' + (m ? O.eV(m) : '—') + '</td><td>' + (x.BE < e ? O.eV(e - x.BE) : 'non arraché') + '</td></tr>';
    }).join('');
    ctx.droite.querySelector('#pe-texte').innerHTML =
      '<h3>' + P.EL[st.Z].nom + ' : ' + P.config(P.fondamental(st.Z)) + '</h3>' +
      '<div class="tab-cadre"><table><thead><tr><th>Sous-couche</th><th>e⁻</th><th>Liaison (modèle)</th><th>Liaison mesurée</th><th>Énergie cinétique</th></tr></thead><tbody>' + lignes + '</tbody></table></div>' +
      '<p class="calcul">E_cinétique = hν − E_liaison (Einstein, 1905)</p>' +
      '<p class="note">Énergies de liaison du modèle : E(ion avec un trou) − E(atome) ' + O.src(L.length && L[L.length - 1].src === 'exact' ? 'exact' : 'slater') + '. Le modèle de Slater donne la même énergie à ns et np : leurs pics se confondent. La mesure les sépare.</p>' +
      '<p class="note">Hauteur des pics proportionnelle au nombre d’électrons de la sous-couche : les sections efficaces, qui dépendent de hν et de la sous-couche, ne sont pas calculées ' + O.src('modele') + '.</p>' +
      '<p class="note">Mesures : 1ʳᵉ ionisation ' + O.lien('nistIE') + ' ; néon et argon ' + O.lien('xdb1') + '. Principe : ' + O.lien('einstein05') + ', ' + O.lien('xps') + '.</p>';
  }
  function externe(Z) { var d = null, o = P.fondamental(Z); P.ORDRE.forEach(function (id) { if (o[id] > 0) d = id; }); return d; }
  function spectre() {
    var c = ctx.centre.querySelector('#pe-spectre'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 16, gy = 16, gw = w - 32, gh = h - gy - 26;
    var L0 = 0, L1 = 4, e = hv(), L = liaisons(st.Z), mes = D.PES_MES[st.Z];
    function X_(be) { return gx + gw * (Math.log10(be) - L0) / (L1 - L0); }
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.textAlign = 'center';
    [1, 10, 100, 1000, 10000].forEach(function (v) { g.fillStyle = 'rgba(237,234,224,0.12)'; g.fillRect(X_(v), gy, 1, gh); g.fillStyle = S.craie2; g.fillText(v >= 1000 ? v / 1000 + ' keV' : v + ' eV', X_(v), gy + gh + 14); });
    g.fillStyle = 'rgba(242,194,75,0.12)'; g.fillRect(gx, gy, Math.min(gw, X_(e) - gx), gh);
    g.fillStyle = S.sodium; g.textAlign = 'left'; g.fillText('accessible avec hν = ' + O.eV(e), gx + 4, gy - 4);
    var mx = Math.max.apply(null, L.map(function (x) { return x.k; }));
    L.forEach(function (x) {
      if (x.BE >= e) return;
      var xc = X_(x.BE), hh = gh * 0.85 * x.k / mx;
      g.beginPath();
      for (var dx = -18; dx <= 18; dx++) { var y = gy + gh - hh * Math.exp(-dx * dx / 18); if (dx === -18) g.moveTo(xc + dx, y); else g.lineTo(xc + dx, y); }
      g.strokeStyle = S.t1; g.lineWidth = 1.8; g.stroke();
      g.fillStyle = S.craie; g.textAlign = 'center'; g.fillText(x.id, xc, gy + gh - hh - 6);
    });
    if (mes) Object.keys(mes).forEach(function (id) {
      if (mes[id] >= e) return;
      var xc = X_(mes[id]); g.fillStyle = S.sodium; g.fillRect(xc - 1, gy + gh - 12, 2, 12);
    });
    if (mes) { g.fillStyle = S.sodium; g.textAlign = 'right'; g.fillText('repères : mesures', gx + gw, gy - 4); }
  }
  function scene(dt) {
    var c = ctx.centre.querySelector('#pe-scene'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, cx = w * 0.42, cy = h / 2;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    var L = liaisons(st.Z), e = hv(), vus = L.filter(function (x) { return x.BE < e; });
    L.forEach(function (x, k) { g.strokeStyle = 'rgba(157,184,255,' + (0.15 + 0.5 * (k + 1) / L.length).toFixed(2) + ')'; g.beginPath(); g.arc(cx, cy, 12 + 16 * k, 0, 2 * Math.PI); g.stroke(); });
    g.fillStyle = '#ffeebe'; g.beginPath(); g.arc(cx, cy, 4, 0, 2 * Math.PI); g.fill();
    if (Math.random() < dt * 6 && vus.length) {
      var x = vus[Math.floor(Math.random() * vus.length)];
      eclairs.push({ t: 0, r0: 12 + 16 * L.indexOf(x), v: 0.4 + Math.min(1.6, Math.log10(1 + (e - x.BE)) / 2), a: -0.6 + Math.random() * 1.2 });
    }
    g.strokeStyle = S.sodium; g.lineWidth = 2; g.beginPath();
    for (var q = 0; q < cx - 30; q += 2) { var y = cy + 5 * Math.sin(q / (st.src === 'uv' ? 6 : 2.5)); if (q) g.lineTo(q, y); else g.moveTo(q, y); }
    g.stroke(); g.lineWidth = 1;
    eclairs = eclairs.filter(function (el) {
      el.t += dt; var r = el.r0 + el.t * el.v * 260; if (r > w) return false;
      g.fillStyle = S.craie; g.beginPath(); g.arc(cx + r * Math.cos(el.a), cy + r * Math.sin(el.a), 2.5, 0, 2 * Math.PI); g.fill(); return true;
    });
    g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.textAlign = 'left';
    g.fillText(vus.length ? 'électrons éjectés : plus ils sont liés, plus ils sortent lentement' : 'hν trop faible : aucun électron ne sort, quelle que soit l’intensité', 12, 16);
    g.textAlign = 'right'; g.fillText('analyseur →', w - 12, cy - 30);
  }
  root.Instruments.pes = X;
})(window);
