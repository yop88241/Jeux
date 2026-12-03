/* Instrument : loi de Moseley (raies Kα). */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Rayons X' }, ctx, sale = true;

  function regression(pts) {
    var n = pts.length, sx = 0, sy = 0, sxx = 0, sxy = 0;
    pts.forEach(function (p) { sx += p[0]; sy += p[1]; sxx += p[0] * p[0]; sxy += p[0] * p[1]; });
    var a = (n * sxy - sx * sy) / (n * sxx - sx * sx), b = (sy - a * sx) / n;
    return { a: a, b: b };
  }
  function ecartLDA() { var t = 0, n = 0; Object.keys(D.KA_LDA).forEach(function (z) { t += Math.abs(D.KA_LDA[z] / D.KA1[z] - 1) * 100; n++; }); return t / n; }
  X.monte = function (c) {
    ctx = c;
    c.centre.innerHTML =
      '<div class="xp-tete"><h2>La loi de Moseley</h2><p>Racine carrée de l’énergie de la raie Kα en fonction du numéro atomique.</p></div>' +
      '<div class="xp-graphe grand"><canvas id="rx-courbe"></canvas></div>' +
      '<ul class="cle-couleurs statique"><li><i style="background:var(--t1)"></i>mesures (X-Ray Data Booklet)</li><li><i style="background:var(--t0)"></i>calcul LDA de ce programme</li><li><i style="background:var(--sodium)"></i>tes mesures dans le simulateur</li><li><i class="tiret"></i>loi de Moseley √(¾ Ry)·(Z − 1)</li></ul>';
    c.droite.innerHTML = '<div id="rx-texte" class="bilan"></div>';
    c.droite.addEventListener('click', function (ev) { var b = ev.target.closest('[data-aller]'); if (b) ctx.aller('atome', +b.dataset.aller); });
    sale = true;
    ctx.evt({ t: 'vue', id: 'rayonsx' });
  };
  X.demonte = function () {};
  X.rafraichir = function () { sale = true; };

  X.image = function () {
    if (!sale) return; sale = false;
    var c = ctx.centre.querySelector('#rx-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 46, gy = 12, gw = w - gx - 14, gh = h - gy - 30;
    var ymax = 120, zmax = 37;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police;
    function X_(z) { return gx + gw * z / zmax; }
    function Y_(v) { return gy + gh - gh * v / ymax; }
    O.reglette(0, ymax, 6).forEach(function (t) { g.fillStyle = 'rgba(237,234,224,0.1)'; g.fillRect(gx, Y_(t), gw, 1); g.fillStyle = S.craie2; g.textAlign = 'right'; g.fillText(t, gx - 5, Y_(t) + 3); });
    [0, 5, 10, 15, 20, 25, 30, 35].forEach(function (z) { g.fillStyle = S.craie2; g.textAlign = 'center'; g.fillText(z, X_(z), gy + gh + 14); });
    g.textAlign = 'left'; g.fillText('Z', gx + gw - 8, gy + gh + 26); g.fillText('√E (√eV)', gx + 4, gy + 8);
    var k = Math.sqrt(0.75 * P.RY);
    g.strokeStyle = S.craie; g.setLineDash([5, 4]); g.beginPath(); g.moveTo(X_(1), Y_(0)); g.lineTo(X_(zmax), Y_(k * (zmax - 1))); g.stroke(); g.setLineDash([]);
    var mes = [];
    for (var Z = 3; Z <= 36; Z++) {
      var v = Math.sqrt(D.KA1[Z]); mes.push([Z, v]);
      g.fillStyle = S.t1; g.beginPath(); g.arc(X_(Z), Y_(v), 3, 0, 2 * Math.PI); g.fill();
    }
    Object.keys(D.KA_LDA).forEach(function (z) { var v = Math.sqrt(D.KA_LDA[z]); g.strokeStyle = S.t0; g.lineWidth = 1.2; g.strokeRect(X_(+z) - 2.5, Y_(v) - 2.5, 5, 5); g.lineWidth = 1; });
    [[27, 'Co'], [28, 'Ni']].forEach(function (q) { g.fillStyle = S.craie2; g.textAlign = 'center'; g.fillText(q[1], X_(q[0]), Y_(Math.sqrt(D.KA1[q[0]])) - 8); });
    var moi = ctx.S.moseley;
    Object.keys(moi).forEach(function (z) {
      var v = Math.sqrt(moi[z]); g.strokeStyle = S.sodium; g.lineWidth = 2;
      g.beginPath(); g.arc(X_(+z), Y_(v), 5.5, 0, 2 * Math.PI); g.stroke(); g.lineWidth = 1;
    });
    var r = regression(mes), ecran = -r.b / r.a;
    var lignes = Object.keys(moi).map(function (z) {
      var m = D.KA1[z];
      return '<tr><td>' + P.EL[z].s + '</td><td>' + O.eV(moi[z]) + '</td><td>' + O.eV(m) + '</td><td>' + (moi[z] > m ? '+' : '−') + O.fr(Math.abs(moi[z] / m - 1) * 100, 0) + ' %</td></tr>';
    }).join('');
    ctx.droite.querySelector('#rx-texte').innerHTML =
      '<h3>Ce que montrent les mesures</h3>' +
      '<p class="calcul">Droite des mesures (Z = 3 à 36) : √E = <b>' + O.fr(r.a, 3) + '</b>·(Z − <b>' + O.fr(ecran, 2) + '</b>)</p>' +
      '<p class="calcul">Moseley : √E = √(¾ × ' + O.fr(P.RY, 3) + ')·(Z − 1) = <b>' + O.fr(k, 3) + '</b>·(Z − 1)</p>' +
      '<p class="note">La pente ajustée sur les mesures est presque égale à √(¾ Ry), et l’écran est proche de 1 : l’électron 2p qui comble le trou en 1s voit une charge d’environ Z − 1. Aux deux bouts du tableau, les points s’écartent un peu de la droite : la loi est une approximation.</p>' +
      '<p class="note">Carrés bleus : raie Kα calculée par ce programme (calcul LDA, différence d’énergie totale) ; écart moyen avec la mesure de ' + O.fr(ecartLDA(), 1) + ' %, sans correction relativiste.</p>' +
      '<h3>Tes mesures</h3>' +
      (lignes ? '<div class="tab-cadre"><table><thead><tr><th>Élément</th><th>Simulateur</th><th>Mesure</th><th>Écart</th></tr></thead><tbody>' + lignes + '</tbody></table></div>' +
        '<p class="note">Valeurs du simulateur : différence d’énergie entre l’atome avec un trou en 1s et l’atome avec un trou en 2p, calculée par le modèle choisi dans l’atome (Slater ' + O.src('slater') + ' ou calcul numérique ' + O.src('lda') + ').</p>'
        : '<p class="note">Aucune pour l’instant. Dans l’atome, sélectionne un électron 1s et ionise-le : un électron 2p comble le trou en émettant la raie Kα.</p>') +
      '<div class="rang"><button type="button" class="bouton discret" data-aller="11">Aller au sodium</button><button type="button" class="bouton discret" data-aller="6">Aller au carbone</button></div>' +
      '<p class="note">Source des mesures : ' + O.lien('xdb') + ' ; loi : ' + O.lien('moseley') + '.</p>';
  };

  root.Instruments.rayonsx = X;
})(window);
