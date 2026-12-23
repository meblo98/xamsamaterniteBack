# Problèmes connus et blocages

Mis à jour le 23 décembre 2026. Les photos nouvellement téléversées utilisent
un stockage privé et une route authentifiée. Aucun ancien fichier n’a été
migré lors de cette intervention.

## P0 sécurité et accès

- Les anciens fichiers sous `public/storage` restent lisibles par URL directe
  jusqu’à l’examen des références DB et l’application autorisée de
  `security:migrate-public-files --with-database --apply`.
- Les jetons frontend restent dans `localStorage`; le risque XSS doit être
  réduit par une décision d’architecture d’authentification.
- Les contrôles d’accès patient/vaccination, d’écriture clinique admin et de
  publication/audience attendent une confirmation métier.
- Les nouveaux comptes patients et Badiène Gox utilisent encore le courriel
  historique de mot de passe temporaire. Aucun nouveau parcours d’invitation
  n’est engagé dans ce lot.
- Les secrets JWT, application, service IA et SMTP doivent être fournis dans
  l’environnement local/cible. Les exemples ne contiennent pas de valeurs
  secrètes. `APP_DEBUG` doit rester faux hors développement.

## Santé et fonctionnalités réservées

- Les calendriers vaccinaux et rendez-vous, règles de triage, orientation,
  langues, coordonnées et sources documentaires restent non validés.
- Le répertoire nommé `documents/validated` contient des supports de travail
  qui ne valent pas approbation sanitaire.
- La Visite communautaire n’a ni table ni modèle d’accès validé; son drapeau
  reste faux et ses policies refusent l’accès.
- Aucun RAG avancé, document manager ou tableau de bord sanitaire n’est
  implémenté.

## Développement et exploitation

- Les audits `composer audit` et `npm audit` ont échoué faute de résolution DNS;
  `pip-audit` n’était pas installé. Une vérification de vulnérabilités complète
  reste à faire.
- PHP 8.5.4 signale des dépréciations provenant notamment de
  `PDO::MYSQL_ATTR_SSL_CA` et `voku/portable-ascii`. Les fichiers `vendor`
  n’ont pas été modifiés.
- Le build Vue produit un chunk JavaScript principal d’environ 771 kB; Vite
  affiche son avertissement au-dessus de 500 kB.
- Il n’existe pas encore de tests unitaires frontend ni de CI commune aux trois
  dépôts. Le build frontend et les tests synthétiques backend/IA sont
  disponibles; l’environnement actuel ne permet pas d’importer les tests IA,
  car le module `httpx` manque sous Python 3.12. Installer les dépendances
  depuis `requirements.txt` dans un environnement isolé avant leur exécution.
- Compose Ollama utilise le tag mutable `latest`; choisir un tag validé avant
  de stabiliser l’environnement d’équipe.
- Le port IA `8001` reste publié sur toutes les interfaces dans le Compose de
  développement afin que le Compose backend existant puisse le joindre via
  `host.docker.internal`. Le token interne est requis, mais le port et son
  transport doivent être isolés dans le réseau privé avant staging/pilote.
- Une sortie `dist/` suivie dans le frontend peut ne pas correspondre aux
  sources actuelles; la reconstruire avec l’URL API prévue avant un déploiement
  statique.

## Conditions avant pilote

Revue humaine des sources et règles sanitaires; configuration et rotation des
secrets dans l’environnement cible; audit dépendances; exercice de migration et
restauration sur staging; vérification des accès aux photos; tests de sécurité
et d’autorisation; validation des parcours de contact et d’escalade. Ces
conditions ne constituent pas une autorisation de déploiement.
