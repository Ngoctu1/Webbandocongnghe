#!/bin/sh
set -e

PORT="${PORT:-8080}"

# Ensure single Apache MPM at runtime
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork rewrite >/dev/null 2>&1 || true

# Bind Apache to Railway dynamic PORT
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure writable storage & cache folders
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache public/images || true

# Clear stale cached config before reading runtime env vars
php artisan config:clear || true

# Wait for MySQL and run migrations + idempotent seeders
if [ "${DB_CONNECTION}" = "mysql" ] && [ -n "${DB_HOST}" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
    ATTEMPTS=0
    until php artisan migrate --force; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 20 ]; then
            echo "MySQL migration failed after ${ATTEMPTS} attempts."
            break
        fi
        echo "MySQL not ready yet (attempt ${ATTEMPTS}/20), retrying in 3s..."
        sleep 3
    done

    php artisan db:seed --force || true
fi

php artisan config:cache || true
php artisan view:cache || true

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
