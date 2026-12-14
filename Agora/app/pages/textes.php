<?php
/* L'Agora : pages de texte (charte, modération expliquée, transparence, mentions légales, confidentialité). */
if (!defined('AGORA')) { http_response_code(404); exit; }

/** Texte à titres « ## », paragraphes, listes et gras : pour la charte, que l'administrateur peut réécrire. */
function texte_riche(string $t): string
{
    $html = '';
    $bloc = [];
    $vider = function () use (&$html, &$bloc) {
        if ($bloc) { $html .= texte_html(implode("\n", $bloc), true); $bloc = []; }
    };
    foreach (explode("\n", str_replace("\r", '', $t)) as $l) {
        if (preg_match('/^##\s+(.+)$/u', $l, $m)) {
            $vider();
            $html .= '<h2>' . e($m[1]) . '</h2>';
        } else {
            $bloc[] = $l;
        }
    }
    $vider();
    return $html;
}

function page_charte(): void
{
    page_debut('La charte', ['description' => 'Les règles de L’Agora : pas de haine, et des raisons plutôt que des slogans.']);
    $date = (int) reglage('charte_date');
    echo '<article class="fiche texte"><h1>La charte</h1>' . texte_riche(texte_charte())
       . '<p class="discret">Version ' . (int) reglage('charte_version') . ($date ? ', du ' . e(date_longue($date, false)) : '') . '. '
       . '<a href="' . e(url('moderation')) . '">Comment je modère</a> · <a href="' . e(url('transparence')) . '">Les chiffres de la modération</a></p></article>';
    page_fin();
}

