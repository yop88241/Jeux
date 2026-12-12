/* Les Récréations : bouton de retour à l'accueil (le salon), commun à toutes les applis du site.
   Chaque appli le charge en fin de page :
     <script src="../salon.js" data-dans="header" data-ou="debut" data-classe="bt sm" data-style="margin-right:8px"></script>
   dans   : sélecteur CSS de l'élément de l'appli qui sert de repère (son en-tête, un bouton voisin…)
   ou     : debut ou fin (dans le repère), avant ou apres (à côté du repère)
   classe : classes de l'appli à donner au bouton, pour qu'il prenne son style ; sans elles, un petit rond discret
   style  : réglages CSS en plus pour ce bouton
   css    : règles CSS en plus pour la page (par exemple pour faire de la place sur un petit écran)
   menu   : sélecteur d'un menu de l'appli où ajouter aussi une ligne « Accueil des Récréations » ; menu-classe : ses classes
   Repère introuvable : le bouton se pose en bas à gauche de l'écran. Dans un cadre ou hors d'un site web : pas de bouton. */
(function () {
  'use strict';
  var moi = document.currentScript;
  if (!moi || window.self !== window.top || !/^https?:$/.test(location.protocol)) return;
  var d = moi.dataset;
  var css = '.vers-salon{display:inline-flex;align-items:center;justify-content:center;flex:none;position:relative;text-decoration:none;cursor:pointer;-webkit-tap-highlight-color:transparent}'
    + '.vers-salon svg{display:block;width:17px;height:17px;flex:none;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;pointer-events:none}'
    + '.vers-salon::after{content:"";position:absolute;inset:-6px}'
    + '.vers-salon.nu{width:30px;height:30px;box-sizing:border-box;border-radius:50%;border:1px solid;color:inherit;opacity:.72;vertical-align:middle;transition:opacity .15s}'
    + '.vers-salon.nu:hover,.vers-salon.nu:focus-visible{opacity:1}'
    + '.vers-salon:focus-visible{outline:2px solid currentColor;outline-offset:2px}'
    + '.vers-salon.flottant{position:fixed;z-index:60;left:calc(env(safe-area-inset-left,0px) + 12px);bottom:calc(env(safe-area-inset-bottom,0px) + 12px);width:40px;height:40px;'
    + 'border:1px solid rgba(243,231,207,.5);background:rgba(28,51,66,.9);color:#f3e7cf;box-shadow:0 2px 8px rgba(0,0,0,.3);opacity:.85}'
    + '@media print{.vers-salon{display:none}}' + (d.css || '');
  var st = document.createElement('style'); st.textContent = css;
  var a = document.createElement('a');
  a.href = '../'; a.title = 'Retour à l’accueil des Récréations'; a.setAttribute('aria-label', 'Retour à l’accueil des Récréations');
  a.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3 9.5 10 3.5l7 6"/><path d="M5 8.5V16.5h10V8.5"/><path d="M8.5 16.5v-4.5h3v4.5"/></svg>';
  function pose() {
    if (!st.isConnected) document.head.appendChild(st);
    var rep = null; try { rep = d.dans ? document.querySelector(d.dans) : null; } catch (e) { rep = null; }
    a.className = 'vers-salon' + (rep ? (d.classe ? ' ' + d.classe : ' nu') : ' nu flottant');
    a.style.cssText = rep && d.style ? d.style : '';
    if (!rep) { document.body.appendChild(a); return; }
    if (d.ou === 'avant') rep.parentNode.insertBefore(a, rep);
    else if (d.ou === 'apres') rep.parentNode.insertBefore(a, rep.nextSibling);
    else if (d.ou === 'fin') rep.appendChild(a);
    else rep.insertBefore(a, rep.firstChild);
  }
  pose();
  if (d.menu) {
    var m = null; try { m = document.querySelector(d.menu); } catch (e) { m = null; }
    if (m) {
      var p = document.createElement('p'); p.style.cssText = 'margin-top:18px';
      var l = document.createElement('a'); l.href = '../'; l.textContent = 'Accueil des Récréations';
      l.className = 'vers-salon-texte' + (d.menuClasse ? ' ' + d.menuClasse : ''); l.style.cssText = 'display:inline-block;text-decoration:none;color:inherit';
      p.appendChild(l); m.appendChild(p);
    }
  }
  setInterval(function () { if (!a.isConnected) pose(); }, 1500);   // si l'appli redessine son en-tête, le bouton revient
})();
