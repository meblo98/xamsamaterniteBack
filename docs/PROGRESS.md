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

### Restent à faire

- Étendre les portées aux enfants, vaccinations, accouchements, consultations,
  visites, rendez-vous, conseils et campagnes.
- Revoir les fonctions destructives et le droit de création admin avant
  d’élargir la matrice.
- Traiter les autres P0 documentaires et sanitaires avant la phase 1.
