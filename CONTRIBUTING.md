# Contribuer au backend

## Avant de modifier

- Lire `AGENTS.md`, `docs/ARCHITECTURE.md`, `docs/SECURITY.md` et les
  autorisations concernées.
- Vérifier `git status`; ne pas écraser les changements déjà présents.
- Utiliser SQLite mémoire et des données synthétiques pour les tests.
- Ne jamais afficher ou ajouter `.env`, jeton, mot de passe, dump DB ou dossier
  médical réel.

## Règles de changement

- Garder les contrôles d’accès au serveur; vérifier rôle et périmètre avant de
  charger ou servir une ressource.
- Préférer les migrations additives. Ne pas utiliser de migration destructive
  ou d’exécution automatique de migration/seed au démarrage.
- Tout fichier privé doit être servi par une route autorisée, avec contrôle de
  chemin, MIME, taille et cache. Les migrations de fichiers doivent préserver
  les originaux et fournir une restauration.
- Ne pas modifier une règle clinique ni présenter un document comme validé
  sans source/version et revue professionnelle consignées.
- Ne pas journaliser de jeton, mot de passe, conversation ou dossier patient.

## Vérifications

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --do-not-cache-result
find app tests database/migrations -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php artisan route:list
git diff --check
```

Décrire dans la pull request les contrôles touchés, les tests et les
limitations. Toute décision de stockage ou d’accès mérite une revue sécurité.
