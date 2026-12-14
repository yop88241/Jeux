<?php
/* L'Agora : installation. Cette page ne s'affiche que tant qu'aucune base n'existe. */
if (!defined('AGORA')) { http_response_code(404); exit; }

function themes_d_origine(): array
{
    return [
        ['🏛️', 'La cité', 'Société, politique, économie, justice : comment vivre ensemble.', 10],
        ['🔬', 'Sciences et techniques', 'Ce qu’on sait, comment on le sait, et ce qu’on en fait.', 20],
        ['💡', 'Idées', 'Philosophie, morale, croyances, grandes questions.', 30],
        ['🌍', 'Planète', 'Climat, vivant, énergie, ressources.', 40],
        ['🎭', 'Arts et culture', 'Livres, films, musique, jeux, histoire.', 50],
        ['🏡', 'Vie quotidienne', 'Travail, école, santé, famille, argent.', 60],
        ['📣', 'L’Agora elle-même', 'Le forum, sa charte, sa modération : idées, critiques, pannes.', 90],
    ];
}

/** Vérifie qu'un fichier témoin du dossier de données n'est pas lisible depuis le web. true = protégé, false = exposé, null = impossible à vérifier. */
function donnees_protegees(string $dossier, string $urlBase): ?bool
{
    $reel = realpath($dossier);
    $racine = realpath(AGORA_RACINE);
    if (!$reel || !$racine || strpos($reel, $racine) !== 0) { return true; }          // hors du site : rien à craindre
    $temoin = 'temoin-' . bin2hex(random_bytes(6)) . '.txt';
    $marque = 'agora-' . bin2hex(random_bytes(8));
    if (@file_put_contents($reel . '/' . $temoin, $marque) === false) { return null; }
    $url = rtrim($urlBase, '/') . '/' . ltrim(str_replace('\\', '/', substr($reel, strlen($racine))), '/') . '/' . $temoin;
    $corps = null;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
        $r = curl_exec($c);
        if ($r !== false) { $corps = (string) $r; }
        curl_close($c);
    } elseif (ini_get('allow_url_fopen')) {
        $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]));
        if ($r !== false) { $corps = (string) $r; }
    }
    @unlink($reel . '/' . $temoin);
    if ($corps === null) { return null; }
    return strpos($corps, $marque) === false;
}

