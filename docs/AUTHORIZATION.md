# Autorisation — patientes et grossesses

Cette première matrice couvre les routes `patientes`, `patientes-badiene` et
`grossesses`. Les autres ressources cliniques ne sont pas encore couvertes par
ces policies; leur accès ne doit pas être considéré comme validé.

| Rôle | Lister / lire | Créer | Modifier / archiver | Supprimer |
| --- | --- | --- | --- | --- |
| `admin` | Tous les dossiers et grossesses | Non pour l’instant | Tous les dossiers et grossesses | Patientes |
| `sage-femme` | Patientes affectées et leurs grossesses | Patiente et grossesse affectées | Patientes affectées et leurs grossesses; affectation badiène limitée à sa structure | Patientes affectées |
| `badiene-gox` | Patientes qui lui sont affectées et leurs grossesses | Non | Non | Non |
| `patiente` | Son dossier et ses grossesses | Non | Non | Non |
| Autre compte authentifié | Refusé | Refusé | Refusé | Refusé |

Le filtrage de lecture est appliqué dans la requête Eloquent avant le chargement
des données. Un identifiant hors périmètre répond 404 afin de ne pas confirmer
l’existence d’un dossier. Un rôle autorisé à voir un dossier mais pas à le
modifier reçoit 403.

Les politiques sont enregistrées explicitement dans `AppServiceProvider`.
`PatientAccessService` centralise les portées par utilisateur, sage-femme,
badiène gox et patiente. La création de patiente reste réservée à une
sage-femme disposant d’un profil; une badiène choisie doit dépendre de la même
sage-femme.

## Limites de cette tranche

- Les contrôleurs enfant, vaccination, accouchement, consultation, visite,
  rendez-vous, conseil et campagne nécessitent leur propre portée et leurs
  propres tests.
- Les autorisations métier de l’admin pour créer une patiente ou une grossesse
  ne sont pas définies dans le parcours actuel; ces opérations sont refusées.
- Aucun accès par rôle ne constitue une validation sanitaire des décisions ou
  du contenu médical.

## Tests attendus

`PatientAuthorizationTest` vérifie les listes filtrées, l’accès par identifiant,
la lecture des grossesses, les modifications autorisées, le refus des rôles
lecture seule, l’isolation de l’affectation badiène et l’accès global admin.
