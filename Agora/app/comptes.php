<?php
/* L'Agora : courriels, comptes, connexion, rôles. */
if (!defined('AGORA')) { http_response_code(404); exit; }

/* ------------------------------------------------------------------ courriels */
function adresse_expediteur(): string
{
    $exp = (string) reglage('courriel_expediteur');
    if ($exp !== '' && filter_var($exp, FILTER_VALIDATE_EMAIL)) { return $exp; }
    $hote = (string) (parse_url((string) reglage('url_base'), PHP_URL_HOST) ?: 'localhost');
    return 'ne-pas-repondre@' . preg_replace('/^www\./', '', $hote);
}

function envoyer_courriel(string $a, string $sujet, string $corps): bool
{
    $mode = reglage('courriel_mode');
    if ($mode === 'aucun' || $a === '') { return false; }
    $nom = (string) reglage('nom');
    $corps = rtrim($corps) . "\n\n-- \n" . $nom . "\n" . rtrim((string) reglage('url_base'), '/') . "/\n";
    if ($mode === 'fichier') {     // pour les essais : rien ne part, tout est écrit dans le dossier de données
        $d = agora_donnees() . '/courrier';
        if (!is_dir($d)) { @mkdir($d, 0700, true); }
        return (bool) @file_put_contents($d . '/' . sprintf('%.4f', microtime(true)) . '-' . bin2hex(random_bytes(3)) . '.txt', "À : $a\nSujet : $sujet\n\n$corps");
    }
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a . $sujet)) { return false; }
    $exp = adresse_expediteur();
    $entetes = implode("\r\n", [
        'From: ' . mb_encode_mimeheader($nom, 'UTF-8', 'B') . ' <' . $exp . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'Auto-Submitted: auto-generated',
    ]);
    $sujetCode = mb_encode_mimeheader($sujet, 'UTF-8', 'B');
    $corps = str_replace("\n", "\r\n", $corps);
    $ok = @mail($a, $sujetCode, $corps, $entetes, '-f' . $exp);
    if (!$ok) { $ok = @mail($a, $sujetCode, $corps, $entetes); }
    if (!$ok) { error_log('[agora] envoi de courriel refusé par le serveur'); }
    return $ok;
}

function prevenir_admin(string $sujet, string $corps): void
{
    $a = (string) reglage('courriel_admin');
    if ($a !== '') { envoyer_courriel($a, $sujet, $corps); }
}

/* ------------------------------------------------------------------ membre courant */
function empreinte_passe(string $hache): string
{
    return substr(hash('sha256', $hache), 0, 20);
}

function membre(bool $relire = false): ?array
{
    static $m = false;
    if ($m !== false && !$relire) { return $m; }
    agora_session();
    $id = (int) ($_SESSION['mid'] ?? 0);
    if (!$id) { return $m = null; }
    $r = ligne('SELECT * FROM membres WHERE id = ?', [$id]);
    if (!$r || in_array($r['etat'], ['banni', 'supprime', 'attente'], true) || ($_SESSION['mp'] ?? '') !== empreinte_passe($r['passe'])) {
        unset($_SESSION['mid'], $_SESSION['mp']);
        return $m = null;
    }
    if ((int) $r['vu_le'] < time() - 600) { q('UPDATE membres SET vu_le = ? WHERE id = ?', [time(), $id]); }
    return $m = $r;
}

function est_admin(?array $m): bool
{
    return $m !== null && $m['role'] === 'admin';
}

function est_equipe(?array $m): bool
{
    return $m !== null && ($m['role'] === 'admin' || $m['role'] === 'moderateur');
}

function suite_sure(string $suite): string
{
    return preg_match('~^\./(\?[A-Za-z0-9_=&%.\-]*)?(#[A-Za-z0-9_\-]*)?$~', $suite) ? $suite : url();
}

function exiger_membre(): array
{
    $m = membre();
    if (!$m) {
        $ici = './' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        rediriger(url('connexion', ['suite' => suite_sure($ici)]));
    }
    return $m;
}

function exiger_admin(): array
{
    $m = membre();
    if (!est_admin($m)) { page_erreur(404, 'Page introuvable', 'Cette page n’existe pas, ou plus.'); }
    return $m;
}

/** '' si le membre peut écrire, sinon la raison. */
function empechement_ecrire(?array $m): string
{
    if (!$m) { return 'Connecte-toi pour participer.'; }
    if ($m['etat'] !== 'actif') { return 'Ton compte n’est pas actif.'; }
    if ((int) $m['pause_jusqua'] > time()) {
        return 'Ta participation est en pause jusqu’au ' . date_longue((int) $m['pause_jusqua']) . ($m['motif'] !== '' ? ' (' . $m['motif'] . ')' : '') . '. Tu peux contester auprès de l’administrateur.';
    }
    return '';
}

