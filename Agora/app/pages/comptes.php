<?php
/* L'Agora : inscription, connexion, mot de passe, page « Mon compte ». */
if (!defined('AGORA')) { http_response_code(404); exit; }

/* ------------------------------------------------------------------ inscription */
function page_inscription(): void
{
    if (membre()) { rediriger(url()); }
    $ouvertes = reglage('inscriptions') === 'ouvertes';
    $erreurs = [];
    $pseudo = '';
    $courriel = '';
    $age = (int) reglage('age_minimum');
    if (est_post() && $ouvertes) {
        exiger_formulaire();
        $pseudo = champ('pseudo', 60);
        $courriel = champ('courriel', 200);
        $passe = isset($_POST['passe']) && is_string($_POST['passe']) ? $_POST['passe'] : '';
        $vu = (int) ($_SESSION['inscription_vue'] ?? 0);
        if (champ('site', 200) !== '' || !$vu || time() - $vu < 3) {
            $erreurs['general'] = 'Envoi trop rapide pour un humain. Recommence tranquillement.';       // piège à robots
        } elseif (empty($_POST['engagement'])) {
            $erreurs['engagement'] = 'Il faut accepter la charte et confirmer ton âge pour s’inscrire.';
        } elseif (compter_essais('inscription', cle_ip(), 86400) >= 4) {
            $erreurs['general'] = 'Plusieurs comptes viennent d’être créés depuis ta connexion. Réessaie demain, ou écris à l’administrateur.';
        } else {
            $r = inscrire($pseudo, $courriel, $passe);
            if ($r['ok']) {
                noter_essai('inscription', cle_ip());
                unset($_SESSION['inscription_vue']);
                if ($r['confirmer']) {
                    page_debut('Vérifie ta boîte aux lettres', ['robots' => 'noindex']);
                    echo '<section class="fiche etroite"><h1>Encore un pas</h1><p>Un message vient de partir vers <strong>' . e($courriel) . '</strong>. Ouvre le lien qu’il contient pour activer ton compte (valable trois jours).</p>'
                       . '<p class="discret">Rien reçu au bout de quelques minutes ? Regarde dans les indésirables. Si l’adresse avait déjà un compte, le message te le dit.</p></section>';
                    page_fin();
                    return;
                }
                $m = ligne('SELECT * FROM membres WHERE id = ?', [$r['id']]);
                ouvrir_session($m);
                annonce('Bienvenue, ' . $m['pseudo'] . ' ! Ton compte est ouvert.');
                rediriger(url());
            }
            $erreurs = $r['erreurs'];
        }
    }
    agora_session(true);
    $_SESSION['inscription_vue'] = $_SESSION['inscription_vue'] ?? time();
    if (!est_post()) { $_SESSION['inscription_vue'] = time(); }

    page_debut('S’inscrire', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>S’inscrire</h1>';
    if (!$ouvertes) {
        echo '<p>Les inscriptions sont fermées pour le moment.</p></section>';
        page_fin();
        return;
    }
    echo '<p class="chapeau">Un pseudo, une adresse pour confirmer, et tu peux débattre. Ton adresse n’est jamais affichée.</p>'
       . '<form method="post" action="' . e(url('inscription')) . '" class="pile">' . champ_jeton()
       . (isset($erreurs['general']) ? '<p class="erreur" role="alert">' . e($erreurs['general']) . '</p>' : '')
       . '<label for="pseudo">Pseudo</label><input id="pseudo" name="pseudo" maxlength="24" required autocomplete="nickname" value="' . e($pseudo) . '">'
       . '<p class="aide">3 à 24 caractères. C’est le nom que tout le monde verra : évite ton nom complet si tu préfères rester discret.</p>' . erreur_champ($erreurs, 'pseudo')
       . '<label for="courriel">Adresse de courriel</label><input id="courriel" name="courriel" type="email" maxlength="190" required autocomplete="email" value="' . e($courriel) . '">' . erreur_champ($erreurs, 'courriel')
       . '<label for="passe">Mot de passe</label><input id="passe" name="passe" type="password" minlength="10" maxlength="200" required autocomplete="new-password">'
       . '<p class="aide">10 caractères au moins. Une phrase facile à retenir fait très bien l’affaire.</p>' . erreur_champ($erreurs, 'passe')
       . '<p class="pot"><label for="site">Ne remplis pas ce champ</label><input id="site" name="site" tabindex="-1" autocomplete="off"></p>'
       . '<label class="case"><input type="checkbox" name="engagement" value="1" required> J’ai ' . $age . ' ans ou plus, j’ai lu la <a href="' . e(url('charte')) . '" target="_blank" rel="noopener">charte</a> et je m’engage à la respecter. '
       . 'Je sais que mes messages sont relus par Claude, une IA (<a href="' . e(url('confidentialite')) . '" target="_blank" rel="noopener">confidentialité</a>).</label>' . erreur_champ($erreurs, 'engagement')
       . '<p><button class="bouton">Créer mon compte</button></p></form>'
       . '<p class="discret">Déjà inscrit ? <a href="' . e(url('connexion')) . '">Se connecter</a></p></section>';
    page_fin();
}

function page_confirmer(): void
{
    $ok = confirmer_inscription(champ('j', 80, $_GET));
    page_debut($ok ? 'Compte activé' : 'Lien expiré', ['robots' => 'noindex']);
    echo '<section class="fiche etroite">';
    if ($ok) {
        echo '<h1>Compte activé</h1><p>Ton adresse est confirmée. Tu peux te connecter et prendre part aux débats.</p><p><a class="bouton" href="' . e(url('connexion')) . '">Se connecter</a></p>';
    } else {
        echo '<h1>Ce lien ne fonctionne plus</h1><p>Il a peut-être déjà servi, ou il a expiré. Si ton compte est déjà activé, connecte-toi ; sinon, connecte-toi quand même : on te proposera de renvoyer le lien.</p>'
           . '<p><a class="bouton" href="' . e(url('connexion')) . '">Se connecter</a></p>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ connexion */
function page_connexion(): void
{
    $suite = suite_sure(champ('suite', 300, est_post() ? $_POST : $_GET));
    if (membre()) { rediriger($suite); }
    $erreur = '';
    $identifiant = '';
    $attente = 0;
    if (est_post()) {
        exiger_formulaire();
        if (champ('geste', 20) === 'renvoyer') {
            $id = (int) ($_SESSION['a_confirmer'] ?? 0);
            $m = $id ? ligne("SELECT id, pseudo, courriel FROM membres WHERE id = ? AND etat = 'attente'", [$id]) : null;
            if ($m && !trop_d_essais('renvoi', 'm' . $id, 3, 3600)) { envoyer_confirmation((int) $m['id'], $m['pseudo'], $m['courriel']); }
            annonce('Si ton compte attend une confirmation, un nouveau lien vient de partir.', 'info');
            rediriger(url('connexion'));
        }
        $identifiant = champ('identifiant', 200);
        $passe = isset($_POST['passe']) && is_string($_POST['passe']) ? $_POST['passe'] : '';
        $r = connecter($identifiant, $passe, !empty($_POST['souvenir']));
        if ($r['ok']) { rediriger($suite); }
        $erreur = $r['erreur'];
        if (!empty($r['attente'])) { $attente = (int) $r['attente']; $_SESSION['a_confirmer'] = $attente; }
    }
    page_debut('Connexion', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Connexion</h1><form method="post" action="' . e(url('connexion')) . '" class="pile">' . champ_jeton()
       . '<input type="hidden" name="suite" value="' . e($suite) . '">'
       . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
       . '<label for="identifiant">Pseudo ou adresse de courriel</label><input id="identifiant" name="identifiant" required autocomplete="username" value="' . e($identifiant) . '">'
       . '<label for="passe">Mot de passe</label><input id="passe" name="passe" type="password" required autocomplete="current-password">'
       . '<label class="case"><input type="checkbox" name="souvenir" value="1"> Rester connecté sur cet appareil (30 jours)</label>'
       . '<p><button class="bouton">Se connecter</button></p></form>';
    if ($attente) {
        echo '<form method="post" action="' . e(url('connexion')) . '">' . champ_jeton() . '<input type="hidden" name="geste" value="renvoyer"><p><button class="lien">Renvoyer le lien de confirmation</button></p></form>';
    }
    echo '<p class="discret"><a href="' . e(url('oubli')) . '">Mot de passe oublié ?</a>'
       . (reglage('inscriptions') === 'ouvertes' ? ' · Pas encore de compte ? <a href="' . e(url('inscription')) . '">S’inscrire</a>' : '') . '</p></section>';
    page_fin();
}

function page_deconnexion(): void
{
    if (est_post()) {
        exiger_formulaire();
        deconnecter();
    }
    rediriger(url());
}

function page_oubli(): void
{
    $envoye = false;
    if (est_post()) {
        exiger_formulaire();
        demander_nouveau_passe(champ('courriel', 200));
        $envoye = true;
    }
    page_debut('Mot de passe oublié', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Mot de passe oublié</h1>';
    if ($envoye) {
        echo '<p>Si un compte existe avec cette adresse, un message vient de partir avec un lien valable une heure. Pense à regarder dans les indésirables.</p>';
    } elseif (reglage('courriel_mode') === 'aucun') {
        echo '<p>Ce forum n’envoie pas de courriels : écris à l’administrateur, qui pourra te donner un nouveau mot de passe.</p>';
    } else {
        echo '<form method="post" action="' . e(url('oubli')) . '" class="pile">' . champ_jeton()
           . '<label for="courriel">Ton adresse de courriel</label><input id="courriel" name="courriel" type="email" required autocomplete="email">'
           . '<p><button class="bouton">Recevoir un lien</button></p></form>';
    }
    echo '</section>';
    page_fin();
}

function page_nouveau_passe(): void
{
    $secret = champ('j', 80, est_post() ? $_POST : $_GET);
    $j = lire_jeton($secret, 'passe');
    $erreur = '';
    if ($j && est_post()) {
        exiger_formulaire();
        $passe = isset($_POST['passe']) && is_string($_POST['passe']) ? $_POST['passe'] : '';
        $m = ligne('SELECT * FROM membres WHERE id = ?', [$j['membre_id']]);
        $erreur = $m ? defaut_passe($passe, $m['pseudo'], $m['courriel']) : 'Compte introuvable.';
        if ($erreur === '') {
            changer_passe((int) $m['id'], $passe);
            if ($m['etat'] === 'attente') { q("UPDATE membres SET etat = 'actif', confirme_le = ? WHERE id = ?", [time(), $m['id']]); }   // le lien prouve l'adresse
            annonce('Mot de passe changé. Tu peux te connecter.');
            rediriger(url('connexion'));
        }
    }
    page_debut('Nouveau mot de passe', ['robots' => 'noindex']);
    echo '<section class="fiche etroite"><h1>Nouveau mot de passe</h1>';
    if (!$j) {
        echo '<p>Ce lien ne fonctionne plus : il a expiré ou déjà servi. <a href="' . e(url('oubli')) . '">Demander un nouveau lien</a></p>';
    } else {
        echo '<form method="post" action="' . e(url('nouveau-passe')) . '" class="pile">' . champ_jeton() . '<input type="hidden" name="j" value="' . e($secret) . '">'
           . ($erreur !== '' ? '<p class="erreur" role="alert">' . e($erreur) . '</p>' : '')
           . '<label for="passe">Nouveau mot de passe</label><input id="passe" name="passe" type="password" minlength="10" maxlength="200" required autocomplete="new-password">'
           . '<p class="aide">10 caractères au moins.</p><p><button class="bouton">Enregistrer</button></p></form>';
    }
    echo '</section>';
    page_fin();
}

/* ------------------------------------------------------------------ mon compte */
function page_compte(): void
{
    $moi = exiger_membre();
    $erreurs = [];
    if (est_post()) {
        exiger_formulaire();
        $geste = champ('geste', 30);
        $actuel = isset($_POST['actuel']) && is_string($_POST['actuel']) ? $_POST['actuel'] : '';
        $bon = function () use ($moi, $actuel, &$erreurs, $geste) {
            if (trop_d_essais('verif-passe', 'm' . (int) $moi['id'], 10, 900) || !password_verify($actuel, $moi['passe'])) {
                $erreurs[$geste] = 'Mot de passe actuel incorrect.';
                return false;
            }
            return true;
        };
        if ($geste === 'passe' && $bon()) {
            $nouveau = isset($_POST['nouveau']) && is_string($_POST['nouveau']) ? $_POST['nouveau'] : '';
            if (($e = defaut_passe($nouveau, $moi['pseudo'], $moi['courriel'])) !== '') {
                $erreurs['passe'] = $e;
            } else {
                changer_passe((int) $moi['id'], $nouveau);
                ouvrir_session(ligne('SELECT * FROM membres WHERE id = ?', [$moi['id']]));      // les autres appareils sont déconnectés
                annonce('Mot de passe changé. Tes autres appareils ont été déconnectés.');
                rediriger(url('compte'));
            }
        } elseif ($geste === 'courriel' && $bon()) {
            $c = mb_strtolower(champ('courriel', 200));
            if (!filter_var($c, FILTER_VALIDATE_EMAIL) || strlen($c) > 190) {
                $erreurs['courriel'] = 'Cette adresse ne ressemble pas à une adresse de courriel.';
            } elseif ($c !== $moi['courriel_cle'] && valeur('SELECT 1 FROM membres WHERE courriel_cle = ?', [$c])) {
                $erreurs['courriel'] = 'Cette adresse ne peut pas être utilisée.';
            } else {
                q('UPDATE membres SET courriel = ?, courriel_cle = ? WHERE id = ?', [$c, $c, $moi['id']]);
                tracer((int) $moi['id'], 'courriel');
                annonce('Adresse enregistrée.');
                rediriger(url('compte'));
            }
        } elseif ($geste === 'export') {
            $donnees = [
                'compte' => ['pseudo' => $moi['pseudo'], 'courriel' => $moi['courriel'], 'inscrit_le' => date('c', (int) $moi['cree_le'])],
                'messages' => array_map(function ($m) { return ['id' => (int) $m['id'], 'debat' => $m['titre'], 'ecrit_le' => date('c', (int) $m['cree_le']), 'etat' => $m['etat'], 'texte' => $m['texte']]; },
                    lignes('SELECT m.id, m.cree_le, m.etat, m.texte, d.titre FROM messages m JOIN debats d ON d.id = m.debat_id WHERE m.auteur_id = ? ORDER BY m.id', [$moi['id']])),
                'profil' => ['presentation' => $moi['bio'], 'passions' => array_map(function ($p) { return $p['nom']; }, lignes('SELECT p.nom FROM passions p JOIN membres_passions mp ON mp.passion_id = p.id WHERE mp.membre_id = ? ORDER BY mp.ordre', [$moi['id']])),
                             'qui_peut_m_ecrire' => $moi['mp_qui']],
                'billets' => array_map(function ($d) { return ['id' => (int) $d['id'], 'publie_le' => date('c', (int) $d['cree_le']), 'passion' => $d['nom']]; },
                    lignes("SELECT d.id, d.cree_le, p.nom FROM debats d LEFT JOIN passions p ON p.id = d.passion_id WHERE d.auteur_id = ? AND d.genre = 'billet' ORDER BY d.id", [$moi['id']])),
                'images' => array_map(function ($i) { return ['id' => (int) $i['id'], 'usage' => $i['usage'], 'message' => (int) $i['message_id'], 'envoyee_le' => date('c', (int) $i['cree_le']), 'etat' => $i['etat'], 'largeur' => (int) $i['largeur'], 'hauteur' => (int) $i['hauteur']]; },
                    lignes('SELECT * FROM images WHERE membre_id = ? AND efface = 0 ORDER BY id', [$moi['id']])),
                'je_suis' => array_map(function ($a) { return $a['pseudo']; }, lignes('SELECT a.pseudo FROM abonnements s JOIN membres a ON a.id = s.suivi_id WHERE s.membre_id = ?', [$moi['id']])),
                'me_suivent' => array_map(function ($a) { return $a['pseudo']; }, lignes("SELECT a.pseudo FROM abonnements s JOIN membres a ON a.id = s.membre_id WHERE s.suivi_id = ? AND a.etat = 'actif'", [$moi['id']])),
                'passions_suivies' => array_map(function ($p) { return $p['nom']; }, lignes('SELECT p.nom FROM abonnements_passions s JOIN passions p ON p.id = s.passion_id WHERE s.membre_id = ?', [$moi['id']])),
                'membres_bloques' => array_map(function ($a) { return $a['pseudo']; }, lignes('SELECT a.pseudo FROM blocages b JOIN membres a ON a.id = b.bloque_id WHERE b.membre_id = ?', [$moi['id']])),
                'reactions_donnees' => lignes('SELECT message_id, type, cree_le FROM reactions WHERE membre_id = ? ORDER BY cree_le', [$moi['id']]),
                'messages_prives' => array_map(function ($p) use ($moi) { return ['conversation' => (int) $p['conversation_id'], 'de' => (int) $p['auteur_id'] === (int) $moi['id'] ? 'moi' : $p['pseudo'], 'le' => date('c', (int) $p['cree_le']), 'etat' => $p['etat'], 'texte' => $p['texte']]; },
                    lignes('SELECT p.*, a.pseudo FROM prives p JOIN membres a ON a.id = p.auteur_id JOIN conversations c ON c.id = p.conversation_id WHERE c.a_id = ? OR c.b_id = ? ORDER BY p.id', [$moi['id'], $moi['id']])),
                'journal_de_connexion_technique' => array_map(function ($t) { return ['quand' => date('c', (int) $t['quand']), 'action' => $t['action'], 'ip' => $t['ip'], 'port' => (int) $t['port']]; },
                    lignes('SELECT quand, action, ip, port FROM traces WHERE membre_id = ? ORDER BY id', [$moi['id']])),
            ];
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="agora-mes-donnees.json"');
            echo json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        } elseif ($geste === 'supprimer' && $bon()) {
            if (est_equipe($moi)) {
                $erreurs['supprimer'] = 'Un compte de l’équipe ne se supprime pas d’ici.';
            } else {
                supprimer_compte($moi, !empty($_POST['retirer']));
                deconnecter();
                agora_session(true);
                annonce('Ton compte est supprimé. Merci d’être passé.');
                rediriger(url());
            }
        }
    }

    $messages = lignes("SELECT m.id, m.texte, m.cree_le, m.etat, m.relu, m.regle, m.motif, CASE WHEN d.genre = 'billet' THEN (CASE WHEN m.premier = 1 THEN 'Mon billet' ELSE 'Commentaire d’un billet' END) ELSE d.titre END AS titre FROM messages m JOIN debats d ON d.id = m.debat_id
                        WHERE m.auteur_id = ? AND m.etat <> 'retire' ORDER BY m.id DESC LIMIT 40", [$moi['id']]);
    $recours = [];
    foreach (lignes('SELECT * FROM recours WHERE membre_id = ? ORDER BY id DESC LIMIT 20', [$moi['id']]) as $r) { $recours[(int) $r['message_id'] . '-' . (int) $r['note_id']] = $r; }

    page_debut('Mon compte', ['robots' => 'noindex']);
    echo '<header class="tete"><h1>Mon compte</h1><p>Pseudo : <strong>' . e($moi['pseudo']) . '</strong> · inscrit le ' . e(date_longue((int) $moi['cree_le'], false)) . '</p>'
       . '<p class="actions"><a class="bouton petit" href="' . e(url('mon-profil')) . '">Mon profil, mes passions, qui peut m’écrire</a> <a class="bouton petit second" href="' . e(url('relations')) . '">Abonnés, abonnements, blocages</a></p></header>';
    if (($e = empechement_ecrire($moi)) !== '') { echo '<p class="avis masque">' . e($e) . '</p>'; }

    echo '<section class="fiche" id="mes-messages"><h2>Mes messages</h2>';
    if (!$messages) {
        echo '<p>Tu n’as encore rien écrit.</p>';
    } else {
        echo '<ul class="resultats">';
        foreach ($messages as $m) {
            $etat = $m['etat'] === 'masque' ? '<span class="etiquette masque">masqué : ' . e(mb_strtolower(regles()[$m['regle']][0] ?? '')) . '</span>'
                : ($m['etat'] === 'attente' ? '<span class="etiquette attente">en attente de relecture</span>'
                : ((int) $m['relu'] ? '<span class="etiquette relu">relu</span>' : '<span class="etiquette non-relu">pas encore relu</span>'));
            echo '<li><a class="titre" href="' . e(url('message', ['id' => $m['id']])) . '">' . e($m['titre']) . '</a> ' . $etat
               . '<p>' . e(extrait($m['texte'], 180)) . '</p>';
            if ($m['etat'] === 'masque') {
                $r = $recours[(int) $m['id'] . '-0'] ?? null;
                echo '<p class="meta">Explication : ' . e($m['motif']) . ' · '
                   . ($r ? ((int) $r['ouvert'] ? 'contestation en cours d’examen' : 'contestation examinée : mesure ' . ($r['issue'] === 'leve' ? 'levée' : 'maintenue') . ($r['reponse'] !== '' ? ' (« ' . e($r['reponse']) . ' »)' : ''))
                        : '<a href="' . e(url('contester', ['id' => $m['id']])) . '">contester</a>') . '</p>';
            }
            echo '<p class="meta">' . balise_date((int) $m['cree_le']) . '</p></li>';
        }
        echo '</ul>';
    }
    echo '</section>';

    $f = '<form method="post" action="' . e(url('compte')) . '" class="pile">' . champ_jeton();
    echo '<section class="fiche"><h2>Mot de passe</h2>' . $f . '<input type="hidden" name="geste" value="passe">'
       . '<label for="actuel-p">Mot de passe actuel</label><input id="actuel-p" name="actuel" type="password" required autocomplete="current-password">'
       . '<label for="nouveau">Nouveau mot de passe</label><input id="nouveau" name="nouveau" type="password" minlength="10" maxlength="200" required autocomplete="new-password">'
       . erreur_champ($erreurs, 'passe') . '<p><button class="bouton">Changer</button></p></form></section>';

    echo '<section class="fiche"><h2>Adresse de courriel</h2><p class="discret">Elle n’est jamais affichée. Elle sert à retrouver ton mot de passe et à te prévenir si un de tes messages est masqué.</p>'
       . $f . '<input type="hidden" name="geste" value="courriel">'
       . '<label for="courriel">Adresse</label><input id="courriel" name="courriel" type="email" required value="' . e($moi['courriel']) . '" autocomplete="email">'
       . '<label for="actuel-c">Mot de passe actuel</label><input id="actuel-c" name="actuel" type="password" required autocomplete="current-password">'
       . erreur_champ($erreurs, 'courriel') . '<p><button class="bouton">Enregistrer</button></p></form></section>';

    echo '<section class="fiche"><h2>Mes données</h2><p>Tu peux récupérer tout ce que le forum conserve sur toi : ton compte, tes messages et le journal technique exigé par la loi. '
       . '<a href="' . e(url('confidentialite')) . '">En savoir plus</a></p>' . $f . '<input type="hidden" name="geste" value="export"><p><button class="bouton second">Télécharger mes données</button></p></form></section>';

    if (!est_equipe($moi)) {
        echo '<section class="fiche"><h2>Supprimer mon compte</h2><p>Ton pseudo, ton adresse, ton profil, tes passions, tes abonnements et ta photo sont effacés. Tes messages et tes billets restent, signés « Ancien membre », sauf si tu demandes leur retrait (avec tes images et tes messages privés).</p>'
           . $f . '<input type="hidden" name="geste" value="supprimer">'
           . '<label class="case"><input type="checkbox" name="retirer" value="1"> Retirer aussi tous mes messages, billets, images et messages privés</label>'
           . '<label for="actuel-s">Mot de passe actuel</label><input id="actuel-s" name="actuel" type="password" required autocomplete="current-password">'
           . erreur_champ($erreurs, 'supprimer') . '<p><button class="bouton danger">Supprimer définitivement</button></p></form></section>';
    }
    page_fin();
}
