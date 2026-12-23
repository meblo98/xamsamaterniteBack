# Matrice d’autorisation — backend SamaSanté AI

Les routes métier sont derrière `auth:api`; `POST /api/login` est limité par
`throttle:5,1`. L’authentification JWT ne donne pas un accès global. Les
policies et portées ci-dessous filtrent les dossiers avant leur chargement.

| Rôle | Lecture | Création / modification | Suppression |
| --- | --- | --- | --- |
| `admin` | Tous les dossiers patiente/grossesse, enfants, vaccinations, accouchements, consultations, rendez-vous, conseils et campagnes internes; toutes les badiène gox, sages-femmes et structures | Patientes/grossesses selon la matrice existante; gérer sages-femmes et structures; pas de mutation enfant, vaccination, accouchement, consultation ou rendez-vous | Refusée pour les dossiers cliniques et les ressources de structure/personnel |
| `sage-femme` | Patientes, grossesses, enfants, vaccinations, accouchements, consultations, rendez-vous et conseils de son périmètre; structure propre; badiène gox affectées | Gérer les patientes et dossiers liés; créer/modifier les dossiers cliniques dans son périmètre; gérer ses badiène gox | Refusée pour les dossiers médicaux et groupes |
| `badiene-gox` | Son profil et ses patientes/grossesses affectées; ses campagnes internes | Créer/modifier ses campagnes internes | Refusée |
| `patiente` | Son dossier, ses grossesses, ses enfants reliés par l’accouchement et ses rendez-vous; pas de consultation, vaccination, conseil ou campagne sans règle de visibilité approuvée | Profil personnel uniquement | Refusée |
| Autre rôle authentifié | Refusé | Refusé | Refusé |

Un identifiant hors périmètre retourne 404. Un accès en lecture sans mutation
retourne 403. Les updates n’acceptent que les champs validés; les identifiants
étrangers et filiation ne sont pas réaffectables par payload.

## Santé infantile et maternité

- L’enfant est relié à sa mère par `enfant -> accouchement -> grossesse ->
  patiente`. La sage-femme doit aussi être affectée à l’accouchement. La
  patiente ne voit que les enfants qui remontent à son propre compte.
- Les vaccinations sont distinctes des données générales de l’enfant. La
  patiente et la badiène gox n’y ont pas accès jusqu’à décision métier. L’admin
  est en lecture seule; l’écriture revient à la sage-femme affectée.
- Accouchements et rendez-vous sont filtrés par grossesse/patiente. Une
  sage-femme ne voit que les accouchements qui lui sont affectés. La patiente
  peut voir son accouchement et ses rendez-vous, mais pas les consultations
  chargées en relation.
- Une consultation est lisible et modifiable par la sage-femme liée à son
  rendez-vous et à la grossesse dans son périmètre; l’admin peut la lire. La
  patiente et la badiène gox n’y ont pas accès.
- Les suppressions enfant, vaccination, accouchement, consultation et
  rendez-vous sont refusées: le schéma cascade vers des données historiques et
  aucun workflow métier de suppression/correction n’est documenté.
- `GET /api/vaccinations/enfant/{enfant_id}`, `GET
  /api/accouchements/patiente/{patiente_id}`, `GET
  /api/consultations/patient/{patientId}` et `GET
  /api/patients/{id}/rendezvous` suivent les mêmes portées que les routes
  resources.

La création d’un enfant déclenche toujours le planificateur historique
`EnfantService`. Les noms de vaccins, doses, âges et dates n’ont pas de
validation sanitaire traçable; ils restent bloquants jusqu’à revue de la
référente sanitaire.

## Conseils, campagnes et visites

- Le schéma des conseils et campagnes n’a ni état de brouillon/publication ni
  audience. En attendant un modèle de validation, les conseils sont visibles
  seulement à la sage-femme concernée et à l’admin; les campagnes sont visibles
  seulement à leur autrice badiène/sage-femme et à l’admin. Les patientes n’y
  accèdent pas. Aucun contenu n’est déclaré public ou validé.
- Les nouvelles images conseil/campagne sont stockées sur le disque privé et
  servies via une route API authentifiée, portée par la même policy, avec
  `Cache-Control: private, no-store` et `nosniff`.
- Les anciens fichiers déjà placés sous `public/storage` peuvent rester
  accessibles directement. Leur inventaire et déplacement non destructif
  nécessitent une opération de déploiement dédiée avant l’usage réel.
- Le modèle Visite n’a pas de migration/table ni de portée d’appartenance. Ses
  endpoints retournent 403 pour tous jusqu’à définition du schéma et des rôles.

## Comptes et structures

- `/api/user` et `/api/user-profile` exposent uniquement le compte authentifié.
  `/api/profil` ne modifie que les champs validés du compte courant; le
  changement de mot de passe exige l’ancien mot de passe et une confirmation.
- La création de sages-femmes et la gestion des structures sont réservées à
  l’admin. Une sage-femme ne consulte que sa structure et son profil. Les
  suppressions de structures/personnels sont refusées en raison des relations
  en cascade.
- La création de patiente/badiène n’inclut plus le mot de passe dans la réponse
  API. Un mot de passe initial est toujours transmis par le courriel historique;
  une procédure d’invitation/réinitialisation est à définir avant pilote.
- Aucune route de gestion de permissions/notifications/export n’est déclarée
  dans `routes/api.php`. La documentation OpenAPI et les routes utilitaires
  ne renvoient pas de dossiers.

## Tests

Les Feature tests utilisent des données synthétiques et SQLite en mémoire.
`PatientAuthorizationTest`, `ChildAndVaccinationAuthorizationTest`,
`MaternalCareAuthorizationTest`, `CommunityContentAuthorizationTest` et
`AdministrativeAccessAuthorizationTest` couvrent l’authentification, les
portées verticales/horizontales, les routes secondaires, les mutations,
réaffectations, images et suppressions.
