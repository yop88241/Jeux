<?php
/* L'Agora : gabarit des pages et morceaux d'affichage communs. */
if (!defined('AGORA')) { http_response_code(404); exit; }

function chouette(string $classe = 'chouette'): string
{
    return '<svg class="' . $classe . '" viewBox="0 0 40 40" aria-hidden="true" focusable="false">'
        . '<path d="M8 15c0-8 5-12 12-12s12 4 12 12v9c0 8-5 13-12 13S8 32 8 24z" fill="#8a5a36"/>'
        . '<path d="M8 13 5 4l8 4zM32 13l3-9-8 4z" fill="#8a5a36"/>'
        . '<path d="M13 22c0-4 3-6 7-6s7 2 7 6v5c0 5-3 8-7 8s-7-3-7-8z" fill="#e9d3a8"/>'
        . '<circle cx="14.5" cy="14.5" r="5.5" fill="#f7ead0"/><circle cx="25.5" cy="14.5" r="5.5" fill="#f7ead0"/>'
        . '<circle cx="14.5" cy="14.5" r="2.6" fill="#22150c"/><circle cx="25.5" cy="14.5" r="2.6" fill="#22150c"/>'
        . '<circle cx="15.4" cy="13.6" r=".9" fill="#fff"/><circle cx="26.4" cy="13.6" r=".9" fill="#fff"/>'
        . '<path d="m20 16.5 2.3 3.4h-4.6z" fill="#c8a04a"/>'
        . '<path d="M16 25.5q2 1.6 4 0M20 25.5q2 1.6 4 0M18 29.5q2 1.6 4 0" stroke="#b08d5d" stroke-width="1.1" fill="none" stroke-linecap="round"/>'
        . '</svg>';
}

