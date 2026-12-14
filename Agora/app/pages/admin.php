<?php
/* L'Agora : administration (réservée au compte administrateur). */
if (!defined('AGORA')) { http_response_code(404); exit; }

require_once __DIR__ . '/moderation.php';
require_once __DIR__ . '/reseau.php';

const ONGLETS_ADMIN = ['file' => 'File d’attente', 'membres' => 'Membres', 'themes' => 'Thèmes', 'reseau' => 'Réseau', 'reglages' => 'Réglages', 'charte' => 'Charte', 'acces' => 'Accès de Claude', 'ia' => 'Débats d’IA', 'journal' => 'Journal', 'outils' => 'Outils'];

function page_admin(): void
{
    $moi = exiger_admin();
    $onglet = champ('onglet', 20, $_GET);
    if (!isset(ONGLETS_ADMIN[$onglet])) { $onglet = 'file'; }
    if (est_post()) {
        exiger_formulaire();
        admin_action($moi, $onglet);          // se termine par une redirection (ou un téléchargement)
    }
    if ((int) reglage('entretien_le') < time() - 86400) { entretien(); }

    page_debut('Administration', ['robots' => 'noindex']);
    $n = file_admin_compte();
    echo '<header class="tete"><h1>Administration</h1></header><nav class="onglets" aria-label="Sections de l’administration">';
    foreach (ONGLETS_ADMIN as $k => $nom) {
        echo '<a href="' . e(url('admin', ['onglet' => $k])) . '"' . ($k === $onglet ? ' class="ici" aria-current="page"' : '') . '>' . e($nom) . ($k === 'file' && $n ? ' <span class="pastille">' . $n . '</span>' : '') . '</a>';
    }
    echo '</nav>';
    $f = 'admin_' . $onglet;
    $f($moi);
    page_fin();
}

function formulaire_admin(string $onglet, string $geste, string $classe = 'pile'): string
{
    return '<form method="post" action="' . e(url('admin', ['onglet' => $onglet])) . '" class="' . $classe . '">' . champ_jeton() . '<input type="hidden" name="geste" value="' . e($geste) . '">';
}

