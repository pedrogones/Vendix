#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
php artisan db:seed --class=CesarBebidasCatalogSeeder --force
