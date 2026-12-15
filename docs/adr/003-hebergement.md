# ADR 003 : VPS OVHcloud en staging

- Statut : accepté
- Date : 2026-12-13

## Contexte
L'application doit être déployée sur un vrai serveur pour couvrir le bloc déploiement du CDA, avec un budget de quelques euros par mois.

## Décision
Louer un VPS OVHcloud (VPS-1), utilisé comme environnement de staging, et déployer tôt et souvent.

## Alternatives écartées
- PaaS (Heroku, Render…) : plus simple, mais on n'apprend pas à configurer un serveur.
- Pas de déploiement réel : ne couvre pas la compétence.

## Conséquences
- Il faut sécuriser le serveur soi-même (ticket 11.3).
- Coût d'environ 4 € par mois.