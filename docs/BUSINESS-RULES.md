# Propositions de règles métier à confirmer

Ces propositions servent à préparer l’implémentation. Elles ne constituent
pas des décisions approuvées. Leur statut est `pending` jusqu’à confirmation
par les responsables métier et sanitaire concernés. Aucune proposition
ci-dessous n’ouvre aujourd’hui un accès supplémentaire.

| Sujet | Proposition | État actuel appliqué | Validation requise |
| --- | --- | --- | --- |
| Vaccinations | La sage-femme gère les vaccinations de son périmètre. La patiente peut consulter celles de ses enfants établis par la filiation. La Badiène Gox ne peut pas les modifier; ses détails vaccinaux restent interdits jusqu’à validation du besoin et de la confidentialité. | Sage-femme affectée en lecture/écriture; admin en lecture; patiente et Badiène Gox refusées. | Référente sanitaire et responsable métier |
| Actes cliniques | Les professionnels habilités gèrent les actes de leur périmètre. Le rôle d’administrateur technique n’accorde pas d’écriture clinique. Les corrections sont tracées; les suppressions définitives restent interdites par défaut. | Sages-femmes affectées selon les policies; écritures admin refusées sur les ressources cliniques concernées; suppression refusée. | Référente sanitaire et gouvernance des rôles |
| Conseils | Seuls les contenus validés et publiés sont visibles par leur audience. Les brouillons sont privés et les contenus non validés ne sont pas publiés. | Pas de statut de validation/publication/audience dans le schéma; contenu interne à l’autrice et à l’admin. Patientes refusées. | Référente sanitaire et responsable métier |
| Campagnes | Les contenus publiés sont visibles par leur audience; les brouillons restent privés et le ciblage respecte le périmètre des groupes. | Pas de statut de publication/audience; contenu limité à l’autrice et à l’admin. Patientes refusées. | Responsable métier et délégué confidentialité |
| Visites communautaires | Une Badiène Gox peut organiser et constater un contact communautaire sans diagnostic, prescription ni acte clinique. | Routes Visite refusées pour tous, fonctionnalité désactivée. | Responsable métier, référente sanitaire et responsable confidentialité |

## Conditions avant activation

Pour chaque ligne, consigner la décision, son périmètre, sa date, son
approbateur et les tests de non-régression. Les décisions doivent préciser les
relations utilisées pour établir l’appartenance et le traitement des dossiers
orphelins. Les politiques restent en refus par défaut jusqu’à validation.

La validation d’un accès ne valide pas les protocoles, calendriers ou contenus
sanitaires correspondants. Les processus de revue sont décrits dans
[`health-validation/VALIDATION-PROCESS.md`](health-validation/VALIDATION-PROCESS.md).
