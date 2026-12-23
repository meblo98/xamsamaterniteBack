# Démarrage de l’équipe

## Cloner les dépôts

Placez les trois dépôts comme dossiers frères pour utiliser les liens de
documentation croisés :

```bash
mkdir sama_sante_ai
cd sama_sante_ai
git clone https://github.com/meblo98/xamsamaterniteBack.git
git clone https://github.com/meblo98/xamsamaterniteFront.git
git clone https://github.com/meblo98/xamsamaterniteAI.git
```

Le dépôt backend contient la documentation transversale dans `docs/`.

## Prérequis

- Backend : PHP 8.2 ou plus récent, Composer et SQLite pour le développement.
- Frontend : Node.js 20 recommandé et npm.
- Service IA : Python 3.12 et pip.
- Ollama uniquement si vous exécutez réellement le service IA en local.

Les ports Compose de développement sont limités à `127.0.0.1`, sauf le port
IA `8001`, utilisé par le Compose backend via `host.docker.internal` et protégé
par `AI_INTERNAL_TOKEN`.

Ne connectez pas un environnement local à une base ou un service contenant des
données réelles.

## Installer et configurer le backend

```bash
cd xamsamaterniteBack
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan jwt:secret
```

Configurez dans `.env` le chemin SQLite, `FRONTEND_URL`,
`CORS_ALLOWED_ORIGINS=http://localhost:5173`, `AI_URL` et `AI_TIMEOUT`. Générez
un `AI_INTERNAL_TOKEN` aléatoire et configurez la même valeur dans le service
IA. Utilisez un SMTP de développement fermé pour tester les invitations et
réinitialisations; ne dirigez pas les courriels vers de vraies personnes.

Sur cette base locale vierge seulement :

```bash
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

N’utilisez pas `migrate:fresh`, `migrate:refresh` ou des seeders sur une base
contenant des données à garder. Vérifiez toujours `DB_DATABASE` avant une
migration manuelle.

## Installer et démarrer le frontend

Dans un terminal séparé, depuis le dossier `sama_sante_ai` qui contient les
trois dépôts :

```bash
cd xamsamaterniteFront
npm ci
cp .env.example .env.local
```

Définissez `VITE_API_URL=http://127.0.0.1:8000/api` dans `.env.local`, puis :

```bash
npm run dev
```

Ouvrez `http://localhost:5173`. Axios ajoute le JWT à chaque requête; les
photos privées sont chargées comme blobs depuis l’API Laravel.

## Installer et démarrer le service IA

Dans un autre terminal, depuis le dossier `sama_sante_ai` :

```bash
cd xamsamaterniteAI
python3.12 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
```

Dans un terminal séparé, démarrez Ollama et téléchargez le modèle configuré.
Exportez dans le shell FastAPI un `AI_INTERNAL_TOKEN` identique à celui du
backend, `OLLAMA_URL=http://127.0.0.1:11434`, `OLLAMA_MODEL=llama3.2:1b`,
`OLLAMA_TIMEOUT_SECONDS=30` et `DOCUMENTS_PATH` pointant vers le corpus local.
Le corpus existant contient des documents de travail non validés; ne les
présentez pas comme des sources sanitaires approuvées.

```bash
uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload
```

Si Docker Compose est utilisé, les variables requises doivent être injectées
dans un `.env` local ignoré par Git. Les compose files backend et IA ont des
volumes persistants; ne les attachez pas à une base réelle pour des tests.

## Lancer les tests et vérifications

Depuis `sama_sante_ai`, dans le même terminal :

```bash
# Backend — SQLite éphémère
cd xamsamaterniteBack
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --do-not-cache-result
find app tests database/migrations -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php artisan route:list

# Frontend — sortie temporaire
cd ../xamsamaterniteFront
npm run build -- --outDir /tmp/samasante-front-build

# IA — tests standard Python, sans service Ollama réel
cd ../xamsamaterniteAI
PYTHONDONTWRITEBYTECODE=1 python3.12 -m unittest discover -s tests
PYTHONPYCACHEPREFIX=/tmp/samasante-ai-pycache python3.12 -m py_compile app/main.py app/rag.py
```

Le dépôt frontend n’a pas encore de suite unitaire dédiée. Le build Vite est
son contrôle automatisé disponible. Les audits de dépendances doivent être
relancés si les registres sont accessibles.

## Contribuer

1. Vérifier `git status` dans chacun des dépôts et conserver les changements
   déjà présents.
2. Créer une branche par dépôt, par exemple
   `security/profile-photo-access` ou `docs/team-onboarding`.
3. Garder une portée limitée et ajouter des tests synthétiques pour les
   contrôles de sécurité.
4. Exécuter les commandes de vérification du dépôt modifié et
   `git diff --check`.
5. Mettre à jour `docs/PROGRESS.md`, `docs/ROADMAP.md` et `docs/BACKLOG.md`
   lorsqu’un état ou une dépendance change.
6. Ouvrir une pull request vers la branche de travail convenue, avec résumé,
   risques, tests et captures sans données réelles. Demander une revue pour
   les autorisations, secrets ou changements de stockage.

Les décisions sanitaires restent à la référente ou aux professionnels
compétents. Les développeurs ne valident ni calendrier vaccinal, ni triage, ni
contenu de santé.
