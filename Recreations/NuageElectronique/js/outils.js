/* Nuage — outils partagés : formats, dessin net sur écran haute densité, couleurs. */
(function (root) {
  'use strict';
  var O = {};
  O.h = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  O.fr = function (x, d) { return x.toLocaleString('fr-FR', { minimumFractionDigits: d, maximumFractionDigits: d }); };
  O.eV = function (x) {
    var a = Math.abs(x);
    if (a >= 1000) return O.fr(x / 1000, a >= 10000 ? 2 : 3) + ' keV';
    return O.fr(x, a >= 100 ? 1 : a >= 10 ? 2 : 3) + ' eV';
  };
  O.eVc = function (x) {
    var a = Math.abs(x);
    if (a >= 1000) return O.fr(x / 1000, 2) + ' keV';
    return O.fr(x, a >= 100 ? 0 : a >= 10 ? 1 : 2) + ' eV';
  };
  O.nm = function (nm) {
    if (nm >= 1000) return O.fr(nm / 1000, nm >= 10000 ? 2 : 3) + ' µm';
    return O.fr(nm, nm >= 100 ? 1 : nm >= 10 ? 2 : 3) + ' nm';
  };
  O.duree = function (s) {
    if (s >= 1e-3) return O.fr(s * 1e3, 1) + ' ms';
    if (s >= 1e-6) return O.fr(s * 1e6, 2) + ' µs';
    if (s >= 1e-9) return O.fr(s * 1e9, s >= 1e-7 ? 0 : 2) + ' ns';
    if (s >= 1e-12) return O.fr(s * 1e12, s >= 1e-10 ? 0 : 1) + ' ps';
    return O.fr(s * 1e15, 1) + ' fs';
  };
  O.signif = function (x, n) { if (x === 0) return '0'; var d = Math.max(0, n - 1 - Math.floor(Math.log10(Math.abs(x)))); return O.fr(x, Math.min(d, 6)); };
  var ETIQ = { exact: 'exact', mesure: 'mesuré', slater: '≈ Slater', lda: '≈ calcul LDA', modele: 'modèle', illustratif: 'illustratif' };
  O.src = function (s) { return '<span class="src ' + s + '">' + ETIQ[s] + '</span>'; };
  O.lien = function (cle) {
    var x = root.Donnees.SRC[cle]; if (!x) return '';
    return '<a href="' + x[1] + '" target="_blank" rel="noopener">' + O.h(x[0]) + '</a>';
  };
  O.prepare = function (c) {
    var r = c.getBoundingClientRect(), d = Math.min(2, root.devicePixelRatio || 1);
    var w = Math.max(60, Math.round(r.width)), hh = Math.max(40, Math.round(r.height));
    if (c.width !== w * d || c.height !== hh * d) { c.width = w * d; c.height = hh * d; }
    var ctx = c.getContext('2d'); ctx.setTransform(d, 0, 0, d, 0, 0); ctx.clearRect(0, 0, w, hh);
    return { ctx: ctx, w: w, h: hh };
  };
  O.style = function () {
    var cs = getComputedStyle(document.documentElement);
    function v(n, d) { return cs.getPropertyValue(n).trim() || d; }
    return { noir: v('--noir', '#090c0d'), trait: v('--trait', '#3d4d4b'), craie: v('--craie', '#edeae0'), craie2: v('--craie-2', '#a9b5b0'),
      sodium: v('--sodium', '#f2c24b'), ardoise: v('--ardoise', '#1b2424'), ardoise3: v('--ardoise-3', '#2a3837'),
      t0: v('--t0', '#9db8ff'), t1: v('--t1', '#74dcc0'), t2: v('--t2', '#f6a3cf'), alerte: v('--alerte', '#ff9c86'), reussi: v('--reussi', '#9bd8a0'),
      police: '"Red Hat Text", system-ui, sans-serif', mono: '"Red Hat Mono", ui-monospace, monospace' };
  };
  /* Échelle de couleur séquentielle (ardoise → sodium → craie). */
  O.rampe = function (t) {
    t = Math.max(0, Math.min(1, t));
    var a = [[42, 56, 55], [64, 110, 120], [116, 190, 170], [242, 194, 75], [250, 238, 200]];
    var x = t * (a.length - 1), i = Math.min(a.length - 2, Math.floor(x)), f = x - i;
    var c = a[i].map(function (v, k) { return Math.round(v + (a[i + 1][k] - v) * f); });
    return 'rgb(' + c.join(',') + ')';
  };
  O.reglette = function (min, max, n) {          // graduations « rondes »
    var pas = Math.pow(10, Math.floor(Math.log10((max - min) / n))), err = (max - min) / n / pas;
    if (err >= 7.5) pas *= 10; else if (err >= 3.5) pas *= 5; else if (err >= 1.5) pas *= 2;
    var out = []; for (var v = Math.ceil(min / pas) * pas; v <= max + 1e-9; v += pas) out.push(+v.toFixed(10));
    return out;
  };
  root.Outils = O;
})(window);
