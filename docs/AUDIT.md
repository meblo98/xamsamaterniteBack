# Audit phase 0 — SamaSanté AI

**Date :** 22 décembre 2026
**Périmètre :** instantanés locaux des trois dépôts, sans accès à une base de
production ni déploiement. L’audit distingue les faits constatés des risques
qui demandent une revue métier ou sanitaire.

## Dépôts et socle constaté

| Dépôt | Révision initiale | Fonctionnalités observées | Versions verrouillées ou déclarées |
| --- | --- | --- | --- |
| `xamsamaterniteBack` | `499a755` | API Laravel, JWT, Spatie Permission, dossiers patientes/enfants, consultations, rendez-vous, vaccinations, campagnes, conseils et relais IA | PHP `^8.2`, Laravel `11.23.5`, JWT Auth `2.7.1`, Spatie Permission `6.9.0`, Sanctum `4.0.2` |
| `xamsamaterniteFront` | `fbe4748` | Vue 3, vues admin/sage-femme/patiente/badiène gox, routeur, services Axios, assistant et PWA | Vue `3.5.12`, Vite `5.4.10`, Axios `1.7.7`, Vue Router `4.4.5` |
| `xamsamaterniteAI` | `d821f97` | FastAPI, contrôle de jeton interne, règles d’urgence par expressions régulières, recherche locale de textes puis génération Ollama | FastAPI `0.115.6`, HTTPX `0.28.1`, Uvicorn `0.34.0`; Ollama utilise le tag mutable `latest` dans Compose |

Le backend contient 19 modèles et 23 migrations. Il a une authentification JWT
et Sanctum, mais aucun modèle de gestion/validation documentaire ni aucune
politique complète d’autorisation par rôle et par dossier. Le frontend stocke
le JWT et, avec consentement facultatif, l’historique dans `localStorage`. Le
service IA n’enregistre pas les conversations. Il indexe directement les
fichiers `.md` et `.txt` du répertoire configuré.

## Constats P0 — bloquants avant toute utilisation avec de vraies patientes

| ID | Constat et preuve | État après stabilisation |
| --- | --- | --- |
| P0-01 | Le Compose backend contenait des marqueurs de conflit; son Dockerfile exécutait `migrate:refresh`, `db:seed` et régénérait les clés à chaque démarrage. | **Corrigé.** Compose est valide. Le démarrage lance seulement Laravel; migrations, seed et clés ne sont plus modifiés au démarrage. `.dockerignore` exclut les fichiers `.env` du contexte/image. |
| P0-02 | Les routes de dossiers et plusieurs routes de compte étaient accessibles sans authentification; seul `badiene-gox` avait `auth:api`, et `/user` utilisait Sanctum alors que le client émet un JWT. | **Corrigé pour l’authentification.** Toutes les routes API sauf `POST /login` exigent `auth:api`; le login a désormais une limite de débit. Les contrôles de rôle et de portée restent suivis sous P0-08. |
| P0-03 | Le service worker avait une stratégie `NetworkFirst` qui pouvait mettre en cache toutes les réponses `/api`, y compris des données de santé. | **Corrigé dans les sources.** Seules les ressources statiques sont précachées; les réponses API ne le sont plus. Au démarrage, le frontend supprime aussi l’ancien cache `api-cache`. |
| P0-04 | Une case présentée comme conservation locale était obligatoire pour envoyer une requête à l’IA. | **Corrigé.** L’accord au traitement IA et l’enregistrement local facultatif sont deux choix distincts. Décocher la conservation supprime l’historique local sauvegardé. |
| P0-05 | Le token interne avait une valeur de démonstration connue dans les exemples et Compose. | **Corrigé avec échec fermé.** Les exemples sont vides, Compose exige une variable explicite et FastAPI rejette les valeurs de démonstration courantes. Le `.env` backend local contenait encore une valeur de démonstration au moment de l’audit; elle n’a pas été affichée ni modifiée. Le service refusera les appels tant qu’un vrai jeton n’y sera pas configuré. |
| P0-06 | Les règles d’urgence ne couvrent qu’un petit nombre de formulations en français. Une absence de correspondance ne garantit pas l’absence de danger. Les coordonnées téléphoniques écrites dans le prompt et la réponse n’étaient reliées à aucun référentiel vérifié. | **Partiel, bloquant.** Les numéros non vérifiés ont été retirés. Les règles restent insuffisantes et doivent être validées par des professionnels; aucune adresse ou coordination d’urgence vérifiée n’est présente. |
| P0-07 | `documents/validated` contient des textes de démonstration sans URL, organisation, date ni validation traçable. Le retriever les charge quand même. Le nom du répertoire ne constitue pas une preuve d’approbation. | **Ouvert, bloquant.** Le pipeline d’approbation demandé n’existe pas. Il faut établir une validation sanitaire et une règle d’exclusion avant de présenter les réponses comme sourcées. Aucun document ni référence n’a été inventé ou promu pendant cette intervention. |
| P0-08 | Les routes étaient authentifiées sans vérification systématique du rôle, de la portée ou des données chargées en relation. | **Partiellement corrigé, P0 encore ouvert.** Policies et tests couvrent patientes, badiène gox, grossesses, enfants, vaccinations, accouchements, consultations, rendez-vous, conseils, campagnes, comptes sages-femmes et structures. Les routes secondaires et relations imbriquées grossesse sont filtrées. Visites échoue fermé, car son modèle n’a pas de migration/table. La visibilité de contenu, plusieurs accès cliniques et les fichiers publics historiques restent sans règle validée. |
| P0-09 | Le dossier `xamsamaterniteFront/dist` contient un service worker généré qui embarque encore l’ancienne règle de cache `/api`. Le build final de cette intervention a été écrit dans `/tmp` pour ne pas écraser les artefacts suivis. | **Ouvert avant déploiement statique.** Régénérer `dist` avec `VITE_API_URL` défini, puis vérifier le nouveau `sw.js` avant de servir ces artefacts. Le Dockerfile frontend construit déjà une sortie à partir des sources. |

