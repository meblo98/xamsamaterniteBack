# Architecture SamaSanté AI

## Dépôts

| Dépôt | Rôle |
| --- | --- |
| `xamsamaterniteFront` | Interface Vue 3, navigation par rôle, client Axios et interface de l’assistant. |
| `xamsamaterniteBack` | API Laravel, authentification JWT, autorisations, données métier, stockage et relais IA. |
| `xamsamaterniteAI` | API FastAPI protégée par jeton interne, recherche lexicale existante et appel Ollama. |

## Flux

```mermaid
flowchart LR
    Browser[Navigateur] -->|JWT, CORS| Front[Vue 3]
    Front -->|API métier et photos protégées| Back[Laravel]
    Back --> DB[(Base relationnelle)]
    Back -->|message consenti, langue, 8 échanges max, X-AI-TOKEN| AI[FastAPI]
    AI -->|requête bornée| Ollama[Ollama]
    AI --> Docs[Corpus local en attente de validation]
    Back --> Private[Stockage privé local]
```

Le navigateur appelle uniquement Laravel pour les données métier, l’assistant
et les photos de profil. Il n’appelle ni FastAPI ni Ollama directement.
Laravel valide les entrées et le consentement avant le relais IA. L’API IA
exige `X-AI-TOKEN`; l’historique transmis est limité et `conversation_id` n’est
pas relayé.

## Authentification et portée

Laravel émet des JWT. Les routes métier exigent `auth:api`; `auth_version`
invalide les JWT antérieurs après une modification de mot de passe. Les
policies et `PatientAccessService` déterminent le rôle et le périmètre du
dossier. Le frontend lit le JWT pour chaque requête Axios.

Les invitations activent les nouveaux comptes sage-femme. Les photos utilisent
la route authentifiée `/api/users/{user}/photo`; elle autorise le propriétaire,
l’admin et les professionnels autorisés par les policies existantes. La route
valide le chemin canonique, l’emplacement, la taille et le MIME.

## Stockage

- `storage/app/private/profile-photos` conserve les nouveaux fichiers de
  profil; ce répertoire n’est pas relié à `public/storage`.
- La route image transmet les octets avec `Cache-Control: no-store, private`
  et `X-Content-Type-Options: nosniff`.
- Les chemins de profil historiques peuvent encore être sous
  `storage/app/public/photos`. Ils restent accessibles par leur ancienne URL
  jusqu’à une migration autorisée.
- `security:inventory-public-files --with-database` inspecte les fichiers et
  références connus en lecture seule. `security:migrate-public-files` est un
  dry-run; `--apply` archive hors webroot et met à jour les références de
  profils, conseils et campagnes. Le manifeste permet une restauration.

## Configuration et limites

Les valeurs locales viennent des `.env.example`; les secrets réels ne sont pas
suivis par Git. CORS est configuré explicitement. Le disque privé local est
adapté au développement, pas à une stratégie d’archivage ou de haute
disponibilité. Les règles de vaccination, le triage, le corpus documentaire,
les permissions métier en attente et le RAG ne sont pas déclarés validés.

Pour l’installation et les commandes de test, voir
[`TEAM-ONBOARDING.md`](TEAM-ONBOARDING.md). L’état des blocages et le backlog
sont suivis dans [`KNOWN-ISSUES.md`](KNOWN-ISSUES.md) et [`BACKLOG.md`](BACKLOG.md).
