<?php
declare(strict_types=1);

/* =====================================================================
   Les Récréations : page d'accueil du dossier des jeux (un salon qui sert aussi de laboratoire).
   Chaque objet de la pièce ouvre le dossier du même nom, s'il est là
   (avec un index.html ou un index.php). Un dossier absent laisse l'objet
   en simple décor ; un dossier inconnu apparaît dans les tiroirs.
   L'ancien explorateur de fichiers reste à l'adresse explorateur.php, sans lien depuis cette page.
   ===================================================================== */

$ici = __DIR__;
$dossiers = [];
foreach (scandir($ici) ?: [] as $nom) {
    if ($nom === '' || $nom[0] === '.') continue;
    $chemin = $ici . '/' . $nom;
    if (is_dir($chemin) && (is_file($chemin . '/index.html') || is_file($chemin . '/index.php'))) $dossiers[$nom] = true;
}

/* dossier => [nom affiché, une phrase, rayon (explorer ou jouer), genre] — l'ordre est celui des tiroirs */
$projets = [
    'Planetarium'       => ['Planétarium', 'Le Système solaire et ses astéroïdes en 3D, et le ciel de ce soir vu de chez toi.', 'explorer', 'Simulation à explorer librement'],
    'TerreEnMouvement'  => ['La Terre en mouvement', 'La dérive des continents sur un globe en relief, de la naissance de la Terre à son futur lointain.', 'explorer', 'Animation à regarder et à parcourir'],
    'NuageElectronique' => ['Nuage électronique', 'Découvrir l’atome par l’expérience, de Rutherford au calcul numérique.', 'explorer', 'Parcours en 18 chapitres'],
    'AtomixTycoon'      => ['Atomix Tycoon', 'Le labo des molécules : récolte des éléments et fais-les réagir dans le réacteur.', 'jouer', 'Jeu de gestion au long cours'],
    'JardinDeSyracuse'  => ['Le Jardin de Syracuse', 'La suite de Collatz en jardin : l’arbre pousse depuis 1 et des nombres géants viennent s’y greffer.', 'jouer', 'Jeu de patience au long cours'],
    'Menagerie'         => ['Ménagerie', 'Bâtis le plus beau zoo du monde : enclos, biotopes et expéditions.', 'jouer', 'Jeu de gestion au long cours'],
    'EchecsALaCarte'    => ['Échecs à la carte', 'Les échecs joués avec des cartes : chaque carte fait bouger une pièce de ce type, et des trappes s’ouvrent sur l’échiquier. Sept adversaires à battre en tournoi.', 'jouer', 'Jeu de réflexion, partie par partie'],
    'Cordee'            => ['Cordée', 'Deux cordées s’affrontent sur un plateau de 7 × 7 : prends le Guide adverse ou fais traverser le tien, sans jamais lâcher la corde.', 'jouer', 'Jeu de réflexion, seul ou à deux'],
    'ArchipelTycoon'    => ['Archipel Tycoon', 'Fais de l’Île Mère un archipel prospère : explore la brume, récolte, construis et fonde des comptoirs. La production continue jeu fermé.', 'jouer', 'Jeu de gestion au long cours'],
    'SousLecorce'       => ['Sous l’écorce', 'Descends dans le Grand Chêne : enrobe d’ambre les insectes envoûtés, fais-les rouler dans le puits et remplis ta Cachette de 422 objets.', 'jouer', 'Jeu de plates-formes au long cours'],
];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function lien(string $d): string { return rawurlencode($d) . '/'; }
function present(string $d): bool { global $dossiers; return isset($dossiers[$d]); }

/* ouvre / ferme : un lien si le dossier est là, sinon un simple décor */
function ouvre(string $d, string $classe): string {
    global $projets;
    if (!present($d)) return '<g class="decor ' . $classe . '" aria-hidden="true">';
    [$nom, $desc] = $projets[$d];
    return '<a class="objet ' . $classe . '" href="' . h(lien($d)) . '" data-nom="' . h($nom) . '" data-desc="' . h($desc)
        . '" aria-label="' . h($nom . ' : ' . $desc) . '">';
}
function ferme(string $d): string { return present($d) ? '</a>' : '</g>'; }

/* étiquette de papier : pendue à une ficelle (ancre = [x, y]) ou punaisée au mur */
function etiquette(string $d, int $x, int $y, int $rot, ?array $ancre = null, ?array $lignes = null): string {
    global $projets;
    if (!present($d)) return '';
    $lignes = $lignes ?: [$projets[$d][0]];
    $n = 0;
    foreach ($lignes as $l) $n = max($n, preg_match_all('/./u', $l));
    $w = 2 * (int) ceil(($n * 12.2 + 44) / 2);
    $hauteur = 44 + 26 * (count($lignes) - 1);
    $texte = '';
    foreach ($lignes as $i => $l) $texte .= '<tspan x="0" y="' . (13 + 26 * $i) . '">' . h($l) . '</tspan>';
    $s = '';
    if ($ancre) {
        [$ax, $ay] = $ancre;
        $ty = $y - 22;
        $mx = (int) round(($ax + $x) / 2 + ($x - $ax) * 0.1);
        $my = (int) round(($ay + $ty) / 2 + 10);
        $s .= '<path class="ficelle" d="M' . $ax . ',' . $ay . ' Q' . $mx . ',' . $my . ' ' . $x . ',' . $ty . '"/>';
    }
    $s .= '<g class="etiquette" transform="translate(' . $x . ' ' . $y . ') rotate(' . $rot . ')">'
        . '<rect class="papier" x="' . (-intdiv($w, 2)) . '" y="-22" width="' . $w . '" height="' . $hauteur . '" rx="5"/>'
        . ($ancre ? '<circle class="oeillet" cx="0" cy="-12" r="3.5"/>' : '<circle class="punaise" cx="0" cy="-13" r="5"/>')
        . '<text x="0" y="13" text-anchor="middle">' . $texte . '</text></g>';
    return $s;
}

