# SamaSanté API

API Laravel 11 de la plateforme SamaSanté. Elle gère les utilisateurs, les rôles,
les patientes, les grossesses, les consultations, les rendez-vous, les
vaccinations, les campagnes, les conseils et le relais vers le service
`xamsamaterniteAI`.

## Stack

- PHP 8.2+
- Laravel 11
- JWT (`php-open-source-saver/jwt-auth`)
- Sanctum et Spatie Permission
- SQLite par défaut, MySQL/MariaDB possible
- Swagger/L5-Swagger
- Twilio pour les notifications
- Pusher pour la diffusion temps réel

## Installation locale

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Le fichier `.env.example` utilise SQLite. Créez le fichier de base :

```bash
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

Démarrez le serveur :

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

L'API est disponible sur `http://127.0.0.1:8000/api`.

## Configuration

Variables principales dans `.env` :

| Variable | Description |
| --- | --- |
| `APP_URL` | URL publique de l'application |
| `DB_CONNECTION` | Moteur de base (`sqlite`, `mysql`, etc.) |
| `DB_DATABASE` | Chemin SQLite ou nom de la base |
| `JWT_SECRET` | Clé JWT générée avec `php artisan jwt:secret` |
| `AI_URL` | URL du service IA, défaut `http://127.0.0.1:8001` |
| `AI_INTERNAL_TOKEN` | Jeton partagé avec le service IA |
| `AI_TIMEOUT` | Timeout HTTP vers l'IA, défaut 30 secondes |
| `TWILIO_*` | Identifiants Twilio facultatifs |

Pour MySQL/MariaDB, configurez `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME` et `DB_PASSWORD`, puis lancez les migrations.

## Assistant IA

L'endpoint `POST /api/ai/chat` transmet la requête au service FastAPI. Il valide
la langue, le consentement, la longueur du message et l'historique, puis ajoute
le header interne `X-AI-TOKEN`.

```json
{
  "message": "Comment prévenir le paludisme ?",
  "language": "fr",
  "conversation_id": "uuid-optionnel",
  "consent": true,
  "history": []
}
```

Le service IA doit être démarré et `AI_URL`/`AI_INTERNAL_TOKEN` doivent
correspondre à sa configuration. Une indisponibilité retourne HTTP 503 ; une
réponse IA invalide retourne HTTP 502.

## Principales routes

Toutes les routes ci-dessous sont préfixées par `/api`.

| Route | Fonction |
| --- | --- |
| `POST /login` | Authentification JWT |
| `POST /logout` | Invalidation du jeton |
| `POST /ai/chat` | Relais vers le service IA |
| `/sages-femmes` | Gestion des sages-femmes |
| `/patientes`, `/grossesses` | Gestion des patientes et grossesses |
| `/consultations`, `/rv` | Consultations et rendez-vous |
| `/badiene-gox` | Gestion des badiène gox |
| `/campagnes`, `/conseils` | Campagnes et conseils |
| `/vaccinations`, `/enfants` | Vaccinations et enfants |
| `/accouchements` | Accouchements |
| `/structure` | Structures de santé |

Toutes les routes API sauf `POST /login` exigent un JWT valide via `auth:api`.
Les ressources utilisent les verbes HTTP standards (`GET`, `POST`, `PUT`,
`PATCH`, `DELETE`). Les autorisations par rôle et par dossier restent à
compléter avant un usage avec de vraies données.

## Tests

```bash
php artisan test
```

La configuration PHPUnit se trouve dans `phpunit.xml`.

## Documentation Swagger

Les annotations Swagger sont présentes dans les contrôleurs. Pour régénérer la
documentation :

```bash
php artisan l5-swagger:generate
```

## Docker

Le `Dockerfile` expose le port 8181. Le démarrage ne lance ni migration, ni
seed, ni génération de clés. Configurez `APP_KEY`, `JWT_SECRET`,
`AI_INTERNAL_TOKEN` et `DB_PASSWORD` dans l'environnement Compose. La première
migration doit être lancée explicitement après vérification de la base, avec
`php artisan migrate --force` depuis le conteneur si nécessaire. N'utilisez pas
`migrate:fresh` ni `migrate:refresh` sur une base contenant des données à
conserver.

## Structure

```text
app/
  Http/Controllers/   Contrôleurs API
  Models/             Modèles Eloquent
  Services/           Services applicatifs
database/
  migrations/         Schéma de la base
  seeders/            Jeux de données
routes/api.php        Routes de l'API
config/ai.php         Configuration du relais IA
tests/                Tests unitaires et fonctionnels
```
