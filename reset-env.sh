#!/bin/bash
# RESET TOTAL : supprime conteneurs et volumes (base + certificats Caddy)
set -e
echo "Reset total de l'environnement Docker..."
docker compose down -v
docker compose run --rm --user root php chown -R 1000:1000 /data /config
docker compose up -d --wait
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec php bin/console doctrine:fixtures:load --no-interaction
docker compose exec php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker compose exec php bin/console doctrine:fixtures:load --env=test --no-interaction
echo "Termine !"