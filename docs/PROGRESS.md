# Progression

## 2026-12-22 — phase 0 : audit et stabilisation

### Réalisé

- Inspecté les trois dépôts locaux et les révisions initiales `499a755`,
  `fbe4748` et `d821f97`.
- Audité modèles, migrations, routes, authentification, client frontend,
  assistant, retrieval, documents de test, Compose, dépendances et tests.
- Créé `AUDIT.md` et `ROADMAP.md`; classé les constats P0/P1/P2.
- Retiré les marqueurs de conflit Compose et supprimé les opérations
  destructrices et la régénération de clés au démarrage Laravel.
- Exclu les fichiers `.env` de l’image backend; rendu les clés et le token
  nécessaires à Compose explicites.
- Protégé les routes API par JWT, corrigé la lecture dynamique du token
  frontend et ajouté une vérification d’accès anonyme.
- Retiré le cache des réponses API du service worker.
- Ajouté la suppression du cache API legacy lors du prochain démarrage du frontend.
- Séparé consentement au traitement IA et conservation facultative de
  l’historique local.
- Retiré les numéros d’urgence non vérifiés du prompt et de la réponse IA;
  retiré les mappings vocaux locaux vers le français.
- Ajouté les trois fichiers `AGENTS.md` spécifiques aux dépôts.

### Vérifications

- Laravel : 4 tests, 10 assertions, succès, avec 4 dépréciations; cache PHPUnit
  non inscriptible dans l’environnement.
- Frontend : build Vite réussi sous `/tmp`; avertissement de chunk >500 kB.
- Compose backend et AI : configurations valides avec variables de test.
- Python : compilation syntaxique réussie.
- Aucun test Python existant trouvé.

### Restent bloquants

- Permissions Laravel par rôle et périmètre dossier.
- Approbation/traçabilité sanitaire des documents utilisés par le RAG.
- Validation clinique des règles d’urgence et référentiel de coordonnées.
- Configuration d’un token interne fort dans l’environnement local (la valeur
  de démonstration n’a pas été exposée ni modifiée).
- Régénération de `xamsamaterniteFront/dist` avant un déploiement qui sert les
  artefacts suivis directement.

La phase 1 ne doit pas démarrer avant résolution et validation des P0 ouverts.

## 2026-12-22 — continuation : autorisation patient/grossesse

### Réalisé

- Ajouté la matrice et les policies pour les routes patientes, groupes badiène
  gox et grossesses.
- Filtré les lectures par dossier avant chargement : admin global, sage-femme
  affectée, badiène gox affectée, patiente propriétaire.
- Limité les mutations aux administrateurs et sages-femmes affectées; les
  patientes et badiènes gox ont un accès en lecture seule.
- Empêché la consultation d’un groupe badiène hors affectation et le transfert
  d’une patiente vers une badiène rattachée à une autre sage-femme.
- Remplacé les données brutes d’update patient/grossesse par des champs validés.
- Refusé la suppression de grossesse, qui n’a pas de règle métier autorisée.
- Ajouté 5 tests fonctionnels avec données synthétiques.

### Vérifications

- `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --do-not-cache-result`
  : 10 tests sans échec, 44 assertions; 9 tests sont marqués dépréciés par les
  dépendances/configurations existantes.
- `php -l` sur le fournisseur, contrôleur de base, service, policies, requêtes,
  contrôleurs et tests : aucune erreur.
- `git diff --check` : aucune erreur d’espacement.

### Restait à faire à la clôture du 22 décembre

- Étendre les portées aux enfants, vaccinations, accouchements, consultations,
  visites, rendez-vous, conseils et campagnes.
- Revoir les fonctions destructives et le droit de création admin avant
  d’élargir la matrice.
- Traiter les autres P0 documentaires et sanitaires avant la phase 1.

## 2026-12-23 — P0 autorisations : lots B à D et comptes

### Réalisé

