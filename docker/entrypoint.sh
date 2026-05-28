#!/bin/sh
set -e

ROLE="${CONTAINER_ROLE:-web}"
export NEW_RELIC_APP_NAME="Forex CRM / ${ROLE}"

php artisan config:cache --no-interaction || true
php artisan route:cache  --no-interaction || true
php artisan view:cache   --no-interaction || true

case "$ROLE" in
    web)
        php artisan migrate --force --no-interaction || true
        exec php-fpm
        ;;
    webhooks)
        exec php artisan queue:work redis --queue=webhooks --tries=3 --max-time=3600
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    worker-default)
        exec php artisan queue:work redis --queue=default --tries=3 --max-time=3600
        ;;
    worker-notifications)
        exec php artisan queue:work redis --queue=notifications --tries=3 --max-time=3600
        ;;
    worker-analytics)
        exec php artisan queue:work redis --queue=analytics --tries=3 --max-time=3600
        ;;
    worker-trading)
        exec php artisan queue:work redis --queue=trading --tries=3 --max-time=3600
        ;;
    worker-commissions)
        exec php artisan queue:work redis --queue=commissions --tries=3 --max-time=3600
        ;;
    worker-marketing)
        exec php artisan queue:work redis --queue=marketing --tries=3 --max-time=3600
        ;;
    worker-heavy)
        exec php artisan queue:work redis --queue=heavy --tries=3 --max-time=7200 --memory=512
        ;;
    worker-webhooks)
        exec php artisan queue:work redis --queue=webhooks --tries=5 --max-time=1800
        ;;
    *)
        echo "Unknown CONTAINER_ROLE: $ROLE"
        exit 1
        ;;
esac
