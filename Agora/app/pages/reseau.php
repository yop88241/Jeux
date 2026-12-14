<?php
/* L'Agora : pages du réseau (fil, billets, profils, passions, abonnements, messages privés, notifications, images). */
if (!defined('AGORA')) { http_response_code(404); exit; }
require_once __DIR__ . '/moderation.php';

const PAR_PAGE_BILLETS = 15;
const PAR_PAGE_COMMENTAIRES = 50;

/* ------------------------------------------------------------------ morceaux d'affichage */
function puce_passion(array $p, bool $lien = true): string
{
    $nom = '<span aria-hidden="true">#</span>' . e($p['nom'] ?? $p['passion_nom'] ?? '');
    $id = (int) ($p['id'] ?? $p['passion_id'] ?? 0);
    return $lien ? '<a class="puce" href="' . e(url('passion', ['id' => $id])) . '">' . $nom . '</a>' : '<span class="puce">' . $nom . '</span>';
}

/** Coupe un texte long à une fin de paragraphe, pour le fil. Renvoie [texte, coupé ?]. */
function texte_court(string $t, int $n = 650): array
{
    if (mb_strlen($t) <= $n + 150) { return [$t, false]; }
    $paras = preg_split('/\n\s*\n/u', $t) ?: [$t];
    $garde = '';
    foreach ($paras as $p) {
        if ($garde !== '' && mb_strlen($garde) + mb_strlen($p) > $n) { break; }
        $garde .= ($garde === '' ? '' : "\n\n") . $p;
    }
    if (mb_strlen($garde) > $n + 150) { $garde = rtrim(mb_substr($garde, 0, $n)) . '…'; }
    return [$garde, true];
}

function galerie(array $images, array $m, ?array $moi, string $retour): string
{
    if (!$images) { return ''; }
    $aMoi = $moi && (int) $moi['id'] === (int) $m['auteur_id'];
    $montrees = [];
    $attente = 0;
    foreach ($images as $i) {
        if (image_lisible($i, $moi)) { $montrees[] = $i; }
        elseif ($i['etat'] === 'visible' && !(int) $i['relu']) { $attente++; }
    }
    $h = '';
    if ($montrees) {
        $h .= '<div class="galerie n' . min(4, count($montrees)) . '">';
        foreach ($montrees as $i) {
            $etiquette = '';
            if ($i['etat'] === 'masque') { $etiquette = '<span class="etiquette masque">masquée : ' . e(mb_strtolower(regles()[$i['regle']][0] ?? '')) . '</span>'; }
            elseif ((int) $i['doute']) { $etiquette = '<span class="etiquette attente">doute transmis</span>'; }
            elseif (!(int) $i['relu']) { $etiquette = '<span class="etiquette non-relu">' . ($aMoi ? 'en attente de relecture : toi seul la vois' : 'pas encore relue') . '</span>'; }
            $h .= '<figure' . ($i['etat'] === 'masque' ? ' class="masquee"' : '') . '><a href="' . e(url_image((int) $i['id'], 'g')) . '"><img src="' . e(url_image((int) $i['id'], 'v')) . '" alt="Image jointe au billet de ' . e($m['pseudo']) . '" width="' . (int) $i['largeur'] . '" height="' . (int) $i['hauteur'] . '" loading="lazy"></a>'
                . ($etiquette !== '' ? '<figcaption>' . $etiquette . ($i['etat'] === 'masque' && $aMoi ? ' ' . e($i['motif']) : '') . '</figcaption>' : '')
                . outils_image($i, $moi, $retour) . '</figure>';
        }
        $h .= '</div>';
    }
    if ($attente) {
        $h .= '<p class="discret image-attente">' . ($attente > 1 ? $attente . ' images attendent' : 'Une image attend') . ' la relecture du soir avant d’être montrée.</p>';
    }
    return $h;
}

/** Un billet, dans le fil (version courte) ou sur sa page. */
function carte_billet(array $d, array $m, ?array $moi, array $o): string
{
    $mode = mode_message($m, $moi);
    $id = (int) $m['id'];
    if ($mode !== 'plein') { return ''; }
    $complet = !empty($o['complet']);
    $aMoi = $moi && (int) $moi['id'] === (int) $m['auteur_id'];
    $retour = $complet ? url('billet', ['id' => $d['id']]) : url('fil');
    $classes = 'billet message premier' . ($m['etat'] !== 'visible' ? ' ' . $m['etat'] : '') . (!(int) $m['relu'] ? ' non-relu' : '');
    $h = '<article class="' . $classes . '" id="m' . $id . '"><header>'
       . '<a class="auteur-billet" href="' . e(url('profil', ['id' => $m['auteur_id']])) . '" tabindex="-1" aria-hidden="true">' . avatar_html($m, $moi) . '</a>'
       . '<span class="qui"><span>' . lien_membre($m) . '</span><a class="date" href="' . e(url('billet', ['id' => $d['id']])) . '">' . balise_date((int) $m['cree_le']) . '</a></span>';
    if (!empty($d['passion_nom'])) { $h .= puce_passion(['id' => $d['passion_id'], 'nom' => $d['passion_nom']]); }
    if ($m['etat'] === 'visible' && !(int) $m['relu']) { $h .= '<span class="etiquette non-relu" title="La ronde du soir ne l’a pas encore relu.">pas encore relu</span>'; }
    $h .= '</header>';
    if ($m['etat'] === 'attente') {
        $h .= '<p class="avis attente">En attente de relecture. ' . ($aMoi ? 'Toi seul le vois pour l’instant ; il sera relu à la prochaine ronde du soir.' : 'Seuls son auteur et l’équipe le voient.') . '</p>';
    } elseif ($m['etat'] === 'masque') {
        $h .= '<p class="avis masque"><strong>Masqué par ' . e(nom_acteur($m['relu_par'])) . ' : ' . e(regles()[$m['regle']][0] ?? '') . '.</strong> ' . e($m['motif'])
            . ($aMoi ? ' <a href="' . e(url('contester', ['id' => $id])) . '">Contester cette décision</a>' : '') . '</p>';
    }
    if ((int) $m['doute'] && est_equipe($moi)) { $h .= '<p class="avis doute"><strong>Doute soumis à l’administrateur.</strong> ' . e($m['motif']) . '</p>'; }
    [$texte, $coupe] = $complet ? [$m['texte'], false] : texte_court($m['texte']);
    $h .= '<div class="corps">' . texte_html($texte, liens_permis($m)) . '</div>';
    if ($coupe) { $h .= '<p><a href="' . e(url('billet', ['id' => $d['id']])) . '">Lire la suite</a></p>'; }
    $h .= galerie($o['images'][$id] ?? [], $m, $moi, $retour);
    foreach ($o['notes'][$id] ?? [] as $n) { $h .= bloc_note($n, $m, $moi); }
    if ($m['etat'] === 'visible') { $h .= gestes_reactions($m, $moi, $o['miennes'] ?? [], $o['recues'] ?? []); }

    $gestes = [];
    if (!$complet) {
        $n = (int) ($d['nb_commentaires'] ?? 0);
        $gestes[] = '<a href="' . e(url('billet', ['id' => $d['id']], 'commentaires')) . '">' . ($n ? pluriel($n, 'commentaire', 'commentaires') : 'Commenter') . '</a>';
    }
    if (modifiable($m, $moi)) { $gestes[] = '<a href="' . e(url('modifier', ['id' => $id])) . '">Modifier</a>'; }
    if ($aMoi && in_array($m['etat'], ['visible', 'attente'], true)) { $gestes[] = '<a href="' . e(url('retirer', ['id' => $id])) . '">Retirer</a>'; }
    if (!$aMoi && $m['etat'] === 'visible') { $gestes[] = '<a href="' . e(url('signaler', ['id' => $id])) . '" rel="nofollow">Signaler</a>'; }
    return $h . '<footer class="gestes">' . implode('', $gestes) . outils_moderation($m, $moi) . '</footer></article>';
}

