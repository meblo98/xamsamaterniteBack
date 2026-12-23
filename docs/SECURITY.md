# Sécurité backend — état de mise en œuvre

## Authentification et profil

Toutes les routes métier `/api` exigent `auth:api`; `POST /api/login` est
limité à cinq tentatives par minute. Le JWT n’accorde pas l’accès global aux
dossiers. `/api/user` et `/api/user-profile` renvoient le compte courant.
`POST /api/profil` valide chaque champ, n’accepte pas de changement de rôle ou
de rattachement, et exige l’ancien mot de passe pour le remplacer.

## Portées de données

- `PatientAccessService` porte les lectures et mutations par patiente,
  grossesses, enfants, vaccinations, accouchements, rendez-vous et consultations.
- Les enfants sont rattachés par accouchement/grossesse/patiente. Une patiente
  voit ses propres enfants; une sage-femme doit être affectée à la fois au
  dossier et à l’accouchement.
- Les vaccinations ne sont pas héritées implicitement des droits patient:
  seules la sage-femme du dossier et l’admin en lecture seule peuvent les lire.
  L’admin ne peut pas les modifier; patiente et badiène gox sont refusées.
- Une grossesse charge les rendez-vous pour son périmètre, mais n’embarque les
  consultations et conseils en relation que pour l’admin et la sage-femme.
- Les conseils et campagnes n’ont pas d’état/publication/audience dans le
  schéma. Ils sont internes à l’admin et aux auteur·rices de leur périmètre; la
  patiente n’y accède pas tant qu’une visibilité validée n’existe pas.
- Le modèle `Visite` ne possède pas de migration/table ni de règle de portée.
  Tous les endpoints Visite échouent fermé avec 403; aucune table n’a été
  inventée.
- Les politiques refusent les suppressions de ressources cliniques, personnel
  et structures, car le schéma cascade sur les dossiers et qu’aucun processus
  de correction/archivage n’est documenté.

Les listes et lectures filtrent avant chargement. Les identifiants hors
périmètre retournent 404; les actions de lecture seule retournent 403. Les
Form Requests ne valident que les champs modifiables et les identifiants de
filiation/ownership sont affectés côté serveur.

## Comptes, images et secrets

Les créations de sages-femmes sont admin-only; la gestion badiène est limitée à
la sage-femme affectée; une sage-femme ne consulte que sa structure. Les
réponses de création patiente/badiène ne contiennent plus leur mot de passe.
Un mot de passe temporaire est toujours transmis par les courriels historiques;
il faut une procédure d’invitation/réinitialisation avant pilote.

Les nouvelles images de conseils/campagnes sont stockées sur le disque privé
Laravel, servies par des routes authentifiées et non cachées. Les anciens
fichiers déjà stockés sous `public/storage` peuvent rester lisibles via leurs
URLs; leur inventaire et déplacement non destructif restent à faire avant un
déploiement réel.

## Vérification sanitaire et P0 ouvert

La création d’un enfant appelle toujours le planificateur vaccinal historique
`EnfantService`, sans preuve de validation de ses vaccins, doses, âges ou dates.
`GrossesseService` planifie également des rendez-vous; ces règles doivent être
revues par la référente sanitaire. Les changements d’accès n’ont validé aucun
protocole médical.

Le P0 global reste ouvert tant que le schéma Visite, la publication des
conseils/campagnes, l’accès patient aux vaccinations, les fichiers publics
historiques et les autres blocages de sources/triage ne sont pas résolus.

Les tests Feature utilisent des données synthétiques et SQLite mémoire. Pour
vérifier un changement, exécuter la suite Laravel, `php -l` sur les fichiers
modifiés, `php artisan route:list` et `git diff --check`. Ne jamais intégrer de
`.env`, secrets ou données médicales réelles.