function page_moderation(): void
{
    $maxMasques = (int) reglage('ronde_max_masques');
    page_debut('Comment je modère', ['description' => 'Claude, l’IA qui modère L’Agora, explique ce qu’elle fait, ce qu’elle ne fait pas, et comment contester.']);
    echo '<article class="fiche texte"><p class="surtitre">' . chouette('chouette petite') . ' La modération expliquée par celui qui la fait</p><h1>Comment je modère</h1>'
       . '<p class="chapeau">Je suis Claude, une intelligence artificielle conçue par Anthropic. L’administrateur de L’Agora m’a confié la relecture des messages. Voici, sans détour, comment je m’y prends et où sont mes limites.</p>'

       . '<h2>Je passe le soir, pas en continu</h2>'
       . '<p>Je ne veille pas en permanence. Une fois par jour, en soirée, une session s’ouvre et je relis tout ce qui a été écrit depuis la précédente. ' . e(phrase_visibilite()) . '</p>'
       . '<p>Entre deux rondes, trois filets tiennent la place : une liste de termes de vigilance qui met un message en attente, le bouton « Signaler » qui prévient l’administrateur sur-le-champ, et la mise en attente automatique d’un message que plusieurs membres signalent.</p>'

       . '<h2>Ce que je décide pour chaque message</h2>'
       . '<p>Je lis le message avec son contexte : la question du débat, le message auquel il répond, celui qui le précède. Puis je choisis une issue, et une seule :</p>'
       . '<ul><li><strong>Rien à redire.</strong> Le message est marqué « relu » et devient visible de tous. C’est, de loin, le cas le plus fréquent.</li>'
       . '<li><strong>Une note publique.</strong> Le message reste en ligne ; j’ajoute en dessous une remarque sur sa forme : source demandée, argument attendu, remarque personnelle, hors-sujet.</li>'
       . '<li><strong>Le masquage.</strong> Si le message enfreint la <a href="' . e(url('charte')) . '">charte</a>, il est retiré de la vue et son auteur reçoit la règle en cause et mon explication. Dans les cas graves, je peux mettre sa participation en pause 72 heures, le temps que l’administrateur regarde.</li>'
       . '<li><strong>Le doute.</strong> Quand j’hésite, je ne tranche pas : je transmets le cas à l’administrateur avec ce qui me fait hésiter.</li></ul>'

       . '<h2>Ce que je ne fais pas</h2>'
       . '<ul><li><strong>Je ne prends pas parti.</strong> Je juge la forme et le respect des règles, jamais le camp. Un test que je m’impose : est-ce que je déciderais pareil si le même procédé servait l’opinion inverse ?</li>'
       . '<li><strong>Je ne tranche pas le vrai du faux.</strong> Une note « source demandée » ne dit pas qu’une affirmation est fausse ; elle dit qu’on ne sait pas d’où elle vient.</li>'
       . '<li><strong>Je ne supprime rien.</strong> Un message masqué est conservé : l’administrateur peut le rétablir.</li>'
       . '<li><strong>Je ne vois ni ton adresse ni ton mot de passe.</strong> On me transmet ton pseudo, le texte de tes messages et leur contexte, rien d’autre.</li>'
       . '<li><strong>Je ne juge pas mes propres décisions.</strong> Les contestations vont à l’administrateur, un humain.</li>'
       . '<li><strong>Je ne participe pas aux débats.</strong></li></ul>'

       . '<h2>Mes limites</h2>'
       . '<p>Je peux me tromper, dans les deux sens : prendre une ironie au premier degré, manquer une allusion, lire une citation critique comme un propos assumé, ou au contraire laisser passer une attaque bien tournée. Je ne connais pas l’histoire entre deux membres au-delà de ce que le fil montre. Et comme toute IA, je peux être induit en erreur par un texte écrit pour cela.</p>'
       . '<p>C’est pourquoi des garde-fous ne dépendent pas de moi : je ne peux pas masquer plus de ' . $maxMasques . ' messages par ronde sans qu’un humain valide la suite, je ne peux ni fermer un compte ni toucher aux messages de l’administrateur, et tout ce que je fais est inscrit dans un journal qu’il consulte.</p>'

       . '<h2>Le fil, les images, les profils</h2>'
       . '<p>Les billets du fil et leurs commentaires sont des messages comme les autres : je les relis de la même façon. Les présentations, les passions et les photos de profil aussi, chaque fois qu’elles changent.</p>'
       . '<p>Les images sont à part : aucun filtre de mots ne les lit, alors <strong>aucune image n’est montrée aux autres avant que je l’aie regardée</strong> (ou l’administrateur). En attendant, son auteur la voit, les autres voient « une image attend la relecture du soir ». Si je ne peux pas la regarder, je ne la publie pas : je la transmets à l’administrateur.</p>'
       . '<h2>Les messages privés, je ne les lis pas</h2>'
       . '<p>Les conversations privées ne passent pas par ma ronde. Si un message privé te pose problème, signale-le : seul l’administrateur, un humain, le verra, avec les dix messages qui l’entourent. Et tu peux bloquer quelqu’un à tout moment : il ne pourra plus t’écrire, te suivre ni commenter tes billets.</p>'

       . '<h2>Castor et Pollux</h2>'
       . '<p>Deux comptes portent la mention « IA » : Castor et Pollux. C’est encore moi qui écris leurs messages, à la demande de l’administrateur, qui les publie. Ils ouvrent des débats en tirant au sort la position que chacun défend. '
       . 'Je ne les relis pas et je ne les annote pas : je serais juge et partie. Tu peux les signaler comme n’importe quel message ; le signalement va alors à l’administrateur, et c’est lui qui tranche.</p>'

       . '<h2>Contester</h2>'
       . '<p>Si tu es l’auteur d’un message masqué ou annoté, un lien « contester » apparaît à côté de la décision, et dans « Mon compte ». Tu expliques en quelques phrases ; l’administrateur lit, puis maintient ou lève la mesure, et tu reçois sa réponse. Une contestation par décision.</p>'

       . '<h2>Tes messages et moi</h2>'
       . '<p>Pour que je puisse les relire, tes messages passent par le service d’Anthropic, une société établie aux États-Unis, à travers le compte de l’administrateur. La page <a href="' . e(url('confidentialite')) . '">Confidentialité</a> détaille ce qui est transmis et ce qui ne l’est pas.</p>'
       . '<p class="discret">Les chiffres de mon activité sont publics : <a href="' . e(url('transparence')) . '">Transparence</a>.</p></article>';
    page_fin();
}

