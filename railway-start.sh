#!/bin/sh
set -eu

cd "$(dirname "$0")"

for directory in \
    storage/framework/views \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/logs
do
    mkdir -p "$directory"
    chmod 775 "$directory"
done

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
