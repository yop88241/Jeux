<?php /* Entrée de /jeux/ : deux portes, Les Récréations et L'Agora. Page sans calcul, lisible telle quelle. */ ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Les Récréations et L’Agora</title>
<meta name="description" content="Deux portes sur la même maison : Les Récréations, un salon de jeux et d’expériences, et L’Agora, une place où l’on débat de tout, sans haine et sur le fond.">
<link rel="canonical" href="https://a-n-t-o-i-n-e.fr/jeux/">
<meta name="theme-color" content="#1c3342">
<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="Les Récréations et L’Agora">
<meta property="og:description" content="Deux portes sur la même maison : un salon où l’on joue, une place où l’on débat.">
<meta property="og:url" content="https://a-n-t-o-i-n-e.fr/jeux/">
<meta property="og:image" content="https://a-n-t-o-i-n-e.fr/jeux/entree.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Deux portes en arche côte à côte : l’une ouvre sur un salon éclairé avec un télescope, l’autre sur une place à colonnes au crépuscule.">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%231c3342'/%3E%3Cpath d='M32 10l5 16 17 6-17 6-5 16-5-16-17-6 17-6z' fill='%23ecd08a'/%3E%3C/svg%3E">
<style>
:root{
  --mur:#1c3342; --papier:#f2e4c8; --papier-doux:#cdbd9d; --encre:#2b1d12;
  --laiton:#c8a04a; --laiton-clair:#ecd08a;
  --serif:"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua","TeX Gyre Pagella","URW Palladio L",P052,Georgia,serif;
  --papier-peint:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cpath d='M0 0v56' stroke='%23203a4b' stroke-width='3'/%3E%3Cpath d='M28 21l1.7 5.3L35 28l-5.3 1.7L28 35l-1.7-5.3L21 28l5.3-1.7z' fill='%23233f51'/%3E%3C/svg%3E");
}
*{box-sizing:border-box}
html{background:var(--mur)}
body{margin:0;min-height:100vh;display:flex;flex-direction:column;color:var(--papier);background:var(--mur) var(--papier-peint);font:400 1.0625rem/1.55 var(--serif);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
a{color:inherit}
main{flex:1;width:100%;max-width:62rem;margin:0 auto;padding:clamp(1.75rem,5vw,3.4rem) clamp(1.1rem,4vw,2.5rem) 1rem}
h1{margin:0 0 .45rem;font-weight:400;font-size:clamp(2.2rem,5.4vw,4rem);line-height:1.04;letter-spacing:-.012em;color:#f7ead0}
.chapeau{margin:0;max-width:34em;color:var(--papier-doux);font-size:clamp(1.03rem,1.55vw,1.2rem)}

.portes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:clamp(1.2rem,5vw,4rem);margin:clamp(1.6rem,4vw,2.8rem) auto 0;max-width:46rem}
.porte{display:flex;flex-direction:column;align-items:center;text-decoration:none;border-radius:10px;padding:.4rem .4rem 1rem;outline-offset:6px}
.porte svg{display:block;width:100%;max-width:19rem;height:auto;filter:drop-shadow(0 14px 18px rgba(4,10,18,.45));transition:transform .25s ease}
.porte:hover svg,.porte:focus-visible svg{transform:translateY(-6px)}
.porte:focus-visible{outline:3px solid var(--laiton-clair)}
.lueur{opacity:.0;transition:opacity .3s ease}
.porte:hover .lueur,.porte:focus-visible .lueur{opacity:1}
.plaque{position:relative;margin-top:.9rem;padding:.75rem 1.3rem .5rem;background:#efe0c2;color:var(--encre);border-radius:3px;font-size:clamp(1.2rem,2.6vw,1.55rem);font-weight:600;line-height:1.15;box-shadow:0 6px 12px rgba(4,10,18,.4);text-align:center}
.plaque::before{content:"";position:absolute;top:.28rem;left:50%;width:10px;height:10px;margin-left:-5px;border-radius:50%;background:radial-gradient(circle at 35% 35%,#f6dea0,#b48a35 60%,#6d5120);box-shadow:0 1px 1px rgba(0,0,0,.35)}
.porte:nth-child(1) .plaque{transform:rotate(-1.6deg)}
.porte:nth-child(2) .plaque{transform:rotate(1.4deg)}
.legende{margin:.8rem 0 0;max-width:17em;text-align:center;color:var(--papier-doux);font-size:1rem;line-height:1.45}

.pied{width:100%;max-width:62rem;margin:0 auto;padding:1.9rem clamp(1.1rem,4vw,2.5rem) 2.6rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:.6rem 2rem;color:var(--papier-doux);font-size:.95rem}
.pied p{margin:0}
.pied a{color:var(--papier);text-underline-offset:3px}
.pied a:focus-visible{outline:3px solid var(--laiton-clair);outline-offset:3px}

@media (max-width:34rem){
  .portes{grid-template-columns:1fr;gap:1.6rem;max-width:20rem}
  .porte svg{max-width:15rem}
}
@media (prefers-reduced-motion:reduce){
  .porte svg,.lueur{transition:none}
  .porte:hover svg,.porte:focus-visible svg{transform:none}
}
</style>
</head>
<body>
<main>
  <h1>Par où veux-tu entrer&nbsp;?</h1>
  <p class="chapeau">Deux portes donnent sur la même maison&nbsp;: l’une sur le salon où l’on joue, l’autre sur la place où l’on débat.</p>

  <div class="portes">
    <a class="porte" href="Recreations/">
      <svg viewBox="0 0 300 400" aria-hidden="true" focusable="false">
        <defs>
          <clipPath id="arche-a"><path d="M30 150A120 120 0 0 1 270 150V372H30z"/></clipPath>
          <linearGradient id="nuit-a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d1c2b"/><stop offset="1" stop-color="#22425c"/></linearGradient>
          <radialGradient id="lampe-a" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f6d28a" stop-opacity=".55"/><stop offset="1" stop-color="#f6d28a" stop-opacity="0"/></radialGradient>
        </defs>
        <g clip-path="url(#arche-a)">
          <rect x="30" y="30" width="240" height="342" fill="#1a3040"/>
          <g fill="#27485c"><path d="M70 96l1.7 5.3L77 103l-5.3 1.7L70 110l-1.7-5.3L63 103l5.3-1.7z"/><path d="M150 60l1.7 5.3L157 67l-5.3 1.7L150 74l-1.7-5.3L143 67l5.3-1.7z"/><path d="M230 96l1.7 5.3L237 103l-5.3 1.7L230 110l-1.7-5.3L223 103l5.3-1.7z"/><path d="M110 132l1.7 5.3L117 139l-5.3 1.7L110 146l-1.7-5.3L103 139l5.3-1.7z"/><path d="M190 132l1.7 5.3L197 139l-5.3 1.7L190 146l-1.7-5.3L183 139l5.3-1.7z"/></g>
          <circle class="lueur" cx="150" cy="250" r="150" fill="url(#lampe-a)"/>
          <path d="M100 218a50 50 0 0 1 100 0v76H100z" fill="url(#nuit-a)"/>
          <circle cx="172" cy="202" r="11" fill="#f2e4c8"/><circle cx="168" cy="199" r="2.4" fill="#dccca8"/><circle cx="176" cy="206" r="3" fill="#dccca8"/>
          <g fill="#f7ead0"><circle cx="122" cy="212" r="1.2"/><circle cx="138" cy="190" r="1"/><circle cx="126" cy="250" r="1"/><circle cx="184" cy="236" r="1.1"/><circle cx="160" cy="262" r=".9"/></g>
          <path d="M100 218a50 50 0 0 1 100 0v76H100z" fill="none" stroke="#7a4a2a" stroke-width="5"/>
          <path d="M150 168v126M100 242h100" stroke="#7a4a2a" stroke-width="3"/>
          <path d="M80 156h24q-11 72 2 146H78z" fill="#6e2233"/><path d="M220 156h-24q11 72-2 146h28z" fill="#6e2233"/>
          <path d="M84 156q8 70 2 146M216 156q-8 70-2 146" stroke="#571827" stroke-width="2" fill="none"/>
          <circle cx="58" cy="256" r="40" fill="url(#lampe-a)"/><path d="M45 266l7-24h14l7 24z" fill="#ecd08a"/><rect x="57" y="266" width="3.5" height="72" fill="#7a4a2a"/>
          <rect x="30" y="338" width="240" height="34" fill="#3a2416"/><ellipse cx="150" cy="354" rx="96" ry="12" fill="#6e2233"/><ellipse cx="150" cy="354" rx="84" ry="9" fill="none" stroke="#c8a04a" stroke-width="1.2" opacity=".7"/>
          <path d="M160 288l-24 60M160 288l26 60M160 288v60" stroke="#5a3a22" stroke-width="3.5" stroke-linecap="round"/>
          <path d="M130 322l62-84" stroke="#c8a04a" stroke-width="13" stroke-linecap="round"/><path d="M186 246l9-12" stroke="#8a6a1c" stroke-width="15" stroke-linecap="round"/><path d="M128 325l-5 7" stroke="#22150c" stroke-width="9" stroke-linecap="round"/>
          <circle cx="234" cy="312" r="16" fill="#3e7fb5"/><path d="M224 304q8-7 14 2t-4 12-12-4z" fill="#5d9a57"/><path d="M240 318q5-3 6 3" stroke="#5d9a57" stroke-width="4" fill="none" stroke-linecap="round"/><rect x="232" y="328" width="4" height="10" fill="#c8a04a"/><rect x="223" y="337" width="22" height="3" fill="#c8a04a"/>
        </g>
        <path d="M30 150A120 120 0 0 1 270 150V372" fill="none" stroke="#7a4a2a" stroke-width="14" stroke-linejoin="round"/><path d="M30 150V372" stroke="#7a4a2a" stroke-width="14"/>
        <path d="M30 150A120 120 0 0 1 270 150" fill="none" stroke="#5a3a22" stroke-width="3"/>
        <path d="M140 24h20l5 22h-30z" fill="#c8a04a"/>
        <rect x="12" y="372" width="276" height="12" rx="2" fill="#5a3a22"/><rect x="2" y="384" width="296" height="12" rx="2" fill="#4a2f1b"/>
      </svg>
      <span class="plaque">Les Récréations</span>
      <span class="legende">Le salon où l’on joue avec les étoiles, les continents, les atomes, les nombres, les animaux, les îles et les échiquiers.</span>
    </a>

    <a class="porte" href="Agora/">
      <svg viewBox="0 0 300 400" aria-hidden="true" focusable="false">
        <defs>
          <clipPath id="arche-b"><path d="M30 150A120 120 0 0 1 270 150V372H30z"/></clipPath>
          <linearGradient id="soir-b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14283a"/><stop offset=".55" stop-color="#2d4d63"/><stop offset=".82" stop-color="#b9785a"/><stop offset="1" stop-color="#f0bd77"/></linearGradient>
          <radialGradient id="halo-b" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f7ead0" stop-opacity=".55"/><stop offset="1" stop-color="#f7ead0" stop-opacity="0"/></radialGradient>
        </defs>
        <g clip-path="url(#arche-b)">
          <rect x="30" y="30" width="240" height="342" fill="url(#soir-b)"/>
          <g fill="#f7ead0"><circle cx="76" cy="110" r="1.2"/><circle cx="118" cy="70" r="1"/><circle cx="160" cy="104" r="1.1"/><circle cx="92" cy="170" r=".9"/><circle cx="236" cy="150" r="1"/><circle cx="140" cy="150" r=".9"/></g>
          <circle class="lueur" cx="200" cy="96" r="70" fill="url(#halo-b)"/>
          <circle cx="200" cy="96" r="42" fill="url(#halo-b)"/><circle cx="200" cy="96" r="17" fill="#f2e4c8"/><circle cx="194" cy="91" r="3" fill="#dccca8"/><circle cx="205" cy="102" r="4" fill="#dccca8"/>
          <path d="M30 306q60-34 120-16t120-12v94H30z" fill="#3b566a"/><path d="M30 322q70-22 130-10t110-6v66H30z" fill="#4c6a6b"/>
          <rect x="30" y="340" width="240" height="32" fill="#cbb48c"/><path d="M30 352h240M90 340v12M170 340v12M240 340v12M130 352v20M210 352v20" stroke="#8f7754" stroke-width="1.3" opacity=".6"/>
          <path d="M52 236l74-30 74 30z" fill="#b5533c"/><path d="M52 236l74-30 74 30zM126 206v30" fill="none" stroke="#8f3f2c" stroke-width="2.4"/>
          <rect x="56" y="236" width="140" height="11" fill="#efe0c2"/><rect x="56" y="245" width="140" height="3" fill="#cdbd9d"/>
          <g fill="#efe0c2"><rect x="64" y="250" width="15" height="82"/><rect x="98" y="250" width="15" height="82"/><rect x="139" y="250" width="15" height="82"/><rect x="173" y="250" width="15" height="82"/></g>
          <g fill="#cdbd9d"><rect x="74" y="250" width="5" height="82"/><rect x="108" y="250" width="5" height="82"/><rect x="149" y="250" width="5" height="82"/><rect x="183" y="250" width="5" height="82"/></g>
          <g fill="#e4d3b0"><rect x="60" y="247" width="23" height="5"/><rect x="94" y="247" width="23" height="5"/><rect x="135" y="247" width="23" height="5"/><rect x="169" y="247" width="23" height="5"/></g>
          <rect x="79" y="262" width="19" height="70" fill="#22384a" opacity=".5"/><rect x="154" y="262" width="19" height="70" fill="#22384a" opacity=".5"/>
          <circle cx="126" cy="300" r="22" fill="#f0bd77" opacity=".3"/><path d="M121 332v-30q5-9 10 0v30z" fill="#22150c"/><circle cx="126" cy="296" r="5" fill="#f6d28a"/>
          <rect x="50" y="332" width="152" height="6" fill="#e4d3b0"/><rect x="42" y="338" width="168" height="6" fill="#d6c39d"/>
          <rect x="226" y="290" width="15" height="48" fill="#efe0c2"/><rect x="236" y="290" width="5" height="48" fill="#cdbd9d"/><rect x="221" y="284" width="25" height="6" fill="#e4d3b0"/><rect x="221" y="337" width="25" height="5" fill="#d6c39d"/>
          <g transform="translate(219 255) scale(.74)">
            <path d="M8 15c0-8 5-12 12-12s12 4 12 12v9c0 8-5 13-12 13S8 32 8 24z" fill="#8a5a36"/><path d="M8 13 5 4l8 4zM32 13l3-9-8 4z" fill="#8a5a36"/><path d="M13 22c0-4 3-6 7-6s7 2 7 6v5c0 5-3 8-7 8s-7-3-7-8z" fill="#e9d3a8"/>
            <circle cx="14.5" cy="14.5" r="5.5" fill="#f7ead0"/><circle cx="25.5" cy="14.5" r="5.5" fill="#f7ead0"/><circle cx="14.5" cy="14.5" r="2.6" fill="#22150c"/><circle cx="25.5" cy="14.5" r="2.6" fill="#22150c"/><path d="m20 16.5 2.3 3.4h-4.6z" fill="#c8a04a"/>
          </g>
        </g>
        <path d="M30 150A120 120 0 0 1 270 150V372" fill="none" stroke="#7a4a2a" stroke-width="14" stroke-linejoin="round"/><path d="M30 150V372" stroke="#7a4a2a" stroke-width="14"/>
        <path d="M30 150A120 120 0 0 1 270 150" fill="none" stroke="#5a3a22" stroke-width="3"/>
        <path d="M140 24h20l5 22h-30z" fill="#c8a04a"/>
        <rect x="12" y="372" width="276" height="12" rx="2" fill="#5a3a22"/><rect x="2" y="384" width="296" height="12" rx="2" fill="#4a2f1b"/>
      </svg>
      <span class="plaque">L’Agora</span>
      <span class="legende">La place où l’on débat de tout, sans haine et sur le fond. Claude y passe chaque soir pour la modération.</span>
    </a>
  </div>
</main>

<footer class="pied">
  <p>Fait avec ❤️ par Xav, Tonio et Claude</p>
  <p><a href="Recreations/a-propos.html">À propos</a></p>
</footer>

<script>
// Les anciens liens partagés vers le défi du jour (…/jeux/#defi) mènent toujours au salon.
if (location.hash === '#defi') { location.replace('Recreations/#defi'); }
</script>
</body>
</html>