function tracer(int $membreId, string $action, int $cibleId = 0): void
{
    inserer('traces', ['quand' => time(), 'membre_id' => $membreId, 'action' => $action, 'cible_id' => $cibleId, 'ip' => ip_client(), 'port' => (int) ($_SERVER['REMOTE_PORT'] ?? 0)]);
    if (random_int(1, 200) === 1) {
        q('DELETE FROM traces WHERE quand < ?', [time() - max(30, (int) reglage('conservation_traces')) * 86400]);
    }
}

/* ------------------------------------------------------------------ inscription */
function inscrire(string $pseudo, string $courriel, string $passe): array
{
    $erreurs = [];
    $pseudo = preg_replace('/\s+/u', ' ', $pseudo) ?? $pseudo;
    if (($d = defaut_pseudo($pseudo)) !== '') { $erreurs['pseudo'] = $d; }
    $courriel = mb_strtolower(trim($courriel));
    if (!filter_var($courriel, FILTER_VALIDATE_EMAIL) || strlen($courriel) > 190) { $erreurs['courriel'] = 'Cette adresse ne ressemble pas à une adresse de courriel.'; }
    if (($d = defaut_passe($passe, $pseudo, $courriel)) !== '') { $erreurs['passe'] = $d; }
    if (!isset($erreurs['pseudo']) && valeur('SELECT 1 FROM membres WHERE pseudo_cle = ?', [cle_pseudo($pseudo)])) {
        $erreurs['pseudo'] = 'Ce pseudo est déjà pris (ou trop proche d’un pseudo existant).';
    }
    if ($erreurs) { return ['ok' => false, 'erreurs' => $erreurs]; }

    $confirmer = reglage('confirmation_courriel') === '1' && reglage('courriel_mode') !== 'aucun';
    $existant = ligne('SELECT id, pseudo, etat FROM membres WHERE courriel_cle = ?', [$courriel]);
    if ($existant) {
        if (!$confirmer) { return ['ok' => false, 'erreurs' => ['courriel' => 'Cette adresse a déjà un compte. Connecte-toi, ou demande un nouveau mot de passe.']]; }
        // On ne dit pas à l'écran qu'un compte existe : on écrit à l'adresse concernée.
        envoyer_courriel($courriel, 'Tu as déjà un compte', "Bonjour,\n\nQuelqu’un vient de demander un nouveau compte avec cette adresse, qui en a déjà un (pseudo : " . $existant['pseudo'] . ").\n\nSi c’était toi, connecte-toi ou demande un nouveau mot de passe :\n" . url_absolue('oubli') . "\n\nSinon, tu peux ignorer ce message : rien n’a changé.");
        return ['ok' => true, 'confirmer' => true, 'id' => 0];
    }

    $id = transaction(function () use ($pseudo, $courriel, $passe, $confirmer) {
        return inserer('membres', [
            'pseudo' => $pseudo, 'pseudo_cle' => cle_pseudo($pseudo), 'courriel' => $courriel, 'courriel_cle' => $courriel,
            'passe' => password_hash($passe, PASSWORD_DEFAULT), 'etat' => $confirmer ? 'attente' : 'actif',
            'cree_le' => time(), 'confirme_le' => $confirmer ? 0 : time(),
        ]);
    });
    tracer($id, 'inscription');
    if ($confirmer) { envoyer_confirmation($id, $pseudo, $courriel); }
    return ['ok' => true, 'confirmer' => $confirmer, 'id' => $id];
}

function envoyer_confirmation(int $id, string $pseudo, string $courriel): void
{
    $secret = creer_jeton($id, 'confirmation', 3 * 86400);
    envoyer_courriel($courriel, 'Confirme ton inscription', "Bonjour $pseudo,\n\nPour activer ton compte, ouvre ce lien (valable trois jours) :\n" . url_absolue('confirmer', ['j' => $secret]) . "\n\nSi tu n’as rien demandé, ignore ce message : le compte ne sera pas activé.");
}

function confirmer_inscription(string $secret): bool
{
    $j = lire_jeton($secret, 'confirmation');
    if (!$j) { return false; }
    q("UPDATE membres SET etat = 'actif', confirme_le = ? WHERE id = ? AND etat = 'attente'", [time(), $j['membre_id']]);
    q('DELETE FROM jetons WHERE id = ?', [$j['id']]);
    return true;
}