## Constats P1 — à traiter avant un pilote encadré

- Le RAG est un recouvrement lexical par mots distincts. Il ne segmente pas en
  chunks, ne fait ni embeddings ni BM25, ne filtre pas sur un statut, une langue
  ou une catégorie et ne détecte pas les contradictions. Le score ne constitue
  pas un seuil médical. Les sources retournées sont des noms de fichiers.
- FastAPI peut appeler Ollama même sans document récupéré. Il n’impose donc pas
  l’abstention faute de preuves, ne vérifie pas l’existence des références
  produites et n’isole pas le prompt utilisateur du contexte documentaire.
  `SYSTEM_PROMPT` est codé en dur. PDF et DOCX ne sont pas pris en charge.
- `POST /api/ai/chat` renvoie `answer`, `urgency`, `sources` et `disclaimer`,
  sans `message_id`, `safety_level`, `requires_medical_attention` ni questions
  proposées. Les conversations ne sont pas persistées côté serveur; les
  signalements et évaluations n’existent pas.
- La saisie vocale de plusieurs langues locales utilisait le tag français.
  Cette configuration trompeuse a été retirée. Le français et le tag `wo-SN`
  sont tentés; la prise en charge réelle dépend du navigateur et n’a pas été
  validée. La synthèse vocale est limitée au français. Le consentement distinct
  au traitement vocal par le navigateur reste à concevoir.
- Le frontend conserve le JWT dans `localStorage`; le risque d’exposition en
  cas de XSS reste à traiter. L’URL API est désormais configurable par
  `VITE_API_URL`; le fallback local reste prévu pour le développement.
- Policies et portées couvrent patientes, grossesses, santé infantile,
  accouchements, consultations, rendez-vous, conseils, campagnes, badiène gox,
  sages-femmes et structures. Le schéma Visite manque et ses routes sont
  fermées; les règles métier et contenus non modélisés restent à valider.
- **Corrigé côté sources (23 décembre 2026).** `POST /login` est limité à cinq
  tentatives par minute. Le profil valide ses champs autorisés, ignore rôle et
  rattachement et exige l’ancien mot de passe pour le remplacer.
- Il existe des tests Laravel, mais aucun test AI ni script de test frontend.
  Aucun workflow GitHub Actions n’a été identifié dans les trois instantanés.
  Les tests Laravel passent avec des dépréciations dans l’environnement local.
- Le endpoint FastAPI `/health` confirme que le processus répond, pas que le
  modèle Ollama ou le corpus sont disponibles.

## Constats P2 — qualité et maintenance

