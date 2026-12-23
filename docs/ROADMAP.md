# Roadmap priorisée SamaSanté AI

Cette roadmap découle de l’audit phase 0. Les travaux P0 ci-dessous bloquent
tout usage avec de vraies patientes et toute phase qui publierait des réponses
sanitaires comme fiables.

## P0 — fermer les blocages de sécurité et de santé

1. **Autorisation des dossiers.** Définir une matrice rôles/actions/ressources,
   puis appliquer policies ou gates Laravel et filtrage par patiente affectée.
   Ajouter des tests d’accès horizontal et vertical pour chaque rôle.
   Les lots A à D sont couverts par portée, policy et tests. Invitations,
   réinitialisation et révocation JWT sont ajoutées. Les visites échouent
   fermé faute de schéma; l’autorisation reste un P0 ouvert pour les décisions
   métier, les photos de profil publiques historiques et les validations
   sanitaires. Les nouvelles photos utilisent une route authentifiée.
2. **Sources médicales approuvées.** Reclasser les textes de test, définir les
   sources autorisées et faire valider chaque document par un professionnel
   compétent avant ingestion. Les réponses sans preuve suffisante doivent
   s’abstenir.
3. **Triage et orientation.** Faire valider les règles et formulations par les
   professionnels concernés. Utiliser uniquement des coordonnées vérifiées et
   datées; tester les cas urgents et les faux négatifs avant pilote.
4. **Configuration de déploiement.** Remplacer le token de démonstration dans
   l’environnement local par un secret fort, définir les clés séparément,
   vérifier les adresses internes Compose, régénérer `xamsamaterniteFront/dist`
   avec `VITE_API_URL` défini et empêcher tout secret dans les images et
   journaux.
5. **Fichiers publics.** Inventorier les fichiers et références dans une
   base autorisée, migrer seulement après approbation et vérifier les liens
   web directs. Les nouvelles photos de profil sont privées; les anciennes
   attendent l’inventaire DB et une migration contrôlée.

## P1 — phases fonctionnelles

### Phase 1 — gestion documentaire

Créer les documents, versions, catégories, revues, chunks et sources avec
empreinte, métadonnées, statuts et dates. Seuls les documents approuvés,
non expirés et non archivés deviennent requêtables. Une nouvelle version
repasse par une revue. Commencer par PDF, DOCX, TXT et Markdown avec contrôle
d’intégrité et journalisation.

**Critère de sortie :** tests prouvent qu’un document en attente, rejeté,
expiré ou révoqué ne peut jamais apparaître dans les résultats RAG.

### Phase 2 — espace référente sanitaire

Ajouter le rôle `health_reviewer`, les permissions de revue, le tableau de bord,
les commentaires, les demandes de correction, les évaluations IA signalées et
le journal d’audit. Prévoir les domaines qui exigent un autre professionnel.

### Phase 3 — RAG traçable

Construire l’ingestion, le découpage, les embeddings multilingues, la recherche
lexicale et vectorielle, le filtrage de métadonnées et le classement. Définir
des seuils de pertinence et remonter les contradictions pour revue humaine.
Ollama reste configurable; évaluer les modèles sur matériel et corpus Sénégal.

### Phase 4 — sécurité sanitaire indépendante du modèle

Versionner les règles, détecter l’urgence avant appel LLM, valider les entrées,
gérer les injections, vérifier les citations, limiter le périmètre et s’abstenir
en cas d’incertitude ou d’indisponibilité. Une revue professionnelle valide
chaque règle d’orientation et chaque coordonnée.

### Phase 5 — API stable

Conserver `POST /api/ai/chat`, définir la réponse structurée cible, ajouter la
gestion/suppression de conversations, signalements, évaluations, documents,
revues, indexation et disponibilité. Documenter chaque garde JWT et permission
dans OpenAPI.

### Phase 6 — interface

Faire évoluer l’assistant accessible et responsive, gérer les états d’erreur,
les sources vérifiables, la suppression, les choix de consentement séparés,
les signalements et la voix uniquement dans les langues effectivement prises
en charge. Conserver les interfaces et parcours existants.

### Phase 7 — gouvernance des données

Définir minimisation, conservation, suppression, pseudonymisation des tests,
journalisation sans contenu médical et communication interne authentifiée.
Préparer la documentation de conformité sénégalaise pour revue juridique
spécialisée.

### Phase 8 — évaluation et déploiement contrôlé

Construire le jeu de 100 questions avec validation sanitaire, métriques de
fidélité/sécurité/langue, tests Laravel/Vue/Pytest/RAG/sécurité et CI. Toute
évaluation automatique reste distincte d’une validation clinique. Aucun
déploiement patient avant validation sanitaire et technique documentée.

## P2 — maintenance et expérience

- Réduire les chunks frontend, stabiliser les versions Docker et dépendances,
  ajouter contrôles de disponibilité du modèle et métriques sans contenu
  sensible.
- Améliorer accessibilité, performances, compatibilité navigateurs et
  documentation opératoire après fermeture des P0.
