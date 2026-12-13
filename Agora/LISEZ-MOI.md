# L'Agora : notice

Un forum de débat pour ton site, à côté des Récréations. Inscription ouverte, messages publiés tout de suite, et une ronde de modération chaque soir par Claude.

Le dossier `Jeux` contient maintenant deux répertoires : `Recreations` (le salon et ses jeux) et `Agora` (ce forum). La page d'entrée de `Jeux` propose les deux.

## 1. Mettre en ligne

1. Mets en ligne le dossier `Jeux` comme d'habitude. Le forum répondra à `https://a-n-t-o-i-n-e.fr/jeux/Agora/` (avec la majuscule : sur le serveur, `agora` et `Agora` sont deux adresses différentes).
2. Ouvre cette adresse. La page d'installation vérifie le serveur et te demande ton pseudo, ton adresse et un mot de passe. Fais-le tout de suite après l'envoi : tant que l'installation n'est pas faite, le premier venu pourrait la faire à ta place.
3. Tu arrives dans Administration > Outils. Lis la ligne « Données » : elle dit où la base a été créée (voir le point 4 ci-dessous).
4. Clique « M'envoyer un courriel d'essai » et vérifie qu'il arrive. S'il n'arrive pas, coupe la confirmation par courriel dans Réglages, sinon personne ne pourra activer son compte ; tu pourras activer les comptes à la main dans Membres.
5. Dans Réglages, relis la partie « Mentions légales » (hébergeur, contact).

Si le forum répond « 500 Internal Server Error », retire le fichier `.htaccess` du dossier `Agora` : le forum fonctionne sans lui.

## 2. Brancher la ronde du soir

La ronde est une tâche planifiée de ton compte Claude : chaque soir, une session s'ouvre, lit les messages nouveaux par une petite interface du forum et rend ses décisions. Trois choses à faire, une fois :

