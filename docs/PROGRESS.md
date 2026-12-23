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
