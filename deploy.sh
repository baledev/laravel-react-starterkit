#!/usr/bin/env bash
# Deploys an update on a server without containers. Run it from the project root.
# `queue:restart` makes the running queue worker restart on its own after the job it is busy with.
set -euo pipefail

php artisan down --retry=60 || true
trap 'php artisan up' EXIT

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
pnpm install --frozen-lockfile
pnpm run build

php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan optimize
php artisan queue:restart