/* les tiroirs, par rayon : les projets connus présents, puis les autres dossiers */
$rayons = ['explorer' => ['À explorer', []], 'jouer' => ['À jouer', []], 'autres' => ['Autres dossiers', []]];
foreach ($projets as $d => $p) if (present($d)) $rayons[$p[2]][1][] = [$d, $p[0], $p[1], $p[3]];
$autres = array_diff(array_keys($dossiers), array_keys($projets));
natcasesort($autres);
foreach ($autres as $d) $rayons['autres'][1][] = [$d, $d, '', ''];
$rayons = array_filter($rayons, fn($r) => (bool) $r[1]);
$apropos = is_file($ici . '/a-propos.html');
function vignette(string $d): bool { global $ici; return is_file($ici . '/' . $d . '/vignette.jpg'); }
$maintenant = new DateTime('now', new DateTimeZone('Europe/Paris'));
$moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$jourCal = (int) $maintenant->format('j');
$moisCal = $moisFr[(int) $maintenant->format('n') - 1];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Les Récréations : jeux et expériences</title>
<meta name="description" content="Jeux et expériences de Xav et Tonio : un planétarium, la dérive des continents, l’atome et les molécules, la suite de Collatz, un zoo, un archipel, un chêne creux plein d’insectes, Cordée et des échecs à la carte. Et un défi chaque jour.">
<meta name="theme-color" content="#1c3342">
<link rel="canonical" href="https://a-n-t-o-i-n-e.fr/jeux/Recreations/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Les Récréations">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="Les Récréations : jeux et expériences">
<meta property="og:description" content="Un planétarium, la dérive des continents, l’atome et les molécules, la suite de Collatz, un zoo, un archipel, un chêne creux plein d’insectes, Cordée et des échecs à la carte. Et un défi chaque jour.">
<meta property="og:url" content="https://a-n-t-o-i-n-e.fr/jeux/Recreations/">
<meta property="og:image" content="https://a-n-t-o-i-n-e.fr/jeux/Recreations/apercu.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Un salon dessiné qui sert aussi de laboratoire : bibliothèque, télescope devant la fenêtre, globe, paillasse de chimie.">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%231c3342'/%3E%3Cpath d='M32 10l5 16 17 6-17 6-5 16-5-16-17-6 17-6z' fill='%23ecd08a'/%3E%3C/svg%3E">
<script>document.documentElement.className += ' js';</script>
<style>
:root{
  --mur:#1c3342; --papier:#f2e4c8; --papier-doux:#cdbd9d; --encre:#2b1d12;
  --laiton:#c8a04a; --laiton-clair:#ecd08a; --carcasse:#22150c;
  --serif:"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua","TeX Gyre Pagella","URW Palladio L",P052,Georgia,serif;
  --papier-peint:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cpath d='M0 0v56' stroke='%23203a4b' stroke-width='3'/%3E%3Cpath d='M28 21l1.7 5.3L35 28l-5.3 1.7L28 35l-1.7-5.3L21 28l5.3-1.7z' fill='%23233f51'/%3E%3C/svg%3E");
}
*{box-sizing:border-box}
html{background:var(--mur)}
body{margin:0;color:var(--papier);background:var(--mur) var(--papier-peint);font:400 1.0625rem/1.55 var(--serif);-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
a{color:inherit}

/* ---------- en-tête ---------- */
.entete{max-width:74rem;margin:0 auto;padding:clamp(1.75rem,5vw,3.4rem) clamp(1.1rem,4vw,2.5rem) clamp(.9rem,2.2vw,1.5rem)}
h1{margin:0 0 .45rem;font-weight:400;font-size:clamp(2.3rem,5.4vw,4.3rem);line-height:1.02;letter-spacing:-.012em;color:#f7ead0}
.insecable{white-space:nowrap}
.entete p{margin:0;max-width:34em;color:var(--papier-doux);font-size:clamp(1.03rem,1.55vw,1.2rem)}
.astuce{display:none;margin:.9rem 0 0;color:var(--papier-doux);font-size:.95rem;font-style:italic}

/* ---------- la pièce ---------- */
.scene{position:relative;overflow:hidden;background:var(--papier-peint) local}
.scene-interieur{position:relative}
.piece{display:block;margin:0 auto;width:min(100%,calc(max(21rem,100vh - 13.5rem) * 1600 / 860));height:auto;aspect-ratio:1600/860;overflow:visible}
@supports (height:100svh){.piece{width:min(100%,calc(max(21rem,100svh - 13.5rem) * 1600 / 860))}}
@supports (overflow:clip){.scene{overflow:visible;overflow-x:clip}}
.piece text{font-family:var(--serif)}
.etiquette .papier{fill:#efe0c2;stroke:#a98d5c;stroke-width:1.2;transition:fill .2s,stroke .2s}
.etiquette text{font-size:23px;font-weight:600;fill:var(--encre)}
.etiquette .oeillet{fill:#5a4630}
.etiquette .punaise{fill:url(#g-laiton);stroke:#6d5120;stroke-width:1}
.ficelle{fill:none;stroke:#d8c6a0;stroke-width:1.7}
.objet{cursor:pointer}
.objet:focus{outline:none}
.objet:hover .forme,.objet:focus-visible .forme{filter:url(#lueur)}
.objet:hover .papier,.objet:focus-visible .papier{fill:#fff4da;stroke:#ffcf6e;stroke-width:3}
.objet:focus-visible .papier{stroke:#fff;stroke-width:4}
.zone{fill:transparent}
.decor .etiquette,.decor .ficelle{display:none}
.cal-titre{font-size:14px;font-weight:600;fill:#fff7e6}
.cal-jour{font-size:54px;font-weight:600;fill:#2b1d12}
.cal-mois{font-size:16px;fill:#5a4630}

/* l'allumage : un seul moment animé, la lampe s'allume puis une étoile file */
.js .halo{opacity:0;transition:opacity 1.6s ease .3s}
.js .allumee .halo{opacity:1}
.abat-jour{transition:fill 1.2s ease .3s}
.js .abat-jour{fill:#8f7a55}
.js .allumee .abat-jour,.abat-jour{fill:#f2d394}
.filante{opacity:0}
.filante.file{animation:file 1.5s ease-out}
@keyframes file{0%{opacity:0;transform:translate(0,0)}12%{opacity:1}100%{opacity:0;transform:translate(-210px,105px)}}

/* ce que fait chaque objet quand on le survole */
.bascule{transform:translate(720px,470px) rotate(-50deg);transform-box:view-box;transform-origin:0 0;transition:transform .8s cubic-bezier(.3,.7,.2,1)}
.tete,.aile,.feuillage,.orbites,.flamme,.navire,.rouleau{transform-box:view-box}
.navire{transform-origin:142px 394px}
.rouleau{transform-origin:392px 168px}
.tete{transform-origin:142px 98px;transition:transform .35s}
.aile{transform-origin:150px 102px;transition:transform .35s}
.feuillage{transform-origin:1000px 690px}
.orbites{transform-origin:1452px 526px}
.flamme{transform-origin:1160px 586px;transition:transform .3s}
.bulle-air,.grelon,.luciole{opacity:0}
.nuage-lueur{opacity:.6;transition:opacity .4s}
.objet:hover .nuage-lueur,.objet:focus-visible .nuage-lueur{opacity:1}
.creux-lueur{opacity:.55;transition:opacity .4s}
.objet:hover .creux-lueur,.objet:focus-visible .creux-lueur{opacity:1}
@media (prefers-reduced-motion:no-preference){
  .objet:hover .bascule,.objet:focus-visible .bascule{transform:translate(720px,470px) rotate(-55deg)}
  .objet:hover .tete,.objet:focus-visible .tete{transform:rotate(-14deg)}
  .objet:hover .aile,.objet:focus-visible .aile{transform:rotate(-22deg)}
  .objet:hover .continents,.objet:focus-visible .continents{animation:tourne 6s linear infinite}
  .objet:hover .feuillage,.objet:focus-visible .feuillage{animation:balance 2.4s ease-in-out infinite}
  .objet:hover .grelon,.objet:focus-visible .grelon{animation:greffe 2.4s ease-in infinite}
  .objet:hover .grelon:nth-of-type(2),.objet:focus-visible .grelon:nth-of-type(2){animation-delay:.8s}
  .objet:hover .grelon:nth-of-type(3),.objet:focus-visible .grelon:nth-of-type(3){animation-delay:1.6s}
  .objet:hover .bulle-air,.objet:focus-visible .bulle-air{animation:monte 1.5s ease-in infinite}
  .objet:hover .bulle-air:nth-of-type(2),.objet:focus-visible .bulle-air:nth-of-type(2){animation-delay:.5s}
  .objet:hover .bulle-air:nth-of-type(3),.objet:focus-visible .bulle-air:nth-of-type(3){animation-delay:1s}
  .objet:hover .flamme,.objet:focus-visible .flamme{transform:scaleY(1.35)}
  .objet:hover .orbites,.objet:focus-visible .orbites{animation:gravite 5s linear infinite}
  .objet:hover .carte-flotte,.objet:focus-visible .carte-flotte{animation:flotte 1.4s ease-in-out infinite alternate}
  .objet:hover .navire,.objet:focus-visible .navire{animation:tangue 2.2s ease-in-out infinite}
  .objet:hover .vagues,.objet:focus-visible .vagues{animation:houle 1.6s linear infinite}
  .objet:hover .rouleau,.objet:focus-visible .rouleau{animation:balance 2.6s ease-in-out infinite}
  .objet:hover .cavalier,.objet:focus-visible .cavalier{animation:saut 1.4s ease-in-out infinite alternate}
  .objet:hover .luciole,.objet:focus-visible .luciole{animation:monte 1.7s ease-in infinite}
  .objet:hover .luciole:nth-of-type(2),.objet:focus-visible .luciole:nth-of-type(2){animation-delay:.55s}
  .objet:hover .luciole:nth-of-type(3),.objet:focus-visible .luciole:nth-of-type(3){animation-delay:1.1s}
  .objet:hover .coccinelle,.objet:focus-visible .coccinelle{animation:trotte 2.4s ease-in-out infinite alternate}
}
@keyframes tourne{to{transform:translateX(-192px)}}
@keyframes balance{0%,100%{transform:rotate(-1.6deg)}50%{transform:rotate(1.6deg)}}
@keyframes greffe{0%{opacity:0;transform:translateY(-120px)}20%{opacity:1}85%{opacity:1;transform:translateY(0)}100%{opacity:0;transform:translateY(0)}}
@keyframes monte{0%{opacity:0;transform:translateY(0)}25%{opacity:1}100%{opacity:0;transform:translateY(-30px)}}
@keyframes gravite{to{transform:rotate(360deg)}}
@keyframes flotte{to{transform:translateY(-10px)}}
@keyframes tangue{0%,100%{transform:rotate(-5deg)}50%{transform:rotate(5deg)}}
@keyframes houle{to{transform:translateX(-16px)}}
@keyframes saut{0%{transform:translate(0,0)}50%{transform:translate(-5px,-15px)}100%{transform:translate(-10px,-3px)}}
@keyframes trotte{to{transform:translateX(34px)}}

/* bulle d'information au survol */
.bulle{position:absolute;z-index:3;left:0;top:0;width:max-content;max-width:min(19rem,calc(100vw - 2rem));padding:.6rem .85rem .7rem;background:#f5e8cc;color:var(--encre);border-radius:6px;box-shadow:0 12px 32px rgba(4,10,18,.5);font-size:.95rem;line-height:1.4;pointer-events:none;opacity:0;transform:translateY(5px);transition:opacity .15s,transform .15s}
.bulle.visible{opacity:1;transform:none}
.bulle strong{display:block;font-size:1.1rem;font-weight:600;margin-bottom:.1rem}
.bulle em{display:block;margin-top:.35rem;color:#7a5418}
.bulle em:empty{display:none}

/* ---------- les tiroirs ---------- */
.tiroirs{max-width:74rem;margin:0 auto;padding:clamp(2.2rem,5vw,3.6rem) clamp(1.1rem,4vw,2.5rem) 0}
.tiroirs h2{margin:0 0 .35rem;font-weight:400;font-size:clamp(1.6rem,3vw,2.2rem);line-height:1.15;color:#f7ead0}
.tiroirs-intro{margin:0 0 1.4rem;max-width:44em;color:var(--papier-doux)}
.tiroirs-intro a{color:var(--papier);text-underline-offset:3px}
.tiroirs-intro a:focus-visible{outline:3px solid var(--laiton-clair);outline-offset:3px}
.rayon{display:flex;align-items:center;gap:.9rem;margin:16px 4px 12px;font-weight:400;font-style:italic;font-size:1.12rem;line-height:1.2;color:var(--laiton-clair)}
.rayon:first-child{margin-top:4px}
.rayon::before,.rayon::after{content:"";flex:1;height:2px;background:linear-gradient(#6b4229,#3a2314)}
.vignette{display:block;width:100%;max-width:17rem;height:auto;aspect-ratio:480/252;object-fit:cover;background:#1a100a;border:3px solid var(--laiton);border-radius:3px;box-shadow:0 0 0 1px #8a6a2c inset,0 2px 0 #3a2314}
.genre{max-width:30ch;margin-top:-.25rem;color:var(--papier-doux);font-size:.9rem;line-height:1.35}
.meuble{background:var(--carcasse);padding:12px;border-top:16px solid #6b4229;border-bottom:12px solid #4a2d1a;box-shadow:0 -4px 0 #8a5634,0 18px 30px rgba(4,10,18,.35)}
.casiers{list-style:none;margin:0;padding:0;display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr))}
.casiers li{display:flex}
.tiroir{flex:1;display:flex;flex-direction:column;align-items:center;gap:.75rem;padding:1.15rem 1rem 1.25rem;text-align:center;text-decoration:none;background-color:#6a4027;background-image:repeating-linear-gradient(180deg,rgba(255,236,200,.035) 0 2px,transparent 2px 9px);box-shadow:inset 0 2px 0 #8a5634,inset 0 -3px 0 #4a2c19;transition:transform .2s ease,box-shadow .2s ease,background-color .2s}
.porte-etiquette{display:inline-block;padding:.32rem .95rem .38rem;background:#efe0c2;color:var(--encre);border:3px solid var(--laiton);border-radius:3px;box-shadow:inset 0 0 0 1px #8a6a2c,0 1px 0 #3a2314;font-size:1.15rem;font-weight:600;line-height:1.2}
.poignee{width:74px;height:15px;border-radius:0 0 37px 37px/0 0 15px 15px;background:linear-gradient(#f1d58e,#a9812f);box-shadow:0 2px 0 #3a2314}
.desc{max-width:30ch;color:#f3e5ca;font-size:.97rem;line-height:1.45}
.progres{max-width:30ch;color:var(--laiton-clair);font-size:.93rem;font-style:italic;line-height:1.4}
.tiroir:hover,.tiroir:focus-visible{background-color:#734630;transform:translateY(5px);box-shadow:inset 0 2px 0 #9a6340,inset 0 -3px 0 #4a2c19,0 -7px 0 #0f0905}
.tiroir:focus-visible{outline:3px solid var(--laiton-clair);outline-offset:3px}
.vide{margin:0;padding:1.2rem;color:var(--papier-doux)}

/* ---------- le défi du jour ---------- */
.defi{max-width:74rem;margin:0 auto;padding:clamp(2.4rem,5vw,3.8rem) clamp(1.1rem,4vw,2.5rem) 0;scroll-margin-top:1rem}
.defi h2{margin:0 0 .35rem;font-weight:400;font-size:clamp(1.6rem,3vw,2.2rem);line-height:1.15;color:#f7ead0}
.defi-intro{margin:0 0 1.4rem;max-width:40em;color:var(--papier-doux)}
.fiches{display:grid;gap:1.6rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,19rem),1fr));align-items:start}
.fiche{position:relative;padding:1.6rem 1.3rem 1.3rem;background:#efe0c2;color:var(--encre);border-radius:3px;box-shadow:0 12px 26px rgba(4,10,18,.38);transform:rotate(-.6deg)}
.fiche:nth-child(2){transform:rotate(.5deg)}
.fiche:nth-child(3){transform:rotate(-.3deg)}
.fiche::before{content:"";position:absolute;top:.6rem;left:50%;width:14px;height:14px;margin-left:-7px;border-radius:50%;background:radial-gradient(circle at 35% 35%,#f6dea0,#b48a35 60%,#6d5120);box-shadow:0 2px 2px rgba(0,0,0,.35)}
.fiche h3{margin:.3rem 0 .6rem;font-size:1.3rem;font-weight:600;line-height:1.2}
.fiche p{margin:0 0 .75rem}
.fiche .petit{font-size:.9rem;color:#5a4630}
.fiche form{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin:0 0 .6rem}
.fiche label{font-weight:600}
.fiche input{width:7.5em;padding:.42rem .55rem;font:inherit;color:var(--encre);background:#fffaf0;border:2px solid #a98d5c;border-radius:4px}
.fiche input:focus-visible{outline:3px solid #2b6894;outline-offset:1px}
.bouton{display:inline-block;padding:.5rem .95rem;font:inherit;font-weight:600;color:#f7ead0;background:#2b1d12;border:0;border-radius:4px;text-decoration:none;cursor:pointer}
.bouton:hover{background:#4a3220}
.bouton:focus-visible{outline:3px solid #2b6894;outline-offset:2px}
.bouton[disabled]{opacity:.5;cursor:default}
.lien{color:#2b5f86;text-underline-offset:3px}
.essais{display:flex;flex-wrap:wrap;gap:.35rem;margin:0 0 .7rem;padding:0;list-style:none}
.essais li{padding:.12rem .5rem;border-radius:999px;background:#e2cfa6;font-size:.92rem}
.trajet{display:block;width:100%;height:74px;margin:.2rem 0 .8rem}
.trajet polyline{fill:none;stroke:#2b6894;stroke-width:1.6;vector-effect:non-scaling-stroke}

/* ---------- pied de page ---------- */
.pied{max-width:74rem;margin:0 auto;padding:1.9rem clamp(1.1rem,4vw,2.5rem) 2.6rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:.6rem 2rem;color:var(--papier-doux);font-size:.95rem}
.pied p{margin:0}
.pied a{color:var(--papier);text-underline-offset:3px}
.pied a:focus-visible{outline:3px solid var(--laiton-clair);outline-offset:3px}

/* ---------- téléphone : la pièce se fait glisser de côté ---------- */
@media (max-width:560px){
  /* tiroirs en lignes : la vignette à gauche, le texte à droite */
  .tiroir{display:grid;grid-template-columns:minmax(5.5rem,30%) 1fr;grid-auto-rows:min-content;column-gap:.85rem;row-gap:.3rem;align-content:start;align-items:start;justify-items:start;padding:.8rem;text-align:left}
  .tiroir .vignette{grid-column:1;grid-row:1 / span 3;max-width:none}
  .tiroir .progres[hidden]{display:none}
  .tiroir .porte-etiquette,.tiroir .genre,.tiroir .desc,.tiroir .progres{grid-column:2;max-width:none}
  .tiroir:not(:has(.vignette)){grid-template-columns:1fr}
  .tiroir:not(:has(.vignette)) > *{grid-column:1}
  .tiroir .poignee{display:none}
  .tiroir .porte-etiquette{font-size:1.05rem;padding:.25rem .7rem .3rem}
  .tiroir .genre{margin-top:0}
}
@media (max-width:760px){
  .astuce{display:block}
  .scene{overflow-x:auto;overflow-y:hidden;overscroll-behavior-x:contain;scrollbar-width:thin;scrollbar-color:#5e3a22 transparent}
  .scene-interieur{width:max-content}
  .piece{width:auto;height:clamp(340px,62vh,540px);max-width:none}
}
@media (prefers-reduced-motion:reduce){
  .js .halo{opacity:1;transition:none}
  .js .abat-jour{fill:#f2d394;transition:none}
  .filante{display:none}
  .tiroir,.bulle,.etiquette .papier{transition:none}
  .tiroir:hover,.tiroir:focus-visible{transform:none}
  .fiche,.fiche:nth-child(2),.fiche:nth-child(3){transform:none}
}
</style>
</head>
<body>
<header class="entete">
  <h1>Bienvenue aux <span class="insecable">Récréations</span></h1>
  <p>Ici, on joue avec les étoiles, les continents, les atomes, les nombres, les animaux, les îles et les échiquiers. Choisis un objet du salon pour l’ouvrir.</p>
  <p class="astuce">Fais glisser le salon pour en faire le tour.</p>
</header>

<main>
<div class="scene" id="scene">
 <div class="scene-interieur" id="scene-interieur">
  <svg class="piece" viewBox="0 40 1600 860" role="group" aria-labelledby="scene-titre">
   <title id="scene-titre">Un salon qui sert aussi de laboratoire : une bibliothèque avec un perroquet et un bateau en bouteille, une corde d’alpiniste et son piolet au mur, un fauteuil sous un lampadaire, une table basse avec un échiquier, un globe, un télescope tourné vers la fenêtre étoilée, un arbre en pot, une paillasse de chimie, un bonsaï de chêne creux sur sa sellette et un calendrier.</title>
   <defs>
    <linearGradient id="g-ciel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#081028"/><stop offset=".7" stop-color="#13234a"/><stop offset="1" stop-color="#1f3561"/></linearGradient>
    <linearGradient id="g-sol" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#46301f"/><stop offset="1" stop-color="#2c1b11"/></linearGradient>
    <linearGradient id="g-laiton" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f1d58e"/><stop offset=".45" stop-color="#c79c45"/><stop offset="1" stop-color="#7c5c22"/></linearGradient>
    <linearGradient id="g-tableau" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f0c27a"/><stop offset="1" stop-color="#c9785a"/></linearGradient>
    <linearGradient id="g-cuir" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a65d33"/><stop offset="1" stop-color="#6e3719"/></linearGradient>
    <radialGradient id="g-halo"><stop offset="0" stop-color="#ffcf7a" stop-opacity=".5"/><stop offset=".45" stop-color="#ffb85c" stop-opacity=".16"/><stop offset="1" stop-color="#ffb85c" stop-opacity="0"/></radialGradient>
    <radialGradient id="g-lune"><stop offset="0" stop-color="#dfe8ff" stop-opacity=".45"/><stop offset="1" stop-color="#dfe8ff" stop-opacity="0"/></radialGradient>
    <radialGradient id="g-nuage"><stop offset="0" stop-color="#c2b2ff" stop-opacity=".95"/><stop offset=".45" stop-color="#7e66e0" stop-opacity=".45"/><stop offset="1" stop-color="#6f5bd6" stop-opacity="0"/></radialGradient>
    <radialGradient id="g-ambre"><stop offset="0" stop-color="#fff0c2"/><stop offset=".45" stop-color="#f6b13c" stop-opacity=".95"/><stop offset="1" stop-color="#f2a531" stop-opacity="0"/></radialGradient>
    <radialGradient id="g-globe" cx=".36" cy=".3" r=".78"><stop offset="0" stop-color="#fff" stop-opacity=".32"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></radialGradient>
    <linearGradient id="g-filante" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#fff" stop-opacity=".95"/></linearGradient>
    <clipPath id="clip-fenetre"><path d="M505,560 V235 A210,140 0 0 1 925,235 V560 Z"/></clipPath>
    <clipPath id="clip-bouteille"><path d="M84,358 H178 Q188,358 190,368 V390 Q188,400 178,400 H84 Q66,400 66,379 Q66,358 84,358 Z"/></clipPath>
    <clipPath id="clip-globe"><circle cx="540" cy="612" r="48"/></clipPath>
    <pattern id="p-carreaux" width="36" height="36" patternUnits="userSpaceOnUse" x="1080" y="380"><rect width="36" height="36" fill="#4f6d73"/><rect x="1.5" y="1.5" width="33" height="33" fill="#5f7f85"/></pattern>
    <filter id="lueur" x="-35%" y="-35%" width="170%" height="170%"><feGaussianBlur in="SourceAlpha" stdDeviation="8" result="b"/><feFlood flood-color="#ffd27a" flood-opacity=".9"/><feComposite in2="b" operator="in" result="g"/><feMerge><feMergeNode in="g"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
    <filter id="flou" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="16"/></filter>
   </defs>

   <!-- lumières -->
   <g class="halos" aria-hidden="true">
    <circle class="halo" cx="255" cy="330" r="330" fill="url(#g-halo)"/>
    <circle class="halo" cx="1530" cy="250" r="290" fill="url(#g-halo)"/>
   </g>

   <!-- sol, plinthe, tapis -->
   <g aria-hidden="true">
    <rect x="-3000" y="754" width="7600" height="16" fill="#22150d"/>
    <rect x="-3000" y="770" width="7600" height="130" fill="url(#g-sol)"/>
    <path d="M-3000,789 H4600 M-3000,811 H4600 M-3000,837 H4600 M-3000,867 H4600" stroke="#2a190f" stroke-width="2" opacity=".5"/>
    <rect x="-3000" y="754" width="7600" height="2" fill="#3a271b"/>
    <ellipse cx="560" cy="834" rx="380" ry="44" fill="#62202f"/>
    <ellipse cx="560" cy="834" rx="356" ry="38" fill="none" stroke="#b88d45" stroke-width="3" opacity=".8"/>
    <ellipse cx="560" cy="834" rx="326" ry="31" fill="#6e2637"/>
   </g>

   <!-- fenêtre, ciel, rideaux -->
   <g class="fenetre" aria-hidden="true">
    <path d="M505,560 V235 A210,140 0 0 1 925,235 V560 Z" fill="url(#g-ciel)"/>
    <g clip-path="url(#clip-fenetre)">
     <ellipse cx="720" cy="330" rx="320" ry="44" transform="rotate(-24 720 330)" fill="#c9d6ff" opacity=".08" filter="url(#flou)"/>
     <circle cx="600" cy="178" r="74" fill="url(#g-lune)"/>
     <g>
        <circle cx="773" cy="109" r="0.9" fill="#ffffff" opacity="0.57"/>
        <circle cx="813" cy="405" r="1.1" fill="#ffe9c4" opacity="0.49"/>
        <circle cx="604" cy="371" r="1.1" fill="#ffe9c4" opacity="0.55"/>
        <circle cx="599" cy="366" r="1.6" fill="#ffffff" opacity="0.88"/>
        <circle cx="797" cy="252" r="0.8" fill="#ffffff" opacity="0.56"/>
        <circle cx="550" cy="270" r="0.9" fill="#ffffff" opacity="0.87"/>
        <circle cx="842" cy="429" r="1.1" fill="#ffe9c4" opacity="0.51"/>
        <circle cx="541" cy="231" r="1.3" fill="#ffffff" opacity="0.76"/>
        <circle cx="747" cy="418" r="0.7" fill="#ffffff" opacity="0.78"/>
        <circle cx="916" cy="486" r="1.6" fill="#ffffff" opacity="0.5"/>
        <circle cx="696" cy="477" r="0.8" fill="#ffffff" opacity="0.64"/>
        <circle cx="785" cy="417" r="1.3" fill="#ffffff" opacity="0.77"/>
        <circle cx="729" cy="209" r="1.0" fill="#ffffff" opacity="0.64"/>
        <circle cx="791" cy="481" r="1.6" fill="#ffffff" opacity="0.48"/>
        <circle cx="841" cy="280" r="0.7" fill="#ffffff" opacity="0.56"/>
        <circle cx="596" cy="325" r="1.3" fill="#ffffff" opacity="0.68"/>
        <circle cx="566" cy="436" r="1.1" fill="#ffe9c4" opacity="0.58"/>
        <circle cx="599" cy="551" r="1.1" fill="#ffffff" opacity="0.7"/>
        <circle cx="864" cy="167" r="0.8" fill="#ffe9c4" opacity="0.85"/>
        <circle cx="755" cy="273" r="1.1" fill="#ffffff" opacity="0.95"/>
        <circle cx="910" cy="489" r="0.7" fill="#ffffff" opacity="0.79"/>
        <circle cx="790" cy="342" r="0.9" fill="#ffffff" opacity="0.83"/>
        <circle cx="554" cy="295" r="1.0" fill="#ffffff" opacity="0.45"/>
        <circle cx="910" cy="444" r="1.1" fill="#ffffff" opacity="0.91"/>
        <circle cx="856" cy="328" r="0.8" fill="#ffffff" opacity="0.53"/>
        <circle cx="731" cy="451" r="1.1" fill="#ffffff" opacity="0.91"/>
        <circle cx="710" cy="149" r="0.9" fill="#ffffff" opacity="0.89"/>
        <circle cx="743" cy="134" r="1.3" fill="#ffffff" opacity="0.69"/>
        <circle cx="913" cy="340" r="0.8" fill="#cfe0ff" opacity="0.51"/>
        <circle cx="900" cy="173" r="1.1" fill="#ffe9c4" opacity="0.89"/>
        <circle cx="907" cy="520" r="1.6" fill="#ffffff" opacity="0.81"/>
        <circle cx="803" cy="279" r="1.3" fill="#cfe0ff" opacity="0.77"/>
        <circle cx="611" cy="127" r="0.7" fill="#ffffff" opacity="0.74"/>
        <circle cx="752" cy="101" r="1.3" fill="#ffffff" opacity="0.77"/>
        <circle cx="645" cy="331" r="0.9" fill="#ffffff" opacity="0.78"/>
        <circle cx="731" cy="426" r="1.1" fill="#ffffff" opacity="0.74"/>
        <circle cx="833" cy="465" r="0.8" fill="#ffe9c4" opacity="0.5"/>
        <circle cx="655" cy="285" r="1.6" fill="#ffffff" opacity="0.81"/>
        <circle cx="533" cy="429" r="1.6" fill="#ffffff" opacity="0.88"/>
        <circle cx="587" cy="341" r="0.8" fill="#ffffff" opacity="0.66"/>
        <circle cx="700" cy="495" r="0.7" fill="#ffffff" opacity="0.67"/>
        <circle cx="529" cy="552" r="1.6" fill="#ffffff" opacity="0.46"/>
        <circle cx="892" cy="483" r="0.8" fill="#cfe0ff" opacity="0.65"/>
        <circle cx="596" cy="280" r="0.7" fill="#ffffff" opacity="0.53"/>
        <circle cx="916" cy="218" r="1.6" fill="#ffffff" opacity="0.84"/>
        <circle cx="683" cy="533" r="1.6" fill="#cfe0ff" opacity="0.73"/>
        <circle cx="572" cy="233" r="0.7" fill="#ffffff" opacity="0.74"/>
        <circle cx="818" cy="124" r="1.1" fill="#ffffff" opacity="0.69"/>
        <circle cx="532" cy="329" r="1.6" fill="#ffffff" opacity="0.54"/>
        <circle cx="788" cy="205" r="0.7" fill="#ffffff" opacity="0.92"/>
        <circle cx="748" cy="116" r="0.7" fill="#ffffff" opacity="0.66"/>
        <circle cx="895" cy="191" r="1.3" fill="#ffffff" opacity="0.61"/>
        <circle cx="672" cy="403" r="0.9" fill="#ffffff" opacity="0.68"/>
        <circle cx="512" cy="380" r="1.1" fill="#ffffff" opacity="0.95"/>
        <circle cx="731" cy="328" r="0.8" fill="#ffffff" opacity="0.92"/>
        <circle cx="872" cy="266" r="0.8" fill="#ffffff" opacity="0.67"/>
        <circle cx="761" cy="546" r="1.3" fill="#ffffff" opacity="0.71"/>
        <circle cx="872" cy="218" r="0.7" fill="#ffffff" opacity="0.82"/>
        <circle cx="621" cy="373" r="1.3" fill="#ffffff" opacity="0.62"/>
        <circle cx="717" cy="212" r="1.6" fill="#ffe9c4" opacity="0.48"/>
        <circle cx="646" cy="157" r="0.9" fill="#cfe0ff" opacity="0.53"/>
        <circle cx="736" cy="292" r="0.7" fill="#ffffff" opacity="0.51"/>
        <circle cx="734" cy="477" r="1.1" fill="#ffe9c4" opacity="0.73"/>
        <circle cx="561" cy="238" r="1.6" fill="#ffffff" opacity="0.94"/>
        <circle cx="880" cy="193" r="0.8" fill="#ffffff" opacity="0.78"/>
        <circle cx="831" cy="499" r="1.0" fill="#ffffff" opacity="0.94"/>
        <circle cx="891" cy="205" r="0.8" fill="#ffffff" opacity="0.94"/>
        <circle cx="813" cy="249" r="1.0" fill="#ffffff" opacity="0.85"/>
        <circle cx="618" cy="455" r="0.7" fill="#ffffff" opacity="0.64"/>
        <circle cx="863" cy="199" r="1.6" fill="#ffffff" opacity="0.91"/>
        <circle cx="634" cy="459" r="0.8" fill="#ffffff" opacity="0.56"/>
        <circle cx="673" cy="224" r="0.7" fill="#ffffff" opacity="0.93"/>
        <circle cx="653" cy="329" r="1.3" fill="#ffffff" opacity="0.94"/>
        <circle cx="906" cy="219" r="0.7" fill="#ffffff" opacity="0.75"/>
        <circle cx="728" cy="150" r="2.1" fill="#fff8e6"/>
        <circle cx="758" cy="138" r="2.1" fill="#fff8e6"/>
        <circle cx="786" cy="147" r="2.1" fill="#fff8e6"/>
        <circle cx="813" cy="163" r="2.1" fill="#fff8e6"/>
        <circle cx="852" cy="168" r="2.1" fill="#fff8e6"/>
        <circle cx="854" cy="202" r="2.1" fill="#fff8e6"/>
        <circle cx="816" cy="198" r="2.1" fill="#fff8e6"/>
     </g>
     <circle cx="600" cy="178" r="26" fill="#efe6c8"/>
     <circle cx="592" cy="171" r="6" fill="#d9cfb0"/><circle cx="609" cy="186" r="8" fill="#d9cfb0"/><circle cx="604" cy="166" r="3.5" fill="#d9cfb0"/>
     <g transform="translate(872 289) rotate(-18)"><ellipse rx="14" ry="4.4" fill="none" stroke="#e6d5a0" stroke-width="2"/><circle r="6.2" fill="#e9cf8e"/><path d="M-14,0 A14,4.4 0 0 0 14,0" fill="none" stroke="#e6d5a0" stroke-width="2"/></g>
     <g class="filante" id="filante"><line x1="0" y1="0" x2="96" y2="0" stroke="url(#g-filante)" stroke-width="2.4" stroke-linecap="round" transform="translate(905 128) rotate(153)"/></g>
    </g>
    <path d="M505,560 V235 A210,140 0 0 1 925,235 V560 Z" fill="none" stroke="#6e4428" stroke-width="16"/>
    <path d="M715,95 V560 M505,330 H925 M505,445 H925" stroke="#6e4428" stroke-width="9" fill="none"/>
    <rect x="488" y="556" width="454" height="16" rx="2" fill="#7d522f"/><rect x="488" y="556" width="454" height="4" fill="#9b6b3f"/>
    <line x1="468" y1="80" x2="962" y2="80" stroke="url(#g-laiton)" stroke-width="7" stroke-linecap="round"/>
    <circle cx="462" cy="80" r="9" fill="url(#g-laiton)"/><circle cx="968" cy="80" r="9" fill="url(#g-laiton)"/>
    <path d="M474,84 C500,84 530,84 548,84 C540,200 520,330 512,420 C540,520 552,640 560,748 L452,748 C462,640 470,520 486,420 C470,330 468,200 474,84 Z" fill="#6c2232"/>
    <path d="M500,92 C505,250 495,350 498,418 M498,426 C490,560 480,650 470,744 M506,426 C516,560 530,650 542,744" stroke="#521827" stroke-width="3" fill="none"/>
    <ellipse cx="499" cy="422" rx="19" ry="6" fill="#c8a04a"/>
    <path d="M956,84 C930,84 900,84 882,84 C890,200 910,330 918,420 C890,520 878,640 870,748 L978,748 C968,640 960,520 944,420 C960,330 962,200 956,84 Z" fill="#6c2232"/>
    <path d="M930,92 C925,250 935,350 932,418 M932,426 C940,560 950,650 960,744 M924,426 C914,560 900,650 888,744" stroke="#521827" stroke-width="3" fill="none"/>
    <ellipse cx="931" cy="422" rx="19" ry="6" fill="#c8a04a"/>
   </g>

   <!-- bibliothèque -->
   <g aria-hidden="true">
    <rect x="24" y="164" width="212" height="10" fill="#6b4229"/>
    <rect x="30" y="172" width="200" height="588" fill="#5e3a22"/>
    <rect x="42" y="182" width="176" height="566" fill="#24160d"/>
    <g>
      <rect x="44" y="203" width="12" height="87" fill="#5b6b3a" transform="rotate(14 56 290)"/>
      <rect x="80" y="205" width="11" height="85" fill="#35506e" transform="rotate(14 91 290)"/>
      <rect x="115" y="223" width="10" height="67" fill="#3c6b4a"/>
      <rect x="115" y="230" width="10" height="3" fill="#000" opacity=".18"/>
      <rect x="143" y="277" width="47" height="13" fill="#8c3b2f"/>
      <rect x="140" y="265" width="53" height="12" fill="#8c3b2f"/>
      <rect x="44" y="313" width="12" height="97" fill="#c19a4a"/>
      <rect x="44" y="320" width="12" height="3" fill="#000" opacity=".18"/>
      <rect x="44" y="429" width="15" height="101" fill="#7d2f3f"/>
      <rect x="44" y="436" width="15" height="3" fill="#000" opacity=".18"/>
      <rect x="61" y="518" width="48" height="12" fill="#8a4f2a"/>
      <rect x="65" y="507" width="44" height="11" fill="#5b6b3a"/>
      <rect x="125" y="449" width="17" height="81" fill="#8a4f2a"/>
      <rect x="125" y="456" width="17" height="3" fill="#000" opacity=".18"/>
      <rect x="143" y="520" width="49" height="10" fill="#35506e"/>
      <rect x="145" y="511" width="51" height="9" fill="#6e4b7a"/>
      <rect x="146" y="501" width="46" height="10" fill="#3c6b4a"/>
      <rect x="44" y="582" width="17" height="68" fill="#2f5d62"/>
      <rect x="44" y="589" width="17" height="3" fill="#000" opacity=".18"/>
      <rect x="62" y="552" width="16" height="98" fill="#43566b"/>
      <rect x="62" y="559" width="16" height="3" fill="#000" opacity=".18"/>
      <rect x="79" y="573" width="16" height="77" fill="#2f5d62"/>
      <rect x="79" y="580" width="16" height="3" fill="#000" opacity=".18"/>
      <rect x="95" y="587" width="13" height="63" fill="#7d2f3f"/>
      <rect x="95" y="594" width="13" height="3" fill="#000" opacity=".18"/>
      <rect x="108" y="578" width="10" height="72" fill="#3c6b4a"/>
      <rect x="108" y="585" width="10" height="3" fill="#000" opacity=".18"/>
      <rect x="119" y="548" width="18" height="102" fill="#5b6b3a"/>
      <rect x="119" y="555" width="18" height="3" fill="#000" opacity=".18"/>
      <rect x="137" y="552" width="20" height="98" fill="#3c6b4a"/>
      <rect x="137" y="559" width="20" height="3" fill="#000" opacity=".18"/>
      <rect x="182" y="577" width="17" height="73" fill="#c19a4a"/>
      <rect x="182" y="584" width="17" height="3" fill="#000" opacity=".18"/>
      <rect x="44" y="698" width="15" height="50" fill="#c19a4a"/>
      <rect x="44" y="705" width="15" height="3" fill="#000" opacity=".18"/>
      <rect x="61" y="677" width="14" height="71" fill="#35506e"/>
      <rect x="61" y="684" width="14" height="3" fill="#000" opacity=".18"/>
      <rect x="75" y="670" width="17" height="78" fill="#7d2f3f"/>
      <rect x="75" y="677" width="17" height="3" fill="#000" opacity=".18"/>
      <rect x="92" y="683" width="15" height="65" fill="#7d2f3f"/>
      <rect x="92" y="690" width="15" height="3" fill="#000" opacity=".18"/>
      <rect x="107" y="676" width="13" height="72" fill="#2f5d62"/>
      <rect x="107" y="683" width="13" height="3" fill="#000" opacity=".18"/>
      <rect x="120" y="694" width="14" height="54" fill="#8a4f2a"/>
      <rect x="120" y="701" width="14" height="3" fill="#000" opacity=".18"/>
      <rect x="135" y="685" width="15" height="63" fill="#b07a3a"/>
      <rect x="135" y="692" width="15" height="3" fill="#000" opacity=".18"/>
      <rect x="151" y="687" width="19" height="61" fill="#6e4b7a"/>
      <rect x="151" y="694" width="19" height="3" fill="#000" opacity=".18"/>
      <rect x="170" y="677" width="17" height="71" fill="#8a4f2a" transform="rotate(14 187 748)"/>
    </g>
    <rect x="42" y="290" width="176" height="10" fill="#6b4229"/><rect x="42" y="410" width="176" height="10" fill="#6b4229"/>
    <rect x="42" y="530" width="176" height="10" fill="#6b4229"/><rect x="42" y="650" width="176" height="10" fill="#6b4229"/>
    <rect x="30" y="748" width="200" height="12" fill="#4a2d1a"/>
   </g>

   <!-- lampadaire et fauteuil -->
   <g aria-hidden="true">
    <ellipse cx="255" cy="768" rx="32" ry="7" fill="#3a2a1c"/>
    <line x1="255" y1="766" x2="255" y2="330" stroke="url(#g-laiton)" stroke-width="6"/>
    <path class="abat-jour" d="M212,330 L298,330 L284,262 L226,262 Z"/>
    <ellipse cx="255" cy="330" rx="43" ry="6" fill="#fff1c9" opacity=".85"/>
    <ellipse cx="255" cy="262" rx="29" ry="4" fill="#caa468"/>
    <path d="M300,606 Q300,556 345,556 L428,556 Q470,556 470,606 L470,700 L300,700 Z" fill="url(#g-cuir)"/>
    <path d="M318,600 Q320,572 350,572 L424,572 Q452,572 452,600" fill="none" stroke="#5e2e14" stroke-width="3" opacity=".6"/>
    <rect x="320" y="676" width="130" height="40" rx="12" fill="#9b5530"/>
    <rect x="284" y="618" width="48" height="122" rx="20" fill="#8a4a26"/>
    <rect x="438" y="618" width="48" height="122" rx="20" fill="#8a4a26"/>
    <rect x="290" y="712" width="190" height="38" rx="6" fill="#77401f"/>
    <g transform="rotate(-9 356 654)"><path d="M320,626 Q356,614 392,626 Q402,653 392,680 Q356,692 320,680 Q310,653 320,626 Z" fill="#c9973a"/><path d="M330,640 Q356,652 382,640 M330,668 Q356,656 382,668" stroke="#a87a26" stroke-width="2" fill="none"/><circle cx="356" cy="654" r="3.2" fill="#8d6624"/></g>
    <rect x="322" y="392" width="124" height="94" fill="url(#g-laiton)"/><rect x="328" y="398" width="112" height="82" fill="#5a4318"/>
    <rect x="331" y="401" width="106" height="76" fill="url(#g-tableau)"/>
    <circle cx="410" cy="424" r="8" fill="#fbe3a4"/>
    <path d="M331,477 L331,452 L352,432 L368,446 L388,424 L412,448 L426,438 L437,446 L437,477 Z" fill="#5a6b7a"/>
    <path d="M331,477 L331,463 Q360,452 384,462 T437,458 L437,477 Z" fill="#3f5245"/>
    <path d="M346,472 l6,-16 l6,16 Z M362,474 l5,-13 l5,13 Z M414,472 l6,-17 l6,17 Z" fill="#26372d"/>
    <rect x="300" y="748" width="12" height="18" fill="#2c1b11"/><rect x="458" y="748" width="12" height="18" fill="#2c1b11"/>
   </g>

   <!-- coin labo : carrelage, affiche, étagère, applique, paillasse -->
   <g aria-hidden="true">
    <rect x="1080" y="380" width="530" height="222" fill="url(#p-carreaux)"/>
    <rect x="1078" y="378" width="6" height="226" fill="#3e575c"/>
    <rect x="1112" y="118" width="236" height="134" fill="#24170e"/>
    <rect x="1120" y="126" width="220" height="118" fill="#c6b994"/>
    <g>
      <rect x="1131" y="132" width="10" height="10" fill="#e8e2d0"/>
      <rect x="1318" y="132" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="143" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="143" width="10" height="10" fill="#e0a35a"/>
      <rect x="1263" y="143" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="143" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="143" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="143" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="143" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="143" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="154" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="154" width="10" height="10" fill="#e0a35a"/>
      <rect x="1263" y="154" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="154" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="154" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="154" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="154" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="154" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="165" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="165" width="10" height="10" fill="#e0a35a"/>
      <rect x="1153" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1164" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1175" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1186" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1197" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1208" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1219" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1230" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1241" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1252" y="165" width="10" height="10" fill="#d8c06a"/>
      <rect x="1263" y="165" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="165" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="165" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="165" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="165" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="165" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="176" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="176" width="10" height="10" fill="#e0a35a"/>
      <rect x="1153" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1164" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1175" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1186" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1197" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1208" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1219" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1230" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1241" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1252" y="176" width="10" height="10" fill="#d8c06a"/>
      <rect x="1263" y="176" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="176" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="176" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="176" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="176" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="176" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="187" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="187" width="10" height="10" fill="#e0a35a"/>
      <rect x="1153" y="187" width="10" height="10" fill="#c98ab0"/>
      <rect x="1164" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1175" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1186" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1197" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1208" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1219" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1230" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1241" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1252" y="187" width="10" height="10" fill="#d8c06a"/>
      <rect x="1263" y="187" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="187" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="187" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="187" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="187" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="187" width="10" height="10" fill="#9a86c9"/>
      <rect x="1131" y="198" width="10" height="10" fill="#d9705a"/>
      <rect x="1142" y="198" width="10" height="10" fill="#e0a35a"/>
      <rect x="1153" y="198" width="10" height="10" fill="#c98ab0"/>
      <rect x="1164" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1175" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1186" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1197" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1208" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1219" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1230" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1241" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1252" y="198" width="10" height="10" fill="#d8c06a"/>
      <rect x="1263" y="198" width="10" height="10" fill="#7fb07a"/>
      <rect x="1274" y="198" width="10" height="10" fill="#7fb07a"/>
      <rect x="1285" y="198" width="10" height="10" fill="#7fb07a"/>
      <rect x="1296" y="198" width="10" height="10" fill="#7fb07a"/>
      <rect x="1307" y="198" width="10" height="10" fill="#6fb3c9"/>
      <rect x="1318" y="198" width="10" height="10" fill="#9a86c9"/>
      <rect x="1153" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1164" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1175" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1186" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1197" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1208" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1219" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1230" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1241" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1252" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1263" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1274" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1285" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1296" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1307" y="214" width="10" height="10" fill="#c98ab0"/>
      <rect x="1153" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1164" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1175" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1186" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1197" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1208" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1219" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1230" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1241" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1252" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1263" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1274" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1285" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1296" y="225" width="10" height="10" fill="#c98ab0"/>
      <rect x="1307" y="225" width="10" height="10" fill="#c98ab0"/>
    </g>
    <rect x="1096" y="330" width="480" height="12" fill="#6b4229"/>
    <path d="M1124,342 h22 l-22,28 Z M1544,342 h22 v28 Z" fill="#5a3622"/>
    <rect x="1118" y="286" width="30" height="44" rx="4" fill="#5a3417"/><rect x="1126" y="274" width="14" height="14" fill="#5a3417"/><rect x="1124" y="268" width="18" height="7" rx="2" fill="#2b2b2b"/><rect x="1122" y="300" width="22" height="16" fill="#d9ccb0"/>
    <rect x="1160" y="292" width="34" height="38" rx="5" fill="#cfe6ee" fill-opacity=".22" stroke="#d7ecf2" stroke-width="2"/><rect x="1162" y="306" width="30" height="22" rx="3" fill="#3f7fb5"/>
    <rect x="1206" y="262" width="18" height="68" rx="3" fill="#3c6b4a"/><rect x="1208" y="286" width="14" height="18" fill="#d9ccb0"/>
    <circle cx="1258" cy="308" r="22" fill="#cfe6ee" fill-opacity=".2" stroke="#d7ecf2" stroke-width="2"/><path d="M1237,314 A22,22 0 0 0 1279,314 Z" fill="#d99a3c"/><rect x="1252" y="270" width="12" height="18" fill="#cfe6ee" fill-opacity=".2" stroke="#d7ecf2" stroke-width="2"/>
    <rect x="1296" y="318" width="62" height="12" fill="#43566b"/><rect x="1300" y="307" width="56" height="11" fill="#8c3b2f"/><rect x="1294" y="297" width="60" height="10" fill="#c19a4a"/>
    <path d="M1394,284 h32 v6 h-32 Z M1394,324 h32 v6 h-32 Z" fill="#6b4229"/><path d="M1399,290 L1421,290 L1410,307 L1421,324 L1399,324 L1410,307 Z" fill="#cfe6ee" fill-opacity=".25" stroke="#d7ecf2" stroke-width="1.5"/><path d="M1403,324 L1417,324 L1410,314 Z M1404,293 L1416,293 L1410,301 Z" fill="#e2c48a"/>
    <rect x="1462" y="300" width="22" height="30" rx="3" fill="#7d2f3f"/><rect x="1468" y="288" width="10" height="12" fill="#2b2b2b"/>
    <rect x="1496" y="306" width="20" height="24" rx="3" fill="#35506e"/><rect x="1501" y="296" width="10" height="10" fill="#2b2b2b"/>
    <rect x="1564" y="216" width="6" height="26" rx="2" fill="url(#g-laiton)"/><path d="M1549,236 h16" stroke="url(#g-laiton)" stroke-width="5"/>
    <path class="abat-jour" d="M1528,232 Q1530,204 1548,198 Q1566,204 1568,232 Z"/>
    <rect x="1078" y="600" width="508" height="18" fill="#263034"/><rect x="1078" y="600" width="508" height="3" fill="#3b464b"/>
    <rect x="1090" y="618" width="484" height="140" fill="#6b4026"/>
    <rect x="1102" y="630" width="226" height="40" fill="#7a4b2b"/><rect x="1338" y="630" width="226" height="40" fill="#7a4b2b"/>
    <rect x="1102" y="680" width="226" height="68" fill="#7a4b2b"/><rect x="1338" y="680" width="226" height="68" fill="#7a4b2b"/>
    <rect x="1200" y="646" width="30" height="6" rx="3" fill="url(#g-laiton)"/><rect x="1436" y="646" width="30" height="6" rx="3" fill="url(#g-laiton)"/>
    <rect x="1316" y="700" width="6" height="26" rx="3" fill="url(#g-laiton)"/><rect x="1344" y="700" width="6" height="26" rx="3" fill="url(#g-laiton)"/>
    <rect x="1090" y="756" width="484" height="14" fill="#3a2416"/>
   </g>

   <!-- Ménagerie : l'ara sur la bibliothèque -->
   <?= ouvre('Menagerie', 'perroquet') ?>
    <rect class="zone" x="96" y="56" width="92" height="246"/>
    <g class="forme">
     <path d="M149,152 L160,150 L182,280 L178,294 L172,282 Z" fill="#a8261f"/>
     <path d="M162,225 L173,225 L182,280 L178,294 L172,282 Z" fill="#24539a"/>
     <path d="M141,150 L157,148 L176,288 L171,304 L164,290 Z" fill="#c9302a"/>
     <path d="M154,230 L168,229 L176,288 L171,304 L164,290 Z" fill="#2c64b5"/>
     <ellipse cx="148" cy="120" rx="21" ry="36" transform="rotate(-12 148 120)" fill="#d63a2f"/>
     <g class="aile">
      <path d="M146,96 C170,98 178,130 172,160 C164,150 152,132 146,96 Z" fill="#f2c230"/>
      <path d="M152,118 C172,124 176,146 172,162 C164,154 156,140 152,118 Z" fill="#4f9a3e"/>
      <path d="M156,138 C172,146 175,160 171,172 C164,164 158,152 156,138 Z" fill="#2c64b5"/>
     </g>
     <g class="tete">
      <circle cx="136" cy="80" r="18" fill="#d63a2f"/>
      <ellipse cx="128" cy="83" rx="9" ry="8" fill="#f1ece2"/>
      <circle cx="129" cy="80" r="3.2" fill="#f6e7c1"/><circle cx="129" cy="80" r="1.7" fill="#1a1a1a"/>
      <path d="M121,75 C107,75 103,90 112,99 C113,90 118,86 124,87 Z" fill="#e9dcc4"/>
      <path d="M117,90 C114,94 116,99 121,97 C124,95 124,91 121,89 Z" fill="#2a2420"/>
     </g>
     <path d="M142,152 l-4,12 M151,152 l2,12" stroke="#8a857a" stroke-width="4" stroke-linecap="round"/>
    </g>
    <?= etiquette('Menagerie', 300, 118, -3) ?>
   <?= ferme('Menagerie') ?>

   <!-- Archipel Tycoon : le bateau en bouteille, sur la bibliothèque -->
   <?= ouvre('ArchipelTycoon', 'bouteille') ?>
    <rect class="zone" x="58" y="344" width="164" height="70"/>
    <g class="forme">
     <path d="M90,410 l6,-10 h14 l6,10 Z M158,410 l6,-10 h14 l6,10 Z" fill="#6b4229"/>
     <g clip-path="url(#clip-bouteille)">
      <rect x="60" y="354" width="136" height="52" fill="#18324a"/>
      <g class="vagues"><path d="M40,392 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 q8,-5 16,0 V406 H40 Z" fill="#2f78a8"/></g>
      <path d="M74,397 q15,-15 32,0 Z" fill="#d9b36a"/>
      <path d="M90,394 q-3,-12 2,-21" stroke="#6b4229" stroke-width="2.6" fill="none" stroke-linecap="round"/>
      <path d="M92,373 q-10,-2 -14,6 M92,373 q8,-6 14,0 M92,373 q-3,-8 -11,-9 M92,373 q6,-8 13,-5" stroke="#4f9a3e" stroke-width="3" fill="none" stroke-linecap="round"/>
      <g class="navire">
       <path d="M120,389 h46 l-7,8 h-33 Z" fill="#7a3f20"/>
       <path d="M134,389 V363 M150,389 V359" stroke="#4a2d1a" stroke-width="2"/>
       <path d="M135,365 q10,7 0,21 Z M151,361 q12,8 0,25 Z" fill="#f4ecd8"/>
       <path d="M150,359 l9,2.5 -9,3 Z" fill="#c9302a"/>
      </g>
     </g>
     <path d="M84,356 H178 Q190,356 192,366 H206 Q210,366 210,371 V387 Q210,392 206,392 H192 Q190,402 178,402 H84 Q64,402 64,379 Q64,356 84,356 Z" fill="#cfe6ee" fill-opacity=".1" stroke="#d7ecf2" stroke-opacity=".75" stroke-width="2.5"/>
     <rect x="208" y="368" width="10" height="22" rx="2" fill="#b8875a"/>
     <path d="M88,362 H168" stroke="#fff" stroke-opacity=".45" stroke-width="3" stroke-linecap="round"/>
    </g>
    <?= etiquette('ArchipelTycoon', 136, 466, -2, [138, 420]) ?>
   <?= ferme('ArchipelTycoon') ?>

   <!-- Cordée : la corde d'alpiniste et son piolet, au mur -->
   <?= ouvre('Cordee', 'corde') ?>
    <rect class="zone" x="330" y="152" width="124" height="186"/>
    <g class="forme">
     <path d="M356,182 L438,318" stroke="#8a5a34" stroke-width="7" stroke-linecap="round"/>
     <path d="M435,313 l8,15 -2,-17 Z" fill="#9aa3a8"/>
     <path d="M334,176 Q350,166 372,176 L369,183 Q352,176 337,183 Z" fill="#b3bbc0"/>
     <path d="M350,176 l11,-9 5,5 -9,9 Z" fill="#8f979c"/>
     <circle cx="392" cy="168" r="4" fill="url(#g-laiton)"/>
     <g class="rouleau">
      <ellipse cx="392" cy="181" rx="6" ry="10" fill="none" stroke="#c0c6ca" stroke-width="3"/>
      <g fill="none" stroke-linecap="round">
       <ellipse cx="393" cy="246" rx="40" ry="55" stroke="#9e3626" stroke-width="5"/>
       <ellipse cx="392" cy="246" rx="35" ry="52" stroke="#c4472f" stroke-width="7"/>
       <ellipse cx="391" cy="248" rx="29" ry="47" stroke="#d65a3d" stroke-width="6"/>
       <ellipse cx="392" cy="246" rx="35" ry="52" stroke="#f2c94c" stroke-width="2" stroke-dasharray="3 10"/>
      </g>
      <rect x="380" y="189" width="24" height="15" rx="4" fill="#b8402c"/>
      <path d="M401,296 q7,14 1,28" stroke="#c4472f" stroke-width="6" fill="none" stroke-linecap="round"/>
     </g>
    </g>
    <?= etiquette('Cordee', 392, 362, 3, [402, 324]) ?>
   <?= ferme('Cordee') ?>

   <!-- Échecs à la carte : l'échiquier sur la table basse -->
   <?= ouvre('EchecsALaCarte', 'echecs') ?>
    <rect class="zone" x="262" y="700" width="242" height="182"/>
    <g class="forme"><g transform="translate(383 874) scale(1.35) translate(-383 -874)">
     <ellipse cx="383" cy="877" rx="96" ry="6" fill="#000" opacity=".25"/>
     <rect x="320" y="834" width="7" height="32" fill="#4a2d1a"/><rect x="440" y="834" width="7" height="32" fill="#4a2d1a"/>
     <polygon points="312,800 454,800 470,830 296,830" fill="#8f5a34"/>
     <rect x="296" y="830" width="174" height="10" fill="#6e4428"/>
     <path d="M302,840 h10 v8 q3,6 0,12 v14 h-10 v-14 q-3,-6 0,-12 Z M454,840 h10 v8 q3,6 0,12 v14 h-10 v-14 q-3,-6 0,-12 Z" fill="#5b3822"/>
     <g>
      <polygon points="324.5,799.5 441.5,799.5 456.5,830.5 309.5,830.5" fill="#6b5b95"/>
      <polygon points="326.0,802.00 340.2,802.00 338.9,805.25 324.2,805.25" fill="#f3ead0"/>
      <polygon points="340.2,802.00 354.5,802.00 353.6,805.25 338.9,805.25" fill="#7cad5e"/>
      <polygon points="354.5,802.00 368.8,802.00 368.3,805.25 353.6,805.25" fill="#f3ead0"/>
      <polygon points="368.8,802.00 383.0,802.00 383.0,805.25 368.3,805.25" fill="#7cad5e"/>
      <polygon points="383.0,802.00 397.2,802.00 397.7,805.25 383.0,805.25" fill="#f3ead0"/>
      <polygon points="397.2,802.00 411.5,802.00 412.4,805.25 397.7,805.25" fill="#7cad5e"/>
      <polygon points="411.5,802.00 425.8,802.00 427.1,805.25 412.4,805.25" fill="#f3ead0"/>
      <polygon points="425.8,802.00 440.0,802.00 441.8,805.25 427.1,805.25" fill="#7cad5e"/>
      <polygon points="324.2,805.25 338.9,805.25 337.6,808.50 322.5,808.50" fill="#7cad5e"/>
      <polygon points="338.9,805.25 353.6,805.25 352.8,808.50 337.6,808.50" fill="#f3ead0"/>
      <polygon points="353.6,805.25 368.3,805.25 367.9,808.50 352.8,808.50" fill="#7cad5e"/>
      <polygon points="368.3,805.25 383.0,805.25 383.0,808.50 367.9,808.50" fill="#f3ead0"/>
      <polygon points="383.0,805.25 397.7,805.25 398.1,808.50 383.0,808.50" fill="#7cad5e"/>
      <polygon points="397.7,805.25 412.4,805.25 413.2,808.50 398.1,808.50" fill="#f3ead0"/>
      <polygon points="412.4,805.25 427.1,805.25 428.4,808.50 413.2,808.50" fill="#7cad5e"/>
      <polygon points="427.1,805.25 441.8,805.25 443.5,808.50 428.4,808.50" fill="#f3ead0"/>
      <polygon points="322.5,808.50 337.6,808.50 336.3,811.75 320.8,811.75" fill="#f3ead0"/>
      <polygon points="337.6,808.50 352.8,808.50 351.9,811.75 336.3,811.75" fill="#7cad5e"/>
      <polygon points="352.8,808.50 367.9,808.50 367.4,811.75 351.9,811.75" fill="#f3ead0"/>
      <polygon points="367.9,808.50 383.0,808.50 383.0,811.75 367.4,811.75" fill="#7cad5e"/>
      <polygon points="383.0,808.50 398.1,808.50 398.6,811.75 383.0,811.75" fill="#f3ead0"/>
      <polygon points="398.1,808.50 413.2,808.50 414.1,811.75 398.6,811.75" fill="#7cad5e"/>
      <polygon points="413.2,808.50 428.4,808.50 429.7,811.75 414.1,811.75" fill="#f3ead0"/>
      <polygon points="428.4,808.50 443.5,808.50 445.2,811.75 429.7,811.75" fill="#7cad5e"/>
      <polygon points="320.8,811.75 336.3,811.75 335.0,815.00 319.0,815.00" fill="#7cad5e"/>
      <polygon points="336.3,811.75 351.9,811.75 351.0,815.00 335.0,815.00" fill="#f3ead0"/>
      <polygon points="351.9,811.75 367.4,811.75 367.0,815.00 351.0,815.00" fill="#7cad5e"/>
      <polygon points="367.4,811.75 383.0,811.75 383.0,815.00 367.0,815.00" fill="#f3ead0"/>
      <polygon points="383.0,811.75 398.6,811.75 399.0,815.00 383.0,815.00" fill="#7cad5e"/>
      <polygon points="398.6,811.75 414.1,811.75 415.0,815.00 399.0,815.00" fill="#f3ead0"/>
      <polygon points="414.1,811.75 429.7,811.75 431.0,815.00 415.0,815.00" fill="#7cad5e"/>
      <polygon points="429.7,811.75 445.2,811.75 447.0,815.00 431.0,815.00" fill="#f3ead0"/>
      <polygon points="319.0,815.00 335.0,815.00 333.7,818.25 317.2,818.25" fill="#f3ead0"/>
      <polygon points="335.0,815.00 351.0,815.00 350.1,818.25 333.7,818.25" fill="#7cad5e"/>
      <polygon points="351.0,815.00 367.0,815.00 366.6,818.25 350.1,818.25" fill="#f3ead0"/>
      <polygon points="367.0,815.00 383.0,815.00 383.0,818.25 366.6,818.25" fill="#7cad5e"/>
      <polygon points="383.0,815.00 399.0,815.00 399.4,818.25 383.0,818.25" fill="#f3ead0"/>
      <polygon points="399.0,815.00 415.0,815.00 415.9,818.25 399.4,818.25" fill="#7cad5e"/>
      <polygon points="415.0,815.00 431.0,815.00 432.3,818.25 415.9,818.25" fill="#f3ead0"/>
      <polygon points="431.0,815.00 447.0,815.00 448.8,818.25 432.3,818.25" fill="#7cad5e"/>
      <polygon points="317.2,818.25 333.7,818.25 332.4,821.50 315.5,821.50" fill="#7cad5e"/>
      <polygon points="333.7,818.25 350.1,818.25 349.2,821.50 332.4,821.50" fill="#f3ead0"/>
      <polygon points="350.1,818.25 366.6,818.25 366.1,821.50 349.2,821.50" fill="#7cad5e"/>
      <polygon points="366.6,818.25 383.0,818.25 383.0,821.50 366.1,821.50" fill="#f3ead0"/>
      <polygon points="383.0,818.25 399.4,818.25 399.9,821.50 383.0,821.50" fill="#7cad5e"/>
      <polygon points="399.4,818.25 415.9,818.25 416.8,821.50 399.9,821.50" fill="#f3ead0"/>
      <polygon points="415.9,818.25 432.3,818.25 433.6,821.50 416.8,821.50" fill="#7cad5e"/>
      <polygon points="432.3,818.25 448.8,818.25 450.5,821.50 433.6,821.50" fill="#f3ead0"/>
      <polygon points="315.5,821.50 332.4,821.50 331.1,824.75 313.8,824.75" fill="#f3ead0"/>
      <polygon points="332.4,821.50 349.2,821.50 348.4,824.75 331.1,824.75" fill="#7cad5e"/>
      <polygon points="349.2,821.50 366.1,821.50 365.7,824.75 348.4,824.75" fill="#f3ead0"/>
      <polygon points="366.1,821.50 383.0,821.50 383.0,824.75 365.7,824.75" fill="#7cad5e"/>
      <polygon points="383.0,821.50 399.9,821.50 400.3,824.75 383.0,824.75" fill="#f3ead0"/>
      <polygon points="399.9,821.50 416.8,821.50 417.6,824.75 400.3,824.75" fill="#7cad5e"/>
      <polygon points="416.8,821.50 433.6,821.50 434.9,824.75 417.6,824.75" fill="#f3ead0"/>
      <polygon points="433.6,821.50 450.5,821.50 452.2,824.75 434.9,824.75" fill="#7cad5e"/>
      <polygon points="313.8,824.75 331.1,824.75 329.8,828.00 312.0,828.00" fill="#7cad5e"/>
      <polygon points="331.1,824.75 348.4,824.75 347.5,828.00 329.8,828.00" fill="#f3ead0"/>
      <polygon points="348.4,824.75 365.7,824.75 365.2,828.00 347.5,828.00" fill="#7cad5e"/>
      <polygon points="365.7,824.75 383.0,824.75 383.0,828.00 365.2,828.00" fill="#f3ead0"/>
      <polygon points="383.0,824.75 400.3,824.75 400.8,828.00 383.0,828.00" fill="#7cad5e"/>
      <polygon points="400.3,824.75 417.6,824.75 418.5,828.00 400.8,828.00" fill="#f3ead0"/>
      <polygon points="417.6,824.75 434.9,824.75 436.2,828.00 418.5,828.00" fill="#7cad5e"/>
      <polygon points="434.9,824.75 452.2,824.75 454.0,828.00 436.2,828.00" fill="#f3ead0"/>
      <g transform="translate(360.6 807.0)"><g><ellipse cy="0" rx="6.5" ry="2.2" fill="#4b3f72" stroke="#2f2750"/><path d="M-5,0 Q-5,-3 -3,-5 L-2,-8.5 L2,-8.5 L3,-5 Q5,-3 5,0 Z" fill="#4b3f72" stroke="#2f2750"/><circle cy="-12" r="4.6" fill="#4b3f72" stroke="#2f2750"/><circle cx="-1.7" cy="-12.4" r="0.95" fill="#fff"/><circle cx="1.7" cy="-12.4" r="0.95" fill="#fff"/></g></g>
      <g transform="translate(406.0 810.3)"><g class="cavalier"><ellipse cy="0" rx="7" ry="2.3" fill="#4b3f72" stroke="#2f2750"/><path d="M-6,0 L6,0 L5,-4 Q7.5,-12 2.5,-20 Q-1,-24.5 -6.5,-21 L-9.5,-15.5 Q-9,-12.5 -5.5,-13.8 Q-3,-12 -4,-8.5 Q-6,-5 -6,0 Z" fill="#4b3f72" stroke="#2f2750"/><circle cx="-2.5" cy="-17.6" r="1.15" fill="#fff"/></g></g>
      <g transform="translate(358.0 820.0)"><g><ellipse cy="0" rx="6.5" ry="2.2" fill="#f6f0e0" stroke="#b9ab8c"/><path d="M-5,0 Q-5,-3 -3,-5 L-2,-8.5 L2,-8.5 L3,-5 Q5,-3 5,0 Z" fill="#f6f0e0" stroke="#b9ab8c"/><circle cy="-12" r="4.6" fill="#f6f0e0" stroke="#b9ab8c"/><circle cx="-1.7" cy="-12.4" r="0.95" fill="#3b2f55"/><circle cx="1.7" cy="-12.4" r="0.95" fill="#3b2f55"/></g></g>
      <g transform="translate(391.6 823.3)"><ellipse cy="0" rx="8.5" ry="2.7" fill="#f6f0e0" stroke="#b9ab8c"/><path d="M-7,0 Q-7,-4 -4,-6 L-3,-18 Q-6,-20 -5,-22.5 L5,-22.5 Q6,-20 3,-18 L4,-6 Q7,-4 7,0 Z" fill="#f6f0e0" stroke="#b9ab8c"/><rect x="-1.2" y="-31" width="2.4" height="8.5" fill="#f6f0e0" stroke="#b9ab8c" stroke-width=".8"/><rect x="-3.8" y="-28.2" width="7.6" height="2.4" fill="#f6f0e0" stroke="#b9ab8c" stroke-width=".8"/><circle cx="-1.9" cy="-13.5" r="1.05" fill="#3b2f55"/><circle cx="1.9" cy="-13.5" r="1.05" fill="#3b2f55"/></g>
     </g>
     <g fill="#ffd76a"><path d="M392,752 l1.6,4 4,1.6 -4,1.6 -1.6,4 -1.6,-4 -4,-1.6 4,-1.6 Z"/><path d="M440,766 l1.2,3 3,1.2 -3,1.2 -1.2,3 -1.2,-3 -3,-1.2 3,-1.2 Z"/><path d="M432,744 l1,2.5 2.5,1 -2.5,1 -1,2.5 -1,-2.5 -2.5,-1 2.5,-1 Z"/></g>
     <g transform="translate(416 770) rotate(12)"><g class="carte-flotte">
      <rect x="-13" y="-18" width="26" height="36" rx="3.5" fill="#fffaf0" stroke="#d6c59a" stroke-width="1.2"/>
      <rect x="-9.5" y="-14.5" width="19" height="21" rx="2.5" fill="#f08a24"/>
      <path d="M-3.5,4 Q-3.5,1.5 -2,0 L-1.5,-3 L1.5,-3 L2,0 Q3.5,1.5 3.5,4 Z M0,-8.6 m-3.2,0 a3.2,3.2 0 1 0 6.4,0 a3.2,3.2 0 1 0 -6.4,0" fill="#fff"/>
      <rect x="-7" y="10" width="14" height="3" rx="1.5" fill="#cdbb8e"/>
     </g></g>
    </g></g>
    <?= etiquette('EchecsALaCarte', 628, 862, 2, [497, 826]) ?>
   <?= ferme('EchecsALaCarte') ?>

   <!-- Planétarium : le télescope -->
   <?= ouvre('Planetarium', 'telescope') ?>
    <path class="zone" d="M600,540 L700,300 L930,250 L900,420 L800,800 L630,800 Z"/>
    <g class="forme">
     <g stroke="#5a3a24" stroke-width="9" stroke-linecap="round"><line x1="720" y1="482" x2="652" y2="788"/><line x1="720" y1="482" x2="728" y2="798"/><line x1="720" y1="482" x2="796" y2="786"/></g>
     <circle cx="652" cy="788" r="5" fill="#c8a04a"/><circle cx="728" cy="798" r="5" fill="#c8a04a"/><circle cx="796" cy="786" r="5" fill="#c8a04a"/>
     <path d="M688,642 L756,642 L722,654 Z" fill="#6b4529"/>
     <rect x="706" y="458" width="28" height="30" rx="4" fill="url(#g-laiton)"/>
     <g class="bascule">
      <rect x="-30" y="-36" width="104" height="11" rx="3" fill="url(#g-laiton)"/><rect x="-10" y="-25" width="6" height="9" fill="#7c5c22"/><rect x="50" y="-25" width="6" height="9" fill="#7c5c22"/>
      <rect x="-112" y="-17" width="286" height="34" rx="5" fill="url(#g-laiton)"/>
      <rect x="-40" y="-18" width="9" height="36" fill="#8a6a2c"/><rect x="104" y="-18" width="9" height="36" fill="#8a6a2c"/>
      <rect x="166" y="-22" width="44" height="44" rx="4" fill="url(#g-laiton)"/><rect x="166" y="-22" width="6" height="44" fill="#8a6a2c"/>
      <ellipse cx="210" cy="0" rx="4" ry="18" fill="#a7d4ff" opacity=".6"/>
      <rect x="-140" y="-10" width="30" height="20" rx="3" fill="#7c5c22"/><circle cx="-124" cy="14" r="6" fill="url(#g-laiton)"/>
      <rect x="-162" y="-7" width="24" height="14" rx="3" fill="#2c2620"/>
     </g>
    </g>
    <?= etiquette('Planetarium', 805, 525, 4, [759, 450]) ?>
   <?= ferme('Planetarium') ?>

   <!-- La Terre en mouvement : le globe sur son guéridon -->
   <?= ouvre('TerreEnMouvement', 'globe') ?>
    <rect class="zone" x="476" y="548" width="128" height="212"/>
    <g class="forme">
     <path d="M533,706 L547,706 L550,742 L562,752 L518,752 L530,742 Z" fill="#5b3822"/>
     <ellipse cx="540" cy="754" rx="34" ry="6" fill="#4a2d1a"/>
     <ellipse cx="540" cy="703" rx="62" ry="12" fill="#6e4428"/><ellipse cx="540" cy="700" rx="62" ry="11" fill="#8f5a34"/>
     <ellipse cx="540" cy="690" rx="24" ry="6" fill="url(#g-laiton)"/><rect x="536" y="664" width="8" height="26" fill="url(#g-laiton)"/>
     <circle cx="540" cy="612" r="48" fill="#2b6894"/>
     <g clip-path="url(#clip-globe)">
      <g transform="rotate(-23 540 612)">
       <g transform="translate(492 564)">
        <g class="continents" fill="#79a85a">
            <polygon points="10,14 30,10 52,12 66,20 58,26 52,32 44,36 38,42 32,38 24,30 14,24"/>
            <polygon points="70,6 84,5 82,14 74,16"/>
            <polygon points="56,44 68,46 76,52 70,64 62,76 58,72 56,58"/>
            <polygon points="92,22 98,14 110,10 118,14 116,22 106,26 98,28"/>
            <polygon points="90,32 104,29 114,32 122,40 118,50 110,62 104,66 100,56 94,46 88,40"/>
            <polygon points="116,14 140,8 170,9 190,14 186,22 172,28 164,38 150,40 140,44 132,36 124,30 118,24"/>
            <polygon points="157,56 170,55 177,60 174,68 163,69 157,63"/>
            <rect x="0" y="88" width="192" height="8" fill="#dfe9ea"/>
            <polygon points="202,14 222,10 244,12 258,20 250,26 244,32 236,36 230,42 224,38 216,30 206,24"/>
            <polygon points="262,6 276,5 274,14 266,16"/>
            <polygon points="248,44 260,46 268,52 262,64 254,76 250,72 248,58"/>
            <polygon points="284,22 290,14 302,10 310,14 308,22 298,26 290,28"/>
            <polygon points="282,32 296,29 306,32 314,40 310,50 302,62 296,66 292,56 286,46 280,40"/>
            <polygon points="308,14 332,8 362,9 382,14 378,22 364,28 356,38 342,40 332,44 324,36 316,30 310,24"/>
            <polygon points="349,56 362,55 369,60 366,68 355,69 349,63"/>
            <rect x="192" y="88" width="192" height="8" fill="#dfe9ea"/>
        </g>
       </g>
      </g>
     </g>
     <circle cx="540" cy="612" r="48" fill="url(#g-globe)"/>
     <path d="M540,668 A56,56 0 0 1 540,556" fill="none" stroke="url(#g-laiton)" stroke-width="5" transform="rotate(-23 540 612)"/>
    </g>
    <?= etiquette('TerreEnMouvement', 522, 498, -2, null, ['La Terre', 'en mouvement']) ?>
   <?= ferme('TerreEnMouvement') ?>

   <!-- Le Jardin de Syracuse : l'arbre en pot -->
   <?= ouvre('JardinDeSyracuse', 'jardin') ?>
    <rect class="zone" x="900" y="380" width="210" height="390"/>
    <g class="forme">
     <g class="grelon" fill="#e4f1ff"><circle cx="930" cy="470" r="4.5"/></g>
     <g class="grelon" fill="#e4f1ff"><circle cx="1010" cy="420" r="4.5"/></g>
     <g class="grelon" fill="#e4f1ff"><circle cx="1080" cy="462" r="4.5"/></g>
     <g class="feuillage">
      <g fill="none" stroke="#5b3a26" stroke-linecap="round">
       <path d="M1000,684 C1000,650 996,630 998,600" stroke-width="14"/>
       <path d="M998,600 C990,570 970,550 950,520 M998,600 C1006,566 1030,545 1048,515" stroke-width="9"/>
       <path d="M950,520 C944,500 938,486 930,470 M1048,515 C1060,498 1070,486 1080,474" stroke-width="6"/>
       <path d="M950,520 C962,500 972,490 984,470 M1048,515 C1044,490 1040,478 1030,462" stroke-width="5"/>
      </g>
      <g fill="#2f5f33">
       <circle cx="940" cy="476" r="30"/><circle cx="988" cy="462" r="33"/><circle cx="1036" cy="458" r="32"/><circle cx="1080" cy="474" r="28"/><circle cx="1008" cy="482" r="26"/>
      </g>
      <g fill="#3f7a3f">
       <circle cx="934" cy="466" r="29"/><circle cx="982" cy="450" r="33"/><circle cx="1030" cy="446" r="32"/><circle cx="1074" cy="464" r="28"/>
       <circle cx="958" cy="424" r="27"/><circle cx="1006" cy="408" r="31"/><circle cx="1054" cy="422" r="27"/><circle cx="1004" cy="468" r="25"/>
      </g>
      <g fill="#559446">
       <circle cx="930" cy="452" r="15"/><circle cx="975" cy="434" r="17"/><circle cx="1022" cy="428" r="16"/><circle cx="1066" cy="450" r="14"/>
       <circle cx="953" cy="410" r="13"/><circle cx="1000" cy="392" r="16"/><circle cx="1047" cy="408" r="13"/>
      </g>
      <g fill="#72b05d"><circle cx="995" cy="385" r="6"/><circle cx="968" cy="428" r="6"/><circle cx="1016" cy="421" r="5"/><circle cx="925" cy="446" r="5"/><circle cx="1060" cy="444" r="5"/></g>
      <g fill="#efe3c0"><circle cx="998" cy="600" r="4"/><circle cx="950" cy="520" r="3.5"/><circle cx="1048" cy="515" r="3.5"/></g>
     </g>
     <path d="M962,690 L1038,690 L1030,764 L970,764 Z" fill="#a4552f"/>
     <rect x="956" y="682" width="88" height="14" rx="3" fill="#b8643a"/>
     <ellipse cx="1000" cy="684" rx="40" ry="5" fill="#3a2516"/>
    </g>
    <?= etiquette('JardinDeSyracuse', 1012, 803, 3, [1012, 694]) ?>
   <?= ferme('JardinDeSyracuse') ?>

   <!-- Atomix Tycoon : les fioles de la paillasse -->
   <?= ouvre('AtomixTycoon', 'fioles') ?>
    <rect class="zone" x="1096" y="410" width="290" height="192"/>
    <g class="forme">
     <rect x="1102" y="594" width="72" height="7" rx="2" fill="#3c4246"/>
     <line x1="1112" y1="595" x2="1112" y2="466" stroke="#8b949a" stroke-width="5" stroke-linecap="round"/>
     <line x1="1112" y1="511" x2="1150" y2="511" stroke="#8b949a" stroke-width="4"/>
     <path class="flamme" d="M1160,567 C1152,576 1154,584 1160,587 C1166,584 1168,576 1160,567 Z" fill="#7cc4ff"/>
     <rect x="1155" y="586" width="10" height="10" fill="#8b949a"/><rect x="1149" y="595" width="22" height="5" rx="2" fill="#5f676c"/>
     <path d="M1152,478 L1152,513 A29,29 0 1 0 1168,513 L1168,478 Z" fill="#cfe6ee" fill-opacity=".18" stroke="#d7ecf2" stroke-width="2.5"/>
     <path d="M1134,544 A26,26 0 0 0 1186,544 Z" fill="#e0607e" opacity=".92"/>
     <g fill="#ffd3dd"><circle class="bulle-air" cx="1152" cy="560" r="3"/><circle class="bulle-air" cx="1167" cy="563" r="2.4"/><circle class="bulle-air" cx="1160" cy="556" r="2"/></g>
     <ellipse cx="1160" cy="512" rx="21" ry="4" fill="none" stroke="#8b949a" stroke-width="3"/>
     <path d="M1140,528 A22,22 0 0 1 1150,519" stroke="#fff" stroke-opacity=".5" stroke-width="3" fill="none"/>
     <path d="M1222,520 L1240,520 L1240,552 L1262,598 L1200,598 L1222,552 Z" fill="#cfe6ee" fill-opacity=".18" stroke="#d7ecf2" stroke-width="2.5" stroke-linejoin="round"/>
     <path d="M1211,574 L1251,574 L1261,597 L1201,597 Z" fill="#45c4b0" opacity=".92"/>
     <rect x="1219" y="516" width="24" height="5" rx="2" fill="#d7ecf2" opacity=".8"/>
     <rect x="1278" y="496" width="22" height="100" rx="2" fill="#cfe6ee" fill-opacity=".18" stroke="#d7ecf2" stroke-width="2"/>
     <rect x="1280" y="540" width="18" height="55" fill="#b5d353" opacity=".9"/>
     <path d="M1280,510 h6 M1280,522 h6 M1280,534 h6 M1280,546 h6 M1280,558 h6 M1280,570 h6 M1280,582 h6" stroke="#e8f4f7" stroke-opacity=".6" stroke-width="1.2"/>
     <rect x="1272" y="594" width="34" height="6" rx="2" fill="#d7ecf2" opacity=".7"/>
     <rect x="1329" y="556" width="7" height="35" rx="3" fill="#8c6bd6"/><rect x="1342" y="566" width="7" height="25" rx="3" fill="#f2c230"/>
     <rect x="1355" y="548" width="7" height="43" rx="3" fill="#e0607e"/><rect x="1368" y="560" width="7" height="31" rx="3" fill="#45c4b0"/>
     <g fill="#cfe6ee" fill-opacity=".2" stroke="#d7ecf2" stroke-width="1.6"><rect x="1328" y="522" width="9" height="70" rx="4.5"/><rect x="1341" y="522" width="9" height="70" rx="4.5"/><rect x="1354" y="522" width="9" height="70" rx="4.5"/><rect x="1367" y="522" width="9" height="70" rx="4.5"/></g>
     <rect x="1318" y="562" width="66" height="8" fill="#8a5a34"/><rect x="1318" y="590" width="66" height="8" fill="#8a5a34"/>
     <rect x="1318" y="562" width="5" height="36" fill="#6b4229"/><rect x="1379" y="562" width="5" height="36" fill="#6b4229"/>
    </g>
    <?= etiquette('AtomixTycoon', 1215, 433, -2) ?>
   <?= ferme('AtomixTycoon') ?>

   <!-- Nuage électronique : l'atome sous sa cloche -->
   <?= ouvre('NuageElectronique', 'atome') ?>
    <rect class="zone" x="1384" y="376" width="140" height="226"/>
    <g class="forme">
     <rect x="1392" y="590" width="120" height="10" rx="3" fill="#5a3a24"/><rect x="1386" y="596" width="132" height="5" rx="2" fill="#4a2d1a"/>
     <circle class="nuage-lueur" cx="1452" cy="526" r="60" fill="url(#g-nuage)"/>
     <g class="orbites" fill="none" stroke="#cdbfff" stroke-width="1.6">
      <g><ellipse cx="1452" cy="526" rx="40" ry="13"/><circle cx="1492" cy="526" r="3.4" fill="#eef6ff" stroke="none"/></g>
      <g transform="rotate(60 1452 526)"><ellipse cx="1452" cy="526" rx="40" ry="13"/><circle cx="1452" cy="513" r="3.4" fill="#eef6ff" stroke="none"/></g>
      <g transform="rotate(-60 1452 526)"><ellipse cx="1452" cy="526" rx="40" ry="13"/><circle cx="1412" cy="526" r="3.4" fill="#eef6ff" stroke="none"/></g>
     </g>
     <circle cx="1449" cy="525" r="5" fill="#e0607e"/><circle cx="1455" cy="524" r="5" fill="#d8d0c4"/><circle cx="1452" cy="530" r="5" fill="#e0607e"/><circle cx="1453" cy="520" r="4.5" fill="#d8d0c4"/>
     <path d="M1404,590 L1404,494 Q1404,448 1452,448 Q1500,448 1500,494 L1500,590 Z" fill="#bfe0ee" fill-opacity=".1" stroke="#dcefff" stroke-opacity=".65" stroke-width="2.5"/>
     <circle cx="1452" cy="440" r="9" fill="#bfe0ee" fill-opacity=".22" stroke="#dcefff" stroke-opacity=".7" stroke-width="2"/>
     <path d="M1416,500 Q1418,470 1440,460" stroke="#fff" stroke-opacity=".32" stroke-width="4" fill="none" stroke-linecap="round"/>
    </g>
    <?= etiquette('NuageElectronique', 1452, 398, 2) ?>
   <?= ferme('NuageElectronique') ?>

   <!-- Sous l'écorce : le bonsaï de chêne creux, sur sa sellette devant la paillasse -->
   <?= ouvre('SousLecorce', 'bonsai') ?>
    <rect class="zone" x="1348" y="616" width="208" height="270"/>
    <g class="forme"><g transform="translate(1452 872) scale(1.2) translate(-1452 -872)">
     <ellipse cx="1452" cy="873" rx="80" ry="7" fill="#000" opacity=".25"/>
     <rect x="1398" y="822" width="9" height="50" fill="#5b3822"/><rect x="1497" y="822" width="9" height="50" fill="#5b3822"/>
     <rect x="1406" y="850" width="92" height="6" fill="#4a2d1a"/>
     <rect x="1392" y="814" width="120" height="10" fill="#6e4428"/>
     <rect x="1382" y="806" width="140" height="10" rx="2" fill="#8f5a34"/><rect x="1382" y="806" width="140" height="3" rx="1.5" fill="#a9703f"/>
     <path d="M1402,784H1502L1495,806H1409Z" fill="#2f5d62"/>
     <rect x="1397" y="777" width="110" height="9" rx="2.5" fill="#3f7f85"/>
     <path d="M1414,793H1454" stroke="#fff" stroke-opacity=".2" stroke-width="3" stroke-linecap="round"/>
     <ellipse cx="1452" cy="778" rx="51" ry="4" fill="#3a2516"/>
     <ellipse cx="1418" cy="777" rx="15" ry="3.6" fill="#56803b"/><ellipse cx="1488" cy="777" rx="15" ry="3.6" fill="#4a7334"/>
     <path d="M1418,779C1432,773,1435,760,1433,745C1432,730,1437,721,1441,709L1465,709C1468,722,1474,731,1473,745C1472,760,1474,773,1488,779Z" fill="#a58a66"/>
     <path d="M1457,709L1465,709C1468,722,1474,731,1473,745C1472,760,1474,773,1488,779L1468,779C1466,757,1465,733,1457,709Z" fill="#846a4b"/>
     <path d="M1438,771q2,-9,0,-19M1443,741q1,-11,4,-22M1469,768q-2,-9,-1,-17" stroke="#5b4630" stroke-width="2" fill="none" stroke-linecap="round" opacity=".7"/>
     <path d="M1452,730C1464,738,1465,763,1453,773C1441,764,1440,739,1452,730Z" fill="#1f120a" stroke="#c9ad85" stroke-width="1.4"/>
     <ellipse cx="1452" cy="755" rx="8" ry="13" fill="url(#g-ambre)" class="creux-lueur"/>
     <g fill="#ffd27a"><circle cx="1449" cy="746" r="2.3" class="luciole"/><circle cx="1457" cy="741" r="1.8" class="luciole"/><circle cx="1452" cy="751" r="2" class="luciole"/></g>
     <g fill="none" stroke="#8f7654" stroke-linecap="round">
      <path d="M1442,721C1431,715,1421,713,1409,710" stroke-width="6.5"/>
      <path d="M1464,719C1475,711,1485,706,1497,701" stroke-width="6.5"/>
      <path d="M1453,711C1453,701,1451,694,1449,687" stroke-width="8"/>
      <path d="M1471,737C1475,734,1479,732,1484,730" stroke-width="4"/>
      <path d="M1435,742C1430,740,1425,739,1420,738" stroke-width="4"/>
     </g>
     <g>
      <ellipse cx="1406" cy="707" rx="33" ry="12.5" fill="#33602f"/><ellipse cx="1500" cy="698" rx="33" ry="12.5" fill="#33602f"/>
      <ellipse cx="1450" cy="683" rx="40" ry="15" fill="#33602f"/><ellipse cx="1485" cy="729" rx="17" ry="7.5" fill="#33602f"/><ellipse cx="1418" cy="737" rx="15" ry="7" fill="#33602f"/>
      <ellipse cx="1404" cy="702" rx="30" ry="11" fill="#4a7f38"/><ellipse cx="1502" cy="693" rx="30" ry="11" fill="#4a7f38"/>
      <ellipse cx="1449" cy="677" rx="37" ry="13.5" fill="#4a7f38"/><ellipse cx="1485" cy="726" rx="15" ry="6.3" fill="#4a7f38"/><ellipse cx="1418" cy="734" rx="13" ry="5.8" fill="#4a7f38"/>
      <g fill="#639a45">
       <circle cx="1389" cy="698" r="7.5"/><circle cx="1405" cy="695" r="8.5"/><circle cx="1420" cy="699" r="6.5"/>
       <circle cx="1488" cy="689" r="7.5"/><circle cx="1504" cy="686" r="8.5"/><circle cx="1519" cy="690" r="6.5"/>
       <circle cx="1431" cy="672" r="8.5"/><circle cx="1449" cy="668" r="9.5"/><circle cx="1467" cy="673" r="7.5"/>
       <circle cx="1482" cy="723" r="5"/><circle cx="1416" cy="731" r="4.5"/>
      </g>
      <g fill="#84b85a"><circle cx="1402" cy="692" r="3.4"/><circle cx="1446" cy="664" r="4"/><circle cx="1501" cy="683" r="3.4"/><circle cx="1464" cy="670" r="2.8"/></g>
     </g>
     <g transform="translate(1386 716)"><path d="M0,-6 V-3" stroke="#5b3a26" stroke-width="1.2"/><ellipse cy="1.8" rx="3" ry="3.8" fill="#c79a52"/><path d="M-3.6,0 a3.6,3 0 0 1 7.2,0 Z" fill="#6b4a2a"/></g>
     <g transform="translate(1516 707)"><path d="M0,-6 V-3" stroke="#5b3a26" stroke-width="1.2"/><ellipse cy="1.8" rx="3" ry="3.8" fill="#c79a52"/><path d="M-3.6,0 a3.6,3 0 0 1 7.2,0 Z" fill="#6b4a2a"/></g>
     <path d="M1452,772C1449,777,1448.5,780,1452,782C1455.5,780,1455,777,1452,772Z" fill="#f2a531"/><circle cx="1451" cy="778.5" r="0.9" fill="#fff3cf"/>
     <g transform="translate(1410 773.5)"><g class="coccinelle">
      <ellipse rx="5.4" ry="4" fill="#d63a2f"/><circle cx="5" cy=".6" r="2.1" fill="#1a1a1a"/>
      <path d="M0,-4 V1" stroke="#1a1a1a" stroke-width=".7"/><circle cx="-2" cy="-.9" r="1" fill="#1a1a1a"/><circle cx="2.1" cy="-1.3" r="1" fill="#1a1a1a"/>
     </g></g>
    </g></g>
    <?= etiquette('SousLecorce', 1276, 854, -2, [1370, 801]) ?>
   <?= ferme('SousLecorce') ?>

   <!-- Défi du jour : le calendrier -->
   <a class="objet calendrier" href="#defi" data-nom="Le défi du jour" data-desc="Un grêlon de Collatz, une partie d’échecs et un astre du soir : le même tirage pour tout le monde aujourd’hui." aria-label="Le défi du jour : un grêlon de Collatz, une partie d’échecs et un astre du soir.">
    <rect class="zone" x="1374" y="52" width="122" height="150"/>
    <g class="forme">
     <path d="M1434,60 L1404,73 M1434,60 L1464,73" stroke="#5a4630" stroke-width="1.5"/>
     <circle cx="1434" cy="60" r="3.5" fill="#8a857a"/>
     <rect x="1385" y="76" width="104" height="124" rx="4" fill="#000" opacity=".25"/>
     <rect x="1382" y="72" width="104" height="124" rx="4" fill="#f6efe0"/>
     <path d="M1382,76 Q1382,72 1386,72 H1482 Q1486,72 1486,76 V101 H1382 Z" fill="#b8392f"/>
     <circle cx="1404" cy="73" r="3" fill="#d9d9d9"/><circle cx="1464" cy="73" r="3" fill="#d9d9d9"/>
     <text class="cal-titre" x="1434" y="93" text-anchor="middle">Défi du jour</text>
     <text class="cal-jour" id="cal-jour" x="1434" y="160" text-anchor="middle"><?= $jourCal ?></text>
     <text class="cal-mois" id="cal-mois" x="1434" y="183" text-anchor="middle"><?= h($moisCal) ?></text>
     <path d="M1388,191 h92" stroke="#cbbd9c" stroke-dasharray="2 3"/>
    </g>
   </a>
  </svg>
  <div class="bulle" id="bulle" aria-hidden="true"><strong></strong><span></span><em></em></div>
 </div>
</div>

<section class="tiroirs" aria-labelledby="titre-tiroirs">
  <h2 id="titre-tiroirs">Jeux et expériences</h2>
<?php if ($rayons): ?>
  <p class="tiroirs-intro">Des expériences à explorer librement, des jeux pour une partie ou pour des semaines.<?php if (present('Planetarium') && present('EchecsALaCarte')): ?> Pour une première visite, ouvre le <a href="<?= h(lien('Planetarium')) ?>">Planétarium</a> ou joue une partie d’<a href="<?= h(lien('EchecsALaCarte')) ?>">Échecs à la carte</a>.<?php endif; ?></p>
<?php endif; ?>
  <div class="meuble">
<?php if ($rayons): ?>
<?php foreach ($rayons as [$titre, $liste]): ?>
    <h3 class="rayon"><?= h($titre) ?></h3>
    <ul class="casiers">
<?php foreach ($liste as [$d, $nom, $desc, $genre]): ?>
      <li><a class="tiroir" href="<?= h(lien($d)) ?>"><?php if (vignette($d)): ?><img class="vignette" src="<?= h(lien($d)) ?>vignette.jpg" alt="" width="480" height="252" loading="lazy" decoding="async"><?php endif; ?><span class="porte-etiquette"><?= h($nom) ?></span><span class="poignee" aria-hidden="true"></span><?php if ($genre !== ''): ?><span class="genre"><?= h($genre) ?></span><?php endif; ?><?php if ($desc !== ''): ?><span class="desc"><?= h($desc) ?></span><?php endif; ?><span class="progres" data-progres="<?= h($d) ?>" hidden></span></a></li>
<?php endforeach; ?>
    </ul>
<?php endforeach; ?>
<?php else: ?>
    <p class="vide">Les tiroirs sont encore vides.</p>
<?php endif; ?>
  </div>
</section>

<section class="defi" id="defi" aria-labelledby="titre-defi">
  <h2 id="titre-defi">Le défi du jour</h2>
  <p class="defi-intro" id="defi-intro">Le même tirage pour tout le monde, chaque jour.</p>
  <div class="fiches">
    <article class="fiche" id="f-grelon">
      <h3>Le grêlon du jour</h3>
      <div id="grelon"><p>Ce défi a besoin de JavaScript.</p></div>
    </article>
<?php if (present('EchecsALaCarte')): ?>
    <article class="fiche" id="f-partie">
      <h3>La partie du jour</h3>
      <p>Même donne pour tout le monde aujourd’hui, contre le même adversaire, avec le deck classique. Les cartes ne dépendent que de la date.</p>
      <p id="partie-etat" class="petit" hidden></p>
      <p><a class="bouton" href="<?= h(lien('EchecsALaCarte')) ?>#defi">Jouer la partie du jour</a></p>
    </article>
<?php endif; ?>
    <article class="fiche" id="f-astre">
      <h3>L’astre du soir</h3>
      <div id="astre"><p>Ce défi a besoin de JavaScript.</p></div>
    </article>
  </div>
</section>
</main>

<footer class="pied">
  <p>Fait avec ❤️ par Xav, Tonio et Claude</p>
<?php if ($apropos): ?>
  <p><a href="a-propos.html">À propos des Récréations</a></p>
<?php endif; ?>
</footer>

<script>
(function () {
  var scene = document.getElementById('scene');
  var interieur = document.getElementById('scene-interieur');
  var bulle = document.getElementById('bulle');
  var calme = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* étiquettes : largeur ajustée au nom (la police dépend de l'appareil) */
  function ajuste() {
    var tags = document.querySelectorAll('.etiquette');
    for (var i = 0; i < tags.length; i++) {
      var t = tags[i].querySelector('text'), r = tags[i].querySelector('rect');
      if (!t || !r || !t.getComputedTextLength) continue;
      var lignes = t.querySelectorAll('tspan'), lg = 0;
      for (var k = 0; k < lignes.length; k++) lg = Math.max(lg, lignes[k].getComputedTextLength());
      var w = Math.ceil((lignes.length ? lg : t.getComputedTextLength()) + 44);
      if (w > 60) { r.setAttribute('width', w); r.setAttribute('x', -w / 2); }
    }
  }
  ajuste();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(ajuste);

  /* bulle : nom et phrase de l'objet survolé */
  var courant = null;
  function montre(a) {
    courant = a;
    bulle.querySelector('strong').textContent = a.getAttribute('data-nom');
    bulle.querySelector('span').textContent = a.getAttribute('data-desc');
    var dos = (a.getAttribute('href') || '').replace(/\/.*$/, ''), pr = progres(decodeURIComponent(dos));
    bulle.querySelector('em').textContent = pr ? 'Ta partie : ' + pr : '';
    var cible = a.querySelector('.etiquette') || a;
    var rc = cible.getBoundingClientRect(), ri = interieur.getBoundingClientRect();
    bulle.classList.add('visible');
    var bw = bulle.offsetWidth, bh = bulle.offsetHeight;
    var x = rc.left + rc.width / 2 - ri.left - bw / 2;
    var y = rc.top - ri.top - bh - 12;
    if (y < 8) y = rc.bottom - ri.top + 12;
    /* rester dans la partie visible de la pièce (elle défile sur téléphone) */
    var minX = scene.scrollLeft + 8, maxX = scene.scrollLeft + scene.clientWidth - bw - 8;
    x = Math.min(Math.max(x, minX), Math.max(minX, maxX));
    bulle.style.left = Math.round(x) + 'px';
    bulle.style.top = Math.round(y) + 'px';
  }
  function cache(a) { if (!a || a === courant) { courant = null; bulle.classList.remove('visible'); } }
  var objets = document.querySelectorAll('.objet');
  for (var i = 0; i < objets.length; i++) {
    (function (a) {
      a.addEventListener('mouseenter', function () { montre(a); });
      a.addEventListener('mouseleave', function () { cache(a); });
      a.addEventListener('focus', function () { montre(a); });
      a.addEventListener('blur', function () { cache(a); });
    })(objets[i]);
  }
  scene.addEventListener('scroll', function () { cache(); }, { passive: true });

  /* ---------- le salon se souvient : les jeux du site gardent leur partie dans le navigateur ---------- */
  function lire(k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } }
  function pl(n, mot, motPl) { return n + ' ' + (n > 1 ? (motPl || mot + 's') : mot); }
  var LECTEURS = {
    Menagerie: function () { var o = lire('menagerie-save-v1'); if (!o || !o.lvl) return ''; var n = o.disc ? Object.keys(o.disc).length : 0; return 'niveau ' + o.lvl + (n ? ', ' + pl(n, 'espèce découverte', 'espèces découvertes') : ''); },
    EchecsALaCarte: function () { var p = lire('eac-profile'); if (!p) return ''; var b = p.beaten ? Object.keys(p.beaten).length : 0, w = p.wins || 0; if (!b && !w && !p.losses && !p.draws) return ''; return pl(b, 'adversaire battu', 'adversaires battus') + ' au tournoi, ' + pl(w, 'victoire'); },
    Planetarium: function () { var l = lire('planetarium.log'), n = l && l.entries ? l.entries.length : 0; return n ? pl(n, 'observation') + ' dans ton journal' : ''; },
    NuageElectronique: function () { var o = lire('nuage-v1'); if (!o || typeof o.chap !== 'number') return ''; var f = o.faits ? Object.keys(o.faits).length : 0; if (!o.chap && !f) return ''; return 'chapitre ' + (o.chap + 1) + ' sur 18'; },
    AtomixTycoon: function () { var d = lire('ax_d'), e = lire('ax_e'), nd = d && d.length || 0, ne = e && e.length || 0; if (!nd) return ''; return pl(nd, 'composé découvert', 'composés découverts') + (ne ? ', ' + pl(ne, 'élément') : ''); },
    JardinDeSyracuse: function () { var o = lire('jardin-syracuse/save'); if (!o || !o.st) return ''; var g = o.st.grafts || 0; if (!g && (o.season || 1) < 2) return ''; return 'saison ' + (o.season || 1) + ', ' + pl(g, 'greffe'); },
    Cordee: function () { var o = lire('cordee-v1'), n = o && o.history ? o.history.length : 0; return n ? 'partie en cours, ' + pl(n, 'coup joué', 'coups joués') : ''; },
    ArchipelTycoon: function () { var o = lire('archipel-tycoon-v1'); if (!o || !o.B) return ''; return (o.P ? 'prestige ' + o.P + ', ' : '') + pl(o.B.length, 'bâtiment'); },
    SousLecorce: function () { var o = lire('sous-lecorce-v1'); if (!o || !o.stats) return ''; var n = 0, k; for (k in (o.items || {})) if (o.items[k] > 0) n++; var niv = o.stats.bestLevel || 0; if (!n && !niv && !o.stats.runs) return ''; return 'niveau ' + niv + ' atteint, ' + pl(n, 'objet trouvé', 'objets trouvés'); }
  };
  function progres(d) { try { return LECTEURS[d] ? LECTEURS[d]() : ''; } catch (e) { return ''; } }
  var lignes = document.querySelectorAll('.progres[data-progres]');
  for (var q = 0; q < lignes.length; q++) {
    var t = progres(lignes[q].getAttribute('data-progres'));
    if (t) { lignes[q].textContent = 'Ta partie : ' + t; lignes[q].hidden = false; }
  }

  /* ---------- calendrier et défi du jour : tout dépend de la date de l'appareil ---------- */
  var MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var auj = new Date(), deux = function (n) { return (n < 10 ? '0' : '') + n; };
  var cle = auj.getFullYear() + '-' + deux(auj.getMonth() + 1) + '-' + deux(auj.getDate());
  var dateTxt = auj.getDate() + (auj.getDate() === 1 ? 'er' : '') + ' ' + MOIS[auj.getMonth()] + ' ' + auj.getFullYear();
  var cj = document.getElementById('cal-jour'), cm = document.getElementById('cal-mois');
  if (cj) cj.textContent = auj.getDate();
  if (cm) cm.textContent = MOIS[auj.getMonth()];
  var intro = document.getElementById('defi-intro');
  if (intro) intro.textContent = 'Défis du ' + dateTxt + ' : le même tirage pour tout le monde aujourd’hui.';
  function fnv(t) { var h = 2166136261; for (var i = 0; i < t.length; i++) { h ^= t.charCodeAt(i); h = Math.imul(h, 16777619) >>> 0; } return h >>> 0; }
  function fr(n) { return Number(n).toLocaleString('fr-FR'); }
  function el(tag, attrs, txt) { var e = document.createElement(tag); for (var k in attrs) e.setAttribute(k, attrs[k]); if (txt != null) e.textContent = txt; return e; }

  /* le grêlon du jour : combien d'étapes de la suite de Collatz pour retomber sur 1 */
  (function () {
    var boite = document.getElementById('grelon'); if (!boite) return;
    var n = 100000 + fnv(cle + '|grelon') % 900000, x = n, etapes = 0, haut = n, pts = [n];
    while (x !== 1) { x = x % 2 ? 3 * x + 1 : x / 2; etapes++; if (x > haut) haut = x; pts.push(x); }
    var MAX = 8, st = lire('salon-defi-v1');
    if (!st || st.cle !== cle) st = { cle: cle, essais: [], fini: false };
    function garde() { try { localStorage.setItem('salon-defi-v1', JSON.stringify(st)); } catch (e) { } }
    function dessine() {
      boite.innerHTML = '';
      boite.appendChild(el('p', {}, '')).innerHTML = 'Le nombre <b>' + fr(n) + '</b> monte et descend avant de retomber sur 1. En combien d’étapes&nbsp;?';
      boite.appendChild(el('p', { 'class': 'petit' }, 'Nombre pair : on le divise par 2. Nombre impair : on le multiplie par 3 et on ajoute 1. Tu as ' + MAX + ' essais.'));
      if (st.essais.length) {
        var ul = el('ul', { 'class': 'essais', 'aria-label': 'Tes essais' });
        st.essais.forEach(function (g) { ul.appendChild(el('li', {}, fr(g) + (g < etapes ? ' : plus' : g > etapes ? ' : moins' : ' : oui'))); });
        boite.appendChild(ul);
      }
      var trouve = st.essais.indexOf(etapes) >= 0;
      if (!st.fini) {
        var f = el('form', {}), lab = el('label', { 'for': 'g-val' }, 'Ta réponse'), inp = el('input', { id: 'g-val', type: 'number', min: '1', max: '2000', inputmode: 'numeric', required: '' }), b = el('button', { 'class': 'bouton', type: 'submit' }, 'Proposer');
        f.appendChild(lab); f.appendChild(inp); f.appendChild(b); boite.appendChild(f);
        var msg = el('p', { id: 'g-msg', 'aria-live': 'polite' }, st.essais.length ? (st.essais[st.essais.length - 1] < etapes ? 'C’est plus.' : 'C’est moins.') + ' Encore ' + pl(MAX - st.essais.length, 'essai') + '.' : '');
        boite.appendChild(msg);
        f.addEventListener('submit', function (ev) {
          ev.preventDefault(); var g = Math.round(+inp.value); if (!(g > 0)) return;
          st.essais.push(g); if (g === etapes || st.essais.length >= MAX) st.fini = true; garde(); dessine();
          var nv = document.getElementById(st.fini ? 'g-res' : 'g-val'); if (nv) nv.focus();
        });
        return;
      }
      var res = el('p', { id: 'g-res', tabindex: '-1' }, '');
      res.innerHTML = (trouve ? 'Trouvé en ' + pl(st.essais.length, 'essai') + '&nbsp;! ' : 'Raté pour aujourd’hui. ') + 'Il fallait <b>' + fr(etapes) + '</b> étapes. Le grêlon est monté jusqu’à <b>' + fr(haut) + '</b>.';
      boite.appendChild(res);
      var NS = 'http://www.w3.org/2000/svg', sv = document.createElementNS(NS, 'svg'), lmax = Math.log(haut);
      sv.setAttribute('class', 'trajet'); sv.setAttribute('viewBox', '0 0 300 74'); sv.setAttribute('preserveAspectRatio', 'none');
      sv.setAttribute('role', 'img'); sv.setAttribute('aria-label', 'Trajet du grêlon, de ' + fr(n) + ' à 1, en ' + fr(etapes) + ' étapes');
      var pts2 = pts.map(function (v, i) { return (i / (pts.length - 1) * 300).toFixed(1) + ',' + (72 - Math.log(v) / lmax * 68).toFixed(1); }).join(' ');
      var pol = document.createElementNS(NS, 'polyline'); pol.setAttribute('points', pts2); sv.appendChild(pol); boite.appendChild(sv);
      var p2 = el('p', {}), cp = el('button', { 'class': 'bouton', type: 'button' }, 'Copier mon résultat');
      p2.appendChild(cp); boite.appendChild(p2);
      cp.addEventListener('click', function () {
        var txt = 'Grêlon du ' + dateTxt + ' : ' + (trouve ? 'trouvé en ' + pl(st.essais.length, 'essai') : 'raté') + '. https://a-n-t-o-i-n-e.fr/jeux/Recreations/#defi';
        var ok = function () { cp.textContent = 'Copié'; }, ko = function () { cp.textContent = 'Copie refusée par le navigateur'; };
        try { navigator.clipboard.writeText(txt).then(ok, ko); } catch (e) { ko(); }
      });
      var jardin = document.querySelector('a.tiroir[href^="JardinDeSyracuse"]');
      if (jardin) { var p3 = el('p', {}), a3 = el('a', { 'class': 'lien', href: jardin.getAttribute('href') }, 'Greffer des nombres géants au Jardin de Syracuse'); p3.appendChild(a3); boite.appendChild(p3); }
    }
    dessine();
  })();

  /* la partie du jour : le jeu d'échecs note son résultat (même site, même mémoire) */
  (function () {
    var e = document.getElementById('partie-etat'); if (!e) return;
    var r = lire('eac-defi');
    if (r && r.cle === cle && r.res) { e.textContent = 'Déjà jouée aujourd’hui : ' + (r.res === 'w' ? 'gagnée' : r.res === 'l' ? 'perdue' : 'nulle') + (r.tours ? ' en ' + pl(r.tours, 'tour') : '') + '.'; e.hidden = false; }
  })();

  /* l'astre du soir : un objet de Messier haut dans le ciel vers 22 h, vu du lieu choisi dans le Planétarium */
  (function () {
    var boite = document.getElementById('astre'); if (!boite) return;
    var MES = [["M2","","Amas globulaire","Verseau",6.5,323.363,-0.823],["M3","","Amas globulaire","Chiens de chasse",6.2,205.548,28.377],["M4","","Amas globulaire","Scorpion",5.6,245.897,-26.526],["M5","","Amas globulaire","Serpent",5.6,229.638,2.081],["M6","Amas du Papillon","Amas ouvert","Scorpion",4.2,265.025,-32.217],["M7","Amas de Ptolémée","Amas ouvert","Scorpion",3.3,268.463,-34.793],["M8","Nébuleuse de la Lagune","Nébuleuse et amas ouvert","Sagittaire",6.0,270.904,-24.387],["M10","","Amas globulaire","Ophiuchus",6.6,254.287,-4.099],["M11","Amas du Canard sauvage","Amas ouvert","Écu de Sobieski",6.3,282.775,-6.267],["M13","Grand amas d'Hercule","Amas globulaire","Hercule",5.8,250.422,36.46],["M15","Nuage de Pégase","Amas globulaire","Pégase",6.2,322.493,12.167],["M16","Nébuleuse de l'Aigle","Amas ouvert et nébuleuse","Serpent",6.4,274.7,-13.817],["M17","Nébuleuse Oméga, Nébuleuse du Cygne ou Nébuleuse du Fer à cheval","Nébuleuse","Sagittaire",6.0,275.108,-16.177],["M21","Croix de Webb","Amas ouvert","Sagittaire",6.5,271.15,-22.5],["M22","Amas du Sagittaire","Amas globulaire","Sagittaire",5.1,279.1,-23.905],["M24","Nuage d'étoiles du Sagittaire","Amas d'étoiles de la Voie lactée","Sagittaire",4.6,274.25,-18.55],["M25","","Amas ouvert","Sagittaire",4.6,277.9,-19.25],["M31","Galaxie d'Andromède","Galaxie spirale","Andromède",3.4,10.685,41.269],["M33","Galaxie du Triangle","Galaxie spirale","Triangle",6.27,23.458,30.66],["M34","","Amas ouvert","Persée",5.5,40.525,42.767],["M35","","Amas ouvert","Gémeaux",5.3,92.275,24.35],["M36","","Amas ouvert","Cocher",6.3,84.05,34.134],["M37","","Amas ouvert","Cocher",6.2,88.075,32.551],["M39","","Amas ouvert","Cygne",4.6,322.925,48.433],["M41","","Amas ouvert","Grand Chien",4.5,101.5,-20.767],["M42","Nébuleuse d'Orion","Nébuleuse","Orion",4.0,83.822,-5.391],["M44","Amas de la Crèche ou Amas de la Ruche","Amas ouvert","Cancer",3.7,130.1,19.983],["M45","Pléiades","Amas ouvert","Taureau",1.6,56.85,24.117],["M46","","Amas ouvert","Poupe",6.0,115.45,-14.817],["M47","","Amas ouvert","Poupe",5.2,114.15,-14.5],["M48","","Amas ouvert","Hydre",5.5,123.425,-5.75],["M50","","Amas ouvert","Licorne",5.9,105.8,-8.333],["M55","","Amas globulaire","Sagittaire",6.3,294.999,-30.965],["M62","","Amas globulaire","Ophiuchus",6.5,255.303,-30.112],["M67","","Amas ouvert","Cancer",6.1,132.825,11.817],["M92","","Amas globulaire","Hercule",6.4,259.281,43.136],["M93","","Amas ouvert","Poupe",6.0,116.15,-23.867]];
    var lieu = lire('planetarium.obs') || {}, lat = +lieu.lat, lon = +lieu.lon, ville = lieu.city || '';
    if (!isFinite(lat) || !isFinite(lon) || lieu.lat == null) { lat = 48.1734; lon = 6.4518; ville = 'Épinal'; }
    var soir = new Date(auj.getFullYear(), auj.getMonth(), auj.getDate(), 22, 0, 0), jd = soir.getTime() / 86400000 + 2440587.5, R = Math.PI / 180;
    var tsl = (280.46061837 + 360.98564736629 * (jd - 2451545) + lon) % 360;
    MES.forEach(function (m) { var H = (tsl - m[5]) * R, d = m[6] * R, f = lat * R; m.h = Math.asin(Math.sin(f) * Math.sin(d) + Math.cos(f) * Math.cos(d) * Math.cos(H)) / R; });
    var vis = MES.filter(function (m) { return m.h >= 30; });
    if (!vis.length) vis = MES.slice().sort(function (a, b) { return b.h - a.h; }).slice(0, 1);
    var m = vis[fnv(cle + '|astre') % vis.length];
    var nom = m[1] ? m[0] + ', ' + m[1] : m[0];
    boite.innerHTML = '';
    boite.appendChild(el('p', {})).innerHTML = 'Ce soir vers 22&nbsp;h' + (ville ? ', depuis ' + ville.replace(/[<>&]/g, '') : '') + '&nbsp;: <b>' + nom.replace(/[<>&]/g, '') + '</b>.';
    var DE = { 'Andromède': 'd’Andromède', 'Cancer': 'du Cancer', 'Chiens de chasse': 'des Chiens de chasse', 'Cocher': 'du Cocher', 'Cygne': 'du Cygne', 'Grand Chien': 'du Grand Chien',
      'Gémeaux': 'des Gémeaux', 'Hercule': 'd’Hercule', 'Hydre': 'de l’Hydre', 'Licorne': 'de la Licorne', 'Ophiuchus': 'd’Ophiuchus', 'Orion': 'd’Orion', 'Persée': 'de Persée',
      'Poupe': 'de la Poupe', 'Pégase': 'de Pégase', 'Sagittaire': 'du Sagittaire', 'Scorpion': 'du Scorpion', 'Serpent': 'du Serpent', 'Taureau': 'du Taureau',
      'Triangle': 'du Triangle', 'Verseau': 'du Verseau', 'Écu de Sobieski': 'de l’Écu de Sobieski' };
    boite.appendChild(el('p', {}, m[2] + (DE[m[3]] ? ' dans la constellation ' + DE[m[3]] : ' (constellation : ' + m[3] + ')') + ', de magnitude ' + String(m[4]).replace('.', ',') + ', à ' + Math.round(m.h) + '° au-dessus de l’horizon.'));
    var pla = document.querySelector('a.tiroir[href^="Planetarium"]');
    if (pla) { var p = el('p', {}), a = el('a', { 'class': 'bouton', href: pla.getAttribute('href') + '#ciel-xmo' + m[0] + '-soir' }, 'Le trouver dans le Planétarium'); p.appendChild(a); boite.appendChild(p); }
    boite.appendChild(el('p', { 'class': 'petit' }, lieu.lat == null ? 'Vu d’Épinal. Choisis ton lieu dans le Planétarium : le défi suivra.' : 'Pour changer de lieu, choisis-le dans le Planétarium.'));
  })();

  /* téléphone : la pièce s'ouvre centrée sur le télescope */
  function centre() {
    if (scene.scrollWidth > scene.clientWidth + 4) {
      var svg = interieur.querySelector('svg');
      scene.scrollLeft = Math.max(0, svg.getBoundingClientRect().width * 0.45 - scene.clientWidth / 2);
    }
  }
  centre();

  /* la lampe s'allume, puis une étoile file de temps en temps */
  var filante = document.getElementById('filante');
  function file() {
    if (document.hidden) return;
    filante.classList.remove('file'); void filante.getBoundingClientRect(); filante.classList.add('file');
  }
  requestAnimationFrame(function () { requestAnimationFrame(function () { scene.classList.add('allumee'); }); });
  if (!calme) {
    setTimeout(file, 2100);
    setInterval(file, 34000);
  }
})();
</script>
</body>
</html>