/* ------------------------------------------------------------------ actions */
function admin_action(array $moi, string $onglet): void
{
    $geste = champ('geste', 40);
    $retour = url('admin', ['onglet' => $onglet]);

    if ($geste === 'dialogue') {
        $dispo = dialogues_disponibles();
        $cle = champ('cle', 60);
        $a_publier = $cle === 'tous' ? array_values(array_filter($dispo, function ($d) { return dialogue_publie($d) === 0; })) : (isset($dispo[$cle]) ? [$dispo[$cle]] : []);
        $faits = 0;
        $dernier = 0;
        $erreur = $a_publier ? '' : 'Ce débat n’existe pas, ou tout est déjà publié.';
        foreach ($a_publier as $d) {
            $r = publier_dialogue($d);
            if (is_int($r)) { $faits++; $dernier = $r; } else { $erreur = $r; break; }
        }
        if ($erreur !== '') { annonce($erreur . ($faits ? ' (' . $faits . ' publié(s) avant l’erreur.)' : ''), 'alerte'); }
        else { annonce($faits > 1 ? $faits . ' débats publiés.' : 'Débat publié.'); }
        if ($faits === 1 && $erreur === '') { rediriger(url('debat', ['id' => $dernier])); }
    } elseif ($geste === 'recours') {
        $ok = traiter_recours(entier('id', $_POST), champ('issue', 20), champ('reponse', 1000));
        annonce($ok ? 'Contestation traitée ; son auteur est prévenu.' : 'Choisis « maintenir » ou « lever ».', $ok ? 'ok' : 'alerte');
    } elseif ($geste === 'membre') {
        $id = entier('id', $_POST);
        $quoi = champ('quoi', 20);
        $m = ligne('SELECT * FROM membres WHERE id = ?', [$id]);
        if ($m && $m['role'] === 'membre') {
            if ($quoi === 'pause') {
                $jours = max(1, min(365, entier('jours', $_POST) ?: 3));
                q('UPDATE membres SET pause_jusqua = ?, motif = ? WHERE id = ?', [time() + $jours * 86400, champ('motif', 200), $id]);
            } elseif ($quoi === 'reprise') {
                q("UPDATE membres SET pause_jusqua = 0, motif = '' WHERE id = ?", [$id]);
            } elseif ($quoi === 'surveiller' || $quoi === 'liberer') {
                q('UPDATE membres SET surveille = ? WHERE id = ?', [$quoi === 'surveiller' ? 1 : 0, $id]);
            } elseif ($quoi === 'bannir') {
                q("UPDATE membres SET etat = 'banni', motif = ? WHERE id = ?", [champ('motif', 200), $id]);
            } elseif ($quoi === 'reactiver' || $quoi === 'activer') {
                q("UPDATE membres SET etat = 'actif', confirme_le = CASE WHEN confirme_le = 0 THEN ? ELSE confirme_le END WHERE id = ? AND etat IN ('banni', 'attente')", [time(), $id]);
            }
            journaliser('admin', 'membre-' . $quoi, 'membre', $id, champ('motif', 200));
            annonce('C’est fait pour ' . $m['pseudo'] . '.');
        }
        $retour = url('admin', ['onglet' => 'membres', 'q' => champ('q', 60)]);
    } elseif ($geste === 'theme') {
        $id = entier('id', $_POST);
        $c = ['nom' => champ('nom', 60), 'embleme' => mb_substr(champ('embleme', 12), 0, 8), 'description' => champ('description', 200), 'ordre' => entier('ordre', $_POST), 'ferme' => empty($_POST['ferme']) ? 0 : 1];
        if (mb_strlen($c['nom']) < 2) {
            annonce('Un thème a besoin d’un nom.', 'alerte');
        } elseif ($id) {
            q('UPDATE themes SET nom = ?, embleme = ?, description = ?, ordre = ?, ferme = ? WHERE id = ?', array_merge(array_values($c), [$id]));
            annonce('Thème enregistré.');
        } else {
            inserer('themes', $c);
            annonce('Thème ajouté.');
        }
    } elseif ($geste === 'theme-supprimer') {
        $id = entier('id', $_POST);
        if (valeur('SELECT 1 FROM debats WHERE theme_id = ?', [$id])) { annonce('Ce thème contient des débats : ferme-le plutôt que de le supprimer.', 'alerte'); }
        else { q('DELETE FROM themes WHERE id = ?', [$id]); annonce('Thème supprimé.'); }
    } elseif ($geste === 'reglages') {
        $textes = ['nom' => 60, 'devise' => 160, 'url_base' => 200, 'voisin_nom' => 60, 'voisin_url' => 200, 'courriel_expediteur' => 190, 'courriel_admin' => 190, 'editeur' => 600, 'hebergeur' => 400, 'contact' => 300, 'filtre' => 6000];
        foreach ($textes as $k => $max) { regler($k, champ($k, $max)); }
        $choix = ['inscriptions' => ['ouvertes', 'fermees'], 'non_relus' => ['tous', 'membres', 'personne'], 'courriel_mode' => ['mail', 'aucun', 'fichier']];
        foreach ($choix as $k => $valides) { $v = champ($k, 20); if (in_array($v, $valides, true)) { regler($k, $v); } }
        $nombres = ['age_minimum' => [13, 99], 'quarantaine' => [0, 20], 'seuil_signalements' => [1, 20], 'liens_apres' => [0, 100], 'delai_modification' => [0, 1440],
                    'longueur_max' => [500, 20000], 'ouverture_min' => [0, 2000], 'ronde_max_masques' => [1, 200], 'ronde_max_pauses' => [0, 50], 'conservation_traces' => [30, 400]];
        foreach ($nombres as $k => $b) { regler($k, (string) max($b[0], min($b[1], entier($k, $_POST)))); }
        foreach (['confirmation_courriel', 'prevenir_auteur', 'entrainement_coupe'] as $k) { regler($k, empty($_POST[$k]) ? '0' : '1'); }
        journaliser('admin', 'reglages');
        annonce('Réglages enregistrés.');
    } elseif ($geste === 'reseau') {
        foreach (['reseau_images', 'reseau_mp'] as $k) { regler($k, empty($_POST[$k]) ? '0' : '1'); }
        regler('billet_max', (string) max(200, min(8000, entier('billet_max', $_POST))));
        regler('images_par_billet', (string) max(1, min(8, entier('images_par_billet', $_POST))));
        journaliser('admin', 'reglages-reseau');
        annonce('Réglages du réseau enregistrés.');
    } elseif ($geste === 'charte') {
        $t = champ('charte', 12000);
        if (mb_strlen($t) < 200) {
            annonce('La charte paraît bien courte : rien n’a été enregistré.', 'alerte');
        } else {
            regler('charte', $t);
            regler('charte_version', (string) ((int) reglage('charte_version') + 1));
            regler('charte_date', (string) time());
            journaliser('admin', 'charte');
            annonce('Charte enregistrée (version ' . reglage('charte_version') . ').');
        }
    } elseif ($geste === 'charte-defaut') {
        regler('charte', '');
        regler('charte_version', (string) ((int) reglage('charte_version') + 1));
        regler('charte_date', (string) time());
        annonce('Charte d’origine rétablie.');
    } elseif ($geste === 'jeton') {
        $claude = ligne("SELECT id FROM membres WHERE role = 'moderateur' ORDER BY id LIMIT 1");
        if ($claude) {
            $_SESSION['jeton_a_montrer'] = creer_jeton((int) $claude['id'], 'ronde', 0);
            journaliser('admin', 'jeton-cree');
            annonce('Nouveau jeton créé. L’ancien ne fonctionne plus.');
        }
    } elseif ($geste === 'jeton-revoquer') {
        q("DELETE FROM jetons WHERE type = 'ronde'");
        journaliser('admin', 'jeton-revoque');
        annonce('Jeton révoqué : plus aucun accès de ronde tant que tu n’en crées pas un autre.');
    } elseif ($geste === 'passe-claude') {
        $p = isset($_POST['passe']) && is_string($_POST['passe']) ? $_POST['passe'] : '';
        $claude = ligne("SELECT id FROM membres WHERE role = 'moderateur' ORDER BY id LIMIT 1");
        if ($claude && ($e = defaut_passe($p)) === '') { changer_passe((int) $claude['id'], $p); journaliser('admin', 'passe-claude'); annonce('Mot de passe du compte Claude enregistré.'); }
        else { annonce($e ?? 'Compte introuvable.', 'alerte'); }
    } elseif ($geste === 'courriel-essai') {
        $ok = envoyer_courriel((string) reglage('courriel_admin'), 'Courriel d’essai', "Si tu lis ceci, l’envoi de courriels fonctionne.");
        annonce($ok ? 'Courriel d’essai parti vers ' . reglage('courriel_admin') . '. Vérifie qu’il arrive (et pas dans les indésirables).' : 'Le serveur a refusé l’envoi, ou l’envoi est coupé dans les réglages.', $ok ? 'ok' : 'alerte');
    } elseif ($geste === 'entretien') {
        entretien();
        annonce('Entretien fait.');
    } elseif ($geste === 'sauvegarde') {
        $f = agora_fichier_base(agora_donnees());
        bd()->exec('BEGIN IMMEDIATE');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="agora-' . date('Y-m-d') . '.sqlite"');
        header('Content-Length: ' . filesize($f));
        readfile($f);
        bd()->exec('ROLLBACK');
        journaliser('admin', 'sauvegarde');
        exit;
    }
    rediriger($retour);
}

/* ------------------------------------------------------------------ file d'attente */
function bloc_file(array $m, array $moi, string $entete): string
{
    return '<article class="message file" id="m' . (int) $m['id'] . '"><header><span class="auteur">' . lien_membre($m) . '</span>'
         . '<a class="date" href="' . e(url('message', ['id' => $m['id']])) . '">#' . (int) $m['id'] . ' · ' . balise_date((int) $m['cree_le']) . '</a>'
         . '<span class="discret">dans « ' . e($m['titre']) . ' »</span></header>' . $entete
         . '<div class="corps">' . texte_html($m['texte'], false) . '</div><footer class="gestes">' . outils_moderation($m, $moi, 'file', true) . '</footer></article>';
}

