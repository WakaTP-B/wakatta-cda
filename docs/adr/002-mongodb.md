# ADR 002 : MongoDB pour les statistiques

- Statut : accepté
- Date : 2026-12-13

## Contexte
On veut enregistrer chaque réponse des joueurs pour calculer un taux de réussite par mot. Le CDA demande aussi un accès aux données NoSQL.

## Décision
Stocker les réponses dans MongoDB (Doctrine MongoDB ODM). PostgreSQL reste la base principale.

## Alternatives écartées
- Tout garder dans PostgreSQL : possible, mais ne couvre pas la compétence NoSQL.
- Redis : adapté au cache et aux classements, moins aux historiques de réponses.

## Conséquences
- Un conteneur en plus, et deux bases à maintenir.
- Un historique flexible, facile à agréger.