- Lot B : restreint les accouchements et consultations par grossesse, patiente
  et sage-femme affectée. Les consultations ne sont plus chargées dans les
  relations grossesse visibles par une patiente. Les visites renvoient 403
  pour tous, faute de migration/table et de règle d’appartenance.
- Lot C : filtré les rendez-vous par grossesse accessible; la patiente ne voit
  que ses dates, la sage-femme affectée peut gérer dans son périmètre, et les
  identifiants parentaux ne peuvent pas être réaffectés.
- Lot D : rendu conseils et campagnes internes en l’absence de modèle de
  publication/audience. Les images nouvelles sont privées, servies derrière
  l’authentification; le SVG a été retiré des formats acceptés. Les fichiers
  historiques sous `public/storage` restent à inventorier.
- Étendu l’audit aux profils, badiène gox, sages-femmes et structures. Les
  changements de rôle/rattachement via profil sont rejetés, les routes de
  gestion sont restreintes, et les suppressions sensibles sont refusées.
- Vérifié les routes secondaires et relations imbriquées. Aucune route de
  notifications, permissions, export ou contrôleur administratif distinct
  n’est déclarée dans `routes/api.php`; les routes IA restent authentifiées
  par leur garde dédiée dans le dépôt IA.

### Vérifications

- Suite complète `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
  --do-not-cache-result` : 28 tests marqués dépréciés, 1 test passé, 277
  assertions, aucun échec (durée 1,41 s). Les dépréciations viennent des
  dépendances/configurations de test, notamment l’accès à
  `PDO::MYSQL_ATTR_SSL_CA` et les paramètres implicitement nullables dans
  `voku/portable-ascii`.
- `php -l` sur tous les fichiers PHP modifiés : aucune erreur.
- `php artisan route:list` : succès, 114 routes au total (108 routes de
  l’application et 6 routes vendor).
- `git diff --check` : aucune erreur.

### Blocages restant ouverts

- Les droits patient/badiène sur vaccinations et contenus communautaires, les
  droits de modification admin sur les données cliniques et le schéma Visite
  nécessitent une décision métier documentée.
- Les calendriers de vaccination et de rendez-vous n’ont pas de validation
  sanitaire traçable. Le corpus RAG, les règles de triage et les coordonnées
  d’urgence restent également non validés.
- Les images conseil/campagne déjà exposées sous `public/storage` doivent être
  migrées de façon non destructive avant un déploiement réel.
- Le P0 n’est pas déclaré terminé; aucune phase suivante n’a commencé.

## 2026-12-23 — P0 autorisation : lot A enfants/vaccinations

### Réalisé

- Ajouté `accessibleChildren`, `accessibleDeliveries` et
  `accessibleVaccinations` à `PatientAccessService`, avec filtrage par
  grossesse, patiente, accouchement et sage-femme avant chargement.
- Enfant : la mère ne voit que les enfants reliés à son dossier; la sage-femme
  doit être affectée au dossier et à l’accouchement. La badiène gox n’a pas
  d’accès enfant faute de règle explicite.
- Vaccination : lecture admin en lecture seule et sage-femme dans son
  périmètre; la patiente et la badiène gox sont refusées en attendant une
  décision clinique documentée.
- Validé les créations et modifications par rôle et portée; les updates ne
  peuvent pas modifier les filiations, date de naissance ou `enfant_id`.
- Refusé la suppression des enfants et vaccinations. Refusé la modification
  admin tant que la permission métier n’est pas définie.
- Ajouté les tests Feature enfants/vaccinations couvrant authentification,
  accès horizontal, rôle lecture seule, routes imbriquées, réaffectation et
  suppression.

### Vérifications

- Suite ciblée `ChildAndVaccinationAuthorizationTest` : 6 tests, 62 assertions,
  aucune défaillance; les tests portent les dépréciations globales décrites
  plus bas.
- `php -l` sur les fichiers PHP du lot A : aucune erreur de syntaxe.
- `git diff --check` : aucune erreur.

### Blocages restant ouverts

