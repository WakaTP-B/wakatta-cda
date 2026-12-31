# ADR 001 : monolithe Symfony + API REST

- Statut : accepté
- Date : 2026-12-13

## Contexte
Wakatta est un monolithe Symfony (Twig, Stimulus). Le CDA demande une architecture en couches et un accès aux données par un autre client.

## Décision
Garder le monolithe pour le site, et ajouter une API REST (API Platform, authentification JWT) utilisée par un second client.

## Alternatives écartées
- Microservices : trop complexe pour un projet seul, sans bénéfice réel ici.
- Réécrire le front en SPA (React, Vue) : beaucoup de travail pour peu de valeur ajoutée.

## Conséquences
- Le site existant reste intact.
- L'API demande une sécurité dédiée (JWT) et sa documentation.