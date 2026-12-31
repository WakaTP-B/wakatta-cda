# Conventions

## Branches
- `main` : version stable, protégée, ne reçoit que des PR depuis `dev`
- `dev` : branche par défaut, intégration
- Une branche par ticket, créée depuis le ticket GitHub

## Commits
Format Conventional Commits, court, sans accent, avec le numéro du ticket :
`type: description (#N)`
- `feat` : nouvelle fonctionnalité
- `fix` : correction de bug
- `test` : ajout ou modification de tests
- `refactor` : amélioration du code sans changer le comportement
- `docs` : documentation
- `chore` : configuration, dépendances, outils

## Définition de terminé
Code :
- Critères d'acceptation remplis
- Tests écrits et verts
- CI verte
- Relu via une PR, fusionné dans dev

Documentation :
- Critères d'acceptation remplis
- Relu
- Versionné dans `docs/` ou rangé avec les livrables