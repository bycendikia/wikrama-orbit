#!/bin/bash
# Railway / Cloud start script — auto key, SQLite/MySQL setup, migrate + seed, then serve

set -e

mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/framework/cache/data
mkdir -p storage/logs
mkdir -p bootstrap/cache
mkdir -p database

chmod -R 775 storage bootstrap/cache database

# Auto-generate ephemeral APP_KEY if host environment omitted APP_KEY
if [ -z "${APP_KEY}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    echo "Generated runtime APP_KEY."
fi

# Auto-detect database driver: use MySQL when DB_HOST or MYSQLHOST is configured, else SQLite
if [ -z "${DB_CONNECTION}" ]; then
    if [ -n "${MYSQLHOST}" ] && [ -z "${DB_HOST}" ]; then
        export DB_CONNECTION="mysql"
        export DB_HOST="${MYSQLHOST}"
        export DB_PORT="${MYSQLPORT:-3306}"
        export DB_DATABASE="${MYSQLDATABASE:-railway}"
        export DB_USERNAME="${MYSQLUSER:-root}"
        export DB_PASSWORD="${MYSQLPASSWORD}"
    elif [ -n "${DB_HOST}" ]; then
        export DB_CONNECTION="mysql"
    else
        export DB_CONNECTION="sqlite"
    fi
fi

if [ "${DB_CONNECTION}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-$(pwd)/database/database.sqlite}"
    mkdir -p "$(dirname "${SQLITE_PATH}")"
    touch "${SQLITE_PATH}"
    export DB_DATABASE="${SQLITE_PATH}"
fi

php artisan config:clear

echo "Running migrations on ${DB_CONNECTION}..."
php artisan migrate --force

echo "Seeding initial data if database is empty..."
php artisan db:seed --force --class=DatabaseSeeder

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting WIKRAMA-ORBIT on 0.0.0.0:${PORT:-8080}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