function admin_file(array $moi): void
{
    $base = 'SELECT m.*, a.pseudo, a.role, a.etat AS etat_membre, d.titre FROM messages m JOIN membres a ON a.id = m.auteur_id JOIN debats d ON d.id = m.debat_id ';
    $doutes = lignes($base . 'WHERE m.doute = 1 ORDER BY m.id');
    $attente = lignes($base . "WHERE m.etat = 'attente' AND m.doute = 0 ORDER BY m.id");
    $signales = lignes($base . "WHERE m.doute = 0 AND m.etat = 'visible' AND EXISTS (SELECT 1 FROM signalements s WHERE s.message_id = m.id AND s.ouvert = 1) ORDER BY m.id");
    $recours = lignes('SELECT r.*, m.texte, m.etat, m.regle, m.motif, m.debat_id, a.pseudo FROM recours r JOIN messages m ON m.id = r.message_id JOIN membres a ON a.id = r.membre_id WHERE r.ouvert = 1 ORDER BY r.id');
    $profils = lignes("SELECT * FROM membres WHERE profil_doute = 1 OR profil_etat = 'attente' OR (etat = 'actif' AND EXISTS (SELECT 1 FROM signalements_divers s WHERE s.genre = 'profil' AND s.cible_id = membres.id AND s.ouvert = 1)) ORDER BY id");
    $imgDoutes = lignes("SELECT i.*, a.pseudo, a.role, a.etat AS etat_membre FROM images i JOIN membres a ON a.id = i.membre_id WHERE i.doute = 1 AND i.efface = 0 ORDER BY i.id");
    $imgAttente = lignes("SELECT i.*, a.pseudo FROM images i JOIN membres a ON a.id = i.membre_id WHERE i.relu = 0 AND i.doute = 0 AND i.etat = 'visible' AND i.efface = 0 ORDER BY i.id LIMIT 24");
    $prives = lignes("SELECT p.*, a.pseudo, c.a_id, c.b_id FROM prives p JOIN membres a ON a.id = p.auteur_id JOIN conversations c ON c.id = p.conversation_id
                      WHERE EXISTS (SELECT 1 FROM signalements_divers s WHERE s.genre = 'prive' AND s.cible_id = p.id AND s.ouvert = 1) ORDER BY p.id");
    if (!$doutes && !$attente && !$signales && !$recours && !$profils && !$imgDoutes && !$prives) {
        echo '<p class="fiche vide">Rien ne t’attend. La place est calme.</p>';
        if ($imgAttente) { admin_images_en_attente($imgAttente, $moi); }
        return;
    }
    if ($doutes) {
        echo '<h2 class="intertitre">Doutes transmis par Claude</h2>';
        foreach ($doutes as $m) { echo bloc_file($m, $moi, '<p class="avis doute"><strong>Ce qui fait hésiter Claude :</strong> ' . e($m['motif']) . '</p>'); }
    }
    if ($attente) {
        $raisons = ['filtre' => 'terme de la liste de vigilance', 'surveillance' => 'auteur sous surveillance', 'quarantaine' => 'premiers messages du compte', 'signalements' => 'plusieurs signalements'];
        echo '<h2 class="intertitre">Messages en attente</h2><p class="discret">Ils seront relus à la prochaine ronde ; tu peux trancher avant.</p>';
        foreach ($attente as $m) { echo bloc_file($m, $moi, '<p class="avis attente">En attente : ' . e($raisons[$m['regle']] ?? $m['regle']) . '.</p>'); }
    }
    if ($signales) {
        echo '<h2 class="intertitre">Messages signalés</h2>';
        foreach ($signales as $m) {
            $h = '<ul class="avis">';
            foreach (lignes('SELECT s.*, a.pseudo FROM signalements s LEFT JOIN membres a ON a.id = s.membre_id WHERE s.message_id = ? AND s.ouvert = 1', [$m['id']]) as $s) {
                $h .= '<li><strong>' . e(regles()[$s['regle']][0] ?? $s['regle']) . '</strong>' . ($s['detail'] !== '' ? ' : ' . e($s['detail']) : '')
                    . ' <span class="discret">(' . e($s['pseudo'] ?? 'visiteur') . ($s['courriel'] !== '' ? ', ' . e($s['courriel']) : '') . ', ' . e(quand((int) $s['cree_le'])) . ')</span></li>';
            }
            echo bloc_file($m, $moi, $h . '</ul>');
        }
    }
    if ($imgDoutes) {
        echo '<h2 class="intertitre">Images en doute</h2>';
        foreach ($imgDoutes as $i) {
            echo '<article class="message file"><header><span class="auteur">' . lien_membre(['auteur_id' => $i['membre_id']] + $i) . '</span>'
               . ($i['usage'] === 'billet' ? '<a class="date" href="' . e(url('message', ['id' => $i['message_id']])) . '">dans le billet #' . (int) $i['message_id'] . '</a>' : '<span class="discret">image de profil</span>') . '</header>'
               . '<p class="avis doute"><strong>Ce qui fait hésiter Claude :</strong> ' . e($i['motif']) . '</p>'
               . '<p><img class="apercu-image" src="' . e(url_image((int) $i['id'], 'v')) . '" alt="Image en doute"></p><footer class="gestes">' . outils_image($i, $moi, url('admin', ['onglet' => 'file'])) . '</footer></article>';
        }
    }
    if ($profils) {
        echo '<h2 class="intertitre">Profils</h2>';
        foreach ($profils as $p) {
            $sig = lignes("SELECT s.*, a.pseudo FROM signalements_divers s LEFT JOIN membres a ON a.id = s.membre_id WHERE s.genre = 'profil' AND s.cible_id = ? AND s.ouvert = 1", [$p['id']]);
            $h = (int) $p['profil_doute'] ? '<p class="avis doute"><strong>Ce qui fait hésiter Claude :</strong> ' . e($p['profil_motif']) . '</p>' : '';
            if ($p['profil_etat'] === 'attente') { $h .= '<p class="avis attente">En attente : terme de la liste de vigilance, ou profil masqué puis modifié.</p>'; }
            foreach ($sig as $x) { $h .= '<p class="avis">Signalé : <strong>' . e(regles()[$x['regle']][0] ?? $x['regle']) . '</strong>' . ($x['detail'] !== '' ? ' : ' . e($x['detail']) : '') . ' <span class="discret">(' . e($x['pseudo'] ?? '?') . ', ' . e(quand((int) $x['cree_le'])) . ')</span></p>'; }
            $passions = implode(', ', array_map(function ($x) { return $x['nom']; }, lignes('SELECT pa.nom FROM passions pa JOIN membres_passions mp ON mp.passion_id = pa.id WHERE mp.membre_id = ?', [$p['id']])));
            echo '<article class="message file"><header>' . avatar_html($p, $moi, 'mini') . '<span class="auteur"><a class="pseudo" href="' . e(url('profil', ['id' => $p['id']])) . '">' . e($p['pseudo']) . '</a></span></header>' . $h
               . '<div class="corps">' . texte_html((string) $p['bio'], false) . '</div>' . ($passions !== '' ? '<p class="meta">Passions : ' . e($passions) . '</p>' : '')
               . '<footer class="gestes">' . outils_profil($p, $moi, url('admin', ['onglet' => 'file'])) . '</footer></article>';
        }
    }
    if ($prives) {
        echo '<h2 class="intertitre">Messages privés signalés</h2><p class="discret">Tu ne vois que le message signalé et les dix qui l’entourent, avec l’accord du signalant. Claude ne les lit pas.</p>';
        foreach ($prives as $pv) {
            $sig = lignes("SELECT s.*, a.pseudo FROM signalements_divers s LEFT JOIN membres a ON a.id = s.membre_id WHERE s.genre = 'prive' AND s.cible_id = ? AND s.ouvert = 1", [$pv['id']]);
            $autour = lignes('SELECT * FROM (SELECT p.*, a.pseudo FROM prives p JOIN membres a ON a.id = p.auteur_id WHERE p.conversation_id = ? AND p.id < ? ORDER BY p.id DESC LIMIT 6) ORDER BY id', [$pv['conversation_id'], $pv['id']]);
            $apres = lignes('SELECT p.*, a.pseudo FROM prives p JOIN membres a ON a.id = p.auteur_id WHERE p.conversation_id = ? AND p.id > ? ORDER BY p.id LIMIT 5', [$pv['conversation_id'], $pv['id']]);
            $h = '';
            foreach ($sig as $x) { $h .= '<p class="avis">Signalé par ' . e($x['pseudo'] ?? '?') . ' : <strong>' . e(regles()[$x['regle']][0] ?? $x['regle']) . '</strong>' . ($x['detail'] !== '' ? ' : ' . e($x['detail']) : '') . '</p>'; }
            $h .= '<div class="conversation extrait-conversation">';
            foreach (array_merge($autour, [$pv + ['signale' => 1]], $apres) as $x) {
                $h .= '<div class="bulle' . (!empty($x['signale']) ? ' signale' : '') . '"><p class="meta"><strong>' . e($x['pseudo']) . '</strong> · ' . e(date_longue((int) $x['cree_le'])) . '</p><div class="corps">' . texte_html($x['texte'], false) . '</div></div>';
            }
            $f = '<form method="post" action="' . e(url('moderer-reseau')) . '" class="en-ligne">' . champ_jeton() . '<input type="hidden" name="id" value="' . (int) $pv['id'] . '"><input type="hidden" name="retour" value="' . e(url('admin', ['onglet' => 'file'])) . '">';
            echo '<article class="message file"><header><span class="auteur">Message de ' . e($pv['pseudo']) . '</span></header>' . $h . '</div><footer class="gestes rangee">'
               . $f . '<button class="bouton petit" name="geste" value="prive-classer">Rien à redire : classer</button></form>'
               . $f . '<button class="bouton petit danger" name="geste" value="prive-masquer">Masquer ce message</button></form>'
               . '<a href="' . e(url('admin', ['onglet' => 'membres', 'q' => $pv['pseudo']])) . '">Mettre l’auteur en pause ou fermer son compte</a></footer></article>';
        }
    }
    if ($recours) {
        echo '<h2 class="intertitre">Contestations</h2>';
        foreach ($recours as $r) {
            $note = (int) $r['note_id'] ? ligne('SELECT * FROM notes WHERE id = ?', [$r['note_id']]) : null;
            echo '<article class="message file"><header><span class="auteur">' . e($r['pseudo']) . '</span><a class="date" href="' . e(url('message', ['id' => $r['message_id']])) . '">message #' . (int) $r['message_id'] . '</a></header>'
               . '<p class="avis masque">' . ($note ? 'Note contestée : <strong>' . e(types_notes()[$note['type']][0] ?? '') . '.</strong> ' . e($note['texte'])
                    : 'Masquage contesté : <strong>' . e(regles()[$r['regle']][0] ?? '') . '.</strong> ' . e($r['motif'])) . '</p>'
               . '<div class="corps">' . texte_html($r['texte'] ?? '', false) . '</div>'
               . '<p class="avis"><strong>Ce que dit ' . e($r['pseudo']) . ' :</strong> ' . e((string) valeur('SELECT texte FROM recours WHERE id = ?', [$r['id']])) . '</p>'
               . formulaire_admin('file', 'recours') . '<input type="hidden" name="id" value="' . (int) $r['id'] . '">'
               . '<label class="case"><input type="radio" name="issue" value="maintenu" required> Maintenir la mesure</label>'
               . '<label class="case"><input type="radio" name="issue" value="leve"> Lever la mesure (' . ($note ? 'la note est retirée' : 'le message est rétabli') . ')</label>'
               . '<label>Ta réponse à l’auteur <textarea name="reponse" rows="2" maxlength="1000"></textarea></label><p><button class="bouton petit">Trancher</button></p></form></article>';
        }
    }
    if ($imgAttente) { admin_images_en_attente($imgAttente, $moi); }
}

/** Images que la ronde n'a pas encore vues : l'administrateur peut les publier sans attendre le soir. */
function admin_images_en_attente(array $images, array $moi): void
{
    echo '<h2 class="intertitre">Images en attente de relecture</h2><p class="discret">La ronde du soir les regardera. Tu peux trancher avant.</p><div class="galerie admin">';
    foreach ($images as $i) {
        echo '<figure><a href="' . e(url_image((int) $i['id'], 'g')) . '"><img src="' . e(url_image((int) $i['id'], 'v')) . '" alt="Image de ' . e($i['pseudo']) . '" loading="lazy"></a>'
           . '<figcaption>' . e($i['pseudo']) . ($i['usage'] === 'billet' ? ' · <a href="' . e(url('message', ['id' => $i['message_id']])) . '">billet</a>' : ' · profil') . '</figcaption>'
           . outils_image($i, $moi, url('admin', ['onglet' => 'file'])) . '</figure>';
    }
    echo '</div>';
}

/* ------------------------------------------------------------------ réseau */
function admin_reseau(array $moi): void
{
    $r = reglages_tous();
    $n = function (string $sql) { return (int) valeur($sql); };
    echo '<section class="fiche texte"><h2>Le réseau en chiffres</h2><ul>'
       . '<li>' . $n("SELECT COUNT(*) FROM debats WHERE genre = 'billet'") . ' billets, ' . $n("SELECT COUNT(*) FROM messages m JOIN debats d ON d.id = m.debat_id WHERE d.genre = 'billet' AND m.premier = 0") . ' commentaires</li>'
       . '<li>' . $n('SELECT COUNT(*) FROM passions WHERE masque = 0') . ' passions, ' . $n('SELECT COUNT(DISTINCT membre_id) FROM membres_passions') . ' membres en ont indiqué</li>'
       . '<li>' . $n('SELECT COUNT(*) FROM abonnements') . ' abonnements entre membres, ' . $n('SELECT COUNT(*) FROM abonnements_passions') . ' à des passions, ' . $n('SELECT COUNT(*) FROM blocages') . ' blocages</li>'
       . '<li>' . $n("SELECT COUNT(*) FROM images WHERE efface = 0 AND etat <> 'retire'") . ' images (' . number_format($n("SELECT COALESCE(SUM(poids), 0) FROM images WHERE efface = 0") / 1048576, 1, ',', ' ') . ' Mo en grand format)</li>'
       . '<li>' . $n('SELECT COUNT(*) FROM conversations') . ' conversations privées, ' . $n('SELECT COUNT(*) FROM prives') . ' messages privés. Tu ne les lis pas, sauf ceux qu’on te signale.</li></ul></section>';
    echo formulaire_admin('reseau', 'reseau') . '<section class="fiche"><h2>Réglages</h2>'
       . '<label class="case"><input type="checkbox" name="reseau_images" value="1"' . ($r['reseau_images'] === '1' ? ' checked' : '') . (images_possibles() ? '' : ' disabled') . '> Images dans les billets et photos de profil</label>'
       . (images_possibles() ? '<p class="aide">Chaque image est réencodée (sans métadonnées) et n’est montrée aux autres qu’après relecture. Limite d’envoi du serveur : ' . (int) (limite_envoi() / 1048576) . ' Mo par fichier ; le navigateur réduit les grandes photos avant l’envoi.</p>'
            : '<p class="aide"><strong>Ton serveur n’a pas l’extension GD de PHP : les images sont impossibles.</strong> Elle s’active en général dans la configuration PHP de l’hébergement.</p>')
       . '<label class="case"><input type="checkbox" name="reseau_mp" value="1"' . ($r['reseau_mp'] === '1' ? ' checked' : '') . '> Messages privés entre membres</label>'
       . '<p class="aide">Claude ne lit pas les messages privés. Seuls ceux qu’un destinataire signale te sont montrés.</p>'
       . '<label for="r-billet_max">Longueur maximale d’un billet (caractères)</label><input id="r-billet_max" name="billet_max" type="number" class="court" value="' . (int) $r['billet_max'] . '">'
       . '<label for="r-images_par_billet">Images par billet, au plus</label><input id="r-images_par_billet" name="images_par_billet" type="number" class="court" min="1" max="8" value="' . (int) $r['images_par_billet'] . '">'
       . '<p><button class="bouton">Enregistrer</button></p></section></form>';
    $masquees = lignes('SELECT * FROM passions WHERE masque = 1 ORDER BY nom');
    echo '<section class="fiche"><h2>Passions masquées</h2>';
    if (!$masquees) { echo '<p>Aucune. Pour masquer une passion au nom inacceptable, ouvre sa page.</p>'; }
    foreach ($masquees as $p) {
        echo '<form method="post" action="' . e(url('moderer-reseau')) . '" class="rangee">' . champ_jeton() . '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><input type="hidden" name="retour" value="' . e(url('admin', ['onglet' => 'reseau'])) . '">'
           . '<span>' . e($p['nom']) . '</span><button class="bouton petit second" name="geste" value="passion-retablir">Rétablir</button></form>';
    }
    echo '</section>';
}

/* ------------------------------------------------------------------ membres */
function admin_membres(array $moi): void
{
    $rech = champ('q', 60, $_GET);
    $p = [];
    $cond = '1 = 1';
    if ($rech !== '') {
        $cond = "(pseudo_cle LIKE ? OR courriel_cle LIKE ?)";
        $p = ['%' . cle_pseudo($rech) . '%', '%' . mb_strtolower($rech) . '%'];
    }
    $liste = lignes("SELECT * FROM membres WHERE $cond AND etat <> 'supprime' ORDER BY id DESC LIMIT 60", $p);
    echo '<section class="fiche"><form method="get" action="./" class="recherche"><input type="hidden" name="p" value="admin"><input type="hidden" name="onglet" value="membres">'
       . '<label for="q" class="invisible">Pseudo ou adresse</label><input id="q" name="q" type="search" value="' . e($rech) . '" placeholder="Pseudo ou adresse"><button class="bouton">Chercher</button></form>'
       . '<p class="discret">' . (int) valeur("SELECT COUNT(*) FROM membres WHERE etat = 'actif'") . ' comptes actifs, ' . (int) valeur("SELECT COUNT(*) FROM membres WHERE etat = 'attente'") . ' en attente de confirmation.</p></section>';
    foreach ($liste as $m) {
        $etats = [];
        if ($m['etat'] !== 'actif') { $etats[] = $m['etat'] === 'attente' ? 'adresse non confirmée' : 'compte fermé'; }
        if ((int) $m['pause_jusqua'] > time()) { $etats[] = 'en pause jusqu’au ' . date_longue((int) $m['pause_jusqua']); }
        if ((int) $m['surveille']) { $etats[] = 'sous surveillance'; }
        echo '<article class="fiche membre"><h2><a href="' . e(url('profil', ['id' => $m['id']])) . '">' . e($m['pseudo']) . '</a> <span class="discret">' . e($m['role']) . '</span></h2>'
           . '<p class="meta">' . e($m['courriel']) . ' · inscrit ' . e(quand((int) $m['cree_le'])) . ' · ' . pluriel((int) $m['nb_messages'], 'message', 'messages') . ', ' . (int) $m['nb_masques'] . ' masqué(s)'
           . ($etats ? ' · <strong>' . e(implode(', ', $etats)) . '</strong>' : '') . ($m['motif'] !== '' ? ' (' . e($m['motif']) . ')' : '') . '</p>';
        if ($m['role'] === 'membre') {
            $f = formulaire_admin('membres', 'membre', 'en-ligne') . '<input type="hidden" name="id" value="' . (int) $m['id'] . '"><input type="hidden" name="q" value="' . e($rech) . '">';
            echo '<div class="rangee">';
            if ($m['etat'] === 'attente') { echo $f . '<button class="bouton petit" name="quoi" value="activer">Activer sans confirmation</button></form>'; }
            if ($m['etat'] === 'actif') {
                echo (int) $m['pause_jusqua'] > time()
                    ? $f . '<button class="bouton petit" name="quoi" value="reprise">Lever la pause</button></form>'
                    : $f . '<input name="jours" type="number" min="1" max="365" value="3" aria-label="Jours de pause" class="court"> <input name="motif" maxlength="200" placeholder="Motif" aria-label="Motif"> <button class="bouton petit" name="quoi" value="pause">Mettre en pause</button></form>';
                echo $f . '<button class="bouton petit second" name="quoi" value="' . ((int) $m['surveille'] ? 'liberer' : 'surveiller') . '">' . ((int) $m['surveille'] ? 'Ne plus surveiller' : 'Surveiller (ses messages attendront la relecture)') . '</button></form>';
                echo $f . '<input name="motif" maxlength="200" placeholder="Motif" aria-label="Motif"> <button class="bouton petit danger" name="quoi" value="bannir">Fermer le compte</button></form>';
            }
            if ($m['etat'] === 'banni') { echo $f . '<button class="bouton petit" name="quoi" value="reactiver">Rouvrir le compte</button></form>'; }
            echo '</div>';
        }
        echo '</article>';
    }
}

/* ------------------------------------------------------------------ thèmes */
function admin_themes(array $moi): void
{
    $champs = function (array $t) {
        return '<label>Emblème <input name="embleme" maxlength="8" class="court" value="' . e($t['embleme']) . '"></label>'
             . '<label>Nom <input name="nom" maxlength="60" required value="' . e($t['nom']) . '"></label>'
             . '<label>Description <input name="description" maxlength="200" value="' . e($t['description']) . '"></label>'
             . '<label>Ordre <input name="ordre" type="number" min="0" max="999" class="court" value="' . (int) $t['ordre'] . '"></label>'
             . '<label class="case"><input type="checkbox" name="ferme" value="1"' . ((int) $t['ferme'] ? ' checked' : '') . '> fermé aux nouveaux débats</label>';
    };
    foreach (themes() as $t) {
        echo '<section class="fiche">' . formulaire_admin('themes', 'theme') . '<input type="hidden" name="id" value="' . (int) $t['id'] . '">' . $champs($t)
           . '<p><button class="bouton petit">Enregistrer</button></p></form>'
           . formulaire_admin('themes', 'theme-supprimer', 'en-ligne') . '<input type="hidden" name="id" value="' . (int) $t['id'] . '"><button class="lien">Supprimer ce thème (s’il est vide)</button></form></section>';
    }
    echo '<section class="fiche"><h2>Ajouter un thème</h2>' . formulaire_admin('themes', 'theme') . $champs(['embleme' => '', 'nom' => '', 'description' => '', 'ordre' => 50, 'ferme' => 0])
       . '<p><button class="bouton petit">Ajouter</button></p></form></section>';
}

/* ------------------------------------------------------------------ réglages */
function admin_reglages(array $moi): void
{
    $r = reglages_tous();
    $t = function (string $k, string $label, string $aide = '', string $type = 'text') use ($r) {
        return '<label for="r-' . $k . '">' . e($label) . '</label><input id="r-' . $k . '" name="' . $k . '" type="' . $type . '" value="' . e($r[$k]) . '">' . ($aide !== '' ? '<p class="aide">' . $aide . '</p>' : '');
    };
    $n = function (string $k, string $label, string $aide = '') use ($r) {
        return '<label for="r-' . $k . '">' . e($label) . '</label><input id="r-' . $k . '" name="' . $k . '" type="number" class="court" value="' . (int) $r[$k] . '">' . ($aide !== '' ? '<p class="aide">' . $aide . '</p>' : '');
    };
    $c = function (string $k, string $label) use ($r) {
        return '<label class="case"><input type="checkbox" name="' . $k . '" value="1"' . ($r[$k] === '1' ? ' checked' : '') . '> ' . $label . '</label>';
    };
    $s = function (string $k, string $label, array $options, string $aide = '') use ($r) {
        $h = '<label for="r-' . $k . '">' . e($label) . '</label><select id="r-' . $k . '" name="' . $k . '">';
        foreach ($options as $v => $nom) { $h .= '<option value="' . e($v) . '"' . ($r[$k] === $v ? ' selected' : '') . '>' . e($nom) . '</option>'; }
        return $h . '</select>' . ($aide !== '' ? '<p class="aide">' . $aide . '</p>' : '');
    };
    echo formulaire_admin('reglages', 'reglages')
       . '<section class="fiche"><h2>Le forum</h2>' . $t('nom', 'Nom') . $t('devise', 'Devise') . $t('url_base', 'Adresse du forum', 'Elle sert aux liens des courriels. Exemple : https://a-n-t-o-i-n-e.fr/jeux/Agora/')
       . $s('inscriptions', 'Inscriptions', ['ouvertes' => 'Ouvertes à tous', 'fermees' => 'Fermées']) . $n('age_minimum', 'Âge minimum demandé à l’inscription')
       . $t('voisin_nom', 'Site voisin, en pied de page : son nom') . $t('voisin_url', 'Site voisin : son adresse', 'Par exemple ../Recreations/ pour Les Récréations. Vide : pas de lien.') . '</section>'

       . '<section class="fiche"><h2>Entre deux rondes</h2>'
       . $s('non_relus', 'Un message pas encore relu est visible…', ['membres' => 'des membres connectés seulement (conseillé)', 'tous' => 'de tout le monde', 'personne' => 'de personne avant relecture'],
            'Avec « tout le monde », un propos haineux peut rester public jusqu’à la ronde suivante.')
       . $n('quarantaine', 'Premiers messages d’un compte mis en attente', '0 pour ne rien retenir. Avec 1, le tout premier message de chaque nouveau compte attend la relecture.')
       . $n('seuil_signalements', 'Signalements de membres distincts avant mise en attente automatique')
       . $n('liens_apres', 'Messages relus nécessaires avant que les liens d’un membre soient cliquables')
       . '<label for="r-filtre">Liste de vigilance</label><textarea id="r-filtre" name="filtre" rows="8" spellcheck="false">' . e($r['filtre']) . '</textarea>'
       . '<p class="aide">Un terme par ligne. Un message qui en contient un n’est pas refusé : il attend la relecture. Les accents, la casse et les écritures déguisées (chiffres à la place des lettres, points entre les lettres) sont ignorés.</p></section>'

       . '<section class="fiche"><h2>Messages</h2>' . $n('longueur_max', 'Longueur maximale d’un message (caractères)') . $n('ouverture_min', 'Longueur minimale du message qui ouvre un débat')
       . $n('delai_modification', 'Minutes pendant lesquelles un auteur peut modifier son message') . '</section>'

       . '<section class="fiche"><h2>La ronde de Claude</h2>' . $n('ronde_max_masques', 'Masquages par ronde avant validation humaine', 'Au-delà, les masquages proposés deviennent des doutes qui t’attendent dans la file.')
       . $n('ronde_max_pauses', 'Mises en pause par ronde, au plus') . $c('prevenir_auteur', 'Prévenir l’auteur par courriel quand un de ses messages est masqué ou qu’une contestation est tranchée')
       . $c('entrainement_coupe', 'J’ai réglé mon compte Claude pour que mes conversations ne servent pas à entraîner les modèles (la page Confidentialité le dira aux membres)') . '</section>'

       . '<section class="fiche"><h2>Courriels</h2>' . $s('courriel_mode', 'Envoi des courriels', ['mail' => 'Par le serveur', 'aucun' => 'Coupé'] + ($r['courriel_mode'] === 'fichier' ? ['fichier' => 'Dans un dossier (essais)'] : []))
       . $c('confirmation_courriel', 'Demander la confirmation de l’adresse à l’inscription') . $t('courriel_admin', 'Ton adresse (alertes de signalement, comptes rendus de ronde)', '', 'email')
       . $t('courriel_expediteur', 'Adresse d’expédition', 'Laisse vide pour « ne-pas-repondre@ton-domaine ». Une adresse du même domaine que le site arrive mieux.', 'email') . '</section>'

       . '<section class="fiche"><h2>Mentions légales</h2>'
       . '<label for="r-editeur">Éditeur</label><textarea id="r-editeur" name="editeur" rows="3">' . e($r['editeur']) . '</textarea><p class="aide">Laisse vide pour la formule de l’éditeur non professionnel, qui ne publie que les coordonnées de son hébergeur.</p>'
       . '<label for="r-hebergeur">Hébergeur (nom, adresse, téléphone)</label><textarea id="r-hebergeur" name="hebergeur" rows="3">' . e($r['hebergeur']) . '</textarea>'
       . $t('contact', 'Comment te joindre', 'Une adresse de contact, affichée sur les pages légales.')
       . $n('conservation_traces', 'Jours de conservation du journal technique', 'La loi demande un an.') . '</section>'
       . '<p><button class="bouton">Enregistrer les réglages</button></p></form>';
}

function admin_charte(array $moi): void
{
    $t = (string) reglage('charte');
    if (trim($t) === '') { $t = (string) @file_get_contents(AGORA_RACINE . '/defauts/charte.txt'); }
    echo '<section class="fiche">' . formulaire_admin('charte', 'charte')
       . '<label for="charte">Texte de la charte (version ' . (int) reglage('charte_version') . ')</label><textarea id="charte" name="charte" rows="28" spellcheck="true">' . e($t) . '</textarea>'
       . '<p class="aide">Les titres commencent par <code>## </code>, les listes par <code>- </code>, le gras s’écrit <code>**ainsi**</code>. <code>{age}</code> et <code>{visibilite}</code> sont remplacés par les réglages en cours. '
       . 'Si tu changes les règles, pense à me le dire : les consignes de ma ronde du soir doivent rester accordées à la charte.</p>'
       . '<p><button class="bouton">Enregistrer la charte</button></p></form>'
       . formulaire_admin('charte', 'charte-defaut', 'en-ligne') . '<button class="lien">Revenir à la charte d’origine</button></form></section>';
}

/* ------------------------------------------------------------------ accès de Claude */
function admin_acces(array $moi): void
{
    $claude = ligne("SELECT * FROM membres WHERE role = 'moderateur' ORDER BY id LIMIT 1");
    $jeton = $claude ? ligne("SELECT * FROM jetons WHERE membre_id = ? AND type = 'ronde'", [$claude['id']]) : null;
    $aMontrer = $_SESSION['jeton_a_montrer'] ?? '';
    unset($_SESSION['jeton_a_montrer']);
    $base = rtrim((string) reglage('url_base'), '/') . '/';
    echo '<section class="fiche texte"><h2>Le compte de modération</h2>'
       . '<p>La ronde du soir se fait avec le compte « ' . e($claude['pseudo'] ?? 'Claude') . ' », dont les droits sont limités : lire les messages à relire, les marquer relus, les annoter, les masquer, mettre un auteur en pause 72 heures, te transmettre un doute. '
       . 'Il ne peut ni supprimer, ni voir les adresses, ni toucher aux réglages, aux comptes ou à tes messages.</p>';
    if ($aMontrer !== '') {
        echo '<p class="avis attente"><strong>Voici le jeton. Il ne sera plus jamais affiché :</strong></p><pre class="jeton" id="jeton-ronde">' . e($aMontrer) . '</pre>'
           . '<p>Donne-le à Claude pour régler la tâche du soir. Qui possède ce jeton peut modérer à la place de Claude : garde-le pour toi, et ne le mets pas dans un dépôt de code.</p>';
    }
    echo '<p>' . ($jeton ? 'Un jeton existe, créé ' . e(quand((int) $jeton['cree_le'])) . ((int) $jeton['utilise_le'] ? ', utilisé pour la dernière fois ' . e(quand((int) $jeton['utilise_le'])) : ', jamais utilisé') . '.' : 'Aucun jeton pour l’instant : la ronde ne peut pas avoir lieu.') . '</p><div class="rangee">'
       . formulaire_admin('acces', 'jeton', 'en-ligne') . '<button class="bouton petit">' . ($jeton ? 'Remplacer le jeton' : 'Créer le jeton') . '</button></form>'
       . ($jeton ? formulaire_admin('acces', 'jeton-revoquer', 'en-ligne') . '<button class="bouton petit danger">Révoquer</button></form>' : '') . '</div>'
       . '<h2>Les adresses de la ronde</h2><ul><li>État : <code>' . e($base) . '?p=ronde-api&amp;action=etat</code></li><li>Lot à relire : <code>' . e($base) . '?p=ronde-api&amp;action=lot</code></li>'
       . '<li>Décisions et clôture : envois <code>POST</code> vers <code>action=decisions</code> puis <code>action=fin</code></li></ul>'
       . '<p>Le jeton voyage dans l’en-tête <code>X-Agora-Jeton</code>. Tu peux voir exactement ce que reçoit Claude sur la page <a href="' . e(url('ronde')) . '">Ronde</a>.</p>'
       . '<h2>Connexion par navigateur (secours)</h2><p>Si la ronde doit passer par un navigateur plutôt que par le jeton, donne un mot de passe au compte Claude.</p>'
       . formulaire_admin('acces', 'passe-claude') . '<label for="passe-claude">Mot de passe du compte Claude</label><input id="passe-claude" name="passe" type="password" minlength="10" autocomplete="new-password" required><p><button class="bouton petit second">Enregistrer</button></p></form></section>';
}

/* ------------------------------------------------------------------ journal */
function admin_journal(array $moi): void
{
    echo '<section class="fiche"><h2>Rondes</h2>';
    $rondes = lignes('SELECT * FROM rondes ORDER BY id DESC LIMIT 15');
    if (!$rondes) { echo '<p>Aucune ronde pour l’instant.</p>'; }
    foreach ($rondes as $r) {
        echo '<p><strong>' . e(date_longue((int) $r['debut'])) . '</strong> (' . e(nom_acteur($r['acteur'])) . ((int) $r['fin'] ? '' : ', non close') . ') : ' . (int) $r['relus'] . ' relus, ' . (int) $r['notes'] . ' notes, '
           . (int) $r['masques'] . ' masqués, ' . (int) $r['doutes'] . ' doutes, ' . (int) $r['pauses'] . ' pauses.' . ($r['resume'] !== '' ? '<br><span class="discret">' . nl2br(e($r['resume'])) . '</span>' : '') . '</p>';
    }
    echo '</section><section class="fiche"><h2>Journal de modération</h2><table class="journal"><thead><tr><th>Quand</th><th>Qui</th><th>Quoi</th><th>Sur</th><th>Détail</th></tr></thead><tbody>';
    foreach (lignes('SELECT * FROM journal ORDER BY id DESC LIMIT 200') as $j) {
        $cible = $j['cible'] === 'message' ? '<a href="' . e(url('message', ['id' => $j['cible_id']])) . '">message #' . (int) $j['cible_id'] . '</a>' : e($j['cible'] . ((int) $j['cible_id'] ? ' #' . (int) $j['cible_id'] : ''));
        echo '<tr><td>' . e(date('d/m H:i', (int) $j['quand'])) . '</td><td>' . e($j['acteur']) . '</td><td>' . e($j['action']) . '</td><td>' . $cible . '</td><td>' . e($j['detail']) . '</td></tr>';
    }
    echo '</tbody></table></section>';
}

/* ------------------------------------------------------------------ débats d'IA */
function admin_ia(array $moi): void
{
    $dispo = dialogues_disponibles();
    $noms = comptes_ia();
    $restants = 0;
    echo '<section class="fiche texte"><h2>Castor et Pollux</h2>'
       . '<p>Deux comptes d’IA ouvrent des débats pour lancer la discussion. Leurs textes sont écrits par Claude et livrés avec le forum ; rien ne paraît tant que tu n’as pas cliqué sur « Publier ». '
       . 'Chaque débat porte un bandeau qui le dit, et les deux comptes portent la mention « IA ». Avant chaque débat, la position de chacun a été tirée au sort.</p>'
       . '<p class="discret">Tu es l’éditeur de ce qui paraît ici : lis un débat avant de le publier (bouton « Lire »). Une fois publié, tu peux masquer un message comme n’importe quel autre. '
       . 'Mieux vaut en publier un tous les quelques jours que tout d’un coup.</p></section>';
    if (!$dispo) {
        echo '<section class="fiche"><p>Aucun débat livré dans <code>defauts/dialogues/</code>.</p></section>';
        return;
    }
    foreach ($dispo as $d) {
        $id = dialogue_publie($d);
        if (!$id) { $restants++; }
        $roles = [];
        foreach ((array) ($d['roles'] ?? []) as $cle => $role) { $roles[] = e(($noms[$cle] ?? $cle) . ' : ' . $role); }
        echo '<section class="fiche dialogue"><h2>' . e($d['titre']) . '</h2>'
           . '<p class="meta">' . e((string) ($d['theme'] ?? '')) . ' · ' . pluriel(count($d['messages']), 'message', 'messages') . ($roles ? ' · ' . implode(' · ', $roles) : '') . '</p>';
        if ($id) {
            echo '<p><strong>Publié.</strong> <a href="' . e(url('debat', ['id' => $id])) . '">Voir le débat</a></p>';
        } else {
            echo '<details><summary>Lire avant de publier</summary><div class="apercu-dialogue">';
            foreach (array_values($d['messages']) as $i => $m) {
                $position = (string) ($m['position'] ?? '');
                echo '<article class="apercu-message"><p class="meta"><strong>' . e($noms[(string) ($m['auteur'] ?? '')] ?? '?') . '</strong> <span class="insigne ia">IA</span>'
                   . ($i > 0 && isset(POSITIONS[$position]) ? ' · ' . e(POSITIONS[$position]) : '') . '</p><div class="corps">' . texte_html((string) ($m['texte'] ?? '')) . '</div></article>';
            }
            echo '</div></details>'
               . formulaire_admin('ia', 'dialogue', 'en-ligne') . '<input type="hidden" name="cle" value="' . e((string) $d['cle']) . '"><button class="bouton petit">Publier ce débat</button></form>';
        }
        echo '</section>';
    }
    if ($restants > 1) {
        echo '<section class="fiche">' . formulaire_admin('ia', 'dialogue', 'en-ligne') . '<input type="hidden" name="cle" value="tous"><button class="bouton petit second">Publier les ' . $restants . ' débats restants d’un coup</button></form></section>';
    }
}

/* ------------------------------------------------------------------ outils */
function admin_outils(array $moi): void
{
    $d = agora_donnees();
    $f = agora_fichier_base($d);
    $dansLeSite = strpos(realpath($d), realpath(AGORA_RACINE)) === 0;
    echo '<section class="fiche texte"><h2>État de l’installation</h2><ul>'
       . '<li>L’Agora ' . AGORA_VERSION . ', PHP ' . e(PHP_VERSION) . ', SQLite ' . e((string) valeur('SELECT sqlite_version()')) . '</li>'
       . '<li>Données : <code>' . e($d) . '</code> ' . ($dansLeSite ? '<strong>(dans le dossier du site : protégé par .htaccess et un nom de fichier imprévisible, mais un emplacement hors du site serait plus sûr)</strong>' : '(hors du dossier du site : bien)') . '</li>'
       . '<li>Base : ' . number_format(filesize($f) / 1024, 0, ',', ' ') . ' Ko · ' . (int) valeur('SELECT COUNT(*) FROM messages') . ' messages · ' . (int) valeur("SELECT COUNT(*) FROM membres WHERE etat = 'actif'") . ' comptes actifs</li>'
       . '<li>Schéma de la base : version ' . (int) valeur("SELECT valeur FROM reglages WHERE cle = 'schema'") . ' · images : ' . (images_possibles() ? 'possibles (GD présent)' : '<strong>impossibles (extension GD absente)</strong>') . ', dossier <code>' . e(dossier_images()) . '</code></li>'
       . '<li>Connexion ' . (agora_https() ? 'chiffrée (HTTPS)' : '<strong>non chiffrée : active HTTPS chez ton hébergeur avant d’ouvrir les inscriptions</strong>') . '</li>'
       . '<li>Dernier entretien : ' . ((int) reglage('entretien_le') ? e(quand((int) reglage('entretien_le'))) : 'jamais') . '</li></ul>'
       . '<div class="rangee">' . formulaire_admin('outils', 'sauvegarde', 'en-ligne') . '<button class="bouton petit">Télécharger une sauvegarde de la base</button></form>'
       . formulaire_admin('outils', 'courriel-essai', 'en-ligne') . '<button class="bouton petit second">M’envoyer un courriel d’essai</button></form>'
       . formulaire_admin('outils', 'entretien', 'en-ligne') . '<button class="bouton petit second">Lancer l’entretien</button></form></div>'
       . '<p class="discret">La sauvegarde contient les adresses des membres, les empreintes de mots de passe et les messages privés : range-la en lieu sûr, jamais dans un dépôt de code. Les images n’y sont pas : elles sont dans le dossier ci-dessus, à copier à part (par FTP).</p></section>';
}