/* ------------------------------------------------------------------ connexion */
function ouvrir_session(array $m, bool $souvenir = false): void
{
    agora_session(true);
    session_regenerate_id(true);
    $_SESSION['mid'] = (int) $m['id'];
    $_SESSION['mp'] = empreinte_passe($m['passe']);
    $_SESSION['jf'] = bin2hex(random_bytes(24));
    if ($souvenir) {
        setcookie(session_name(), session_id(), ['expires' => time() + 30 * 86400, 'path' => agora_chemin(), 'secure' => agora_https(), 'httponly' => true, 'samesite' => 'Lax']);
    }
    membre(true);
}

/** Renvoie ['ok'=>true] ou ['ok'=>false,'erreur'=>…, 'attente'=>id?]. */
function connecter(string $identifiant, string $passe, bool $souvenir): array
{
    $generique = 'Identifiant ou mot de passe incorrect.';
    $cle = str_contains($identifiant, '@') ? mb_strtolower(trim($identifiant)) : cle_pseudo($identifiant);
    if (compter_essais('connexion-ip', cle_ip(), 900) >= 20 || compter_essais('connexion', substr(hash('sha256', $cle), 0, 32), 900) >= 8) {
        return ['ok' => false, 'erreur' => 'Trop d’essais : patiente un quart d’heure avant de réessayer.'];
    }
    $m = str_contains($identifiant, '@')
        ? ligne('SELECT * FROM membres WHERE courriel_cle = ?', [$cle])
        : ligne('SELECT * FROM membres WHERE pseudo_cle = ?', [$cle]);
    // on vérifie toujours un hachage, pour que le temps de réponse ne dise pas si le compte existe
    $hache = $m ? $m['passe'] : '$2y$10$E.V7tx6EqEDBKMmzMMEdk.fooLHll/6X3xYZwxXWHjoRP2M5a3xPS';
    $bon = password_verify($passe, $hache) && $m !== null && $m['role'] !== 'ia';        // un compte d'IA ne se connecte pas
    if (!$bon || in_array($m['etat'], ['banni', 'supprime'], true)) {
        noter_essai('connexion-ip', cle_ip());
        noter_essai('connexion', substr(hash('sha256', $cle), 0, 32));
        return ['ok' => false, 'erreur' => $generique];
    }
    if ($m['etat'] === 'attente') {
        return ['ok' => false, 'erreur' => 'Ton adresse n’est pas encore confirmée : ouvre le lien reçu par courriel.', 'attente' => (int) $m['id']];
    }
    if (password_needs_rehash($m['passe'], PASSWORD_DEFAULT)) {
        $m['passe'] = password_hash($passe, PASSWORD_DEFAULT);
        q('UPDATE membres SET passe = ? WHERE id = ?', [$m['passe'], $m['id']]);
    }
    ouvrir_session($m, $souvenir);
    return ['ok' => true];
}

function deconnecter(): void
{
    agora_session();
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => agora_chemin(), 'secure' => agora_https(), 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }
}

function demander_nouveau_passe(string $courriel): void
{
    $courriel = mb_strtolower(trim($courriel));
    if (trop_d_essais('oubli-ip', cle_ip(), 5, 3600) || trop_d_essais('oubli', substr(hash('sha256', $courriel), 0, 32), 3, 3600)) { return; }
    $m = ligne("SELECT id, pseudo, courriel FROM membres WHERE courriel_cle = ? AND etat IN ('actif', 'attente')", [$courriel]);
    if (!$m) { return; }
    $secret = creer_jeton((int) $m['id'], 'passe', 3600);
    envoyer_courriel($m['courriel'], 'Nouveau mot de passe', "Bonjour " . $m['pseudo'] . ",\n\nPour choisir un nouveau mot de passe, ouvre ce lien (valable une heure) :\n" . url_absolue('nouveau-passe', ['j' => $secret]) . "\n\nSi tu n’as rien demandé, ignore ce message : ton mot de passe ne change pas.");
}

function changer_passe(int $id, string $passe): void
{
    q('UPDATE membres SET passe = ? WHERE id = ?', [password_hash($passe, PASSWORD_DEFAULT), $id]);
    q("DELETE FROM jetons WHERE membre_id = ? AND type = 'passe'", [$id]);
}