- Les versions sont déclarées/verrouillées, mais la maintenance de Laravel 11,
  Vue 3/Vite 5 et des dépendances Python devra être planifiée et vérifiée avant
  chaque déploiement. Le tag `ollama/ollama:latest` rend les builds variables.
- Le build frontend réussit, mais le bundle principal dépasse 500 kB minifiés;
  du découpage de code est à prévoir.
- Le fichier OpenAPI Laravel existe (42 chemins observés, schéma Bearer), mais
  doit être régénéré et comparé aux routes protégées après les prochaines
  évolutions. FastAPI expose sa documentation OpenAPI générée automatiquement.
- Pas de stockage vectoriel, d’évaluation reproductible ni de corpus de
  questions médicales validées n’a été trouvé. Aucun test généré ne remplacerait
  une revue clinique.

## Docker, données et tests observés

- Le Dockerfile backend ne lance désormais ni migration ni seed. Compose exige
  les clés et mots de passe; ces valeurs doivent être injectées sans être
  commitées. `php artisan migrate --force` doit être une opération explicite
  après vérification de la base ciblée.
- Les 23 migrations existantes couvrent les données métier historiques. Aucune
  migration destructive n’a été ajoutée.
- Les textes du dossier IA sont explicitement décrits dans leur README et dans
  leur contenu comme des supports de test à valider avant production.
- Aucun `.env` n’est suivi par Git. Le `.env` backend local est ignoré par Git;
  il est maintenant aussi exclu de l’image Docker.
- Le build de vérification n’a pas remplacé les fichiers `dist` suivis; il faut
  régénérer ces artefacts avant un déploiement qui les sert directement.

## Vérifications exécutées

| Vérification | Résultat réel |
| --- | --- |
| `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --do-not-cache-result` | Succès sans échec : 10 tests, 44 assertions; 9 tests marqués dépréciés par l’environnement/dépendances. |
| `npm run build -- --outDir /tmp/samasante-front-audit-build` | Succès; avertissement Vite sur un chunk minifié de plus de 500 kB. La sortie a été écrite sous `/tmp`, pas dans `dist/`. |
| `docker compose config -q` (backend, variables de test) | Succès. |
| `docker compose config -q` (AI, variable de test) | Succès. |
| `PYTHONPYCACHEPREFIX=/tmp/samasante-ai-pycache python3 -m py_compile app/main.py app/rag.py` | Succès. |
| Inventaire de tests Python | Aucun fichier de test trouvé dans le dépôt AI. |

Les vérifications n’ont pas lancé de conteneur, appelé Ollama, utilisé de vraie
base ni évalué la qualité médicale des réponses.

## Mise à jour P0 autorisations — 23 décembre 2026

- Lot A enfants/vaccinations : filtres via accouchement/grossesse/patiente,
  policies, champs de mutation restreints et suppressions refusées.
- Lot B accouchements/consultations : portée par grossesse, patiente et
  sage-femme; lecture patient limitée à son accouchement. Les consultations ne
  sont pas renvoyées par les relations grossesse à la patiente.
- Lot C rendez-vous : portée grossesse/patiente; une patiente consulte ses
  propres dates mais ne reçoit pas la consultation liée.
- Lot D conseils/campagnes : accès interne admin/auteur·rice; pas de contenu
  patient tant que la publication n’est pas modélisée et validée. Les nouvelles
  images sont privées; les anciennes images sous `public/storage` restent à
  inventorier et déplacer avant un déploiement réel.
- Le modèle Visite n’a aucune migration/table; ses routes renvoient 403 pour
  tous. Une décision sur le schéma et la portée est requise.
- Les routes de comptes/structures ont été restreintes; les suppressions
  sensibles sont refusées et les API ne renvoient plus les mots de passe
  générés pour les comptes patients/badiène.
- L’audit de `routes/api.php` n’a trouvé aucune route d’export, de notification,
  de gestion des permissions ou de contrôleur administratif autonome. Les
  routes IA sont protégées par la garde interne du dépôt AI; aucune ouverture
  réseau publique n’a été vérifiée dans cette intervention.
- Les dépréciations PHPUnit restent dans les dépendances/environnement; aucune
  mise à jour globale n’a été faite.
- Vérification complète après les changements : 28 tests dépréciés, 1 test
  passé, 277 assertions et aucun échec; `php artisan route:list` affiche 114
  routes au total (108 applicatives, 6 vendor); `php -l` et `git diff --check`
  réussissent.
