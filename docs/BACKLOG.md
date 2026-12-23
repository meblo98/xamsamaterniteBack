# Backlog SamaSanté AI

Les tâches ci-dessous restent à examiner ou réaliser. Aucun élément n’est
attribué à une personne. Les statuts sanitaires doivent être confirmés par la
référente ou les professionnels compétents.

## Backend

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| BACK-001 | Confirmer les droits d’accès vaccination, écriture clinique admin et visibilité de contenu. | P0 | Décisions métier consignées | Matrice signée par domaine; policies et tests reflètent chaque décision. | Laravel, sécurité métier | pending |
| BACK-002 | Examiner les références de fichiers en base dans un environnement autorisé et préparer l’application de migration. | P0 | Autorisation d’accès DB, revue des références, stockage privé sauvegardé | Dry-run archivé; SHA-256 vérifiés; références sans fichier résolues; restauration testée avant application. | Laravel, base de données, opérations | pending |
| BACK-003 | Remplacer le transport de mots de passe temporaires pour patients et Badiène Gox selon une décision métier. | P1 | Validation des canaux de contact et du processus | Aucun mot de passe n’est inclus dans un courriel; jeton haché, expirant, révocable et testé. | Laravel, identité | pending |

## Frontend

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| FRONT-001 | Réduire le risque XSS autour du JWT conservé dans `localStorage`. | P0 | Analyse des parcours d’authentification, décision d’architecture session | Stratégie documentée; tests couvrent expiration, déconnexion et protection CSRF si cookie. | Vue, navigateur, sécurité Web | pending |
| FRONT-002 | Ajouter des tests automatisés pour les parcours de compte et le chargement de photos autorisées. | P1 | Choix d’un runner frontend | Tests couvrent succès, 401/403, 404 et révocation des URL blob; CI reproductible. | Vue, Vitest ou runner équivalent | pending |
| FRONT-003 | Découper le bundle principal et mesurer la sortie de production. | P2 | Analyse des routes et dépendances chargées | Bundle sous budget défini par l’équipe; build reproductible. | Vite, performance Web | pending |

## Intelligence artificielle

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| AI-001 | Établir des tests de contrat pour validation, consentement, délais et erreurs Laravel/FastAPI. | P1 | Environnement de test isolé | Tests sans Ollama réel; token absent/refusé; réponses et erreurs génériques vérifiées. | FastAPI, HTTPX, Laravel | pending |
| AI-002 | Remplacer le tag Ollama mutable par une version retenue et vérifiée. | P2 | Évaluation matérielle et compatibilité modèle | Version immuable testée avec les appels et le matériel cible. | Docker, Ollama, MLOps | pending |

## RAG

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| RAG-001 | Concevoir l’ingestion avec filtrage strict des documents approuvés, actifs et non expirés. | P1 | Registre documentaire et validation sanitaire | Les documents `pending`, rejetés ou expirés n’apparaissent jamais en recherche. | Python, recherche, gouvernance | pending |
| RAG-002 | Évaluer recherche lexicale, vectorielle et abstention sur un jeu de cas revu. | P1 | RAG-001, corpus et jeu d’évaluation approuvés | Métriques et cas limites validés; aucune métrique automatique n’est assimilée à une approbation clinique. | IR/NLP, évaluation sanitaire | pending |

## Gestion documentaire

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| DOC-001 | Établir registre, source, version, propriétaire, date et échéance de revue des documents. | P0 | Référente sanitaire et politique de sources | Métadonnées complètes; états auditables; révocation exclut les contenus des réponses. | Gouvernance documentaire, santé | pending |
| DOC-002 | Concevoir l’import non destructif avec contrôle de format, empreinte et journal d’audit. | P1 | DOC-001, analyse de menace | Rejet des formats non autorisés; fichiers d’origine préservés; tests de taille et contenu. | Backend, sécurité fichiers | pending |

## Validation sanitaire

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| HEALTH-001 | Revoir triage, langues, abstention et orientation sans seuil inventé. | P0 | Professionnels habilités, sources datées | Décisions documentées; cas urgents et faux négatifs examinés; coordonnées vérifiées ou absentes. | Sage-femme, santé publique, linguistique | pending |
| HEALTH-002 | Examiner les vaccins et événements générés par les services existants. | P0 | Référentiel applicable et référente | Chaque nom, dose, âge et date a source/version/validation ou reste désactivé. | Santé maternelle et infantile | pending |
| HEALTH-003 | Examiner rendez-vous, visites et contenus communautaires. | P0 | Décisions métier et confidentialité | Audience, rôles, conservation et corrections définis avant activation. | Santé, confidentialité, métier | pending |

## DevOps

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| DEV-001 | Définir les secrets, URLs, CORS, mail et stockage pour un environnement isolé. | P0 | Plateforme cible et gestionnaire de secrets | Aucun placeholder en exécution; `APP_DEBUG=false`; rotation et restauration testées. | Docker, opérations, sécurité | pending |
| DEV-002 | Décrire une procédure de déploiement et migration additive avec sauvegarde. | P1 | DEV-001, migrations revues | Déploiement sur staging, vérification de santé et rollback documentés. | Laravel, base, opérations | pending |

## Sécurité

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| SEC-001 | Relancer les audits Composer, npm et Python lorsque les registres sont accessibles. | P0 | Accès réseau/miroir approuvé | Rapports conservés; chaque avis évalué; correctifs compatibles et ciblés. | Dépendances, sécurité | pending |
| SEC-002 | Revoir les politiques d’accès aux photos historiques et autres fichiers publics. | P0 | BACK-002, policies métier | Accès direct public retiré après migration; API refuse hors périmètre; aucun fichier perdu. | Laravel, stockage, sécurité | pending |
| SEC-003 | Isoler le port IA des interfaces réseau non approuvées en staging et revoir le lien Compose backend/IA. | P0 | Plateforme staging et réseau interne | Le service IA n’est pas joignable depuis Internet; le backend autorisé le joint sur réseau privé; token/transport vérifiés. | Docker, réseau, sécurité | pending |

## Tests

| ID | Description | Priorité | Dépendances | Critères d’acceptation | Compétences | Statut |
| --- | --- | --- | --- | --- | --- | --- |
| TEST-001 | Mettre en place une CI limitée aux tests synthétiques des trois dépôts. | P1 | Décisions de plateforme CI | Tests backend, build frontend et tests IA exécutés sur pull request sans secrets réels. | CI/CD, PHP, Node, Python | pending |
| TEST-002 | Ajouter des scénarios de migration/reprise et d’accès objet inter-rôles. | P1 | BACK-002, matrice d’accès | Tests prouvent refus hors périmètre, restauration de batch interrompu et intégrité. | Laravel, sécurité applicative | pending |
