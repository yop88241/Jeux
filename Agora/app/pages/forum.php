<?php
/* L'Agora : pages du forum (accueil, thème, débat, écriture, recherche, profil). */
if (!defined('AGORA')) { http_response_code(404); exit; }

const PAR_PAGE_MESSAGES = 25;
const PAR_PAGE_DEBATS = 20;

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

/* ------------------------------------------------------------------ accueil */
function page_accueil(): void
{
    $moi = membre();
    page_debut('');
    echo '<section class="fronton">' . illustration_agora()
       . '<div class="fronton-texte"><h1>' . e(reglage('nom')) . '</h1><p>' . e(reglage('devise')) . '</p></div></section>';

    echo '<section class="fiche accroche"><p>Ici, on débat de tout : on attaque les idées, jamais les personnes, et on donne ses raisons. '
       . 'Chaque soir, Claude, une IA, relit les messages du jour : il masque la haine et l’illégal, et annote ce qui manque d’argument ou de source. '
       . '<a href="' . e(url('charte')) . '">Lire la charte</a></p><p class="actions">';
    if ($moi) {
        echo '<a class="bouton" href="' . e(url('nouveau')) . '">Ouvrir un débat</a>';
    } else {
        if (reglage('inscriptions') === 'ouvertes') { echo '<a class="bouton" href="' . e(url('inscription')) . '">S’inscrire</a> '; }
        echo '<a class="bouton second" href="' . e(url('connexion')) . '">Se connecter</a>';
    }
    echo '</p></section>';

    $comptes = [];
    foreach (lignes('SELECT d.theme_id, COUNT(*) AS n, MAX(d.actif_le) AS actif FROM debats d WHERE ' . sql_debat_visible($moi) . ' GROUP BY d.theme_id') as $c) {
        $comptes[(int) $c['theme_id']] = $c;
    }
    echo '<section aria-labelledby="t-themes"><h2 id="t-themes" class="intertitre">Les thèmes</h2><ul class="themes">';
    foreach (themes() as $t) {
        $c = $comptes[(int) $t['id']] ?? null;
        echo '<li><a class="carte-theme" href="' . e(url('theme', ['id' => $t['id']])) . '"><span class="embleme" aria-hidden="true">' . e($t['embleme']) . '</span>'
           . '<span class="nom">' . e($t['nom']) . '</span><span class="desc">' . e($t['description']) . '</span>'
           . '<span class="compte">' . ($c ? pluriel((int) $c['n'], 'débat', 'débats') . ' · actif ' . e(quand((int) $c['actif'])) : 'Aucun débat pour l’instant') . '</span></a></li>';
    }
    echo '</ul></section>';

    $recents = debats($moi, 0, 12);
    echo '<section aria-labelledby="t-recents"><h2 id="t-recents" class="intertitre">Débats en cours</h2>';
    if ($recents) {
        echo '<ul class="fiche liste-debats">';
        foreach ($recents as $d) { echo ligne_debat($d, $moi); }
        echo '</ul>';
    } else {
        echo '<p class="fiche vide">La place est encore vide. ' . ($moi ? 'Ouvre le premier débat !' : 'Inscris-toi pour ouvrir le premier débat.') . '</p>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ thème */
function page_theme(): void
{
    $moi = membre();
    $t = theme(entier('id'));
    if (!$t) { page_erreur(404, 'Thème introuvable', 'Ce thème n’existe pas.'); }
    $page = max(1, entier('page'));
    $total = nombre_debats($moi, (int) $t['id']);
    page_debut($t['nom'], ['description' => $t['description']]);
    echo '<nav class="fil" aria-label="Fil d’Ariane"><a href="' . e(url()) . '">Débats</a> › <span>' . e($t['nom']) . '</span></nav>'
       . '<header class="tete"><h1><span aria-hidden="true">' . e($t['embleme']) . '</span> ' . e($t['nom']) . '</h1><p>' . e($t['description']) . '</p>';
    if ((int) $t['ferme']) {
        echo '<p class="avis">Ce thème est fermé aux nouveaux débats.</p>';
    } elseif ($moi) {
        echo '<p><a class="bouton" href="' . e(url('nouveau', ['theme' => $t['id']])) . '">Ouvrir un débat ici</a></p>';
    }
    echo '</header>';
    $liste = debats($moi, (int) $t['id'], PAR_PAGE_DEBATS, ($page - 1) * PAR_PAGE_DEBATS);
    if ($liste) {
        echo '<ul class="fiche liste-debats">';
        foreach ($liste as $d) { echo ligne_debat($d, $moi, false); }
        echo '</ul>' . pagination($total, PAR_PAGE_DEBATS, $page, 'theme', ['id' => $t['id']]);
    } else {
        echo '<p class="fiche vide">Aucun débat dans ce thème pour l’instant.</p>';
    }
    page_fin();
}

/* ------------------------------------------------------------------ débat */
function page_debat(): void
{
    $moi = membre();
    $d = debat(entier('id'), $moi);
    if (!$d) { page_erreur(404, 'Débat introuvable', 'Ce débat n’existe pas, ou il n’est pas encore visible.'); }
    $ferme = (int) $d['clos'] || (int) $d['theme_ferme'];
    $empechement = $ferme ? 'Ce débat est clos.' : empechement_ecrire($moi);
    $erreur = '';
    $texte = '';
    $position = '';
    $re = entier('re');

    if (est_post()) {
        exiger_formulaire();
        $moi = exiger_membre();
        $geste = champ('geste', 30);
        if (est_admin($moi) && in_array($geste, ['clore', 'rouvrir', 'epingler', 'desepingler'], true)) {
            if ($geste === 'clore' || $geste === 'rouvrir') { q('UPDATE debats SET clos = ? WHERE id = ?', [$geste === 'clore' ? 1 : 0, $d['id']]); }
            else { q('UPDATE debats SET epingle = ? WHERE id = ?', [$geste === 'epingler' ? 1 : 0, $d['id']]); }
            journaliser('admin', 'debat-' . $geste, 'debat', (int) $d['id']);
            rediriger(url('debat', ['id' => $d['id']]));
        }
        $texte = champ('texte', 20000);
        $position = champ('position', 20);
        if (!isset(POSITIONS[$position])) { $position = ''; }
        $re = entier('reponse_a', $_POST);
        if ($re && !valeur("SELECT 1 FROM messages WHERE id = ? AND debat_id = ? AND etat = 'visible'", [$re, $d['id']])) { $re = 0; }
        $erreur = $empechement !== '' ? $empechement : (defaut_texte($texte, false) ?: empechement_publier($moi, $texte));
        if ($erreur === '') {
            $mid = ajouter_message($moi, $d, $texte, $re, $position);
            annonce_apres_envoi($mid);
            rediriger(url('message', ['id' => $mid]));
        }
    }

    $total = nombre_presents((int) $d['id'], $moi);
    $pages = max(1, (int) ceil($total / PAR_PAGE_MESSAGES));
    $page = min($pages, max(1, entier('page') ?: ($erreur !== '' || $re ? $pages : 1)));
    $messages = messages_du_debat((int) $d['id'], $moi, PAR_PAGE_MESSAGES, ($page - 1) * PAR_PAGE_MESSAGES);
    $ids = array_map(function ($m) { return (int) $m['id']; }, $messages);
    $notes = notes_des_messages($ids);
    $cibles = [];
    $idsCibles = array_values(array_unique(array_filter(array_map(function ($m) { return (int) $m['reponse_a']; }, $messages))));
    if ($idsCibles) {
        foreach (lignes('SELECT m.id, m.texte, a.pseudo FROM messages m JOIN membres a ON a.id = m.auteur_id WHERE m.id IN (' . implode(',', $idsCibles) . ') AND ' . sql_lisible($moi) . " AND m.etat = 'visible'") as $c) {
            $cibles[(int) $c['id']] = $c;
        }
    }
    $caches = (!$moi && reglage('non_relus') !== 'tous')
        ? (int) valeur("SELECT COUNT(*) FROM messages WHERE debat_id = ? AND etat = 'visible' AND relu = 0", [$d['id']]) : 0;

    page_debut($d['titre'], ['description' => extrait((string) valeur('SELECT texte FROM messages WHERE debat_id = ? AND premier = 1', [$d['id']]), 150)]);
    echo '<nav class="fil" aria-label="Fil d’Ariane"><a href="' . e(url()) . '">Débats</a> › <a href="' . e(url('theme', ['id' => $d['theme_id']])) . '">' . e($d['theme_nom']) . '</a></nav>'
       . '<header class="tete"><h1>' . e($d['titre']) . '</h1>';
    if ($ferme) { echo '<p class="avis">Ce débat est clos : on peut le lire, plus y répondre.</p>'; }
    if (est_admin($moi)) {
        echo '<form method="post" action="' . e(url('debat', ['id' => $d['id']])) . '" class="outils-debat">' . champ_jeton()
           . '<button class="lien" name="geste" value="' . ((int) $d['clos'] ? 'rouvrir' : 'clore') . '">' . ((int) $d['clos'] ? 'Rouvrir' : 'Clore') . ' le débat</button>'
           . '<button class="lien" name="geste" value="' . ((int) $d['epingle'] ? 'desepingler' : 'epingler') . '">' . ((int) $d['epingle'] ? 'Désépingler' : 'Épingler') . '</button></form>';
    }
    echo '</header>';
    $ouvreur = ligne('SELECT role FROM membres WHERE id = ?', [$d['auteur_id']]);
    if ($ouvreur && $ouvreur['role'] === 'ia') {
        echo '<p class="avis ia"><strong>Débat ouvert par deux IA.</strong> Castor et Pollux sont des comptes d’intelligence artificielle ; leurs messages sont écrits par Claude. '
           . 'Avant ce débat, ils ont tiré au sort la position à défendre : ce qu’ils soutiennent n’est l’opinion de personne, c’est le meilleur dossier qu’on puisse plaider de chaque côté. '
           . 'La suite t’appartient : contredis, complète, apporte une source.</p>';
    }
    echo pagination($total, PAR_PAGE_MESSAGES, $page, 'debat', ['id' => $d['id']]) . '<div class="fil-messages">';
    foreach ($messages as $m) { echo carte_message($m, $moi, $notes, $cibles, $d, $empechement === ''); }
    echo '</div>' . pagination($total, PAR_PAGE_MESSAGES, $page, 'debat', ['id' => $d['id']]);

    if ($caches > 0) {
        echo '<p class="avis non-relu">' . pluriel($caches, 'message récent n’a', 'messages récents n’ont') . ' pas encore été relu par la modération. '
           . '<a href="' . e(url('connexion', ['suite' => url('debat', ['id' => $d['id']])])) . '">Connecte-toi</a> pour ' . ($caches > 1 ? 'les' : 'le') . ' lire sans attendre la ronde du soir.</p>';
    }

    echo '<section class="fiche" id="repondre" aria-labelledby="t-repondre"><h2 id="t-repondre">Répondre</h2>';
    if ($empechement !== '') {
        echo '<p>' . e($empechement) . '</p>';
        if (!$moi && !$ferme) {
            echo '<p class="actions"><a class="bouton" href="' . e(url('connexion', ['suite' => url('debat', ['id' => $d['id']], 'repondre')])) . '">Se connecter</a>'
               . (reglage('inscriptions') === 'ouvertes' ? ' <a class="bouton second" href="' . e(url('inscription')) . '">S’inscrire</a>' : '') . '</p>';
        }
    } else {
        $cible = $re ? ligne("SELECT m.id, a.pseudo FROM messages m JOIN membres a ON a.id = m.auteur_id WHERE m.id = ? AND m.debat_id = ? AND m.etat = 'visible'", [$re, $d['id']]) : null;
        echo '<form method="post" action="' . e(url('debat', ['id' => $d['id']], 'repondre')) . '" class="pile" data-brouillon="debat-' . (int) $d['id'] . '">' . champ_jeton()
           . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
           . '<input type="hidden" name="reponse_a" value="' . ($cible ? (int) $cible['id'] : 0) . '">'
           . '<p class="cible-reponse"' . ($cible ? '' : ' hidden') . '>En réponse à <span>' . ($cible ? '#' . (int) $cible['id'] . ' de ' . e($cible['pseudo']) : '') . '</span> '
           . '<a href="' . e(url('debat', ['id' => $d['id'], 'page' => $page], 'repondre')) . '" data-annuler-reponse>ne plus viser ce message</a></p>'
           . '<label for="texte">Ton message</label>'
           . '<textarea id="texte" name="texte" rows="8" maxlength="' . (int) reglage('longueur_max') . '" required>' . e($texte) . '</textarea>'
           . aide_mise_en_forme()
           . '<label for="position">Ta position <span class="discret">(facultatif)</span></label><select id="position" name="position"><option value="">Sans étiquette</option>';
        foreach (POSITIONS as $k => $nom) { echo '<option value="' . e($k) . '"' . ($position === $k ? ' selected' : '') . '>' . e($nom) . '</option>'; }
        echo '</select><p><button class="bouton">Publier</button></p></form>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ nouveau débat */
function page_nouveau(): void
{
    $moi = exiger_membre();
    $themes = array_values(array_filter(themes(), function ($t) { return !(int) $t['ferme']; }));
    $erreurs = [];
    $themeId = entier('theme');
    $titre = '';
    $texte = '';
    if (est_post()) {
        exiger_formulaire();
        $themeId = entier('theme', $_POST);
        $titre = preg_replace('/\s+/u', ' ', champ('titre', 300)) ?? '';
        $texte = champ('texte', 20000);
        $t = theme($themeId);
        if (!$t || (int) $t['ferme']) { $erreurs['theme'] = 'Choisis un thème.'; }
        if (mb_strlen($titre) < 10 || mb_strlen($titre) > 140) { $erreurs['titre'] = 'Le titre fait entre 10 et 140 caractères : une question ou une thèse, de préférence.'; }
        if (($e = defaut_texte($texte, true)) !== '') { $erreurs['texte'] = $e; }
        if (!$erreurs && ($e = empechement_publier($moi, $texte)) !== '') { $erreurs['texte'] = $e; }
        if (!$erreurs) {
            $id = creer_debat($moi, $themeId, $titre, $texte);
            $mid = (int) valeur('SELECT id FROM messages WHERE debat_id = ? AND premier = 1', [$id]);
            annonce_apres_envoi($mid);
            $m = ligne('SELECT etat FROM messages WHERE id = ?', [$mid]);
            rediriger($m && $m['etat'] === 'visible' ? url('debat', ['id' => $id]) : url('compte', [], 'mes-messages'));
        }
    }
    page_debut('Ouvrir un débat', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Ouvrir un débat</h1>';
    if (($e = empechement_ecrire($moi)) !== '') {
        echo '<p>' . e($e) . '</p></section>';
        page_fin();
        return;
    }
    echo '<p class="chapeau">Un bon débat part d’une question nette ou d’une thèse qu’on peut contredire. Dis ce que tu penses, et surtout pourquoi.</p>'
       . '<form method="post" action="' . e(url('nouveau')) . '" class="pile" data-brouillon="nouveau">' . champ_jeton()
       . '<label for="theme">Thème</label><select id="theme" name="theme" required><option value="">Choisir…</option>';
    foreach ($themes as $t) { echo '<option value="' . (int) $t['id'] . '"' . ((int) $t['id'] === $themeId ? ' selected' : '') . '>' . e($t['embleme'] . ' ' . $t['nom']) . '</option>'; }
    echo '</select>' . erreur_champ($erreurs, 'theme')
       . '<label for="titre">Titre</label><input id="titre" name="titre" maxlength="140" required value="' . e($titre) . '" placeholder="Faut-il… ? ou : Je soutiens que…">' . erreur_champ($erreurs, 'titre')
       . '<label for="texte">Ton message d’ouverture</label><textarea id="texte" name="texte" rows="12" maxlength="' . (int) reglage('longueur_max') . '" required>' . e($texte) . '</textarea>'
       . erreur_champ($erreurs, 'texte') . aide_mise_en_forme()
       . '<p><button class="bouton">Ouvrir le débat</button></p></form></section>';
    page_fin();
}

/* ------------------------------------------------------------------ lien direct vers un message */
function page_message(): void
{
    $moi = membre();
    $m = message_brut(entier('id'));
    $d = $m ? debat((int) $m['debat_id'], $moi) : null;
    $rang = ($m && $d) ? rang_message($m, $moi) : -1;
    if ($rang < 0) {
        if ($m && !$moi && $m['etat'] === 'visible' && !(int) $m['relu']) {
            http_response_code(403);
            page_debut('Message pas encore relu', ['robots' => 'noindex']);
            echo '<section class="fiche etroite"><h1>Pas encore relu</h1><p>Ce message n’a pas encore été relu par la modération : pour l’instant, seuls les membres connectés le voient. Il deviendra public après la prochaine ronde du soir.</p>'
               . '<p class="actions"><a class="bouton" href="' . e(url('connexion', ['suite' => url('message', ['id' => $m['id']])])) . '">Se connecter</a></p></section>';
            page_fin();
            return;
        }
        page_erreur(404, 'Message introuvable', 'Ce message n’existe pas, ou il n’est pas visible.');
    }
    $page = (int) floor($rang / PAR_PAGE_MESSAGES) + 1;
    rediriger(url('debat', ['id' => $m['debat_id']] + ($page > 1 ? ['page' => $page] : []), 'm' . (int) $m['id']));
}

/* ------------------------------------------------------------------ modifier, retirer */
function page_modifier(): void
{
    $moi = exiger_membre();
    $m = message_brut(entier('id'));
    if (!$m || !modifiable($m, $moi)) {
        page_erreur(403, 'Modification impossible', 'Un message se modifie par son auteur, dans les ' . (int) reglage('delai_modification') . ' minutes qui suivent son envoi.');
    }
    $erreur = '';
    $texte = $m['texte'];
    if (est_post()) {
        exiger_formulaire();
        $texte = champ('texte', 20000);
        $erreur = defaut_texte($texte, (bool) $m['premier']);
        if ($erreur === '') {
            modifier_message($m, $moi, $texte);
            annonce('Message modifié. Il sera relu à la prochaine ronde.');
            rediriger(url('message', ['id' => $m['id']]));
        }
    }
    page_debut('Modifier un message', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Modifier ton message</h1><form method="post" action="' . e(url('modifier', ['id' => $m['id']])) . '" class="pile">' . champ_jeton()
       . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
       . '<label for="texte">Ton message</label><textarea id="texte" name="texte" rows="12" maxlength="' . (int) reglage('longueur_max') . '" required>' . e($texte) . '</textarea>' . aide_mise_en_forme()
       . '<p><button class="bouton">Enregistrer</button> <a class="bouton second" href="' . e(url('message', ['id' => $m['id']])) . '">Annuler</a></p></form></section>';
    page_fin();
}

function page_retirer(): void
{
    $moi = exiger_membre();
    $m = message_brut(entier('id'));
    if (!$m || (int) $m['auteur_id'] !== (int) $moi['id'] || !in_array($m['etat'], ['visible', 'attente'], true)) {
        page_erreur(403, 'Retrait impossible', 'Seul l’auteur peut retirer son message.');
    }
    $suivis = (int) $m['premier'] ? (int) valeur("SELECT COUNT(*) FROM messages WHERE debat_id = ? AND premier = 0 AND etat = 'visible'", [$m['debat_id']]) : 0;
    if (est_post()) {
        exiger_formulaire();
        if ($suivis) { page_erreur(403, 'Retrait impossible', 'D’autres ont répondu : écris à l’administrateur pour retirer le débat entier.'); }
        retirer_message($m, $moi);
        annonce('Message retiré.');
        rediriger((int) $m['premier'] ? url() : url('debat', ['id' => $m['debat_id']]));
    }
    page_debut('Retirer un message', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Retirer ce message ?</h1><blockquote>' . e(extrait($m['texte'], 400)) . '</blockquote>';
    if ($suivis) {
        echo '<p>Ce message ouvre un débat auquel d’autres ont répondu : tu ne peux pas le retirer seul, ce serait effacer leurs réponses. Écris à l’administrateur si tu y tiens.</p>'
           . '<p><a class="bouton second" href="' . e(url('message', ['id' => $m['id']])) . '">Revenir au débat</a></p>';
    } else {
        echo '<p>Il ne sera plus lisible par personne. Ce geste est définitif.</p><form method="post" action="' . e(url('retirer', ['id' => $m['id']])) . '">' . champ_jeton()
           . '<p><button class="bouton danger">Retirer le message</button> <a class="bouton second" href="' . e(url('message', ['id' => $m['id']])) . '">Annuler</a></p></form>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ recherche */
function page_recherche(): void
{
    $moi = membre();
    $termes = champ('q', 100, $_GET);
    $resultats = [];
    $erreur = '';
    if ($termes !== '') {
        if (mb_strlen($termes) < 3) { $erreur = 'Trois caractères au moins.'; }
        elseif (!$moi && trop_d_essais('recherche', cle_ip(), 30, 600)) { $erreur = 'Beaucoup de recherches d’un coup : patiente quelques minutes.'; }
        else { $resultats = chercher($termes, $moi); }
    }
    page_debut('Chercher', ['robots' => 'noindex']);
    echo '<section class="fiche"><h1>Chercher dans les débats</h1><form method="get" action="./" class="recherche" role="search"><input type="hidden" name="p" value="recherche">'
       . '<label for="q" class="invisible">Mots à chercher</label><input id="q" name="q" type="search" value="' . e($termes) . '" maxlength="100" required placeholder="Un ou plusieurs mots">'
       . '<button class="bouton">Chercher</button></form>' . ($erreur !== '' ? '<p class="erreur">' . e($erreur) . '</p>' : '');
    if ($termes !== '' && $erreur === '') {
        if (!$resultats) {
            echo '<p>Rien trouvé pour « ' . e($termes) . ' ».</p>';
        } else {
            echo '<ul class="resultats">';
            foreach ($resultats as $r) {
                echo '<li><a class="titre" href="' . e(url('message', ['id' => $r['id']])) . '">' . e($r['titre']) . '</a>'
                   . '<p>' . e(extrait($r['texte'], 220)) . '</p><p class="meta">' . lien_membre($r) . ' · ' . balise_date((int) $r['cree_le']) . '</p></li>';
            }
            echo '</ul>';
        }
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ profil */
function page_profil(): void
{
    $moi = membre();
    $p = ligne("SELECT id, pseudo, role, etat, cree_le, nb_messages FROM membres WHERE id = ? AND etat IN ('actif', 'banni')", [entier('id')]);
    if (!$p) { page_erreur(404, 'Membre introuvable', 'Ce membre n’existe pas, ou plus.'); }
    $messages = lignes('SELECT m.id, m.texte, m.cree_le, d.titre FROM messages m JOIN debats d ON d.id = m.debat_id
                        WHERE m.auteur_id = ? AND m.etat = \'visible\' AND ' . sql_lisible($moi) . ' AND ' . sql_debat_visible($moi) . ' ORDER BY m.id DESC LIMIT 20', [$p['id']]);
    page_debut($p['pseudo'], ['robots' => 'noindex']);
    $roles = ['admin' => 'Administrateur du forum', 'moderateur' => 'Compte de modération : Claude, une IA d’Anthropic', 'ia' => 'Compte d’intelligence artificielle', 'membre' => 'Membre'];
    echo '<section class="fiche"><h1>' . e($p['pseudo']) . '</h1><p class="meta">' . e($roles[$p['role']] ?? 'Membre') . ($p['role'] === 'ia' ? ' · compte créé le ' : ' · inscrit le ') . e(date_longue((int) $p['cree_le'], false))
       . ($p['role'] === 'membre' ? ' · ' . pluriel((int) $p['nb_messages'], 'message', 'messages') : '') . ($p['etat'] === 'banni' ? ' · compte fermé par la modération' : '') . '</p>';
    if ($p['role'] === 'moderateur') {
        echo '<p>Je ne participe pas aux débats : je relis, je masque ce qui enfreint la charte et j’annote. <a href="' . e(url('moderation')) . '">Comment je modère</a></p>';
    }
    if ($p['role'] === 'ia') {
        $autre = cle_pseudo($p['pseudo']) === 'castor' ? 'Pollux' : 'Castor';
        echo '<p>' . e($p['pseudo']) . ' est un compte d’intelligence artificielle. Ses messages sont écrits par Claude, une IA d’Anthropic, à la demande de l’administrateur du forum, qui les publie. '
           . 'Avec ' . $autre . ', il ouvre des débats pour lancer la discussion. Avant chaque débat, les deux tirent au sort la position à défendre : ce que ' . e($p['pseudo'])
           . ' soutient n’est donc l’opinion de personne, c’est le meilleur dossier qu’on puisse plaider pour cette position.</p>'
           . '<p>Les faits qu’il avance sont sourcés. Si une source manque ou te paraît fragile, dis-le dans le débat : c’est fait pour cela.</p>';
    }
    if ($messages) {
        echo '<h2>Derniers messages</h2><ul class="resultats">';
        foreach ($messages as $m) {
            echo '<li><a class="titre" href="' . e(url('message', ['id' => $m['id']])) . '">' . e($m['titre']) . '</a><p>' . e(extrait($m['texte'], 200)) . '</p><p class="meta">' . balise_date((int) $m['cree_le']) . '</p></li>';
        }
        echo '</ul>';
    }
    echo '</section>';
    page_fin();
}