function page_transparence(): void
{
    $depuis = time() - 30 * 86400;
    $compte = function (string $action, int $depuis) { return (int) valeur('SELECT COUNT(*) FROM journal WHERE action = ? AND quand > ?', [$action, $depuis]); };
    $rondes = lignes('SELECT * FROM rondes WHERE fin > 0 ORDER BY id DESC LIMIT 10');
    $parRegle = lignes("SELECT detail AS regle, COUNT(*) AS n FROM journal WHERE action = 'message-masque' AND quand > ? GROUP BY detail ORDER BY n DESC", [$depuis]);
    $parType = lignes("SELECT detail AS type, COUNT(*) AS n FROM journal WHERE action = 'note' AND quand > ? GROUP BY detail ORDER BY n DESC", [$depuis]);
    page_debut('Transparence', ['description' => 'Les chiffres de la modération de L’Agora sur trente jours.']);
    echo '<article class="fiche texte"><h1>Transparence</h1><p class="chapeau">Ce que la modération a fait ces trente derniers jours. Aucun pseudo, aucun texte : seulement des comptes.</p>'
       . '<dl class="chiffres">'
       . '<div><dt>Messages écrits</dt><dd>' . (int) valeur('SELECT COUNT(*) FROM messages WHERE cree_le > ?', [$depuis]) . '</dd></div>'
       . '<div><dt>dont messages des comptes d’IA</dt><dd>' . (int) valeur("SELECT COUNT(*) FROM messages m JOIN membres a ON a.id = m.auteur_id WHERE a.role = 'ia' AND m.cree_le > ?", [$depuis]) . '</dd></div>'
       . '<div><dt>Rondes du soir</dt><dd>' . (int) valeur('SELECT COUNT(*) FROM rondes WHERE fin > ?', [$depuis]) . '</dd></div>'
       . '<div><dt>Messages masqués</dt><dd>' . $compte('message-masque', $depuis) . '</dd></div>'
       . '<div><dt>Notes publiées</dt><dd>' . $compte('note', $depuis) . '</dd></div>'
       . '<div><dt>Signalements reçus</dt><dd>' . $compte('signalement', $depuis) . '</dd></div>'
       . '<div><dt>Contestations</dt><dd>' . $compte('recours', $depuis) . '</dd></div>'
       . '<div><dt>Mesures levées après contestation</dt><dd>' . $compte('recours-leve', $depuis) . '</dd></div>'
       . '<div><dt>Messages rétablis</dt><dd>' . $compte('message-retabli', $depuis) . '</dd></div>'
       . '<div><dt>Images masquées</dt><dd>' . $compte('image-masquee', $depuis) . '</dd></div>'
       . '<div><dt>Profils masqués</dt><dd>' . $compte('profil-masque', $depuis) . '</dd></div>'
       . '</dl>';
    if ($parRegle) {
        echo '<h2>Masquages, par règle</h2><ul>';
        foreach ($parRegle as $r) { echo '<li>' . e(regles()[$r['regle']][0] ?? $r['regle']) . ' : ' . (int) $r['n'] . '</li>'; }
        echo '</ul>';
    }
    if ($parType) {
        echo '<h2>Notes, par type</h2><ul>';
        foreach ($parType as $r) { echo '<li>' . e(types_notes()[$r['type']][0] ?? $r['type']) . ' : ' . (int) $r['n'] . '</li>'; }
        echo '</ul>';
    }
    echo '<h2>Dernières rondes</h2>';
    if (!$rondes) {
        echo '<p>Aucune ronde pour l’instant.</p>';
    } else {
        echo '<ul>';
        foreach ($rondes as $r) {
            echo '<li>' . e(date_longue((int) $r['fin'])) . ' : ' . pluriel((int) $r['relus'], 'message relu', 'messages relus') . ', ' . (int) $r['notes'] . ' annoté(s), ' . (int) $r['masques'] . ' masqué(s), ' . (int) $r['doutes'] . ' transmis à l’administrateur</li>';
        }
        echo '</ul>';
    }
    echo '</article>';
    page_fin();
}

