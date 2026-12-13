#!/bin/bash
# Reset de la base locale
set -e
echo "Reset de la base de donnees..."
docker compose exec php bin/console doctrine:schema:drop --full-database --force
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec php bin/console doctrine:fixtures:load --no-interaction
echo "Termine !"