function page_installation(): void
{
    agora_session(true);
    $controles = [
        ['PHP 7.4 ou plus récent (ici : ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '7.4.0', '>='), true],
        ['Extension PDO SQLite', extension_loaded('pdo_sqlite'), true],
        ['Extension mbstring', extension_loaded('mbstring'), true],
        ['Connexion chiffrée (HTTPS)', agora_https(), false],
        ['Envoi de courriels par le serveur (fonction mail)', function_exists('mail'), false],
    ];
    $bloquant = false;
    foreach ($controles as $c) { if ($c[2] && !$c[1]) { $bloquant = true; } }

    $urlBase = (agora_https() ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) . agora_chemin();
    $erreurs = [];
    $v = ['pseudo' => '', 'courriel' => '', 'url_base' => $urlBase, 'hebergeur' => "OVH SAS\n2 rue Kellermann, 59100 Roubaix, France\nTéléphone : 1007", 'contact' => ''];

    if (est_post() && !$bloquant) {
        $recu = $_POST['jf'] ?? '';
        if (!is_string($recu) || empty($_SESSION['jf']) || !hash_equals($_SESSION['jf'], $recu)) { $erreurs['general'] = 'Formulaire expiré : recharge la page et recommence.'; }
        foreach (array_keys($v) as $k) { $v[$k] = champ($k, 600); }
        $passe = isset($_POST['passe']) && is_string($_POST['passe']) ? $_POST['passe'] : '';
        $v['pseudo'] = preg_replace('/\s+/u', ' ', $v['pseudo']) ?? '';
        if (mb_strlen($v['pseudo']) < 3 || mb_strlen($v['pseudo']) > 24 || !preg_match('/^[\p{Latin}0-9][\p{Latin}0-9 ._\'-]*[\p{Latin}0-9]$/u', $v['pseudo']) || cle_pseudo($v['pseudo']) === 'claude') {
            $erreurs['pseudo'] = 'Un pseudo de 3 à 24 lettres ou chiffres (autre que « Claude », réservé au compte de modération).';
        }
        $v['courriel'] = mb_strtolower($v['courriel']);
        if (!filter_var($v['courriel'], FILTER_VALIDATE_EMAIL)) { $erreurs['courriel'] = 'Cette adresse ne ressemble pas à une adresse de courriel.'; }
        if (($e = defaut_passe($passe, $v['pseudo'], $v['courriel'])) !== '') { $erreurs['passe'] = $e; }
        if (!preg_match('~^https?://[^\s]+/$~i', $v['url_base'])) { $erreurs['url_base'] = 'L’adresse commence par https:// et finit par une barre oblique.'; }

        $dossier = null;
        if (!$erreurs) {
            foreach (agora_candidats_donnees() as $c) {
                if ((is_dir($c) || @mkdir($c, 0700, true)) && is_writable($c)) { $dossier = $c; break; }
            }
            if (!$dossier) { $erreurs['general'] = 'Impossible de créer un dossier de données. Donne au serveur le droit d’écrire dans le dossier du forum, ou crée à la main le dossier « donnees » et rends-le inscriptible.'; }
        }
        if (!$erreurs) {
            $dansLeSite = strpos((string) realpath($dossier), (string) realpath(AGORA_RACINE)) === 0;
            if ($dansLeSite) {
                @file_put_contents($dossier . '/.htaccess', "# Rien dans ce dossier ne doit être servi.\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
                @file_put_contents($dossier . '/index.html', '');
                if (donnees_protegees($dossier, $v['url_base']) === false) {
                    $erreurs['general'] = 'Le dossier « donnees » est lisible depuis le web : le serveur ignore le fichier .htaccess qui devait le protéger. L’installation s’arrête là pour ne pas exposer la base. '
                        . 'Solution : crée un fichier config.local.php à côté d’index.php, contenant <?php return [\'donnees\' => \'/chemin/hors/du/site\']; puis recharge cette page.';
                }
            }
        }
        if (!$erreurs) {
            $dansLeSite = strpos((string) realpath($dossier), (string) realpath(AGORA_RACINE)) === 0;
            $fichier = $dossier . '/agora' . ($dansLeSite ? '-' . bin2hex(random_bytes(10)) : '') . '.sqlite';
            try {
                $pdo = new PDO('sqlite:' . $fichier);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec(agora_schema());
                $pdo = null;
                @chmod($fichier, 0600);
                agora_donnees(true);
                transaction(function () use ($v, $passe) {
                    $t = time();
                    foreach (reglages_defaut() as $k => $defaut) { q('INSERT OR REPLACE INTO reglages (cle, valeur) VALUES (?, ?)', [$k, $defaut]); }
                    $filtre = (string) @file_get_contents(AGORA_RACINE . '/defauts/vigilance.b64');
                    foreach (['sel' => bin2hex(random_bytes(24)), 'url_base' => $v['url_base'], 'courriel_admin' => $v['courriel'], 'hebergeur' => $v['hebergeur'], 'contact' => $v['contact'],
                              'filtre' => $filtre !== '' ? (string) base64_decode($filtre) : '', 'charte_date' => (string) $t] as $k => $val) {
                        q('INSERT OR REPLACE INTO reglages (cle, valeur) VALUES (?, ?)', [$k, $val]);
                    }
                    foreach (themes_d_origine() as $th) { inserer('themes', ['embleme' => $th[0], 'nom' => $th[1], 'description' => $th[2], 'ordre' => $th[3]]); }
                    inserer('membres', ['pseudo' => $v['pseudo'], 'pseudo_cle' => cle_pseudo($v['pseudo']), 'courriel' => $v['courriel'], 'courriel_cle' => $v['courriel'],
                        'passe' => password_hash($passe, PASSWORD_DEFAULT), 'role' => 'admin', 'etat' => 'actif', 'cree_le' => $t, 'confirme_le' => $t]);
                    inserer('membres', ['pseudo' => 'Claude', 'pseudo_cle' => 'claude', 'courriel' => '', 'courriel_cle' => 'compte-de-moderation',
                        'passe' => password_hash(nouveau_secret(), PASSWORD_DEFAULT), 'role' => 'moderateur', 'etat' => 'actif', 'cree_le' => $t, 'confirme_le' => $t]);
                    journaliser('systeme', 'installation');
                });
                reglages_tous(true);
                agora_migrer();                              // schéma d'origine, puis les ajouts des versions suivantes
                session_write_close();                       // la session d'installation vivait dans le dossier par défaut du serveur
                $s = agora_donnees() . '/sessions';
                if (!is_dir($s)) { @mkdir($s, 0700, true); }
                if (is_dir($s) && is_writable($s)) { session_save_path($s); }
                session_start();                             // identifiant inconnu ici : PHP en fabrique un neuf
                ouvrir_session(ligne("SELECT * FROM membres WHERE role = 'admin'"));
                annonce('L’Agora est installée. Bienvenue chez toi ! Passe par « Outils » pour un courriel d’essai, puis par « Accès de Claude » pour préparer la ronde du soir.');
                rediriger(url('admin', ['onglet' => 'outils']));
            } catch (Throwable $x) {
                @unlink($fichier);
                error_log('[agora] installation : ' . $x->getMessage());
                $erreurs['general'] = 'La création de la base a échoué (' . $x->getMessage() . ').';
            }
        }
    }

    if (empty($_SESSION['jf'])) { $_SESSION['jf'] = bin2hex(random_bytes(24)); }
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
       . '<title>Installation de L’Agora</title><link rel="stylesheet" href="style.css?v=' . AGORA_VERSION . '"><link rel="icon" type="image/svg+xml" href="img/chouette.svg"></head><body class="p-installation"><main class="largeur">'
       . '<section class="fiche etroite"><h1>Installer L’Agora</h1><p class="chapeau">Deux minutes : on vérifie le serveur, on crée ton compte d’administrateur, et le forum ouvre.</p><ul class="controles">';
    foreach ($controles as $c) {
        echo '<li class="' . ($c[1] ? 'bon' : ($c[2] ? 'bloquant' : 'gene')) . '">' . ($c[1] ? '✓' : ($c[2] ? '✗' : '!')) . ' ' . e($c[0]) . ($c[1] ? '' : ($c[2] ? ' : indispensable' : ' : conseillé')) . '</li>';
    }
    echo '</ul>';
    if ($bloquant) {
        echo '<p class="erreur">Le serveur ne remplit pas une condition indispensable. Chez OVH, la version de PHP se choisit dans l’espace client (hébergement, configuration générale).</p></section></main></body></html>';
        return;
    }
    $champ = function (string $k, string $label, string $type = 'text', string $aide = '') use ($v, $erreurs) {
        return '<label for="i-' . $k . '">' . e($label) . '</label><input id="i-' . $k . '" name="' . $k . '" type="' . $type . '" required value="' . e($v[$k] ?? '') . '">'
             . ($aide !== '' ? '<p class="aide">' . e($aide) . '</p>' : '') . (isset($erreurs[$k]) ? '<p class="erreur">' . e($erreurs[$k]) . '</p>' : '');
    };
    echo (isset($erreurs['general']) ? '<p class="erreur" role="alert">' . e($erreurs['general']) . '</p>' : '')
       . '<form method="post" action="./" class="pile"><input type="hidden" name="jf" value="' . e($_SESSION['jf']) . '">'
       . '<h2>Ton compte d’administrateur</h2>'
       . $champ('pseudo', 'Ton pseudo', 'text', 'Celui sous lequel tu participeras et trancheras les contestations.')
       . $champ('courriel', 'Ton adresse de courriel', 'email', 'Elle reçoit les signalements et les comptes rendus de ronde. Elle n’est pas affichée.')
       . '<label for="i-passe">Mot de passe</label><input id="i-passe" name="passe" type="password" minlength="10" required autocomplete="new-password"><p class="aide">10 caractères au moins. C’est la clé du forum : choisis-le long et unique.</p>'
       . (isset($erreurs['passe']) ? '<p class="erreur">' . e($erreurs['passe']) . '</p>' : '')
       . '<h2>Le forum</h2>'
       . $champ('url_base', 'Adresse publique du forum', 'url', 'Elle sert aux liens des courriels.')
       . '<label for="i-hebergeur">Hébergeur (pour les mentions légales)</label><textarea id="i-hebergeur" name="hebergeur" rows="3">' . e($v['hebergeur']) . '</textarea>'
       . '<label for="i-contact">Comment te joindre (affiché sur les pages légales)</label><input id="i-contact" name="contact" value="' . e($v['contact']) . '" placeholder="une adresse de contact">'
       . '<p><button class="bouton">Installer</button></p></form></section></main></body></html>';
}