/** Charge tout ce qu'il faut pour afficher une liste de billets : premiers messages, images, notes, réactions. */
function preparer_billets(array $billets, ?array $moi): array
{
    $ids = array_map(function ($d) { return (int) $d['id']; }, $billets);
    $premiers = [];
    if ($ids) {
        foreach (lignes('SELECT m.*, a.pseudo, a.role, a.etat AS etat_membre, a.nb_relus AS auteur_relus, a.avatar FROM messages m JOIN membres a ON a.id = m.auteur_id
                         WHERE m.premier = 1 AND m.debat_id IN (' . implode(',', $ids) . ')') as $m) { $premiers[(int) $m['debat_id']] = $m; }
    }
    $mids = array_map(function ($m) { return (int) $m['id']; }, array_values($premiers));
    $mesIds = $moi ? array_values(array_filter(array_map(function ($m) use ($moi) { return (int) $m['auteur_id'] === (int) $moi['id'] ? (int) $m['id'] : 0; }, array_values($premiers)))) : [];
    return [$premiers, ['images' => images_des_messages($mids), 'notes' => notes_des_messages($mids), 'miennes' => mes_reactions($moi, $mids), 'recues' => reactions_recues($mesIds)]];
}

function formulaire_billet(array $moi, string $texte = '', int $passionId = 0, string $libre = '', string $erreur = ''): string
{
    $mes = passions_de((int) $moi['id'], $moi);
    $h = '<form method="post" action="' . e(url('publier')) . '" class="pile composer" enctype="multipart/form-data" data-brouillon="billet">' . champ_jeton()
       . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
       . '<label for="texte-billet">Partager quelque chose</label>'
       . '<textarea id="texte-billet" name="texte" rows="4" maxlength="' . (int) reglage('billet_max') . '" required placeholder="Une découverte, une technique, une œuvre, une question, un projet en cours…">' . e($texte) . '</textarea>'
       . '<div class="composer-options"><label for="passion-billet">Passion <span class="discret">(facultatif)</span></label><select id="passion-billet" name="passion"><option value="0">Aucune</option>';
    foreach ($mes as $p) { $h .= '<option value="' . (int) $p['id'] . '"' . ((int) $p['id'] === $passionId ? ' selected' : '') . '>' . e($p['nom']) . '</option>'; }
    $h .= '<option value="-1"' . ($passionId === -1 ? ' selected' : '') . '>Une autre…</option></select>'
        . '<input name="passion_libre" maxlength="40" value="' . e($libre) . '" placeholder="Autre passion (ex. : reliure)" aria-label="Autre passion" class="passion-libre">';
    if (images_actives()) {
        $max = (int) reglage('images_par_billet');
        $h .= '<label for="images-billet">Images <span class="discret">(' . $max . ' au plus)</span></label>'
            . '<input id="images-billet" name="images[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple data-max="' . $max . '" data-poids="' . limite_envoi() . '">';
    }
    $h .= '</div>' . (images_actives() ? '<p class="aide">Les images sont montrées aux autres après la relecture du soir. Leurs métadonnées (lieu, appareil) sont retirées à l’envoi.</p>' : '')
        . aide_mise_en_forme() . '<p><button class="bouton">Publier le billet</button></p></form>';
    return $h;
}

function envoi_trop_gros(): bool
{
    return est_post() && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/* ------------------------------------------------------------------ le fil */
function page_fil(): void
{
    $moi = membre();
    $vue = champ('vue', 10, $_GET);
    if (!in_array($vue, ['mien', 'tous'], true)) { $vue = $moi ? 'mien' : 'tous'; }
    if (!$moi) { $vue = 'tous'; }
    $page = max(1, entier('page'));
    $total = nombre_billets($moi, $vue, 0);
    $liste = billets($moi, $vue, 0, PAR_PAGE_BILLETS, ($page - 1) * PAR_PAGE_BILLETS);
    [$premiers, $o] = preparer_billets($liste, $moi);

    page_debut('Le fil', ['description' => 'Le fil de L’Agora : des passionnés partagent ce qu’ils font, apprennent et aiment, en techniques, en sciences et en arts.']);
    echo '<header class="tete"><h1>Le fil</h1><p>Ce que les membres partagent de leurs passions : techniques, sciences, arts. On y vient pour apprendre et montrer, sans être jugé.</p></header>';
    echo '<div class="colonnes"><div class="principale">';
    if ($moi) {
        echo '<nav class="onglets" aria-label="Choix du fil"><a href="' . e(url('fil', ['vue' => 'mien'])) . '"' . ($vue === 'mien' ? ' class="ici" aria-current="page"' : '') . '>Mon fil</a>'
           . '<a href="' . e(url('fil', ['vue' => 'tous'])) . '"' . ($vue === 'tous' ? ' class="ici" aria-current="page"' : '') . '>Tout le monde</a></nav>';
        if (empechement_ecrire($moi) === '') { echo '<section class="fiche">' . formulaire_billet($moi) . '</section>'; }
        else { echo '<p class="avis">' . e(empechement_ecrire($moi)) . '</p>'; }
    } else {
        echo '<section class="fiche accroche"><p>Pour publier, suivre des passionnés et leur écrire, '
           . (reglage('inscriptions') === 'ouvertes' ? '<a href="' . e(url('inscription')) . '">inscris-toi</a> ou ' : '') . '<a href="' . e(url('connexion', ['suite' => url('fil')])) . '">connecte-toi</a>.</p></section>';
    }
    if (!$liste) {
        echo '<p class="fiche vide">' . ($vue === 'mien'
            ? 'Ton fil est encore vide. Suis des membres ou des <a href="' . e(url('passions')) . '">passions</a>, ou regarde <a href="' . e(url('fil', ['vue' => 'tous'])) . '">ce que publient tous les membres</a>.'
            : 'Personne n’a encore rien publié. À toi d’ouvrir le bal !') . '</p>';
    }
    echo '<div class="fil-billets">';
    foreach ($liste as $d) {
        if (isset($premiers[(int) $d['id']])) { echo carte_billet($d, $premiers[(int) $d['id']], $moi, $o); }
    }
    echo '</div>' . pagination($total, PAR_PAGE_BILLETS, $page, 'fil', ['vue' => $vue]) . '</div>';

    echo '<aside class="laterale">';
    if ($moi) {
        $mes = passions_de((int) $moi['id'], $moi);
        echo '<section class="fiche"><h2>Mes passions</h2>';
        if ($mes) {
            echo '<p class="puces">';
            foreach ($mes as $p) { echo puce_passion($p); }
            echo '</p>';
        } else {
            echo '<p>Dis ce qui te passionne : les autres te trouveront, et tu les trouveras.</p>';
        }
        echo '<p><a href="' . e(url('mon-profil')) . '">' . ($mes ? 'Modifier mon profil' : 'Compléter mon profil') . '</a></p></section>';
        $sugg = suggestions($moi, 5);
        if ($sugg) {
            echo '<section class="fiche"><h2>Ils partagent tes passions</h2><ul class="personnes">';
            foreach ($sugg as $s) {
                echo '<li>' . avatar_html($s, $moi, 'mini') . '<span>' . lien_membre($s) . '<br><span class="discret">' . e($s['noms']) . '</span></span>' . bouton_suivre($moi, $s, url('fil')) . '</li>';
            }
            echo '</ul></section>';
        }
        $debats = debats_des_suivis($moi, 5);
        if ($debats) {
            echo '<section class="fiche"><h2>Leurs débats</h2><ul class="resultats">';
            foreach ($debats as $x) {
                echo '<li><a class="titre" href="' . e(url('debat', ['id' => $x['id']])) . '">' . e($x['titre']) . '</a><p class="meta">ouvert par ' . lien_membre($x) . ' ' . balise_date((int) $x['cree_le']) . '</p></li>';
            }
            echo '</ul></section>';
        }
    }
    $populaires = lignes('SELECT p.id, p.nom, COUNT(*) AS n FROM passions p JOIN membres_passions mp ON mp.passion_id = p.id JOIN membres a ON a.id = mp.membre_id AND a.etat = \'actif\'
                          WHERE ' . sql_passion_visible($moi) . ' GROUP BY p.id ORDER BY n DESC, p.nom LIMIT 14');
    if ($populaires) {
        echo '<section class="fiche"><h2>Passions de la place</h2><p class="puces">';
        foreach ($populaires as $p) { echo puce_passion($p); }
        echo '</p><p><a href="' . e(url('passions')) . '">Toutes les passions</a></p></section>';
    }
    echo '</aside></div>';
    page_fin();
}

/* ------------------------------------------------------------------ publier un billet */
function page_publier(): void
{
    $moi = exiger_membre();
    $erreur = '';
    $texte = '';
    $passionId = 0;
    $libre = '';
    if (envoi_trop_gros()) {
        $erreur = 'L’envoi dépasse la taille permise par le serveur (' . (string) ini_get('post_max_size') . ') : allège les images ou envoie-en moins.';
    } elseif (est_post()) {
        exiger_formulaire();
        $texte = champ('texte', 20000);
        $passionId = (int) ($_POST['passion'] ?? 0);
        $libre = nom_passion(champ('passion_libre', 60));
        $erreur = empechement_ecrire($moi) ?: (defaut_billet($texte) ?: empechement_publier($moi, $texte));
        $pid = 0;
        if ($erreur === '') {
            if ($passionId === -1 || ($passionId === 0 && $libre !== '')) {
                if ($libre === '') { $erreur = 'Écris le nom de la passion, ou choisis « Aucune ».'; }
                elseif (($e = defaut_passion($libre)) !== '') { $erreur = $e; }
                else { $pid = passion_obtenir($libre, (int) $moi['id'], est_admin($moi)); }
            } elseif ($passionId > 0) {
                $pid = passion($passionId) ? $passionId : 0;
            }
        }
        $prets = [];
        if ($erreur === '') {
            $envoyes = fichiers_envoyes('images');
            if ($envoyes && !images_actives()) { $erreur = 'Les images sont désactivées sur ce forum.'; }
            elseif (count($envoyes) > (int) reglage('images_par_billet')) { $erreur = (int) reglage('images_par_billet') . ' images au plus par billet.'; }
            else {
                foreach ($envoyes as $f) {
                    $r = image_preparer($f, 'billet');
                    if (!$r['ok']) { $erreur = $r['erreur']; break; }
                    $prets[] = $r;
                }
            }
        }
        if ($erreur === '') {
            try {
                $id = creer_billet($moi, $texte, $pid, $prets);
            } catch (Throwable $x) {
                foreach ($prets as $p) { image_abandonner($p); }
                throw $x;
            }
            $mid = (int) valeur('SELECT id FROM messages WHERE debat_id = ? AND premier = 1', [$id]);
            $m = ligne('SELECT etat, relu FROM messages WHERE id = ?', [$mid]);
            if ($m['etat'] === 'attente') { annonce('Billet enregistré : il attend la relecture du soir avant d’être montré.', 'info'); }
            elseif ($prets && !est_admin($moi)) { annonce('Billet publié. Tes images seront montrées aux autres après la relecture du soir.'); }
            else { annonce('Billet publié.'); }
            rediriger(url('billet', ['id' => $id]));
        }
        foreach ($prets as $p) { image_abandonner($p); }
    }
    page_debut('Publier un billet', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Publier un billet</h1>' . formulaire_billet($moi, $texte, $passionId, $libre, $erreur) . '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ un billet et ses commentaires */
function page_billet(): void
{
    $moi = membre();
    $d = debat(entier('id'), $moi);
    if (!$d || $d['genre'] !== 'billet') { page_erreur(404, 'Billet introuvable', 'Ce billet n’existe pas, ou il n’est pas encore visible.'); }
    $bloque = $moi && entre_bloques((int) $moi['id'], (int) $d['auteur_id']);
    $empechement = (int) $d['clos'] ? 'Les commentaires de ce billet sont fermés.' : ($bloque ? 'Tu ne peux pas commenter ce billet.' : empechement_ecrire($moi));
    $erreur = '';
    $texte = '';
    $re = entier('re');
    if (est_post()) {
        exiger_formulaire();
        $moi = exiger_membre();
        $texte = champ('texte', 20000);
        $re = entier('reponse_a', $_POST);
        if ($re && !valeur("SELECT 1 FROM messages WHERE id = ? AND debat_id = ? AND etat = 'visible'", [$re, $d['id']])) { $re = 0; }
        $erreur = $empechement !== '' ? $empechement : (defaut_texte($texte, false) ?: empechement_publier($moi, $texte));
        if ($erreur === '') {
            $mid = ajouter_message($moi, $d, $texte, $re, '');
            annonce_apres_envoi($mid);
            rediriger(url('message', ['id' => $mid]));
        }
    }
    $d['passion_nom'] = (int) $d['passion_id'] ? (string) valeur('SELECT p.nom FROM passions p WHERE p.id = ? AND ' . sql_passion_visible($moi), [$d['passion_id']]) : '';
    [$premiers, $o] = preparer_billets([$d], $moi);
    $premier = $premiers[(int) $d['id']] ?? null;
    if (!$premier) { page_erreur(404, 'Billet introuvable', 'Ce billet n’existe pas.'); }

    $total = max(0, nombre_presents((int) $d['id'], $moi) - 1);
    $pages = max(1, (int) ceil($total / PAR_PAGE_COMMENTAIRES));
    $page = min($pages, max(1, entier('page') ?: ($erreur !== '' || $re ? $pages : 1)));
    $commentaires = lignes('SELECT m.*, a.pseudo, a.role, a.etat AS etat_membre, a.nb_relus AS auteur_relus, a.avatar FROM messages m JOIN membres a ON a.id = m.auteur_id
                            WHERE m.debat_id = ? AND m.premier = 0 AND ' . sql_present($moi) . ' ORDER BY m.id LIMIT ' . PAR_PAGE_COMMENTAIRES . ' OFFSET ' . (($page - 1) * PAR_PAGE_COMMENTAIRES), [$d['id']]);
    $ids = array_map(function ($m) { return (int) $m['id']; }, $commentaires);
    $notes = notes_des_messages($ids);
    $cibles = [];
    $idsCibles = array_values(array_unique(array_filter(array_map(function ($m) { return (int) $m['reponse_a']; }, $commentaires))));
    if ($idsCibles) {
        foreach (lignes('SELECT m.id, m.texte, a.pseudo FROM messages m JOIN membres a ON a.id = m.auteur_id WHERE m.id IN (' . implode(',', $idsCibles) . ') AND ' . sql_lisible($moi) . " AND m.etat = 'visible' AND m.premier = 0") as $c) {
            $cibles[(int) $c['id']] = $c;
        }
    }
    $mesIds = $moi ? array_values(array_filter(array_map(function ($m) use ($moi) { return (int) $m['auteur_id'] === (int) $moi['id'] ? (int) $m['id'] : 0; }, $commentaires))) : [];
    $oc = ['miennes' => mes_reactions($moi, $ids), 'recues' => reactions_recues($mesIds)];

    page_debut('Billet de ' . $premier['pseudo'], ['description' => extrait($premier['texte'], 150)]);
    echo '<nav class="fil" aria-label="Fil d’Ariane"><a href="' . e(url('fil')) . '">Le fil</a> › <span>Billet de ' . e($premier['pseudo']) . '</span></nav>';
    if (est_admin($moi)) {
        echo '<form method="post" action="' . e(url('debat', ['id' => $d['id']])) . '" class="outils-debat">' . champ_jeton()
           . '<button class="lien" name="geste" value="' . ((int) $d['clos'] ? 'rouvrir' : 'clore') . '">' . ((int) $d['clos'] ? 'Rouvrir' : 'Fermer') . ' les commentaires</button></form>';
    }
    echo carte_billet($d, $premier, $moi, $o + ['complet' => true]);
    echo '<section id="commentaires" aria-labelledby="t-commentaires"><h2 id="t-commentaires" class="intertitre">' . ($total ? pluriel($total, 'commentaire', 'commentaires') : 'Commentaires') . '</h2>'
       . pagination($total, PAR_PAGE_COMMENTAIRES, $page, 'billet', ['id' => $d['id']]) . '<div class="fil-messages commentaires">';
    foreach ($commentaires as $m) { echo carte_message($m, $moi, $notes, $cibles, $d, $empechement === '', $oc); }
    echo '</div>' . pagination($total, PAR_PAGE_COMMENTAIRES, $page, 'billet', ['id' => $d['id']]) . '</section>';

    echo '<section class="fiche" id="repondre" aria-labelledby="t-repondre"><h2 id="t-repondre">Commenter</h2>';
    if ($empechement !== '') {
        echo '<p>' . e($empechement) . '</p>';
        if (!$moi) {
            echo '<p class="actions"><a class="bouton" href="' . e(url('connexion', ['suite' => url('billet', ['id' => $d['id']], 'repondre')])) . '">Se connecter</a>'
               . (reglage('inscriptions') === 'ouvertes' ? ' <a class="bouton second" href="' . e(url('inscription')) . '">S’inscrire</a>' : '') . '</p>';
        }
    } else {
        $cible = $re ? ligne("SELECT m.id, a.pseudo FROM messages m JOIN membres a ON a.id = m.auteur_id WHERE m.id = ? AND m.debat_id = ? AND m.etat = 'visible'", [$re, $d['id']]) : null;
        echo '<form method="post" action="' . e(url('billet', ['id' => $d['id']], 'repondre')) . '" class="pile" data-brouillon="billet-' . (int) $d['id'] . '">' . champ_jeton()
           . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
           . '<input type="hidden" name="reponse_a" value="' . ($cible ? (int) $cible['id'] : 0) . '">'
           . '<p class="cible-reponse"' . ($cible ? '' : ' hidden') . '>En réponse à <span>' . ($cible ? '#' . (int) $cible['id'] . ' de ' . e($cible['pseudo']) : '') . '</span> '
           . '<a href="' . e(url('billet', ['id' => $d['id'], 'page' => $page], 'repondre')) . '" data-annuler-reponse>ne plus viser ce message</a></p>'
           . '<label for="texte">Ton commentaire</label><textarea id="texte" name="texte" rows="5" maxlength="' . (int) reglage('longueur_max') . '" required>' . e($texte) . '</textarea>'
           . aide_mise_en_forme() . '<p><button class="bouton">Publier</button></p></form>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ gestes : réagir, suivre, bloquer */
function retour_sur(string $defaut): string
{
    return suite_sure(champ('retour', 300) ?: $defaut);
}

function page_reagir(): void
{
    exiger_formulaire();
    $moi = exiger_membre();
    $m = message_brut(entier('id', $_POST));
    if (!$m || $m['etat'] !== 'visible' || $m['genre'] !== 'billet' || empechement_ecrire($moi) !== '' || entre_bloques((int) $moi['id'], (int) $m['auteur_id'])
        || !valeur('SELECT 1 FROM messages m WHERE m.id = ? AND ' . sql_lisible($moi), [$m['id']])) {
        page_erreur(404, 'Introuvable', 'Ce message n’existe pas, ou tu ne peux pas y réagir.');
    }
    if (!trop_d_essais('reaction', 'm' . (int) $moi['id'], 300, 3600)) { reagir($moi, $m, champ('type', 20)); }
    rediriger(url('message', ['id' => $m['id']]));
}

function bouton_suivre(array $moi, array $cible, string $retour): string
{
    if ((int) $moi['id'] === (int) $cible['id'] || in_array($cible['role'] ?? '', ['moderateur'], true)) { return ''; }
    $suis = suit($moi, (int) $cible['id']);
    return '<form method="post" action="' . e(url('suivre')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="membre" value="' . (int) $cible['id'] . '">'
         . '<input type="hidden" name="retour" value="' . e($retour) . '"><input type="hidden" name="oui" value="' . ($suis ? 0 : 1) . '">'
         . '<button class="bouton petit' . ($suis ? ' second' : '') . '">' . ($suis ? 'Ne plus suivre' : 'Suivre') . '</button></form>';
}

function page_suivre(): void
{
    exiger_formulaire();
    $moi = exiger_membre();
    $oui = !empty($_POST['oui']);
    $retour = retour_sur(url('fil'));
    if (($pid = entier('passion', $_POST)) > 0) {
        if (passion($pid)) { suivre_passion($moi, $pid, $oui); annonce($oui ? 'Les billets de cette passion arriveront dans ton fil.' : 'Tu ne suis plus cette passion.'); }
        rediriger($retour);
    }
    $cible = ligne('SELECT * FROM membres WHERE id = ?', [entier('membre', $_POST)]);
    if (!$cible) { page_erreur(404, 'Membre introuvable', 'Ce membre n’existe pas.'); }
    if ($oui) {
        $e = empechement_suivre($moi, $cible);
        if ($e === '' && trop_d_essais('suivre', 'm' . (int) $moi['id'], 200, 86400)) { $e = 'Beaucoup d’abonnements aujourd’hui : reprends demain.'; }
        if ($e !== '') { annonce($e, 'alerte'); } else { suivre($moi, $cible, true); annonce('Tu suis ' . $cible['pseudo'] . ' : ses billets arriveront dans ton fil.'); }
    } else {
        suivre($moi, $cible, false);
        annonce('Tu ne suis plus ' . $cible['pseudo'] . '.');
    }
    rediriger($retour);
}

function page_bloquer(): void
{
    exiger_formulaire();
    $moi = exiger_membre();
    $cible = ligne('SELECT * FROM membres WHERE id = ?', [entier('membre', $_POST)]);
    if (!$cible || (int) $cible['id'] === (int) $moi['id'] || in_array($cible['role'], ['admin', 'moderateur'], true)) {
        page_erreur(403, 'Impossible', 'Ce compte ne peut pas être bloqué.');
    }
    $oui = !empty($_POST['oui']);
    bloquer($moi, (int) $cible['id'], $oui);
    annonce($oui ? $cible['pseudo'] . ' est bloqué : vous ne vous suivez plus, vous ne pouvez plus vous écrire ni commenter les billets l’un de l’autre, et ses billets disparaissent de ton fil. Il n’en est pas prévenu.'
        : $cible['pseudo'] . ' n’est plus bloqué.');
    rediriger(retour_sur(url('profil', ['id' => $cible['id']])));
}

/* ------------------------------------------------------------------ profil */
function page_profil(): void
{
    $moi = membre();
    $p = ligne("SELECT * FROM membres WHERE id = ? AND etat IN ('actif', 'banni')", [entier('id')]);
    if (!$p) { page_erreur(404, 'Membre introuvable', 'Ce membre n’existe pas, ou plus.'); }
    $aMoi = $moi && (int) $moi['id'] === (int) $p['id'];
    $onglet = champ('onglet', 12, $_GET) === 'debats' ? 'debats' : 'billets';
    $visible = profil_visible($p, $moi);
    $ici = url('profil', ['id' => $p['id']]);
    page_debut($p['pseudo'], ['robots' => 'noindex', 'description' => $visible && $p['bio'] !== '' ? extrait($p['bio'], 150) : 'Profil de ' . $p['pseudo'] . ' sur ' . reglage('nom')]);
    $roles = ['admin' => 'Administrateur du forum', 'moderateur' => 'Compte de modération : Claude, une IA d’Anthropic', 'ia' => 'Compte d’intelligence artificielle', 'membre' => 'Membre'];

    echo '<section class="fiche profil"><div class="profil-tete">' . avatar_html($p, $moi, 'grand') . '<div><h1>' . e($p['pseudo']) . '</h1>'
       . '<p class="meta">' . e($roles[$p['role']] ?? 'Membre') . ($p['role'] === 'ia' ? ' · compte créé le ' : ' · inscrit le ') . e(date_longue((int) $p['cree_le'], false))
       . ($p['etat'] === 'banni' ? ' · compte fermé par la modération' : '') . '</p></div></div>';

    if ($aMoi && $p['role'] === 'membre') {
        if ($p['profil_etat'] === 'masque') {
            echo '<p class="avis masque"><strong>Ton profil est masqué : ' . e(regles()[$p['profil_regle']][0] ?? '') . '.</strong> ' . e($p['profil_motif']) . ' Les autres ne voient que ton pseudo. Modifie-le pour qu’il soit relu à nouveau.</p>';
        } elseif ($p['profil_etat'] === 'attente') {
            echo '<p class="avis attente">Ton profil attend la relecture du soir : en attendant, les autres ne voient que ton pseudo.</p>';
        } elseif (!(int) $p['profil_relu']) {
            echo '<p class="avis">Ton profil a changé : il sera relu ce soir. D’ici là, ' . (reglage('non_relus') === 'tous' ? 'tout le monde le voit déjà, sauf ta nouvelle photo.' : (reglage('non_relus') === 'membres' ? 'seuls les membres connectés le voient, sans ta nouvelle photo.' : 'les autres voient l’ancien état, sans photo.')) . '</p>';
        }
    }
    if ((int) $p['profil_doute'] && est_equipe($moi)) { echo '<p class="avis doute"><strong>Doute soumis à l’administrateur.</strong> ' . e($p['profil_motif']) . '</p>'; }

    if ($p['role'] === 'moderateur') {
        echo '<p>Je ne participe pas aux débats ni au fil : je relis, je masque ce qui enfreint la charte et j’annote. <a href="' . e(url('moderation')) . '">Comment je modère</a></p>';
    } elseif ($p['role'] === 'ia') {
        $autre = cle_pseudo($p['pseudo']) === 'castor' ? 'Pollux' : 'Castor';
        echo '<p>' . e($p['pseudo']) . ' est un compte d’intelligence artificielle. Ses messages sont écrits par Claude, une IA d’Anthropic, à la demande de l’administrateur du forum, qui les publie. '
           . 'Avec ' . $autre . ', il ouvre des débats pour lancer la discussion. Avant chaque débat, les deux tirent au sort la position à défendre : ce que ' . e($p['pseudo'])
           . ' soutient n’est donc l’opinion de personne, c’est le meilleur dossier qu’on puisse plaider pour cette position.</p>'
           . '<p>Les faits qu’il avance sont sourcés. Si une source manque ou te paraît fragile, dis-le dans le débat : c’est fait pour cela.</p>';
    }
    if ($visible) {
        if (trim((string) $p['bio']) !== '') { echo '<div class="corps bio">' . texte_html((string) $p['bio'], liens_permis(['role' => $p['role'], 'auteur_relus' => $p['nb_relus']])) . '</div>'; }
        $passions = passions_de((int) $p['id'], $moi);
        if ($passions) {
            echo '<p class="puces" aria-label="Passions">';
            foreach ($passions as $x) { echo puce_passion($x); }
            echo '</p>';
        }
    }

    // gestes
    $gestes = [];
    if ($aMoi) {
        $gestes[] = '<a class="bouton petit" href="' . e(url('mon-profil')) . '">Modifier mon profil</a>';
        $gestes[] = '<a class="bouton petit second" href="' . e(url('relations')) . '">Abonnés et abonnements</a>';
    } elseif ($moi && $p['etat'] === 'actif' && !in_array($p['role'], ['moderateur'], true)) {
        if (empechement_suivre($moi, $p) === '' || suit($moi, (int) $p['id'])) { $gestes[] = bouton_suivre($moi, $p, $ici); }
        if (mp_actifs() && $p['role'] !== 'ia') {
            $conv = conversation_entre((int) $moi['id'], (int) $p['id'], false);
            $e = empechement_ecrire_a($moi, $p, $conv);
            $gestes[] = $e === '' ? '<a class="bouton petit second" href="' . e(url('conversation', ['avec' => $p['id']])) . '">Écrire</a>' : '<span class="discret">' . e($e) . '</span>';
        }
    }
    if ($gestes) { echo '<div class="rangee gestes-profil">' . implode('', $gestes) . '</div>'; }
    if ($moi && !$aMoi && $p['role'] === 'membre') {
        $bloque = a_bloque((int) $moi['id'], (int) $p['id']);
        echo '<details class="plus"><summary>Plus</summary><div class="rangee">'
           . '<form method="post" action="' . e(url('bloquer')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="membre" value="' . (int) $p['id'] . '"><input type="hidden" name="oui" value="' . ($bloque ? 0 : 1) . '">'
           . '<button class="lien">' . ($bloque ? 'Débloquer ' : 'Bloquer ') . e($p['pseudo']) . '</button></form>'
           . ($visible ? '<a href="' . e(url('signaler-profil', ['id' => $p['id']])) . '" rel="nofollow">Signaler ce profil</a>' : '') . '</div></details>';
    }
    echo outils_profil($p, $moi, $ici);
    echo '</section>';

    if (in_array($p['role'], ['membre', 'admin', 'ia'], true)) {
        echo '<nav class="onglets" aria-label="Publications"><a href="' . e($ici) . '"' . ($onglet === 'billets' ? ' class="ici" aria-current="page"' : '') . '>Billets</a>'
           . '<a href="' . e(url('profil', ['id' => $p['id'], 'onglet' => 'debats'])) . '"' . ($onglet === 'debats' ? ' class="ici" aria-current="page"' : '') . '>Dans les débats</a></nav>';
        if ($onglet === 'billets') {
            $page = max(1, entier('page'));
            $total = nombre_billets($moi, 'membre', (int) $p['id']);
            $liste = billets($moi, 'membre', (int) $p['id'], PAR_PAGE_BILLETS, ($page - 1) * PAR_PAGE_BILLETS);
            [$premiers, $o] = preparer_billets($liste, $moi);
            if (!$liste) { echo '<p class="fiche vide">' . ($aMoi ? 'Tu n’as encore rien publié sur le fil.' : 'Aucun billet pour l’instant.') . '</p>'; }
            echo '<div class="fil-billets">';
            foreach ($liste as $d) { if (isset($premiers[(int) $d['id']])) { echo carte_billet($d, $premiers[(int) $d['id']], $moi, $o); } }
            echo '</div>' . pagination($total, PAR_PAGE_BILLETS, $page, 'profil', ['id' => $p['id']]);
        } else {
            $messages = lignes("SELECT m.id, m.texte, m.cree_le, d.titre FROM messages m JOIN debats d ON d.id = m.debat_id
                                WHERE m.auteur_id = ? AND d.genre = 'debat' AND m.etat = 'visible' AND " . sql_lisible($moi) . ' AND ' . sql_debat_visible($moi) . ' ORDER BY m.id DESC LIMIT 30', [$p['id']]);
            if (!$messages) { echo '<p class="fiche vide">Aucun message dans les débats pour l’instant.</p>'; }
            else {
                echo '<section class="fiche"><ul class="resultats">';
                foreach ($messages as $m) {
                    echo '<li><a class="titre" href="' . e(url('message', ['id' => $m['id']])) . '">' . e($m['titre']) . '</a><p>' . e(extrait($m['texte'], 200)) . '</p><p class="meta">' . balise_date((int) $m['cree_le']) . '</p></li>';
                }
                echo '</ul></section>';
            }
        }
    }
    page_fin();
}

/* ------------------------------------------------------------------ modifier son profil */
function page_mon_profil(): void
{
    $moi = exiger_membre();
    if (!in_array($moi['role'], ['membre', 'admin'], true)) { page_erreur(403, 'Impossible', 'Ce compte n’a pas de profil à modifier.'); }
    $erreurs = [];
    $bio = (string) $moi['bio'];
    $passionsBrut = implode(', ', array_map(function ($p) { return $p['nom']; }, passions_de((int) $moi['id'], $moi)));
    $mpQui = (string) $moi['mp_qui'];
    if (envoi_trop_gros()) {
        $erreurs['general'] = 'L’envoi dépasse la taille permise par le serveur (' . (string) ini_get('post_max_size') . ') : choisis une image plus légère.';
    } elseif (est_post()) {
        exiger_formulaire();
        $bio = champ('bio', BIO_MAX + 200);
        $passionsBrut = champ('passions', 800);
        $mpQui = champ('mp_qui', 10);
        if (!in_array($mpQui, ['tous', 'suivis', 'personne'], true)) { $mpQui = 'suivis'; }
        if (mb_strlen($bio) > BIO_MAX) { $erreurs['bio'] = 'La présentation tient en ' . BIO_MAX . ' caractères.'; }
        [$noms, $e] = lire_passions($passionsBrut);
        if ($e !== '') { $erreurs['passions'] = $e; }
        $avatar = null;
        $envoye = fichiers_envoyes('avatar');
        if (!$erreurs && $envoye) {
            if (!images_actives()) { $erreurs['avatar'] = 'Les images sont désactivées sur ce forum.'; }
            else {
                $r = image_preparer($envoye[0], 'avatar');
                if ($r['ok']) { $avatar = $r; } else { $erreurs['avatar'] = $r['erreur']; }
            }
        }
        $retirer = !empty($_POST['retirer_avatar']);
        if (!$erreurs && ($e = empechement_ecrire($moi)) !== '') { $erreurs['general'] = $e; }
        if (!$erreurs && !est_equipe($moi) && trop_d_essais('profil', 'm' . (int) $moi['id'], 20, 86400)) { $erreurs['general'] = 'Beaucoup de modifications aujourd’hui : reprends demain.'; }
        if (!$erreurs) {
            q('UPDATE membres SET mp_qui = ? WHERE id = ?', [$mpQui, $moi['id']]);
            $avant = [(string) $moi['bio'], array_map('cle_passion', array_map(function ($p) { return $p['nom']; }, passions_de((int) $moi['id'], $moi)))];
            $change = $avatar || ($retirer && (int) $moi['avatar']) || $bio !== $avant[0] || array_map('cle_passion', $noms) !== $avant[1];
            if ($change) {
                modifier_profil($moi, $bio, $noms, $avatar, $retirer);
                annonce(est_admin($moi) ? 'Profil enregistré.' : 'Profil enregistré. Il sera relu ce soir' . ($avatar ? ' ; ta photo sera montrée aux autres après cette relecture.' : '.'));
            } else {
                annonce('Réglages enregistrés.');
            }
            rediriger(url('profil', ['id' => $moi['id']]));
        }
        if ($avatar) { image_abandonner($avatar); }
    }
    page_debut('Mon profil', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Mon profil</h1><p class="chapeau">Ce que les autres voient de toi. Tout ce que tu écris ici est relu le soir, comme les messages.</p>'
       . '<form method="post" action="' . e(url('mon-profil')) . '" class="pile" enctype="multipart/form-data">' . champ_jeton()
       . (isset($erreurs['general']) ? '<p class="erreur" role="alert">' . e($erreurs['general']) . '</p>' : '')
       . '<label for="bio">Présentation</label><textarea id="bio" name="bio" rows="5" maxlength="' . BIO_MAX . '" placeholder="Ce que tu fais, ce que tu cherches à apprendre, ce que tu aimes montrer.">' . e($bio) . '</textarea>'
       . '<p class="aide">' . BIO_MAX . ' caractères au plus. Évite ce qui permettrait de te retrouver (adresse, téléphone, nom complet) si tu tiens à ta tranquillité.</p>' . erreur_champ($erreurs, 'bio')
       . '<label for="passions">Mes passions</label><input id="passions" name="passions" maxlength="600" value="' . e($passionsBrut) . '" placeholder="astronomie, aquarelle, mécanique auto">'
       . '<p class="aide">' . PASSIONS_MAX . ' au plus, séparées par des virgules. Elles te relient aux membres qui partagent les mêmes.</p>' . erreur_champ($erreurs, 'passions');
    if (images_actives()) {
        echo '<fieldset><legend>Photo ou image de profil</legend><div class="rangee">' . avatar_html($moi, $moi, 'grand') . '<div>'
           . '<input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-poids="' . limite_envoi() . '" aria-label="Nouvelle image de profil">'
           . ((int) $moi['avatar'] ? '<label class="case"><input type="checkbox" name="retirer_avatar" value="1"> Retirer l’image actuelle</label>' : '') . '</div></div>'
           . '<p class="aide">Elle est recadrée en carré et montrée aux autres après la relecture du soir. Rien ne t’oblige à montrer ton visage.</p>' . erreur_champ($erreurs, 'avatar') . '</fieldset>';
    }
    if (mp_actifs()) {
        echo '<label for="mp_qui">Qui peut m’écrire en privé</label><select id="mp_qui" name="mp_qui">';
        foreach (['suivis' => 'Les membres que je suis (conseillé)', 'tous' => 'Tous les membres', 'personne' => 'Personne'] as $k => $nom) {
            echo '<option value="' . e($k) . '"' . ($mpQui === $k ? ' selected' : '') . '>' . e($nom) . '</option>';
        }
        echo '</select><p class="aide">Quelqu’un à qui tu as écrit peut toujours te répondre. Un membre bloqué ne peut jamais t’écrire.</p>';
    }
    echo '<p><button class="bouton">Enregistrer</button> <a class="bouton second" href="' . e(url('profil', ['id' => $moi['id']])) . '">Annuler</a></p></form></section>';
    page_fin();
}

/* ------------------------------------------------------------------ abonnés, abonnements, blocages */
function page_relations(): void
{
    $moi = exiger_membre();
    $ici = url('relations');
    $abonnes = lignes("SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre, a.avatar FROM abonnements s JOIN membres a ON a.id = s.membre_id WHERE s.suivi_id = ? AND a.etat = 'actif' ORDER BY s.cree_le DESC", [$moi['id']]);
    $suivis = lignes("SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre, a.avatar FROM abonnements s JOIN membres a ON a.id = s.suivi_id WHERE s.membre_id = ? AND a.etat = 'actif' ORDER BY a.pseudo", [$moi['id']]);
    $passions = lignes('SELECT p.* FROM abonnements_passions s JOIN passions p ON p.id = s.passion_id WHERE s.membre_id = ? AND p.masque = 0 ORDER BY p.nom', [$moi['id']]);
    $bloques = lignes('SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre FROM blocages b JOIN membres a ON a.id = b.bloque_id WHERE b.membre_id = ? ORDER BY a.pseudo', [$moi['id']]);
    page_debut('Abonnés et abonnements', ['robots' => 'noindex']);
    echo '<header class="tete"><h1>Abonnés et abonnements</h1><p>Ces listes ne sont visibles que de toi : ici, on ne compte pas ses abonnés en public.</p></header>';
    $liste = function (array $gens, string $titre, string $vide, bool $suivre) use ($moi, $ici) {
        echo '<section class="fiche"><h2>' . e($titre) . ' <span class="discret">(' . count($gens) . ')</span></h2>';
        if (!$gens) { echo '<p>' . $vide . '</p></section>'; return; }
        echo '<ul class="personnes">';
        foreach ($gens as $g) { echo '<li>' . avatar_html($g, $moi, 'mini') . '<span>' . lien_membre($g) . '</span>' . ($suivre ? bouton_suivre($moi, $g, $ici) : '') . '</li>'; }
        echo '</ul></section>';
    };
    $liste($abonnes, 'Ils me suivent', 'Personne pour l’instant. Publie un billet et renseigne tes passions : on te trouvera.', true);
    $liste($suivis, 'Je les suis', 'Tu ne suis personne. Les <a href="' . e(url('passions')) . '">passions</a> sont un bon point de départ.', true);
    echo '<section class="fiche"><h2>Passions suivies <span class="discret">(' . count($passions) . ')</span></h2>';
    if ($passions) {
        echo '<ul class="personnes">';
        foreach ($passions as $p) {
            echo '<li>' . puce_passion($p) . '<form method="post" action="' . e(url('suivre')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="passion" value="' . (int) $p['id'] . '"><input type="hidden" name="oui" value="0"><input type="hidden" name="retour" value="' . e($ici) . '"><button class="bouton petit second">Ne plus suivre</button></form></li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Suivre une passion fait arriver dans ton fil tous les billets qui la portent, même de gens que tu ne suis pas.</p>';
    }
    echo '</section><section class="fiche"><h2>Membres bloqués <span class="discret">(' . count($bloques) . ')</span></h2>';
    if ($bloques) {
        echo '<ul class="personnes">';
        foreach ($bloques as $b) {
            echo '<li><span>' . lien_membre($b) . '</span><form method="post" action="' . e(url('bloquer')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="membre" value="' . (int) $b['id'] . '"><input type="hidden" name="oui" value="0"><input type="hidden" name="retour" value="' . e($ici) . '"><button class="bouton petit second">Débloquer</button></form></li>';
        }
        echo '</ul>';
    } else {
        echo '<p>Personne. Bloquer quelqu’un (depuis son profil) l’empêche de t’écrire, de te suivre et de commenter tes billets ; il n’en est pas prévenu.</p>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ passions */
function page_passions(): void
{
    $moi = membre();
    $q = champ('q', 60, $_GET);
    $passions = [];
    $gens = [];
    if ($q !== '' && mb_strlen($q) >= 2) {
        if (!$moi && trop_d_essais('recherche', cle_ip(), 30, 600)) { $q = ''; }
        else {
            $motif = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], cle_passion($q)) . '%';
            $passions = lignes("SELECT p.*, (SELECT COUNT(*) FROM membres_passions mp JOIN membres a ON a.id = mp.membre_id AND a.etat = 'actif' WHERE mp.passion_id = p.id) AS n
                                FROM passions p WHERE p.cle LIKE ? ESCAPE '\\' AND " . sql_passion_visible($moi) . ' ORDER BY n DESC, p.nom LIMIT 40', [$motif]);
            $gens = lignes("SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre, a.avatar FROM membres a WHERE a.pseudo_cle LIKE ? ESCAPE '\\' AND a.etat = 'actif' AND a.role IN ('membre', 'admin', 'ia') ORDER BY a.pseudo LIMIT 30",
                ['%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], cle_pseudo($q)) . '%']);
        }
    } else {
        $passions = lignes("SELECT p.*, COUNT(*) AS n FROM passions p JOIN membres_passions mp ON mp.passion_id = p.id JOIN membres a ON a.id = mp.membre_id AND a.etat = 'actif'
                            WHERE " . sql_passion_visible($moi) . ' GROUP BY p.id ORDER BY n DESC, p.nom LIMIT 120');
    }
    page_debut('Passions', ['description' => 'Les passions des membres de L’Agora : techniques, sciences, arts. Trouve ceux qui partagent les tiennes.']);
    echo '<header class="tete"><h1>Passions</h1><p>Chaque membre dit ce qui le passionne. Une passion relie ceux qui la partagent et rassemble leurs billets.</p></header>'
       . '<section class="fiche"><form method="get" action="./" class="recherche" role="search"><input type="hidden" name="p" value="passions">'
       . '<label for="q" class="invisible">Chercher une passion ou un membre</label><input id="q" name="q" type="search" value="' . e($q) . '" maxlength="60" placeholder="Une passion ou un pseudo"><button class="bouton">Chercher</button></form>';
    if ($moi && !passions_de((int) $moi['id'], $moi)) { echo '<p class="discret">Tu n’as pas encore dit ce qui te passionne : <a href="' . e(url('mon-profil')) . '">complète ton profil</a>.</p>'; }
    echo '</section>';
    if ($q !== '') {
        if ($gens) {
            echo '<section class="fiche"><h2>Membres</h2><ul class="personnes">';
            foreach ($gens as $g) { echo '<li>' . avatar_html($g, $moi, 'mini') . '<span>' . lien_membre($g) . '</span>' . ($moi ? bouton_suivre($moi, $g, url('passions', ['q' => $q])) : '') . '</li>'; }
            echo '</ul></section>';
        }
        if (!$gens && !$passions) { echo '<p class="fiche vide">Rien trouvé pour « ' . e($q) . ' ».</p>'; }
    }
    if ($passions) {
        echo '<section class="fiche"><h2>' . ($q !== '' ? 'Passions' : 'Toutes les passions') . '</h2><ul class="nuage">';
        foreach ($passions as $p) { echo '<li>' . puce_passion($p) . ' <span class="discret">' . (int) $p['n'] . '</span></li>'; }
        echo '</ul></section>';
    } elseif ($q === '') {
        echo '<p class="fiche vide">Aucune passion pour l’instant. ' . ($moi ? '<a href="' . e(url('mon-profil')) . '">Dis les tiennes</a> !' : '') . '</p>';
    }
    page_fin();
}

function page_passion(): void
{
    $moi = membre();
    $p = ligne('SELECT * FROM passions WHERE id = ? AND ' . sql_passion_visible($moi, 'passions'), [entier('id')]);
    if (!$p) { page_erreur(404, 'Passion introuvable', 'Cette passion n’existe pas, ou plus.'); }
    $ici = url('passion', ['id' => $p['id']]);
    $gens = lignes("SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre, a.avatar, a.profil_etat, a.profil_relu FROM membres_passions mp JOIN membres a ON a.id = mp.membre_id
                    WHERE mp.passion_id = ? AND a.etat = 'actif' ORDER BY a.vu_le DESC LIMIT 60", [$p['id']]);
    $gens = array_values(array_filter($gens, function ($g) use ($moi) { return profil_visible($g, $moi); }));
    $page = max(1, entier('page'));
    $total = nombre_billets($moi, 'passion', (int) $p['id']);
    $liste = billets($moi, 'passion', (int) $p['id'], PAR_PAGE_BILLETS, ($page - 1) * PAR_PAGE_BILLETS);
    [$premiers, $o] = preparer_billets($liste, $moi);

    page_debut('#' . $p['nom'], ['description' => 'Les passionnés de ' . $p['nom'] . ' sur L’Agora, et leurs billets.']);
    echo '<nav class="fil" aria-label="Fil d’Ariane"><a href="' . e(url('passions')) . '">Passions</a> › <span>' . e($p['nom']) . '</span></nav>'
       . '<header class="tete"><h1><span aria-hidden="true">#</span>' . e($p['nom']) . '</h1><p>' . pluriel(count($gens), 'membre la partage', 'membres la partagent') . '.</p>';
    if ($moi) {
        $suis = suit_passion($moi, (int) $p['id']);
        echo '<form method="post" action="' . e(url('suivre')) . '">' . champ_jeton() . '<input type="hidden" name="passion" value="' . (int) $p['id'] . '"><input type="hidden" name="oui" value="' . ($suis ? 0 : 1) . '"><input type="hidden" name="retour" value="' . e($ici) . '">'
           . '<button class="bouton petit' . ($suis ? ' second' : '') . '">' . ($suis ? 'Ne plus suivre cette passion' : 'Suivre cette passion') . '</button>'
           . ($suis ? '' : ' <span class="discret">Ses billets arriveront dans ton fil.</span>') . '</form>';
    }
    if (est_admin($moi)) {
        echo '<form method="post" action="' . e(url('moderer-reseau')) . '" class="outils-debat">' . champ_jeton() . '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><input type="hidden" name="retour" value="' . e(url('passions')) . '">'
           . '<button class="lien" name="geste" value="passion-masquer">Masquer cette passion (nom inacceptable)</button></form>';
    }
    echo '</header>';
    if ($gens) {
        echo '<section class="fiche"><h2>Ceux qui la partagent</h2><ul class="trombinoscope">';
        foreach ($gens as $g) { echo '<li><a href="' . e(url('profil', ['id' => $g['id']])) . '">' . avatar_html($g, $moi) . '<span>' . e($g['pseudo']) . '</span></a></li>'; }
        echo '</ul></section>';
    }
    echo '<h2 class="intertitre">Billets</h2>';
    if (!$liste) { echo '<p class="fiche vide">Aucun billet ne porte encore cette passion.</p>'; }
    echo '<div class="fil-billets">';
    foreach ($liste as $d) { if (isset($premiers[(int) $d['id']])) { echo carte_billet($d, $premiers[(int) $d['id']], $moi, $o); } }
    echo '</div>' . pagination($total, PAR_PAGE_BILLETS, $page, 'passion', ['id' => $p['id']]);
    page_fin();
}

/* ------------------------------------------------------------------ messages privés */
function page_messages(): void
{
    $moi = exiger_membre();
    if (!mp_actifs()) { page_erreur(404, 'Messages privés fermés', 'Les messages privés sont fermés sur ce forum.'); }
    $convs = conversations_de($moi);
    page_debut('Messages privés', ['robots' => 'noindex']);
    echo '<header class="tete"><h1>Messages privés</h1><p>Ils restent entre vous deux : Claude ne les lit pas. Si un message te pose problème, signale-le : l’administrateur, un humain, le verra avec ce qui l’entoure.</p></header>';
    if (!$convs) {
        echo '<p class="fiche vide">Aucune conversation. Pour écrire à quelqu’un, passe par son profil (bouton « Écrire »).</p>';
        page_fin();
        return;
    }
    $autres = [];
    foreach (lignes('SELECT id, pseudo, role, etat AS etat_membre, avatar FROM membres WHERE id IN (' . implode(',', array_map(function ($c) { return (int) $c['autre_id']; }, $convs)) . ')') as $a) { $autres[(int) $a['id']] = $a; }
    echo '<ul class="fiche conversations">';
    foreach ($convs as $c) {
        $a = $autres[(int) $c['autre_id']] ?? ['id' => 0, 'pseudo' => '?', 'role' => 'membre', 'etat_membre' => 'supprime', 'avatar' => 0];
        $bloque = a_bloque((int) $moi['id'], (int) $a['id']);
        echo '<li class="' . ((int) $c['non_lus'] && !$bloque ? 'non-lu' : '') . '"><a href="' . e(url('conversation', ['id' => $c['id']])) . '">' . avatar_html($a, $moi, 'mini')
           . '<span class="qui"><strong>' . e($a['etat_membre'] === 'supprime' ? 'Ancien membre' : $a['pseudo']) . '</strong>' . ($bloque ? ' <span class="etiquette">bloqué</span>' : '')
           . '<span class="extrait">' . ((int) $c['dernier_auteur'] === (int) $moi['id'] ? 'Toi : ' : '') . e(extrait((string) $c['dernier'], 90)) . '</span></span>'
           . '<span class="quand">' . e(quand((int) $c['actif_le'])) . ((int) $c['non_lus'] && !$bloque ? ' <span class="pastille">' . (int) $c['non_lus'] . '</span>' : '') . '</span></a></li>';
    }
    echo '</ul>';
    page_fin();
}

function page_conversation(): void
{
    $moi = exiger_membre();
    if (!mp_actifs()) { page_erreur(404, 'Messages privés fermés', 'Les messages privés sont fermés sur ce forum.'); }
    $conv = null;
    $autre = null;
    if (($avec = entier('avec')) > 0) {
        $autre = ligne('SELECT * FROM membres WHERE id = ?', [$avec]);
        if (!$autre) { page_erreur(404, 'Membre introuvable', 'Ce membre n’existe pas.'); }
        $conv = conversation_entre((int) $moi['id'], (int) $autre['id'], false);
        if ($conv && !est_post()) { rediriger(url('conversation', ['id' => $conv['id']])); }
    } else {
        $conv = conversation_pour(entier('id'), $moi);
        if (!$conv) { page_erreur(404, 'Conversation introuvable', 'Cette conversation n’existe pas.'); }
        $autre = ligne('SELECT * FROM membres WHERE id = ?', [autre_de($conv, $moi)]);
    }
    $empechement = empechement_ecrire_a($moi, $autre, $conv);
    $erreur = '';
    $texte = '';
    if (est_post()) {
        exiger_formulaire();
        $texte = champ('texte', PRIVE_MAX + 500);
        $nouvelle = !$conv || !valeur('SELECT 1 FROM prives WHERE conversation_id = ?', [$conv['id']]);
        $erreur = $empechement ?: empechement_prive($moi, $conv ?? ['id' => 0], $texte, $nouvelle);
        if ($erreur === '') {
            $conv = $conv ?: conversation_entre((int) $moi['id'], (int) $autre['id'], true);
            if ($nouvelle) { noter_essai('conversation', 'm' . (int) $moi['id']); }
            envoyer_prive($moi, $conv, $texte);
            rediriger(url('conversation', ['id' => $conv['id']], 'bas'));
        }
    }
    $prives = $conv ? array_reverse(lignes('SELECT * FROM prives WHERE conversation_id = ? ORDER BY id DESC LIMIT 200', [$conv['id']])) : [];
    if ($conv) { marquer_lu($conv, $moi); }
    $nomAutre = $autre['etat'] === 'supprime' ? 'Ancien membre' : $autre['pseudo'];
    page_debut('Avec ' . $nomAutre, ['robots' => 'noindex']);
    echo '<nav class="fil" aria-label="Fil d’Ariane"><a href="' . e(url('messages')) . '">Messages privés</a> › <span>' . e($nomAutre) . '</span></nav>'
       . '<header class="tete entete-conversation">' . avatar_html(['id' => $autre['id'], 'pseudo' => $nomAutre, 'avatar' => $autre['avatar'], 'etat' => $autre['etat']], $moi)
       . '<h1>' . ($autre['etat'] === 'supprime' ? e($nomAutre) : '<a href="' . e(url('profil', ['id' => $autre['id']])) . '">' . e($nomAutre) . '</a>') . '</h1></header>';
    echo '<section class="fiche conversation" aria-label="Messages">';
    if (!$prives) { echo '<p class="discret">Aucun message pour l’instant. Présente-toi, et dis ce qui t’amène.</p>'; }
    $jour = '';
    foreach ($prives as $pv) {
        $d = date('Y-m-d', (int) $pv['cree_le']);
        if ($d !== $jour) { $jour = $d; echo '<p class="jour">' . e(date_longue((int) $pv['cree_le'], false)) . '</p>'; }
        $deMoi = (int) $pv['auteur_id'] === (int) $moi['id'];
        echo '<div class="bulle ' . ($deMoi ? 'moi' : 'autre') . '" id="pv' . (int) $pv['id'] . '">';
        if ($pv['etat'] === 'masque') { echo '<p class="discret"><em>Message masqué par l’administrateur.</em></p>'; }
        elseif ($pv['etat'] === 'retire') { echo '<p class="discret"><em>Message retiré.</em></p>'; }
        else { echo '<div class="corps">' . texte_html($pv['texte'], true) . '</div>'; }
        echo '<p class="meta">' . e(date('H\hi', (int) $pv['cree_le']))
           . (!$deMoi && $pv['etat'] === 'visible' ? ' · <a href="' . e(url('signaler-prive', ['id' => $pv['id']])) . '" rel="nofollow">Signaler</a>' : '') . '</p></div>';
    }
    echo '<span id="bas"></span></section>';
    echo '<section class="fiche" id="ecrire">';
    if ($empechement !== '') {
        echo '<p>' . e($empechement) . '</p>';
    } else {
        echo '<form method="post" action="' . e($conv ? url('conversation', ['id' => $conv['id']]) : url('conversation', ['avec' => $autre['id']])) . '" class="pile" data-brouillon="mp-' . (int) $autre['id'] . '">' . champ_jeton()
           . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
           . '<label for="texte">Ton message</label><textarea id="texte" name="texte" rows="4" maxlength="' . PRIVE_MAX . '" required>' . e($texte) . '</textarea>'
           . '<p class="aide">La charte vaut ici aussi. Tu peux bloquer ' . e($nomAutre) . ' depuis son profil à tout moment.</p><p><button class="bouton">Envoyer</button></p></form>';
    }
    if ($autre['role'] === 'membre' && $autre['etat'] === 'actif') {
        $bloque = a_bloque((int) $moi['id'], (int) $autre['id']);
        echo '<form method="post" action="' . e(url('bloquer')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="membre" value="' . (int) $autre['id'] . '"><input type="hidden" name="oui" value="' . ($bloque ? 0 : 1) . '">'
           . '<input type="hidden" name="retour" value="' . e($conv ? url('conversation', ['id' => $conv['id']]) : url('messages')) . '"><button class="lien">' . ($bloque ? 'Débloquer ' : 'Bloquer ') . e($nomAutre) . '</button></form>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ notifications */
function page_notifications(): void
{
    $moi = exiger_membre();
    $liste = lignes('SELECT n.*, a.pseudo, a.role, a.etat AS etat_membre, a.avatar FROM notifications n LEFT JOIN membres a ON a.id = n.acteur_id WHERE n.membre_id = ? ORDER BY n.id DESC LIMIT 60', [$moi['id']]);
    q('UPDATE notifications SET lue = 1 WHERE membre_id = ? AND lue = 0', [$moi['id']]);
    page_debut('Notifications', ['robots' => 'noindex']);
    echo '<header class="tete"><h1>Notifications</h1></header>';
    if (!$liste) {
        echo '<p class="fiche vide">Rien de neuf. Ici apparaîtront les nouveaux abonnés, les commentaires, les réponses et les remerciements.</p>';
        page_fin();
        return;
    }
    echo '<ul class="fiche notifications">';
    foreach ($liste as $n) {
        $qui = $n['acteur_id'] ? ($n['etat_membre'] === 'supprime' ? 'Un ancien membre' : '<strong>' . e($n['pseudo']) . '</strong>') : '';
        $lien = url('message', ['id' => $n['cible_id']]);
        switch ($n['type']) {
            case 'abonne': $t = $qui . ' te suit.'; $lien = url('profil', ['id' => $n['acteur_id']]); break;
            case 'commentaire': $t = $qui . ' a commenté ton billet.'; break;
            case 'reponse': $t = $qui . ' t’a répondu.'; break;
            case 'reaction': $r = REACTIONS[$n['detail']] ?? ['', '']; $t = $qui . ' : ' . $r[0] . ' ' . e($r[1]) . '.'; break;
            case 'masque':
                $image = str_starts_with((string) $n['detail'], 'image');
                $t = ($image ? 'Une de tes images' : 'Un de tes messages') . ' a été masqué' . ($image ? 'e' : '') . ' par la modération. Tu as reçu l’explication par courriel.';
                if ((int) $n['cible_id'] < 0) { $lien = url('mon-profil'); }
                break;
            case 'note': $t = 'La modération a ajouté une note à un de tes messages.'; break;
            case 'profil': $t = 'Ton profil a été masqué par la modération. Modifie-le pour qu’il soit relu.'; $lien = url('profil', ['id' => $moi['id']]); break;
            default: $t = 'Du nouveau.';
        }
        $acteur = ['id' => (int) $n['acteur_id'], 'pseudo' => (string) $n['pseudo'], 'avatar' => (int) $n['avatar'], 'etat_membre' => (string) $n['etat_membre']];
        echo '<li class="' . ((int) $n['lue'] ? '' : 'nouvelle') . '"><a href="' . e($lien) . '">' . ($n['acteur_id'] ? avatar_html($acteur, $moi, 'mini') : chouette('chouette petite'))
           . '<span>' . $t . '</span><span class="quand">' . e(quand((int) $n['cree_le'])) . '</span></a></li>';
    }
    echo '</ul>';
    page_fin();
}

/* ------------------------------------------------------------------ servir une image */
function page_image(): void
{
    $moi = membre();
    $i = ligne('SELECT * FROM images WHERE id = ?', [entier('id')]);
    $taille = champ('t', 2, $_GET);
    if (!$i || !image_lisible($i, $moi)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Image introuvable.'; exit; }
    $f = image_chemin($i, $taille);
    if (!is_file($f)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Image introuvable.'; exit; }
    $etag = '"' . substr((string) $i['empreinte'], 0, 16) . '-' . $taille . '"';
    header('Content-Type: ' . ($i['format'] === 'png' ? 'image/png' : 'image/jpeg'));
    header('Cache-Control: private, max-age=3600');
    header('ETag: ' . $etag);
    header('Content-Security-Policy: default-src \'none\'');
    header('Content-Disposition: inline; filename="agora-' . (int) $i['id'] . '.' . ($i['format'] === 'png' ? 'png' : 'jpg') . '"');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
}

/* ------------------------------------------------------------------ signaler un profil ou un message privé */
function formulaire_signalement(string $action, string $titre, string $apercu, string $chapeau, string $erreur, string $annuler): void
{
    page_debut($titre, ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>' . e($titre) . '</h1>' . $apercu . '<p class="chapeau">' . $chapeau . '</p>'
       . '<form method="post" action="' . e($action) . '" class="pile">' . champ_jeton() . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '') . '<fieldset><legend>Motif</legend>';
    foreach (regles() as $k => $r) {
        echo '<label class="case"><input type="radio" name="regle" value="' . e($k) . '" required> <span><strong>' . e($r[0]) . '</strong> : ' . e($r[1]) . '</span></label>';
    }
    echo '</fieldset><label for="detail">Précision <span class="discret">(facultatif)</span></label><textarea id="detail" name="detail" rows="3" maxlength="1000"></textarea>'
       . '<p><button class="bouton">Envoyer le signalement</button> <a class="bouton second" href="' . e($annuler) . '">Annuler</a></p></form></section>';
    page_fin();
}

function page_signaler_profil(): void
{
    $moi = exiger_membre();
    $p = ligne("SELECT * FROM membres WHERE id = ? AND etat = 'actif' AND role = 'membre'", [entier('id')]);
    if (!$p || (int) $p['id'] === (int) $moi['id'] || !profil_visible($p, $moi)) { page_erreur(404, 'Profil introuvable', 'Ce profil n’existe pas, ou il n’est pas visible.'); }
    $erreur = '';
    if (est_post()) {
        exiger_formulaire();
        $erreur = signaler_divers('profil', (int) $p['id'], $moi, champ('regle', 30), champ('detail', 1000));
        if ($erreur === '') {
            annonce('Signalement reçu. L’administrateur est prévenu, et le profil sera relu au plus tard ce soir.');
            rediriger(url('profil', ['id' => $p['id']]));
        }
    }
    formulaire_signalement(url('signaler-profil', ['id' => $p['id']]), 'Signaler ce profil', '<p>Profil de <strong>' . e($p['pseudo']) . '</strong>.</p>',
        'Signale une présentation, une image ou une passion qui enfreint la <a href="' . e(url('charte')) . '">charte</a> ou la loi.', $erreur, url('profil', ['id' => $p['id']]));
}

function page_signaler_prive(): void
{
    $moi = exiger_membre();
    $pv = ligne('SELECT p.*, c.a_id, c.b_id FROM prives p JOIN conversations c ON c.id = p.conversation_id WHERE p.id = ?', [entier('id')]);
    if (!$pv || (int) $pv['auteur_id'] === (int) $moi['id'] || !in_array((int) $moi['id'], [(int) $pv['a_id'], (int) $pv['b_id']], true) || $pv['etat'] !== 'visible') {
        page_erreur(404, 'Message introuvable', 'Ce message n’existe pas, ou il ne t’est pas adressé.');
    }
    $erreur = '';
    if (est_post()) {
        exiger_formulaire();
        $erreur = signaler_divers('prive', (int) $pv['id'], $moi, champ('regle', 30), champ('detail', 1000));
        if ($erreur === '') {
            annonce('Signalement reçu. L’administrateur, un humain, verra ce message et ceux qui l’entourent. Tu peux aussi bloquer cette personne.');
            rediriger(url('conversation', ['id' => $pv['conversation_id']]));
        }
    }
    formulaire_signalement(url('signaler-prive', ['id' => $pv['id']]), 'Signaler un message privé', '<blockquote>' . e(extrait($pv['texte'], 400)) . '</blockquote>',
        'En signalant, tu acceptes que l’administrateur lise ce message et les dix qui l’entourent dans votre conversation. Claude ne les lit pas.', $erreur, url('conversation', ['id' => $pv['conversation_id']]));
}
