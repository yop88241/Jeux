/* Calcul numérique en arrière-plan : reçoit { cle, Z, occ }, renvoie l'énergie et les orbitales. */
importScripts('lda.js');
self.onmessage = function (ev) {
  var d = ev.data, res = self.LDA.calcule(d.Z, d.occ), q = {};
  if (res.ok) Object.keys(res.orb).forEach(function (id) { q[id] = self.LDA.quantiles(res, id); });
  self.postMessage({ cle: d.cle, ok: res.ok, E: res.E, orb: res.orb || {}, q: q });
};
