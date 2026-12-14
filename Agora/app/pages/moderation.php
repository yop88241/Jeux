<?php
/* L'Agora : gestes de modération sur le site, signalements, contestations, et accès de la ronde du soir. */
if (!defined('AGORA')) { http_response_code(404); exit; }

function acteur_de(array $m): string
{
    return $m['role'] === 'admin' ? 'admin' : 'claude';
}

/* ------------------------------------------------------------------ gestes de l'équipe, sous un message */
function page_moderer(): void
{
    exiger_formulaire();
    $moi = membre();
    if (!est_equipe($moi)) { page_erreur(404, 'Page introuvable', 'Cette page n’existe pas, ou plus.'); }
    $id = entier('id', $_POST);
    $geste = champ('geste', 30);
    $m = message_brut($id);
    if (!$m) { page_erreur(404, 'Message introuvable', 'Ce message n’existe pas.'); }

    if (!est_admin($moi)) {
        // Le compte de modération passe par les mêmes garde-fous que la ronde.
        $d = ['id' => $id, 'decision' => ['relu' => 'ok', 'note' => 'note', 'masquer' => 'masquer', 'doute' => 'doute'][$geste] ?? '',
              'note_type' => champ('type', 30), 'note' => champ('texte', 500), 'regle' => champ('regle', 30), 'motif' => champ('motif', 600), 'pause' => !empty($_POST['pause'])];
        $b = ronde_appliquer([$d], 'claude');
        annonce($b['refusees'] ? 'Refusé : ' . $b['refusees'][0]['raison'] : ($b['converties_en_doute'] ? 'Transmis à l’administrateur (' . $b['converties_en_doute'][0]['raison'] . ').' : 'C’est fait.'), $b['refusees'] ? 'alerte' : 'ok');
    } elseif ($geste === 'relu') {
        moderer_relu($id, 'admin');
        annonce('Message marqué relu.');
    } elseif ($geste === 'note') {
        $texte = champ('texte', 500);
        if (mb_strlen($texte) < 10 || !moderer_noter($id, champ('type', 30), $texte, 'admin')) { annonce('La note doit faire au moins 10 caractères.', 'alerte'); }
        else { moderer_relu($id, 'admin'); annonce('Note publiée.'); }
    } elseif ($geste === 'masquer') {
        $motif = champ('motif', 600);
        if (mb_strlen($motif) < 10 || !moderer_masquer($id, champ('regle', 30), $motif, 'admin', !empty($_POST['pause']))) { annonce('Il faut une règle et une explication d’au moins 10 caractères.', 'alerte'); }
        else { annonce('Message masqué. Son auteur est prévenu.'); }
    } elseif ($geste === 'retablir') {
        annonce(moderer_retablir($id, 'admin') ? 'Message rétabli.' : 'Rien à rétablir.');
    } elseif ($geste === 'retirer-note') {
        $note = entier('note', $_POST);
        if (valeur('SELECT 1 FROM notes WHERE id = ? AND message_id = ?', [$note, $id])) { retirer_note($note, 'admin'); annonce('Note retirée.'); }
    }
    $retour = champ('retour', 20) === 'file' ? url('admin', ['onglet' => 'file']) : url('message', ['id' => $id]);
    rediriger($retour);
}

