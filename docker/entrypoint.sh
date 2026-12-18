#!/usr/bin/env sh
set -eu

PORT="${PORT:-10000}"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

php artisan storage:link || true

# Run migrations with a brief retry in case external MySQL is waking up
ATTEMPT=1
MAX_ATTEMPTS=5
until php artisan migrate --force; do
    if [ "$ATTEMPT" -ge "$MAX_ATTEMPTS" ]; then
        echo "Database migration failed after ${MAX_ATTEMPTS} attempts."
        exit 1
    fi
    echo "Waiting for database (${ATTEMPT}/${MAX_ATTEMPTS})..."
    ATTEMPT=$((ATTEMPT + 1))
    sleep 3
done

# Seed initial games, settings, and admin RBAC only on an empty database
GAMES_COUNT="$(php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Modules\Games\Models\Game::query()->count();
" 2>/dev/null || echo "0")"

if [ "${LUCKYPLAY_CLEAN_DEPLOY:-false}" = "true" ]; then
    php artisan luckyplay:clean-db --force
elif [ "${GAMES_COUNT}" = "0" ]; then
    php artisan db:seed --force
else
    php artisan db:seed --class=AdminRbacSeeder --force
    php artisan db:seed --class=SystemSettingSeeder --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
