# Sécurité backend — état de mise en œuvre

## Authentification et profil

Toutes les routes métier `/api` exigent `auth:api`; `POST /api/login` est
limité à cinq tentatives par minute. Le JWT n’accorde pas l’accès global aux
dossiers. `/api/user` et `/api/user-profile` renvoient le compte courant.
`POST /api/profil` valide chaque champ, n’accepte pas de changement de rôle ou
de rattachement, et exige l’ancien mot de passe pour le remplacer.

## Portées de données

- `PatientAccessService` porte les lectures et mutations par patiente,
  grossesses, enfants, vaccinations, accouchements, rendez-vous et consultations.
- Les enfants sont rattachés par accouchement/grossesse/patiente. Une patiente
  voit ses propres enfants; une sage-femme doit être affectée à la fois au
  dossier et à l’accouchement.
- Les vaccinations ne sont pas héritées implicitement des droits patient:
  seules la sage-femme du dossier et l’admin en lecture seule peuvent les lire.
  L’admin ne peut pas les modifier; patiente et badiène gox sont refusées.
- Une grossesse charge les rendez-vous pour son périmètre, mais n’embarque les
  consultations et conseils en relation que pour l’admin et la sage-femme.
- Les conseils et campagnes n’ont pas d’état/publication/audience dans le
  schéma. Ils sont internes à l’admin et aux auteur·rices de leur périmètre; la
  patiente n’y accède pas tant qu’une visibilité validée n’existe pas.
- Le modèle `Visite` ne possède pas de migration/table ni de règle de portée.
  `FEATURE_COMMUNITY_VISITS` est faux par défaut (404); si on l’active, les
  policies continuent de refuser l’accès (403). Aucune table n’a été inventée.
- Les politiques refusent les suppressions de ressources cliniques, personnel
  et structures, car le schéma cascade sur les dossiers et qu’aucun processus
  de correction/archivage n’est documenté.

Les listes et lectures filtrent avant chargement. Les identifiants hors
périmètre retournent 404; les actions de lecture seule retournent 403. Les
Form Requests ne valident que les champs modifiables et les identifiants de
filiation/ownership sont affectés côté serveur.

## Comptes, images et secrets

Les créations de sages-femmes sont admin-only; leur compte reste inactif
jusqu’à activation par invitation. La gestion badiène est limitée à la sage-
femme affectée; une sage-femme ne consulte que sa structure. Les réponses de
création patiente/badiène ne contiennent plus leur mot de passe. Le parcours
historique envoie encore un mot de passe temporaire pour ces deux rôles; une
invitation dédiée est nécessaire avant pilote.

Les nouvelles photos sont écrites sur le disque privé `profile-photos`, avec
validation image JPEG/PNG et taille maximale de 2 Mo. La route
`GET /api/users/{user}/photo` exige un JWT, applique la policy du profil lié,
refuse les chemins non canoniques, détecte le MIME réel et borne la taille à
2 Mo. Elle envoie `no-store, private` et `nosniff`. Le navigateur utilise
Axios avec le JWT, reçoit un blob et libère son URL à la fermeture de la vue.

Les nouvelles images de conseils/campagnes sont stockées sur le disque privé
Laravel, servies par des routes authentifiées et non cachées. Les anciens
fichiers déjà stockés sous `public/storage` peuvent rester lisibles via leurs
URLs; leur inventaire et déplacement non destructif restent à faire avant un
déploiement réel.

## Vérification sanitaire et P0 ouvert

La création d’un enfant appelle toujours le planificateur vaccinal historique
`EnfantService`, sans preuve de validation de ses vaccins, doses, âges ou dates.
`GrossesseService` planifie également des rendez-vous; ces règles doivent être
revues par la référente sanitaire. Les changements d’accès n’ont validé aucun
protocole médical.

Le P0 global reste ouvert tant que les décisions de schéma/accès Visite, la
publication des conseils/campagnes, l’accès patient aux vaccinations, les
fichiers publics historiques et les blocages de sources/triage ne sont pas
résolus.

Les tests Feature utilisent des données synthétiques et SQLite mémoire. Pour
vérifier un changement, exécuter la suite Laravel, `php -l` sur les fichiers
modifiés, `php artisan route:list` et `git diff --check`. Ne jamais intégrer de
`.env`, secrets ou données médicales réelles.

## Invitations, réinitialisation et JWT

Les sages-femmes créées par un admin sont inactives jusqu’à activation. Le lien
d’invitation contient 256 bits aléatoires; seule son empreinte SHA-256 est
stockée. L’invitation expire, se consomme une seule fois et peut être révoquée
par un admin. Les événements d’audit contiennent des identifiants de compte et
d’invitation, jamais le jeton ou le mot de passe.

Les routes `password/forgot` et `password/reset` utilisent le broker Laravel,
son stockage haché, l’expiration configurée et une réponse générique. Les
requêtes sont limitées en débit. Le changement de mot de passe incrémente
`auth_version`, qui invalide les JWT précédemment émis. L’interface efface le
JWT après un changement depuis le profil.

Un transport mail `log` est refusé pour les invitations; la demande de reset
reste générique et n’envoie pas de lien si ce transport est configuré. Utiliser
un transport mail configuré et qui ne journalise pas le contenu. Les tests
remplacent mail/notifications par des fakes.

## Fichiers publics

`security:inventory-public-files` calcule empreintes et catégories sans
modifier les fichiers. Les références DB sont lues uniquement avec
`--with-database`. `security:migrate-public-files --with-database` est un
dry-run; `--apply` copie vers le disque privé, contrôle SHA-256, regroupe les
doublons, met à jour les références profils/conseils/campagnes et archive les originaux
hors webroot. Un manifeste privé permet `--restore=<batch>`. La commande ne
supprime aucun contenu. Aucun `--apply` ni lecture de base locale n’a été
effectué pendant cette intervention.

L’inventaire public sans base a listé sept fichiers, dont des médias de conseil
et de profil. Leurs références DB n’ont pas été consultées et aucun fichier
n’a été déplacé. La livraison authentifiée des photos existe maintenant; les
chemins historiques restent publics jusqu’à l’examen des références et
l’application autorisée de la migration. Les liens publics conseil/campagne
ont la même condition.

## CORS et service IA

`config/cors.php` limite les origines à `CORS_ALLOWED_ORIGINS`, n’accepte pas
les cookies cross-origin et expose seulement les en-têtes nécessaires. Le
backend borne le timeout IA à 60 secondes, transmet seulement le message, la
langue, le consentement et jusqu’aux huit échanges récents; `conversation_id`
n’est pas transmis. FastAPI a un timeout Ollama configurable et ne journalise
pas le corps des conversations.

Le service worker ne met pas en cache les réponses API. Le consentement au
traitement IA reste distinct de la conservation locale. Des appels console
frontend qui pouvaient exposer des objets Axios ou des données de dossiers ont
été retirés.