/* ------------------------------------------------------------------ fin de compte */
function supprimer_compte(array $m, bool $retirerMessages): void
{
    transaction(function () use ($m, $retirerMessages) {
        $id = (int) $m['id'];
        if ($retirerMessages) {
            q("UPDATE messages SET etat = 'retire' WHERE auteur_id = ? AND etat IN ('visible', 'attente')", [$id]);
            q("UPDATE images SET etat = 'retire' WHERE membre_id = ?", [$id]);
            q("UPDATE prives SET etat = 'retire' WHERE auteur_id = ?", [$id]);
        }
        // le profil et les liens avec les autres disparaissent dans tous les cas
        q("UPDATE images SET etat = 'retire' WHERE membre_id = ? AND usage = 'avatar'", [$id]);
        q("UPDATE membres SET bio = '', avatar = 0, profil_etat = 'visible', profil_relu = 1, profil_doute = 0 WHERE id = ?", [$id]);
        foreach (['membres_passions', 'abonnements_passions', 'notifications'] as $t) { q("DELETE FROM $t WHERE membre_id = ?", [$id]); }
        q('DELETE FROM abonnements WHERE membre_id = ? OR suivi_id = ?', [$id, $id]);
        q('DELETE FROM blocages WHERE membre_id = ? OR bloque_id = ?', [$id, $id]);
        q('DELETE FROM reactions WHERE membre_id = ?', [$id]);
        q('DELETE FROM notifications WHERE acteur_id = ?', [$id]);
        // La loi demande de garder de quoi identifier l'auteur d'un contenu : pseudonyme un an, adresse cinq ans après la clôture.
        q('INSERT OR REPLACE INTO archives (membre_id, pseudo, courriel, cree_le, clos_le) VALUES (?, ?, ?, ?, ?)', [$id, $m['pseudo'], $m['courriel'], $m['cree_le'], time()]);
        q("UPDATE membres SET pseudo = ?, pseudo_cle = ?, courriel = '', courriel_cle = ?, passe = ?, etat = 'supprime', motif = '' WHERE id = ?",
            ['Ancien membre', 'ancienmembre' . $id, 'supprime-' . $id, password_hash(nouveau_secret(), PASSWORD_DEFAULT), $id]);
        q('DELETE FROM jetons WHERE membre_id = ?', [$id]);
        journaliser('membre', 'compte-supprime', 'membre', $id, $retirerMessages ? 'messages retirés' : 'messages conservés');
    });
}

/* ------------------------------------------------------------------ comptes d'IA
   Castor et Pollux ouvrent des débats écrits par Claude et publiés par l'administrateur.
   Ils portent la mention « IA », ne se connectent pas et n'ont aucun droit particulier. */
function comptes_ia(): array
{
    return ['castor' => 'Castor', 'pollux' => 'Pollux'];
}

function compte_ia(string $cle): ?array
{
    $noms = comptes_ia();
    if (!isset($noms[$cle])) { return null; }
    $m = ligne('SELECT * FROM membres WHERE pseudo_cle = ?', [$cle]);
    if ($m) { return $m['role'] === 'ia' ? $m : null; }          // un membre porte déjà ce pseudo : on ne le lui prend pas
    $t = time();
    $id = inserer('membres', ['pseudo' => $noms[$cle], 'pseudo_cle' => $cle, 'courriel' => '', 'courriel_cle' => 'compte-ia-' . $cle,
        'passe' => password_hash(nouveau_secret(), PASSWORD_DEFAULT), 'role' => 'ia', 'etat' => 'actif', 'cree_le' => $t, 'confirme_le' => $t]);
    journaliser('admin', 'compte-ia-cree', 'membre', $id, $noms[$cle]);
    return ligne('SELECT * FROM membres WHERE id = ?', [$id]);
}

function lien_membre(array $ligne, string $prefixe = ''): string
{
    $id = (int) ($ligne[$prefixe . 'auteur_id'] ?? $ligne['id'] ?? 0);
    $pseudo = (string) ($ligne[$prefixe . 'pseudo'] ?? '');
    $role = (string) ($ligne[$prefixe . 'role'] ?? '');
    $etat = (string) ($ligne[$prefixe . 'etat_membre'] ?? '');
    if ($etat === 'supprime') { return '<span class="pseudo ancien">Ancien membre</span>'; }
    $insigne = $role === 'moderateur' ? ' <span class="insigne" title="Modération">🦉</span>' : ($role === 'admin' ? ' <span class="insigne" title="Administration">🏛️</span>'
        : ($role === 'ia' ? ' <span class="insigne ia" title="Compte d’intelligence artificielle : ses messages sont écrits par Claude">IA</span>' : ''));
    return '<a class="pseudo" href="' . e(url('profil', ['id' => $id])) . '">' . e($pseudo) . '</a>' . $insigne;
}