1. **Autoriser le domaine.** Sur claude.ai, dans un navigateur : Settings > Capabilities, ajoute `a-n-t-o-i-n-e.fr` aux domaines autorisés. Sans cela, les sessions de Claude ne peuvent pas joindre ton site (vérifié le 13 décembre 2026 : l'accès était refusé).
2. **Créer le jeton.** Administration > Accès de Claude > « Créer le jeton ». Il s'affiche une seule fois.
3. **Créer la tâche.** Donne le jeton à Claude en lui demandant de créer la tâche du soir : il utilisera le texte de `RONDE-DU-SOIR.md`. Tu peux aussi la créer toi-même avec ce texte.

Le compte « Claude » du forum a des droits limités : relire, annoter, masquer, mettre en pause 72 heures, te transmettre un doute. Il ne supprime rien, ne voit ni adresses ni mots de passe, et ne touche ni aux réglages ni à tes messages. Au-delà de 15 masquages dans une ronde, les suivants t'attendent dans la file au lieu d'être appliqués.

La page « Ronde », ouverte depuis Administration > Accès de Claude, montre exactement ce que Claude reçoit.

## 3. Entre deux rondes

- Un message pas encore relu est visible des membres connectés, avec la mention « pas encore relu ». Les visiteurs et les moteurs de recherche ne voient que les messages relus. Réglable.
- La liste de vigilance met en attente les messages qui contiennent un terme injurieux sans équivoque. Elle se modifie dans Réglages.
- « Signaler » t'écrit aussitôt. Deux membres qui signalent le même message le mettent en attente.
- Après un masquage pour haine, insulte, menace ou spam, les messages suivants du même auteur attendent la relecture, jusqu'à ce que tu le libères dans Membres.

Tu peux tout faire toi-même à tout moment : sous chaque message, « Modérer » ; dans Administration, la file d'attente.

## 4. Où sont les données

La base (comptes, messages, journal) est un fichier SQLite. L'installation la place hors du dossier du site quand le serveur le permet, dans un dossier `Agora-donnees` voisin de la racine web. Sinon elle va dans `Agora/donnees/`, protégé par un `.htaccess` et un nom de fichier imprévisible ; l'installation vérifie alors que ce dossier n'est pas lisible depuis le web et s'arrête s'il l'est.

- **Sauvegarde** : Administration > Outils > « Télécharger une sauvegarde ». Le fichier contient les adresses des membres : jamais dans un dépôt de code.
- **Mise à jour** : renvoie les fichiers du dossier `Agora` par-dessus les anciens. Ne supprime jamais, sur le serveur, `Agora/donnees/` ni `Agora-donnees`.
- **Git** : le forum est dans ton dépôt `Jeux`. Le `.gitignore` du dossier `Agora` écarte `donnees/`, `config.local.php` et les fichiers `.sqlite` : garde-le, et ne mets jamais le jeton de la ronde dans le dépôt.

## 5. Ce qui a été vérifié, et ce qui ne l'a pas été

Vérifié le 13 décembre 2026, sur un serveur PHP 8.3 local, par 146 contrôles automatiques : installation, inscription et confirmation, connexion, débats, visibilité selon qu'on est visiteur, membre ou auteur, filtre, signalements, ronde complète par jeton, garde-fous, contestations, administration, export et suppression de compte, journal technique. Les protections ont été éprouvées : balises et scripts dans un message, formulaire envoyé depuis un autre site, accès d'un membre à l'administration, injection SQL dans la recherche, faux jetons. L'affichage a été regardé dans Chrome, en largeur d'ordinateur et de téléphone.

Pas vérifié :

- **Ton hébergement.** Ni la version de PHP, ni la présence de SQLite, ni l'envoi des courriels chez OVH. La page d'installation contrôle les deux premiers.
- **SQLite sur un disque en réseau.** Les hébergements mutualisés stockent les fichiers sur un disque partagé, où SQLite peut répondre « database is locked » si plusieurs personnes écrivent au même instant. Le forum attend six secondes avant d'abandonner. Si l'erreur apparaît dans `erreurs.log`, dis-le : il faudra passer à MySQL.
- **PHP 7.4.** Le code évite ce qui exige PHP 8, mais n'a tourné que sous PHP 8.3.
- **La ronde par une vraie session planifiée.** Elle a été jouée par un script qui envoie les mêmes requêtes ; le jugement de Claude sur de vrais messages n'a pas été mesuré.
- **Un audit de sécurité** par quelqu'un d'autre que son auteur.

## 6. Points de droit à faire relire

Je ne suis pas juriste. Les textes des pages Mentions légales et Confidentialité sont des brouillons.

- **Mentions légales.** Un éditeur non professionnel peut ne publier que le nom et l'adresse de son hébergeur, s'il lui a donné son identité : article 1-1, II, de la loi du 21 juin 2004 (numérotation issue de la loi du 21 mai 2024). Cela cesse dès que le site rapporte de l'argent. Source : https://legal-site.fr/generateur-mentions-legales
- **Journal technique et archive.** Le décret n° 2021-1362 du 20 octobre 2021 demande aux hébergeurs de contenus de conserver de quoi identifier l'auteur d'un contenu : données de connexion un an, pseudonyme un an après la clôture du compte, adresse de courriel cinq ans. Le forum applique ces durées. Source : https://www.dalloz-actualite.fr/document/decr-n-2021-1362-20-oct-2021-jo-21-oct
- **Ta responsabilité.** Le responsable d'un site répond des messages qu'il laisse en ligne une fois qu'il en a connaissance, même si la modération est confiée à un tiers. D'où le courriel immédiat à chaque signalement. Source : https://cms.law/en/fra/legal-updates/diffamation-sur-internet-le-directeur-de-la-publication-reste-responsable-meme-si-le-service-de-moderation-est-externalise
- **Règlement européen sur les services numériques.** Il impose aux hébergeurs de contenus un moyen de signaler, une explication à l'auteur d'un message retiré et un point de contact. Le forum les fournit. Savoir s'il s'applique à un site personnel sans activité économique n'est pas tranché par le guide consulté. Source : https://concurrence.public.lu/dam-assets/fr/publications/documents-information/digital-services-act/guide-dsa-micro-et-petites-entreprises.pdf
- **Âge.** La loi votée en juillet 2026 pour interdire les réseaux sociaux aux moins de 15 ans a été censurée par le Conseil constitutionnel le 14 août 2026 ; un nouveau texte est annoncé. À surveiller : une obligation de vérifier l'âge changerait la donne pour un forum ouvert. Source : https://www.conseil-constitutionnel.fr/decision/2026/2026911DC.htm
- **Les messages des membres passent par ton compte Claude.** C'est écrit sur la page Confidentialité. Un compte personnel n'est pas couvert par un contrat de sous-traitance comme l'est l'interface payante d'Anthropic. Regarde dans les réglages de confidentialité de ton compte si tu acceptes que tes conversations servent à améliorer les modèles, puis coche ou non la case correspondante dans Réglages > La ronde de Claude : la page Confidentialité s'y accorde. Source : https://support.claude.com/en/articles/8325621-i-would-like-to-input-sensitive-data-into-my-chats-with-claude-who-can-view-my-conversations

## 7. Limites connues

- La ronde passe une fois par jour : entre deux passages, un propos haineux qui échappe au filtre reste visible des membres connectés jusqu'à ce que quelqu'un le signale ou que tu le masques.
- Claude peut se tromper, et un texte peut être écrit pour le tromper. C'est pour cela que ses droits sont limités et que tu tranches les contestations.
- Pas d'images, pas de messages privés, pas de notifications de réponse.
