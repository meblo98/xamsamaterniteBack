# Consignes agent — backend SamaSanté

- Projet Laravel 11 / PHP 8.2+; respecter les contrôleurs, routes, modèles et
  conventions déjà présents.
- Toutes les routes métier passent par `auth:api`; `POST /login` reste public.
  Ajouter ensuite des permissions par rôle et périmètre de dossier; le JWT seul
  n’autorise pas l’accès à toutes les patientes.
- Ne jamais transmettre le dossier complet à l’IA. Le backend reste l’unique
  relais vers FastAPI et envoie seulement les champs nécessaires et consentis.
- Ne pas lancer `migrate:fresh`, `migrate:refresh` ou seed au démarrage. Ne pas
  créer de migration destructive. Vérifier toute migration sur SQLite mémoire
  ou une base de test isolée.
- Ne pas lire, afficher, commiter ou embarquer `.env`, secrets ou vraies données
  médicales. Le build Docker doit continuer à exclure ces fichiers.
- Tester les permissions et routes avec des données synthétiques anonymes.
- Toute décision d’accès aux dossiers ou de validation sanitaire doit être
  documentée et testée.
- Servir les photos de profil par la route protégée; ne pas introduire de
  nouvelle URL publique ni de lecture arbitraire de chemin.
- Garder `docs/PROGRESS.md`, `docs/ROADMAP.md`, `docs/BACKLOG.md` et
  `docs/KNOWN-ISSUES.md` cohérents avec les changements livrés.
- Suivre `CONTRIBUTING.md` pour les tests, données synthétiques et revues.