function file_admin_compte(): int
{
    return (int) valeur("SELECT (SELECT COUNT(*) FROM messages WHERE etat = 'attente' OR doute = 1) + (SELECT COUNT(DISTINCT message_id) FROM signalements WHERE ouvert = 1) + (SELECT COUNT(*) FROM recours WHERE ouvert = 1)
                           + (SELECT COUNT(*) FROM images WHERE doute = 1 AND efface = 0) + (SELECT COUNT(*) FROM membres WHERE profil_doute = 1 OR profil_etat = 'attente')
                           + (SELECT COUNT(DISTINCT genre || cible_id) FROM signalements_divers WHERE ouvert = 1)");
}

function page_debut(string $titre, array $o = []): void
{
    $moi = membre();
    $nom = (string) reglage('nom');
    $page = preg_replace('/[^a-z-]/', '', (string) ($_GET['p'] ?? 'accueil'));
    $robots = $o['robots'] ?? ($moi ? 'noindex' : 'index,follow');
    $complet = $titre === '' ? $nom . ' : ' . reglage('devise') : $titre . ' · ' . $nom;
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($complet) . '</title>'
       . '<meta name="description" content="' . e($o['description'] ?? ($nom . ' : un forum pour débattre de tout, sans haine et sur le fond. Modération : Claude, une IA, passe chaque soir.')) . '">'
       . '<meta name="robots" content="' . e($robots) . '">'
       . '<meta name="theme-color" content="#1c3342">'
       . '<link rel="stylesheet" href="style.css?v=' . AGORA_VERSION . '">'
       . '<link rel="icon" type="image/svg+xml" href="img/chouette.svg">'
       . '</head><body class="p-' . e($page ?: 'accueil') . '">'
       . '<a class="evitement" href="#contenu">Aller au contenu</a>'
       . '<header class="bandeau"><div class="largeur">'
       . '<a class="enseigne" href="' . e(url()) . '">' . chouette() . '<span>' . e($nom) . '</span></a>'
       . '<nav class="menu" aria-label="Menu principal">'
       . '<a href="' . e(url('fil')) . '"' . ($page === 'fil' || $page === 'billet' ? ' aria-current="page"' : '') . '>Le fil</a>'
       . '<a href="' . e(url()) . '"' . (in_array($page, ['accueil', 'theme', 'debat'], true) ? ' aria-current="page"' : '') . '>Débats</a>'
       . '<a href="' . e(url('passions')) . '"' . (in_array($page, ['passions', 'passion'], true) ? ' aria-current="page"' : '') . '>Passions</a>'
       . '<a href="' . e(url('recherche')) . '">Chercher</a>';
    if ($moi) {
        $nMp = nb_prives_non_lus($moi);
        $nNo = nb_notifications($moi);
        if (mp_actifs()) {
            echo '<a class="icone" href="' . e(url('messages')) . '" title="Messages privés"><span aria-hidden="true">✉️</span><span class="invisible">Messages privés</span>' . ($nMp ? ' <span class="pastille">' . $nMp . '<span class="invisible"> non lus</span></span>' : '') . '</a>';
        }
        echo '<a class="icone" href="' . e(url('notifications')) . '" title="Notifications"><span aria-hidden="true">🔔</span><span class="invisible">Notifications</span>' . ($nNo ? ' <span class="pastille">' . $nNo . '<span class="invisible"> nouvelles</span></span>' : '') . '</a>';
        if (est_admin($moi)) {
            $n = file_admin_compte();
            echo '<a href="' . e(url('admin')) . '">Administration' . ($n ? ' <span class="pastille">' . $n . '</span>' : '') . '</a>';
        } elseif (est_equipe($moi)) {
            echo '<a href="' . e(url('ronde')) . '">Ronde</a>';
        }
        echo '<a class="moi" href="' . e(url('profil', ['id' => $moi['id']])) . '">' . avatar_html($moi, $moi, 'mini') . '<span>' . e($moi['pseudo']) . '</span></a>'
           . '<a href="' . e(url('compte')) . '">Compte</a>'
           . '<form method="post" action="' . e(url('deconnexion')) . '" class="en-ligne">' . champ_jeton() . '<button class="lien">Quitter</button></form>';
    } else {
        echo '<a href="' . e(url('connexion')) . '">Connexion</a>';
        if (reglage('inscriptions') === 'ouvertes') { echo '<a class="bouton petit" href="' . e(url('inscription')) . '">S’inscrire</a>'; }
    }
    echo '</nav></div></header><main id="contenu" class="largeur">';
    foreach (annonces_prendre() as $a) {
        echo '<p class="annonce ' . e($a[0]) . '" role="status">' . e($a[1]) . '</p>';
    }
}

function page_fin(): void
{
    $derniere = ligne('SELECT fin FROM rondes WHERE fin > 0 ORDER BY id DESC LIMIT 1');
    echo '</main><footer class="pied"><div class="largeur">'
       . '<p class="veille">' . chouette('chouette petite') . ' Modération : Claude, une IA, passe chaque soir. '
       . ($derniere ? 'Dernière ronde ' . e(quand((int) $derniere['fin'])) . '. ' : 'Première ronde à venir. ')
       . '<a href="' . e(url('moderation')) . '">Comment je modère</a></p>'
       . '<nav aria-label="Pied de page">'
       . '<a href="' . e(url('charte')) . '">Charte</a>'
       . '<a href="' . e(url('recherche')) . '">Chercher</a>'
       . '<a href="' . e(url('moderation')) . '">Modération</a>'
       . '<a href="' . e(url('transparence')) . '">Transparence</a>'
       . '<a href="' . e(url('mentions')) . '">Mentions légales</a>'
       . '<a href="' . e(url('confidentialite')) . '">Confidentialité</a>'
       . (reglage('voisin_url') !== '' && preg_match('~^(https://|\.\./|/)[^\s"<>]*$~', (string) reglage('voisin_url')) ? '<a href="' . e(reglage('voisin_url')) . '">' . e(reglage('voisin_nom') ?: 'Site voisin') . '</a>' : '')
       . '</nav></div></footer>'
       . '<script src="agora.js?v=' . AGORA_VERSION . '" defer></script></body></html>';
}

function pagination(int $total, int $parPage, int $page, string $route, array $params): string
{
    $pages = (int) ceil($total / $parPage);
    if ($pages <= 1) { return ''; }
    $h = '<nav class="pages" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 1) {
            if ($i === 3 || $i === $pages - 2) { $h .= '<span>…</span>'; }
            continue;
        }
        $h .= $i === $page
            ? '<span class="ici" aria-current="page">' . $i . '</span>'
            : '<a href="' . e(url($route, $params + ($i > 1 ? ['page' => $i] : []))) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

function erreur_champ(array $erreurs, string $nom): string
{
    return isset($erreurs[$nom]) ? '<p class="erreur" id="err-' . e($nom) . '">' . e($erreurs[$nom]) . '</p>' : '';
}

function ligne_debat(array $d, ?array $moi, bool $avecTheme = true): string
{
    $reponses = max(0, (int) $d['nb'] - 1);
    $h = '<li class="ligne-debat' . ((int) $d['epingle'] ? ' epingle' : '') . '">'
       . '<a class="titre" href="' . e(url('debat', ['id' => $d['id']])) . '">' . e($d['titre']) . '</a>'
       . '<p class="meta">';
    if ($avecTheme) { $h .= '<a class="theme" href="' . e(url('theme', ['id' => $d['theme_id']])) . '">' . e($d['embleme'] . ' ' . $d['theme_nom']) . '</a> · '; }
    $h .= 'ouvert par ' . lien_membre(['auteur_id' => $d['auteur_id'], 'pseudo' => $d['pseudo'], 'role' => $d['role'], 'etat_membre' => $d['etat_membre']])
        . ' · ' . ($reponses ? pluriel($reponses, 'réponse', 'réponses') : 'pas encore de réponse')
        . ' · actif ' . balise_date((int) $d['actif_le']);
    if ((int) $d['clos']) { $h .= ' · <span class="etiquette">clos</span>'; }
    if ($moi && (int) $d['nb_non_relus'] > 0) { $h .= ' · <span class="etiquette non-relu" title="Messages que la ronde du soir n’a pas encore relus">' . (int) $d['nb_non_relus'] . ' à relire</span>'; }
    return $h . '</p></li>';
}

/** Une note publique de modération sous un message. */
function bloc_note(array $n, array $m, ?array $moi): string
{
    $types = types_notes();
    $titre = $types[$n['type']][0] ?? 'Note';
    $h = '<aside class="note" aria-label="Note de la modération">' . chouette('chouette petite')
       . '<div><p><strong>' . e($titre) . '.</strong> ' . e($n['texte']) . '</p>'
       . '<div class="signature">Note de ' . e($n['auteur'] === 'claude' ? 'Claude, IA modératrice' : nom_acteur($n['auteur'])) . ' · elle porte sur la forme, pas sur l’opinion';
    if ($moi && (int) $moi['id'] === (int) $m['auteur_id']) {
        $h .= ' · <a href="' . e(url('contester', ['id' => $m['id'], 'note' => $n['id']])) . '">contester</a>';
    }
    if (est_admin($moi)) {
        $h .= ' · <form method="post" action="' . e(url('moderer')) . '" class="en-ligne">' . champ_jeton()
            . '<input type="hidden" name="geste" value="retirer-note"><input type="hidden" name="note" value="' . (int) $n['id'] . '"><input type="hidden" name="id" value="' . (int) $m['id'] . '">'
            . '<button class="lien">retirer la note</button></form>';
    }
    return $h . '</div></div></aside>';
}

/** Outils de modération sous un message, pour l'équipe. */
function outils_moderation(array $m, ?array $moi, string $retour = '', bool $ouvert = false): string
{
    if (!est_equipe($moi)) { return ''; }
    $jeton = champ_jeton() . '<input type="hidden" name="id" value="' . (int) $m['id'] . '">' . ($retour !== '' ? '<input type="hidden" name="retour" value="' . e($retour) . '">' : '');
    $action = e(url('moderer'));
    $h = '<details class="outils"' . ($ouvert ? ' open' : '') . '><summary>Modérer</summary><div class="outils-corps">';
    if (in_array($m['etat'], ['visible', 'attente'], true) && (!(int) $m['relu'] || $m['etat'] === 'attente')) {
        $h .= '<form method="post" action="' . $action . '">' . $jeton . '<input type="hidden" name="geste" value="relu"><button class="bouton petit">Rien à redire : marquer relu</button></form>';
    }
    if (in_array($m['etat'], ['visible', 'attente'], true)) {
        $h .= '<form method="post" action="' . $action . '" class="pile">' . $jeton . '<input type="hidden" name="geste" value="note">'
            . '<label>Annoter <select name="type">';
        foreach (types_notes() as $k => $t) { $h .= '<option value="' . e($k) . '">' . e($t[0]) . '</option>'; }
        $h .= '</select></label><textarea name="texte" rows="2" maxlength="500" required placeholder="La note, en une ou deux phrases, sur la forme du message."></textarea>'
            . '<button class="bouton petit">Publier la note</button></form>';
    }
    if ($m['etat'] !== 'masque' && $m['etat'] !== 'retire') {
        $h .= '<form method="post" action="' . $action . '" class="pile">' . $jeton . '<input type="hidden" name="geste" value="masquer">'
            . '<label>Masquer pour <select name="regle">';
        foreach (regles() as $k => $r) { $h .= '<option value="' . e($k) . '">' . e($r[0]) . '</option>'; }
        $h .= '</select></label><textarea name="motif" rows="2" maxlength="600" required placeholder="Explication donnée à l’auteur."></textarea>'
            . '<label class="case"><input type="checkbox" name="pause" value="1"> mettre l’auteur en pause 72 h</label>'
            . '<button class="bouton petit danger">Masquer le message</button></form>';
    }
    if (est_admin($moi) && in_array($m['etat'], ['masque', 'attente'], true)) {
        $h .= '<form method="post" action="' . $action . '">' . $jeton . '<input type="hidden" name="geste" value="retablir"><button class="bouton petit">Rétablir le message</button></form>';
    }
    return $h . '</div></details>';
}

/** Un message dans un débat. $cibles : messages auxquels on répond, indexés par id (ou absents si illisibles). */
function carte_message(array $m, ?array $moi, array $notes, array $cibles, array $debat, bool $peutRepondre, array $o = []): string
{
    $mode = mode_message($m, $moi);
    $id = (int) $m['id'];
    if ($mode === 'retire') {
        return '<article class="message trace" id="m' . $id . '"><p>Message #' . $id . ' retiré par son auteur.</p></article>';
    }
    if ($mode === 'masque') {
        $r = regles()[$m['regle']][0] ?? 'règle de la charte';
        return '<article class="message trace" id="m' . $id . '"><p>' . chouette('chouette petite') . ' Message #' . $id . ' masqué par la modération (' . e(mb_strtolower($r)) . ').</p></article>';
    }
    $aMoi = $moi && (int) $moi['id'] === (int) $m['auteur_id'];
    $classes = 'message' . ((int) $m['premier'] ? ' premier' : '') . ($m['etat'] !== 'visible' ? ' ' . $m['etat'] : '') . (!(int) $m['relu'] ? ' non-relu' : '');
    $h = '<article class="' . $classes . '" id="m' . $id . '"><header>'
       . '<span class="auteur">' . avatar_html($m, $moi, 'mini') . lien_membre($m) . '</span>';
    if ($m['position'] !== '' && isset(POSITIONS[$m['position']])) { $h .= '<span class="position ' . e($m['position']) . '">' . e(POSITIONS[$m['position']]) . '</span>'; }
    $h .= '<a class="date" href="' . e(url('message', ['id' => $id])) . '" title="Lien vers ce message">#' . $id . ' · ' . balise_date((int) $m['cree_le']) . '</a>';
    $genre = (string) ($debat['genre'] ?? 'debat');
    if ((int) $m['modifie_le']) { $h .= '<span class="discret">modifié</span>'; }
    if ($m['etat'] === 'visible' && !(int) $m['relu']) {
        $h .= '<span class="etiquette non-relu" title="La ronde du soir ne l’a pas encore relu. Les visiteurs non connectés ne le voient pas.">pas encore relu</span>';
    }
    $h .= '</header>';

    if ($m['etat'] === 'attente') {
        $raisons = ['filtre' => 'il contient un terme de la liste de vigilance', 'surveillance' => 'un message précédent du même auteur a été masqué', 'quarantaine' => 'c’est l’un des premiers messages de ce compte', 'signalements' => 'plusieurs membres l’ont signalé'];
        $h .= '<p class="avis attente">En attente de relecture : ' . e($raisons[$m['regle']] ?? 'vérification en cours') . '. '
            . ($aMoi ? 'Toi seul le vois pour l’instant ; il sera relu à la prochaine ronde du soir, ou plus tôt par l’administrateur.' : 'Seuls son auteur et l’équipe le voient.') . '</p>';
    } elseif ($m['etat'] === 'masque') {
        $h .= '<p class="avis masque"><strong>Masqué par ' . e(nom_acteur($m['relu_par'])) . ' : ' . e(regles()[$m['regle']][0] ?? '') . '.</strong> ' . e($m['motif']);
        if ($aMoi) { $h .= ' <a href="' . e(url('contester', ['id' => $id])) . '">Contester cette décision</a>'; }
        $h .= '</p>';
    }
    if ((int) $m['doute'] && est_equipe($moi)) {
        $h .= '<p class="avis doute"><strong>Doute soumis à l’administrateur.</strong> ' . e($m['motif']) . '</p>';
    }

    if ((int) $m['reponse_a']) {
        $c = $cibles[(int) $m['reponse_a']] ?? null;
        $h .= '<p class="en-reponse">En réponse à <a href="' . e(url('message', ['id' => (int) $m['reponse_a']])) . '">#' . (int) $m['reponse_a'] . ($c ? ' de ' . e($c['pseudo']) : '') . '</a>'
            . ($c ? ' : « ' . e(extrait($c['texte'], 110)) . ' »' : '') . '</p>';
    }
    $h .= '<div class="corps">' . texte_html($m['texte'], liens_permis($m)) . '</div>';
    foreach ($notes[$id] ?? [] as $n) { $h .= bloc_note($n, $m, $moi); }

    $gestes = [];
    if ($peutRepondre && $m['etat'] === 'visible') {
        $gestes[] = '<a class="repondre" data-repondre="' . $id . '" data-pseudo="' . e($m['pseudo']) . '" href="' . e(url_sujet((int) $debat['id'], $genre, ['re' => $id], 'repondre')) . '">Répondre</a>';
    }
    if ($genre === 'billet' && $m['etat'] === 'visible') { $h .= gestes_reactions($m, $moi, $o['miennes'] ?? [], $o['recues'] ?? []); }
    if (modifiable($m, $moi)) { $gestes[] = '<a href="' . e(url('modifier', ['id' => $id])) . '">Modifier</a>'; }
    if ($aMoi && in_array($m['etat'], ['visible', 'attente'], true)) { $gestes[] = '<a href="' . e(url('retirer', ['id' => $id])) . '">Retirer</a>'; }
    if (!$aMoi && $m['etat'] === 'visible') { $gestes[] = '<a href="' . e(url('signaler', ['id' => $id])) . '" rel="nofollow">Signaler</a>'; }
    $h .= '<footer class="gestes">' . implode('', $gestes) . outils_moderation($m, $moi) . '</footer></article>';
    return $h;
}

function aide_mise_en_forme(): string
{
    return '<p class="aide">Mise en forme : <code>**gras**</code>, <code>*italique*</code>, <code>&gt; citation</code> en début de ligne, <code>- liste</code>, '
         . '<code>#12</code> pour renvoyer au message 12. Les adresses <code>https://…</code> deviennent des liens une fois tes premiers messages relus.</p>';
}

function annonce_apres_envoi(int $messageId): void
{
    $m = ligne('SELECT etat, regle, relu FROM messages WHERE id = ?', [$messageId]);
    if (!$m) { return; }
    if ($m['etat'] === 'attente') {
        $raisons = ['filtre' => 'il contient un terme de la liste de vigilance', 'surveillance' => 'un de tes messages a été masqué récemment', 'quarantaine' => 'c’est l’un de tes premiers messages'];
        annonce('Ton message est enregistré, mais il attend la relecture (' . ($raisons[$m['regle']] ?? 'vérification') . '). Il sera relu à la prochaine ronde du soir, ou plus tôt par l’administrateur.', 'info');
    } elseif (!(int) $m['relu']) {
        $politique = reglage('non_relus');
        annonce($politique === 'tous' ? 'Message publié. Il sera relu à la prochaine ronde du soir.'
            : ($politique === 'membres' ? 'Message publié. Les membres connectés le voient tout de suite ; les visiteurs le verront une fois relu, à la prochaine ronde du soir.'
            : 'Message enregistré. Il sera visible des autres une fois relu, à la prochaine ronde du soir.'));
    } else {
        annonce('Message publié.');
    }
}

/** Les trois réactions sous un billet ou un commentaire. L'auteur voit qui l'a remercié ; les autres, seulement leur propre geste. */
function gestes_reactions(array $m, ?array $moi, array $miennes, array $recues): string
{
    $id = (int) $m['id'];
    $aMoi = $moi && (int) $moi['id'] === (int) $m['auteur_id'];
    if ($aMoi) {
        $r = $recues[$id] ?? [];
        if (!$r) { return ''; }
        $h = '<p class="recues">';
        foreach (REACTIONS as $k => $x) {
            if (!empty($r[$k])) { $h .= '<span title="' . e(implode(', ', $r[$k])) . '">' . $x[0] . ' ' . e($x[1]) . ' : ' . e(implode(', ', array_slice($r[$k], 0, 6))) . (count($r[$k]) > 6 ? ' et ' . (count($r[$k]) - 6) . ' autres' : '') . '</span>'; }
        }
        return $h . ' <span class="discret">(toi seul le vois)</span></p>';
    }
    if (!$moi || empechement_ecrire($moi) !== '') { return ''; }
    $h = '<form method="post" action="' . e(url('reagir')) . '" class="reactions">' . champ_jeton() . '<input type="hidden" name="id" value="' . $id . '">';
    foreach (REACTIONS as $k => $x) {
        $fait = !empty($miennes[$id][$k]);
        $h .= '<button name="type" value="' . e($k) . '" class="reaction' . ($fait ? ' faite' : '') . '" aria-pressed="' . ($fait ? 'true' : 'false') . '" title="' . e($x[1]) . '"><span aria-hidden="true">' . $x[0] . '</span> ' . e($x[1]) . '</button>';
    }
    return $h . '</form>';
}

function illustration_agora(): string
{
    // Le tiers gauche du ciel reste libre : le titre de la page s'y pose.
    return <<<'SVG'
<svg class="scene" viewBox="0 0 1200 400" role="img" aria-label="Une petite agora au crépuscule : un portique à colonnes, un olivier, une chouette posée sur une colonne, la lune qui se lève." preserveAspectRatio="xMidYMax slice">
<defs>
<linearGradient id="ciel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14283a"/><stop offset=".52" stop-color="#2b4a60"/><stop offset=".8" stop-color="#b9785a"/><stop offset="1" stop-color="#f0bd77"/></linearGradient>
<linearGradient id="dalle" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cbb48c"/><stop offset="1" stop-color="#a68d68"/></linearGradient>
<radialGradient id="halo" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f7ead0" stop-opacity=".5"/><stop offset="1" stop-color="#f7ead0" stop-opacity="0"/></radialGradient>
</defs>
<rect width="1200" height="400" fill="url(#ciel)"/>
<g fill="#f7ead0"><circle cx="70" cy="46" r="1.4"/><circle cx="210" cy="96" r="1"/><circle cx="340" cy="34" r="1.2"/><circle cx="470" cy="78" r="1"/><circle cx="585" cy="28" r="1.4"/><circle cx="700" cy="60" r="1"/><circle cx="820" cy="112" r="1"/><circle cx="930" cy="40" r="1.3"/><circle cx="1150" cy="150" r="1"/><circle cx="1168" cy="30" r="1.1"/><circle cx="640" cy="132" r=".9"/><circle cx="40" cy="150" r=".9"/><circle cx="270" cy="170" r=".9"/></g>
<circle cx="1068" cy="74" r="70" fill="url(#halo)"/><circle cx="1068" cy="74" r="30" fill="#f2e4c8"/><circle cx="1058" cy="66" r="5" fill="#dccca8"/><circle cx="1077" cy="84" r="7" fill="#dccca8"/><circle cx="1079" cy="62" r="3" fill="#dccca8"/>
<path d="M0 316q150-58 320-30t300 6 260-34 320 40v102H0z" fill="#3b566a"/>
<path d="M0 334q200-40 420-18t380-8 400 22v70H0z" fill="#4c6a6b"/>
<rect y="348" width="1200" height="52" fill="url(#dalle)"/>
<g stroke="#8f7754" stroke-width="1.5" opacity=".55"><path d="M0 362h1200M0 380h1200M120 348v14M330 362v18M520 348v14M700 362v18M880 348v14M1060 362v18M240 380v20M610 380v20M970 380v20"/></g>
<!-- le portique, à droite -->
<g transform="translate(548 66)">
<path d="M118 126 330 76l212 50z" fill="#b5533c"/><path d="M118 126 330 76l212 50zM330 76v50" fill="none" stroke="#8f3f2c" stroke-width="3"/>
<rect x="124" y="126" width="412" height="20" fill="#efe0c2"/><rect x="124" y="143" width="412" height="5" fill="#cdbd9d"/>
<g fill="#efe0c2"><rect x="146" y="150" width="30" height="112"/><rect x="228" y="150" width="30" height="112"/><rect x="310" y="150" width="30" height="112"/><rect x="392" y="150" width="30" height="112"/><rect x="474" y="150" width="30" height="112"/></g>
<g fill="#cdbd9d"><rect x="166" y="150" width="10" height="112"/><rect x="248" y="150" width="10" height="112"/><rect x="330" y="150" width="10" height="112"/><rect x="412" y="150" width="10" height="112"/><rect x="494" y="150" width="10" height="112"/></g>
<g fill="#e4d3b0"><rect x="140" y="146" width="42" height="8"/><rect x="222" y="146" width="42" height="8"/><rect x="304" y="146" width="42" height="8"/><rect x="386" y="146" width="42" height="8"/><rect x="468" y="146" width="42" height="8"/><rect x="140" y="258" width="42" height="8"/><rect x="222" y="258" width="42" height="8"/><rect x="304" y="258" width="42" height="8"/><rect x="386" y="258" width="42" height="8"/><rect x="468" y="258" width="42" height="8"/></g>
<rect x="182" y="170" width="40" height="92" fill="#22384a" opacity=".55"/><rect x="264" y="170" width="40" height="92" fill="#22384a" opacity=".55"/><rect x="346" y="170" width="40" height="92" fill="#22384a" opacity=".55"/><rect x="428" y="170" width="40" height="92" fill="#22384a" opacity=".55"/>
<circle cx="325" cy="214" r="34" fill="#f0bd77" opacity=".28"/><path d="M319 262v-40q6-12 12 0v40z" fill="#22150c"/><circle cx="325" cy="212" r="7" fill="#f6d28a"/>
<rect x="110" y="266" width="440" height="9" fill="#e4d3b0"/><rect x="96" y="275" width="468" height="9" fill="#d6c39d"/>
</g>
<!-- la colonne de la chouette -->
<g transform="translate(-150 66)">
<rect x="676" y="196" width="26" height="78" fill="#efe0c2"/><rect x="694" y="196" width="8" height="78" fill="#cdbd9d"/><rect x="668" y="188" width="42" height="9" fill="#e4d3b0"/><rect x="668" y="273" width="42" height="9" fill="#d6c39d"/>
<g transform="translate(671 152) scale(.92)">
<path d="M8 15c0-8 5-12 12-12s12 4 12 12v9c0 8-5 13-12 13S8 32 8 24z" fill="#8a5a36"/><path d="M8 13 5 4l8 4zM32 13l3-9-8 4z" fill="#8a5a36"/><path d="M13 22c0-4 3-6 7-6s7 2 7 6v5c0 5-3 8-7 8s-7-3-7-8z" fill="#e9d3a8"/>
<circle cx="14.5" cy="14.5" r="5.5" fill="#f7ead0"/><circle cx="25.5" cy="14.5" r="5.5" fill="#f7ead0"/><circle cx="14.5" cy="14.5" r="2.6" fill="#22150c"/><circle cx="25.5" cy="14.5" r="2.6" fill="#22150c"/><circle cx="15.4" cy="13.6" r=".9" fill="#fff"/><circle cx="26.4" cy="13.6" r=".9" fill="#fff"/><path d="m20 16.5 2.3 3.4h-4.6z" fill="#c8a04a"/>
<path d="M14 37v4M26 37v4" stroke="#c8a04a" stroke-width="2.4" stroke-linecap="round"/>
</g>
</g>
<!-- la tribune et le banc -->
<rect x="300" y="328" width="96" height="10" fill="#e4d3b0"/><rect x="288" y="338" width="120" height="10" fill="#d6c39d"/>
<rect x="424" y="328" width="54" height="7" fill="#d6c39d"/><rect x="430" y="335" width="8" height="13" fill="#b9a47f"/><rect x="464" y="335" width="8" height="13" fill="#b9a47f"/>
<!-- l'olivier, à gauche, bas pour laisser le ciel au titre -->
<g transform="translate(-660 123) scale(.8)">
<path d="M1012 284c2-30-6-44-2-66s-10-30-4-44l10 2c-2 12 8 20 6 40s10 34 6 68z" fill="#6b4a2f"/><path d="M1014 214c-14-8-26-10-38-22M1022 204c12-10 26-10 36-24" stroke="#6b4a2f" stroke-width="7" fill="none" stroke-linecap="round"/>
<g fill="#5d6f43"><ellipse cx="1016" cy="150" rx="58" ry="34"/><ellipse cx="962" cy="178" rx="40" ry="24"/><ellipse cx="1070" cy="170" rx="44" ry="26"/></g>
<g fill="#7b8f56"><ellipse cx="1000" cy="140" rx="34" ry="18"/><ellipse cx="1052" cy="158" rx="28" ry="14"/><ellipse cx="956" cy="170" rx="22" ry="11"/></g>
<g fill="#a2b377"><ellipse cx="992" cy="132" rx="14" ry="6"/><ellipse cx="1046" cy="151" rx="12" ry="5"/></g>
</g>
<!-- une amphore -->
<g transform="translate(34 66)"><path d="M1118 284c-12-10-14-30-6-40h-4v-6h20v6h-4c8 10 6 30-6 40z" fill="#b5533c"/><path d="M1108 250q-8 4-2 14M1128 250q8 4 2 14" stroke="#b5533c" stroke-width="3" fill="none"/></g>
</svg>
SVG;
}