/* ------------------------------------------------------------------ signaler */
function page_signaler(): void
{
    $moi = membre();
    $m = message_brut(entier('id'));
    $visible = $m && $m['etat'] === 'visible' && valeur('SELECT 1 FROM messages m WHERE m.id = ? AND ' . sql_lisible($moi), [$m['id']]);
    if (!$visible) { page_erreur(404, 'Message introuvable', 'Ce message n’existe pas, ou il n’est plus visible.'); }
    $erreur = '';
    $regle = '';
    $detail = '';
    $courriel = '';
    if (est_post()) {
        exiger_formulaire();
        $regle = champ('regle', 30);
        $detail = champ('detail', 1000);
        $courriel = $moi ? '' : mb_strtolower(champ('courriel', 200));
        if (champ('site', 100) !== '') { $erreur = 'Envoi refusé.'; }
        elseif ($courriel !== '' && !filter_var($courriel, FILTER_VALIDATE_EMAIL)) { $erreur = 'Cette adresse ne ressemble pas à une adresse de courriel (tu peux laisser le champ vide).'; }
        else { $erreur = signaler($m, $moi, $regle, $detail, $courriel); }
        if ($erreur === '') {
            page_debut('Signalement reçu', ['robots' => 'noindex']);
            echo '<section class="fiche etroite"><h1>Signalement reçu</h1><p>Merci. L’administrateur est prévenu tout de suite, et le message sera examiné au plus tard à la prochaine ronde du soir. '
               . 'Si plusieurs membres le signalent, il est retiré de la vue en attendant.</p><p><a class="bouton" href="' . e(url('message', ['id' => $m['id']])) . '">Revenir ' . ($m['genre'] === 'billet' ? 'au billet' : 'au débat') . '</a></p></section>';
            page_fin();
            return;
        }
    }
    page_debut('Signaler un message', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Signaler ce message</h1><blockquote>' . e(extrait($m['texte'], 400)) . '</blockquote>'
       . '<p class="chapeau">Un désaccord n’est pas un motif : pour contredire, réponds. Signale ce qui enfreint la <a href="' . e(url('charte')) . '">charte</a> ou la loi.</p>'
       . '<form method="post" action="' . e(url('signaler', ['id' => $m['id']])) . '" class="pile">' . champ_jeton()
       . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
       . '<fieldset><legend>Motif</legend>';
    foreach (regles() as $k => $r) {
        echo '<label class="case"><input type="radio" name="regle" value="' . e($k) . '" required' . ($regle === $k ? ' checked' : '') . '> <span><strong>' . e($r[0]) . '</strong> : ' . e($r[1]) . '</span></label>';
    }
    echo '</fieldset><label for="detail">Précision <span class="discret">(facultatif, utile si le problème ne saute pas aux yeux)</span></label>'
       . '<textarea id="detail" name="detail" rows="3" maxlength="1000">' . e($detail) . '</textarea>';
    if (!$moi) {
        echo '<label for="courriel">Ton adresse <span class="discret">(facultatif, pour être tenu au courant)</span></label><input id="courriel" name="courriel" type="email" maxlength="190" value="' . e($courriel) . '">';
    }
    echo '<p class="pot"><label for="site">Ne remplis pas ce champ</label><input id="site" name="site" tabindex="-1" autocomplete="off"></p>'
       . '<p><button class="bouton">Envoyer le signalement</button> <a class="bouton second" href="' . e(url('message', ['id' => $m['id']])) . '">Annuler</a></p></form></section>';
    page_fin();
}

/* ------------------------------------------------------------------ contester une décision */
function page_contester(): void
{
    $moi = exiger_membre();
    $m = message_brut(entier('id'));
    $noteId = entier('note');
    $note = $noteId ? ligne('SELECT * FROM notes WHERE id = ? AND message_id = ? AND active = 1', [$noteId, $m ? $m['id'] : 0]) : null;
    if (!$m || (int) $m['auteur_id'] !== (int) $moi['id'] || ($noteId ? !$note : $m['etat'] !== 'masque')) {
        page_erreur(404, 'Rien à contester', 'Cette décision n’existe pas, ou elle ne concerne pas un de tes messages.');
    }
    $erreur = '';
    $texte = '';
    if (est_post()) {
        exiger_formulaire();
        $texte = champ('texte', 1500);
        $erreur = mb_strlen($texte) < 20 ? 'Explique en quelques phrases pourquoi la décision te paraît injuste (20 caractères au moins).' : contester($m, $noteId, $moi, $texte);
        if ($erreur === '') {
            annonce('Contestation envoyée. C’est l’administrateur, un humain, qui tranchera : tu recevras sa réponse.');
            rediriger(url('compte', [], 'mes-messages'));
        }
    }
    page_debut('Contester une décision', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Contester</h1>';
    if ($note) {
        echo '<p>La note : <strong>' . e(types_notes()[$note['type']][0] ?? 'Note') . '.</strong> ' . e($note['texte']) . '</p>';
    } else {
        echo '<p>Ton message a été masqué pour : <strong>' . e(regles()[$m['regle']][0] ?? '') . '.</strong> ' . e($m['motif']) . '</p>';
    }
    echo '<blockquote>' . e(extrait($m['texte'], 500)) . '</blockquote>'
       . '<p class="chapeau">Claude peut se tromper. Ta contestation est lue par l’administrateur du forum, qui maintient ou lève la mesure. Une seule contestation par décision.</p>'
       . '<form method="post" action="' . e(url('contester', ['id' => $m['id']] + ($noteId ? ['note' => $noteId] : []))) . '" class="pile">' . champ_jeton()
       . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
       . '<label for="texte">Pourquoi cette décision te paraît injuste</label><textarea id="texte" name="texte" rows="6" maxlength="1500" required>' . e($texte) . '</textarea>'
       . '<p><button class="bouton">Envoyer</button> <a class="bouton second" href="' . e(url('message', ['id' => $m['id']])) . '">Annuler</a></p></form></section>';
    page_fin();
}

/* ------------------------------------------------------------------ la ronde, vue depuis un navigateur */
function page_ronde(): void
{
    $moi = membre();
    if (!est_equipe($moi)) { page_erreur(404, 'Page introuvable', 'Cette page n’existe pas, ou plus.'); }
    $acteur = acteur_de($moi);
    $bilan = null;
    if (est_post()) {
        exiger_formulaire();
        if (champ('geste', 20) === 'fin') {
            $bilan = ['fin' => ronde_finir(champ('resume', 1500), $acteur)];
        } else {
            $json = json_decode(champ('decisions', 200000), true);
            $bilan = is_array($json) ? ronde_appliquer(isset($json['decisions']) && is_array($json['decisions']) ? $json['decisions'] : $json, $acteur) : ['erreur' => 'Ce texte n’est pas du JSON valide.'];
        }
    }
    $lot = ronde_lot($acteur, 25);
    page_debut('La ronde', ['robots' => 'noindex']);
    $options = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    echo '<header class="tete"><h1>La ronde</h1><p>Ce que le compte de modération reçoit, et ce qu’il renvoie. La même chose existe sans navigateur à l’adresse <code>./?p=ronde-api</code>.</p></header>';
    if ($bilan !== null) { echo '<section class="fiche"><h2>Résultat</h2><pre id="resultat-ronde">' . e(json_encode($bilan, $options)) . '</pre></section>'; }
    echo '<section class="fiche"><h2>État</h2><pre id="etat-ronde">' . e(json_encode(ronde_etat(), $options)) . '</pre></section>'
       . '<section class="fiche"><h2>Lot à relire</h2><pre id="lot-ronde">' . e(json_encode($lot, $options)) . '</pre></section>'
       . '<section class="fiche"><h2>Rendre des décisions</h2><form method="post" action="' . e(url('ronde')) . '" class="pile">' . champ_jeton()
       . '<label for="decisions">Décisions (JSON)</label><textarea id="decisions" name="decisions" rows="10" spellcheck="false" placeholder=\'[{"id": 12, "decision": "ok"}, {"id": 13, "decision": "note", "note_type": "source", "note": "…"}]\'></textarea>'
       . '<p><button class="bouton">Appliquer</button></p></form>'
       . '<form method="post" action="' . e(url('ronde')) . '" class="pile">' . champ_jeton() . '<input type="hidden" name="geste" value="fin">'
       . '<label for="resume">Résumé de fin de ronde</label><textarea id="resume" name="resume" rows="3" maxlength="1500"></textarea><p><button class="bouton second">Clore la ronde</button></p></form></section>';
    page_fin();
}

/* ------------------------------------------------------------------ la ronde, sans navigateur (JSON)
   GET  ./?p=ronde-api&action=etat           état du forum, règles, garde-fous
   GET  ./?p=ronde-api&action=lot&max=25     messages à relire, avec leur contexte
   POST ./?p=ronde-api&action=decisions      corps JSON : {"decisions": [...]}
   POST ./?p=ronde-api&action=fin            corps JSON : {"resume": "..."}
   Accès : en-tête « X-Agora-Jeton: <jeton> » (ou « Authorization: Bearer <jeton> »). */
function page_ronde_api(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex');
    $sortir = function (int $code, array $corps) {
        http_response_code($code);
        echo json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    };
    $m = membre_par_jeton();
    if (!$m) { $sortir(401, ['erreur' => 'Jeton absent ou refusé.']); }
    $acteur = acteur_de($m);
    $action = champ('action', 20, $_GET);
    if (!est_post()) {
        if ($action === 'etat') { $sortir(200, ronde_etat()); }
        if ($action === 'lot') { $sortir(200, ronde_lot($acteur, entier('max') ?: 25)); }
        if ($action === 'image') {
            // l'image telle qu'elle sera montrée (taille moyenne), pour être regardée avant d'être publiée
            $i = ligne('SELECT * FROM images WHERE id = ? AND efface = 0', [entier('id')]);
            $f = $i ? image_chemin($i, $i['usage'] === 'avatar' ? 'a' : 'v') : '';
            if (!$i || !is_file($f)) { $sortir(404, ['erreur' => 'Image introuvable.']); }
            header('Content-Type: ' . ($i['format'] === 'png' ? 'image/png' : 'image/jpeg'));
            header('Content-Length: ' . filesize($f));
            readfile($f);
            exit;
        }
        $sortir(400, ['erreur' => 'Action inconnue. En lecture : etat, lot, image. En écriture (POST) : decisions, fin.']);
    }
    $brut = file_get_contents('php://input', false, null, 0, 400000);
    $corps = json_decode((string) $brut, true);
    if (!is_array($corps)) { $sortir(400, ['erreur' => 'Le corps de la requête doit être du JSON.']); }
    if ($action === 'decisions') {
        $d = isset($corps['decisions']) && is_array($corps['decisions']) ? $corps['decisions'] : null;
        if ($d === null) { $sortir(400, ['erreur' => 'Attendu : {"decisions": [ ... ]}.']); }
        $sortir(200, ronde_appliquer($d, $acteur));
    }
    if ($action === 'fin') { $sortir(200, ronde_finir((string) ($corps['resume'] ?? ''), $acteur)); }
    $sortir(400, ['erreur' => 'Action inconnue. En écriture : decisions, fin.']);
}

/* ------------------------------------------------------------------ gestes de l'équipe sur une image ou un profil */
function page_moderer_reseau(): void
{
    exiger_formulaire();
    $moi = membre();
    if (!est_equipe($moi)) { page_erreur(404, 'Page introuvable', 'Cette page n’existe pas, ou plus.'); }
    $geste = champ('geste', 30);
    $id = entier('id', $_POST);
    $retour = champ('retour', 200);
    $regle = champ('regle', 30);
    $motif = champ('motif', 600);
    [$genre, $quoi] = array_pad(explode('-', $geste, 2), 2, '');
    if (!est_admin($moi)) {
        // le compte de modération passe par la ronde et ses garde-fous
        $b = ronde_appliquer([[$genre === 'image' ? 'image' : 'profil' => $id, 'decision' => $quoi, 'regle' => $regle, 'motif' => $motif]], 'claude');
        annonce($b['refusees'] ? 'Refusé : ' . $b['refusees'][0]['raison'] : 'C’est fait.', $b['refusees'] ? 'alerte' : 'ok');
    } elseif ($genre === 'image' && $quoi === 'effacer') {
        $i = ligne('SELECT * FROM images WHERE id = ? AND efface = 0', [$id]);
        if ($i && champ('confirmer', 10) === 'oui') {
            image_effacer_fichiers($i);
            journaliser('admin', 'image-effacee', 'image', $id, $i['empreinte']);
            annonce('Fichier de l’image effacé définitivement. Son empreinte reste dans le journal.');
        } else {
            annonce('Coche la case de confirmation pour effacer le fichier.', 'alerte');
        }
    } elseif ($genre === 'image' || $genre === 'profil') {
        $err = $genre === 'image' ? moderer_image($id, $quoi, $regle, $motif, 'admin') : moderer_profil($id, $quoi, $regle, $motif, 'admin');
        annonce($err === '' ? 'C’est fait.' : 'Refusé : ' . $err, $err === '' ? 'ok' : 'alerte');
    } elseif ($genre === 'prive' && in_array($quoi, ['classer', 'masquer'], true)) {
        $pv = ligne('SELECT * FROM prives WHERE id = ?', [$id]);
        if ($pv) {
            if ($quoi === 'masquer') { q("UPDATE prives SET etat = 'masque' WHERE id = ?", [$id]); }
            clore_signalements_divers('prive', $id, 'admin', $quoi === 'masquer' ? 'masqué' : 'conservé');
            journaliser('admin', 'prive-' . $quoi, 'prive', $id);
            annonce($quoi === 'masquer' ? 'Message privé masqué.' : 'Signalement classé.');
        }
    } elseif ($genre === 'passion' && in_array($quoi, ['masquer', 'retablir'], true)) {
        q('UPDATE passions SET masque = ?, relu = 1 WHERE id = ?', [$quoi === 'masquer' ? 1 : 0, $id]);
        journaliser('admin', 'passion-' . $quoi, 'passion', $id);
        annonce($quoi === 'masquer' ? 'Passion masquée : elle n’apparaît plus nulle part.' : 'Passion rétablie.');
    }
    rediriger(suite_sure($retour));
}

/** Outils de l'équipe sous une image (relire, masquer, et pour l'administrateur : effacer le fichier). */
function outils_image(array $i, ?array $moi, string $retour): string
{
    if (!est_equipe($moi) || (int) $i['efface']) { return ''; }
    $base = '<form method="post" action="' . e(url('moderer-reseau')) . '" class="%s">' . champ_jeton() . '<input type="hidden" name="id" value="' . (int) $i['id'] . '"><input type="hidden" name="retour" value="' . e($retour) . '">';
    $h = '<details class="outils"><summary>Modérer l’image</summary><div class="outils-corps">';
    if ($i['etat'] === 'visible' && (!(int) $i['relu'] || (int) $i['doute'])) {
        $h .= sprintf($base, 'en-ligne') . '<input type="hidden" name="geste" value="image-ok"><button class="bouton petit">Rien à redire : publier l’image</button></form>';
    }
    if ($i['etat'] !== 'masque') {
        $h .= sprintf($base, 'pile') . '<input type="hidden" name="geste" value="image-masquer"><label>Masquer pour <select name="regle">';
        foreach (regles() as $k => $r) { $h .= '<option value="' . e($k) . '">' . e($r[0]) . '</option>'; }
        $h .= '</select></label><textarea name="motif" rows="2" maxlength="600" required placeholder="Explication donnée à l’auteur."></textarea><button class="bouton petit danger">Masquer l’image</button></form>';
    } elseif (est_admin($moi)) {
        $h .= sprintf($base, 'en-ligne') . '<input type="hidden" name="geste" value="image-ok"><button class="bouton petit">Rétablir l’image</button></form>';
    }
    if (est_admin($moi)) {
        $h .= sprintf($base, 'pile') . '<input type="hidden" name="geste" value="image-effacer">'
            . '<label class="case"><input type="checkbox" name="confirmer" value="oui" required> Effacer le fichier pour de bon (image illégale grave : pense à la signaler sur internet-signalement.gouv.fr)</label>'
            . '<button class="bouton petit danger">Effacer le fichier</button></form>';
    }
    return $h . '</div></details>';
}

/** Outils de l'équipe sur un profil. */
function outils_profil(array $p, ?array $moi, string $retour): string
{
    if (!est_equipe($moi) || $p['role'] !== 'membre') { return ''; }
    $base = '<form method="post" action="' . e(url('moderer-reseau')) . '" class="%s">' . champ_jeton() . '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><input type="hidden" name="retour" value="' . e($retour) . '">';
    $h = '<details class="outils"><summary>Modérer le profil</summary><div class="outils-corps">';
    if (!(int) $p['profil_relu'] || $p['profil_etat'] !== 'visible' || (int) $p['profil_doute']) {
        $h .= sprintf($base, 'en-ligne') . '<input type="hidden" name="geste" value="profil-ok"><button class="bouton petit">Rien à redire : montrer le profil</button></form>';
    }
    if ($p['profil_etat'] !== 'masque') {
        $h .= sprintf($base, 'pile') . '<input type="hidden" name="geste" value="profil-masquer"><label>Masquer pour <select name="regle">';
        foreach (regles() as $k => $r) { $h .= '<option value="' . e($k) . '">' . e($r[0]) . '</option>'; }
        $h .= '</select></label><textarea name="motif" rows="2" maxlength="600" required placeholder="Explication donnée au membre."></textarea><button class="bouton petit danger">Masquer le profil</button></form>';
    }
    return $h . '</div></details>';
}