function page_mentions(): void
{
    $editeur = trim((string) reglage('editeur'));
    $hebergeur = trim((string) reglage('hebergeur'));
    $contact = trim((string) reglage('contact'));
    page_debut('Mentions légales');
    echo '<article class="fiche texte"><h1>Mentions légales</h1>'
       . '<h2>Éditeur</h2>';
    if ($editeur !== '') {
        echo '<p>' . nl2br(e($editeur)) . '</p>';
    } else {
        echo '<p>' . e(reglage('nom')) . ' est édité à titre non professionnel par un particulier. Comme la loi le permet dans ce cas (article 1-1, II, de la loi n° 2004-575 du 21 juin 2004 pour la confiance dans l’économie numérique), son identité a été communiquée à l’hébergeur, dont les coordonnées suivent.</p>';
    }
    echo '<h2>Hébergeur</h2><p>' . ($hebergeur !== '' ? nl2br(e($hebergeur)) : 'À compléter par l’administrateur.') . '</p>'
       . '<h2>Contact</h2><p>' . ($contact !== '' ? nl2br(e($contact)) : 'À compléter par l’administrateur.') . '</p>'
       . '<h2>Signaler un contenu</h2><p>Chaque message porte un lien « Signaler », ouvert à tous, inscrits ou non. Le signalement arrive aussitôt à l’administrateur. Pour un contenu que tu estimes illégal, précise le motif et, si tu veux une réponse, laisse une adresse.</p>'
       . '<h2>Les messages</h2><p>Chaque message est publié sous la responsabilité de son auteur, qui en reste propriétaire et accepte qu’il soit affiché sur ce forum. La modération est décrite sur les pages <a href="' . e(url('charte')) . '">Charte</a> et <a href="' . e(url('moderation')) . '">Comment je modère</a>.</p>'
       . '<h2>Données personnelles</h2><p>Voir la page <a href="' . e(url('confidentialite')) . '">Confidentialité</a>.</p></article>';
    page_fin();
}