- `EnfantService::planifierVaccinations` continue de créer son ancien
  calendrier. La liste, les âges, les doses et les dates n’ont pas de preuve de
  validation sanitaire; la référente doit revoir ce plan avant tout usage
  clinique.
- Les règles métier d’accès vaccination de la patiente, de la badiène gox et
  d’écriture par l’admin ne sont pas documentées; l’accès reste refusé.
- Lots B à D d’autorisation et P0 documentaires/triage encore ouverts.

## 2026-12-23 — finalisation préparatoire du P0 technique

### Réalisé sur `security/p0-finalization` (trois dépôts locaux)

- Ajouté l’activation des comptes sage-femme par invitation administrateur :
  jeton aléatoire à usage unique, empreinte SHA-256 en base, expiration,
  révocation et événements d’audit sans jeton ni mot de passe. Le compte reste
  inactif avant activation.
- Ajouté demande et exécution de réinitialisation avec le broker Laravel,
  réponse générique contre l’énumération, limitation de débit, expiration et
  invalidation des anciens JWT par `auth_version`. Le frontend fournit les
  écrans activation, demande et réinitialisation; le changement depuis le
  profil déconnecte la session courante.
- Configuré CORS par origine explicite, sans cookies cross-origin. Les appels
  au service IA bornent l’historique à huit échanges et ne transmettent pas
  `conversation_id`; les deux couches bornent les délais d’attente.
- Retiré les appels console susceptibles d’exposer des erreurs Axios contenant
  des en-têtes ou données de requête.
- Ajouté l’inventaire public en lecture seule, qui signale les fichiers
  non référencés et les références DB sans fichier lorsque l’option DB est
  explicitement demandée. Préparé une migration réversible vers stockage privé
  avec SHA-256, dédoublonnage, manifeste, archive hors webroot, restauration des
  batches terminés/interrompus et aucune suppression automatique.
- Gardé Visite désactivé par défaut; les routes répondent 404 avec le drapeau
  désactivé et les policies refusent toujours l’accès si le drapeau est activé.
- Ajouté des propositions métier et des gabarits de validation sanitaire.
  Vaccinations, triage, rendez-vous, sources et évaluations demeurent en statut
  `pending`; aucun seuil ou calendrier n’a été créé.

### Vérifications exécutées

- Suite Laravel SQLite mémoire : 38 tests, 350 assertions, aucun échec; 37
  tests signalent les dépréciations PHP/dépendances observées localement.
- `php -l` sur les fichiers PHP applicatifs, tests et migrations : aucune
  erreur; `php artisan route:list` : 119 routes; `git diff --check` : succès.
- Build Vue/Vite en sortie temporaire : succès. Le bundle principal reste
  supérieur au seuil d’avertissement Vite de 500 kB.
- Pytest : 2 tests passés; compilation Python 3.12 : succès.
- Inventaire réel par défaut : 7 fichiers publics; aucune base lue et aucune
  donnée déplacée. Les tests de migration utilisent seulement des médias et
  enregistrements synthétiques, y compris un batch interrompu.
- `composer audit` et `npm audit` n’ont pas pu contacter leurs registres
  (résolution DNS indisponible); `pip-audit` n’est pas installé. La vérification
  des vulnérabilités de dépendances reste donc bloquée.

### Blocages à la clôture

- Les images historiques conseil et profil sont toujours sous `public/storage`.
  Aucune lecture DB ni migration réelle n’a été autorisée; les photos de profil
  attendent en plus une livraison authentifiée côté frontend.
- Les patientes et Badiène Gox gardent les restrictions existantes sur les
  vaccinations et contenus; les permissions d’écriture clinique admin,
  publications/audiences, conservation et visites attendent les décisions
  métier correspondantes.
- Les comptes patients/Badiène Gox utilisent encore le parcours historique
  d’envoi de mot de passe temporaire. Une invitation dédiée reste à concevoir
  avant pilote.
