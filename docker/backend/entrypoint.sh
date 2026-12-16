#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

wait_for_mysql() {
    echo "Waiting for MySQL to accept connections..."
    until php -r '
        $host = getenv("DB_HOST") ?: "mysql";
        $port = getenv("DB_PORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: "multi_vendor";
        $user = getenv("DB_USERNAME") ?: "multi_vendor_user";
        $pass = getenv("DB_PASSWORD") ?: "secret";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    ' >/dev/null 2>&1; do
        sleep 2
    done
}

if [ "${ROLE:-api}" = "api" ]; then
    if [ ! -f vendor/autoload.php ] && [ -f composer.json ]; then
        composer install --no-interaction --prefer-dist
    fi

    if [ -f artisan ]; then
        if grep -q "^APP_KEY=$" .env 2>/dev/null; then
            php artisan key:generate --force
        fi

        wait_for_mysql
        php artisan migrate --force

        # Seed demo catalog once if products table is empty
        PRODUCT_COUNT=$(php artisan tinker --execute="echo \App\Models\Product::count();" 2>/dev/null | tr -dc '0-9' || echo "0")
        if [ "${PRODUCT_COUNT:-0}" = "0" ]; then
            php artisan db:seed --force
        fi
    fi
elif [ "${ROLE:-api}" = "worker" ]; then
    echo "Waiting for backend vendor/autoload.php and MySQL..."
    until [ -f vendor/autoload.php ]; do
        sleep 2
    done

    wait_for_mysql

    until php artisan migrate:status >/dev/null 2>&1; do
        sleep 2
    done
fi

exec "$@"