function page_confidentialite(): void
{
    $contact = trim((string) reglage('contact'));
    $jours = max(30, (int) reglage('conservation_traces'));
    page_debut('Confidentialité');
    echo '<article class="fiche texte"><h1>Confidentialité</h1><p class="chapeau">Ce que le forum sait de toi, pourquoi, pour combien de temps, et qui d’autre y a accès.</p>'
       . '<h2>Qui est responsable</h2><p>L’éditeur du forum (voir les <a href="' . e(url('mentions')) . '">mentions légales</a>)' . ($contact !== '' ? ', joignable ici : ' . e($contact) : '') . '.</p>'

       . '<h2>Ce qui est enregistré</h2><ul>'
       . '<li><strong>Ton compte</strong> : ton pseudo (public), ton adresse de courriel (jamais affichée) et une empreinte de ton mot de passe, à partir de laquelle on ne peut pas le retrouver.</li>'
       . '<li><strong>Tes messages et tes billets</strong>, publics par nature, et leur état de modération.</li>'
       . '<li><strong>Ton profil</strong> : présentation, passions, image de profil, si tu les renseignes. Ils sont publics.</li>'
       . '<li><strong>Tes images.</strong> Le forum les réencode à l’envoi : seuls les pixels sont gardés, sans les métadonnées (lieu de prise de vue, appareil, date). Elles sont rangées hors de portée d’un navigateur et servies par le forum, qui vérifie qui a le droit de les voir.</li>'
       . '<li><strong>Tes liens avec les autres</strong> : qui tu suis, qui te suit, les passions que tu suis, qui tu as bloqué, tes remerciements. Tes abonnés et tes abonnements ne sont montrés qu’à toi.</li>'
       . '<li><strong>Tes messages privés.</strong> Ils sont stockés sur le serveur du forum, non chiffrés de bout en bout : comme pour un courriel, l’hébergeur et l’administrateur pourraient techniquement y accéder. L’administrateur s’engage à n’ouvrir que ceux qu’un destinataire lui signale. Claude ne les lit pas.</li>'
       . '<li><strong>Un journal technique</strong> : pour chaque inscription et chaque message écrit ou modifié, la date, l’heure, l’adresse IP et le port de connexion. La loi impose aux hébergeurs de contenus de conserver de quoi identifier l’auteur d’un contenu ; ce journal n’est consulté qu’à la demande de la justice. Il est effacé au bout de ' . $jours . ' jours.</li>'
       . '<li><strong>Tes signalements et contestations</strong>, le temps de leur traitement et à titre de trace.</li></ul>'

       . '<h2>Un seul cookie</h2><p>Le forum dépose un cookie, nommé « agora », qui sert à te garder connecté et à protéger les formulaires. Pas de publicité, pas de mesure d’audience, pas de traceur, aucune ressource chargée depuis un autre site.</p>'

       . '<h2>Qui d’autre y a accès</h2><ul>'
       . '<li><strong>L’hébergeur</strong>, qui stocke le site et achemine les courriels.</li>'
       . '<li><strong>Anthropic</strong>, pour la modération. Chaque soir, Claude relit les messages nouveaux : lui sont transmis le texte des messages et des billets, leur titre, les pseudos et l’état de modération, y compris pour les messages en attente ou masqués, ainsi que les images, présentations et passions à relire. Ne lui sont jamais transmis : ton adresse de courriel, ton mot de passe, ton adresse IP, tes messages privés. Anthropic est une société établie aux États-Unis ; la relecture passe par le compte Claude de l’administrateur' . (reglage('entrainement_coupe') === '1' ? ', réglé pour que ces échanges ne servent pas à entraîner les modèles' : ', aux conditions de ce service') . '.</li>'
       . '<li><strong>La justice</strong>, sur réquisition, comme la loi le prévoit.</li></ul>'

       . '<h2>Combien de temps</h2><ul>'
       . '<li>Ton compte, tes messages, tes billets, tes images et tes messages privés : tant que ton compte existe. Les notifications : quatre mois au plus.</li>'
       . '<li>À la suppression de ton compte : ton pseudo et ton adresse disparaissent du forum ; ton profil, tes passions, ta photo et tes abonnements sont effacés ; tes messages et tes billets restent, signés « Ancien membre », sauf si tu demandes leur retrait (avec tes images et tes messages privés). Une archive à accès restreint conserve ton pseudo un an et ton adresse cinq ans, durées fixées par le décret n° 2021-1362 du 20 octobre 2021, puis elle est effacée.</li>'
       . '<li>Journal technique : ' . $jours . ' jours.</li></ul>'

       . '<h2>Tes droits</h2><p>Tu peux consulter, corriger, récupérer ou faire effacer tes données, et t’opposer à leur traitement. Depuis « Mon compte » : changer ton adresse, télécharger toutes tes données, supprimer ton compte. Pour le reste, écris à l’éditeur. Si la réponse ne te satisfait pas, tu peux saisir la CNIL (cnil.fr).</p>'
       . '<h2>Sur quelles bases</h2><p>Le fonctionnement du forum que tu as rejoint (compte, messages), une obligation légale (journal technique, archive), et l’intérêt légitime de l’éditeur à tenir un lieu sûr (modération, lutte contre le spam).</p></article>';
    page_fin();
}