- Le secret JWT et le token interne de déploiement n’ont pas été inspectés ni
  remplacés. CORS, URLs, mail sortant et stockage doivent être configurés dans
  l’environnement cible sans exposer de secret.
- Les protocoles, sources, triage, vaccinations, coordonnées et corpus IA
  restent sans validation sanitaire traçable. Le P0 global reste ouvert; le
  RAG n’a pas été implémenté.

## 2026-12-23 — stabilisation minimale et préparation collaborative

### Réalisé

- Les nouvelles photos de profil sont enregistrées sur un disque privé et
  récupérées par une route JWT avec contrôle propriétaire/admin ou policy du
  dossier lié. Les chemins non sûrs, contenus dont le MIME réel n’est pas
  JPEG/PNG et fichiers hors limite sont refusés. Le frontend charge les
  photos en blob authentifié et libère les URL temporaires.
- Étendu l’inventaire et la migration réversible aux références de profils.
  Les tests utilisent des fichiers synthétiques; aucune base réelle n’a été
  lue et aucun média réel n’a été déplacé.
- Complété les consignes de clone, installation, démarrage, tests et PR, ainsi
  que l’architecture, les risques, le backlog et les règles de contribution.
  Ajouté les exclusions `.env*` et Docker manquantes côté frontend/IA, un
  `.env.example` frontend sans secret et `npm ci` dans le Dockerfile frontend.
  Les ports Compose Laravel, MariaDB, Vue et Ollama sont limités à loopback;
  le serveur Vite local écoute sur loopback. Le port IA reste publié pour le
  lien Compose backend existant.
- Vérifié les chemins d’authentification, de reset, d’invitation déjà présents,
  les limites du relais IA, le consentement FastAPI, ses bornes de taille et
  de délai, et l’absence de journalisation du corps de conversation. Aucune
  règle sanitaire ou nouvelle fonctionnalité métier n’a été activée.

### Vérifications exécutées

- Laravel SQLite mémoire : 42 tests, 386 assertions, aucun échec; 41 tests
  signalent les dépréciations PHP/dépendances existantes.
- `php -l` sur `app`, `tests` et `database/migrations` : aucune erreur;
  `php artisan route:list` : 120 routes.
- Build Vue/Vite dans `/tmp` : succès; le chunk principal est de 771,43 kB,
  au-dessus de l’avertissement Vite de 500 kB.
- Compose backend, frontend et IA : configurations valides avec des valeurs
  synthétiques. Le Compose frontend signale encore que son champ `version` est
  obsolète.
- Le test Python a été découvert, mais ne peut pas être importé dans
  l’environnement présent : `httpx` manque pour Python 3.12. La compilation
  syntaxique séparée de `app/main.py`, `app/rag.py` et `tests/test_main.py` a
  réussi.
- Le contrôle de motifs de secrets dans les fichiers suivis n’a trouvé aucun
  fichier correspondant; les valeurs des fichiers `.env` n’ont pas été lues.
- `composer audit` et `npm audit` restent bloqués par la résolution DNS;
  `pip-audit` n’est pas installé. Aucun avis de dépendance n’a pu être
  confirmé ou exclu.

### Blocages restant ouverts

- Les anciens fichiers de profil, conseil et campagne sous `public/storage`
  restent publics jusqu’à inventaire autorisé des références DB, revue des
  politiques puis migration contrôlée avec sauvegarde et test de restauration.
- L’environnement courant ne dispose pas de `httpx`; installer les
  dépendances du dépôt IA dans un environnement Python isolé avant de relancer
  `python3.12 -m unittest discover -s tests`.
- Les vulnérabilités des dépendances restent non vérifiées faute d’accès aux
  registres et d’outil `pip-audit`.
- Les validations sanitaires, décisions d’accès métier, configuration de
  secrets et conditions pilote décrites dans les sections précédentes restent
  ouvertes. Les trois dépôts restent modifiés localement sur
  `security/p0-finalization`; aucun commit, push ou merge n’a été effectué.
