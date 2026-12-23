# Proposition de module Visite communautaire

## État

Ce document propose un schéma et des contrôles pour revue métier. La
fonctionnalité est désactivée par défaut. Les routes répondent 404 avec le
drapeau désactivé; la policy continue de refuser si le drapeau est activé.
Aucune migration n’est activée par ce document. Une activation exige une
décision métier, une revue de confidentialité et une migration additive
approuvée.

## Schéma proposé

| Champ | Type indicatif | Règle proposée |
| --- | --- | --- |
| `id` | bigint | Clé primaire |
| `patiente_id` | FK | Obligatoire; référence une patiente, suppression restrictive |
| `badien_gox_id` | FK | Obligatoire; groupe responsable de la visite |
| `scheduled_at` | timestamp nullable | Horaire planifié, sans protocole clinique |
| `visited_at` | timestamp nullable | Renseigné uniquement à l’issue d’un contact |
| `visit_type` | enum/contrainte de valeur | `home_visit`, `awareness`, `follow_up`, `referral` proposés |
| `status` | enum/contrainte de valeur | `scheduled`, `completed`, `cancelled`, `missed` proposés |
| `reason` | varchar nullable | Motif bref, non clinique et minimisé |
| `observations` | text nullable | Notes logistiques non cliniques uniquement; contenu médical interdit |
| `referral_required` | boolean | Indique une orientation vers un professionnel, sans diagnostic |
| `created_by` | FK users | Auteur immuable de création |
| `updated_by` | FK users nullable | Dernier auteur d’une correction, historisé idéalement dans un audit append-only |
| `created_at`, `updated_at` | timestamps | Horodatages applicatifs |

Conserver des clés étrangères restrictives pour éviter la suppression en
cascade des traces. Ajouter des index sur `(badien_gox_id, status,
scheduled_at)` et `(patiente_id, scheduled_at)`. Valider les transitions de
statut; ne pas accepter un changement de `created_by`, `patiente_id` ou
`badien_gox_id` dans une mise à jour ordinaire. Les corrections doivent garder
l’auteur, la date et les champs modifiés sans recopier le dossier clinique.

## Accès proposés — à confirmer

- La Badiène Gox ne voit et ne modifie que les visites de son groupe et les
  patientes explicitement rattachées à ce groupe.
- La sage-femme affectée peut consulter les informations de suivi nécessaires
  dans son périmètre; toute écriture attend une décision métier.
- La patiente ne voit pas les notes communautaires avant validation d’une
  audience et d’un contenu appropriés.
- L’admin technique n’obtient pas automatiquement le droit de modifier les
  visites ni les dossiers cliniques.
- Les suppressions définitives sont interdites; annulation et correction sont
  des transitions tracées.

## Confidentialité et conservation

Collecter seulement le minimum nécessaire à l’organisation du contact. Ne pas
enregistrer symptômes, résultats, diagnostic, traitement, grossesse ou
vaccination dans `reason` ou `observations`. Une orientation est un indicateur
de contact avec un professionnel, sans détail clinique. Définir durée de
conservation, accès d’audit, export et suppression avant activation; ces
valeurs restent `pending`.

## Préparation technique

Garder `FEATURE_COMMUNITY_VISITS=false` par défaut. Même si le drapeau est
activé, ne pas exposer les endpoints avant que le schéma, la matrice et les
tests soient validés. Ajouter une migration additive seulement après approbation. Tester
l’isolation horizontale entre groupes, les accès patientes et le refus des
champs cliniques. Les pages Vue existantes d’administration ne doivent pas
impliquer que le backend est actif.
