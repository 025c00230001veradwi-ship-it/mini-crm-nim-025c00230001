# Prosedur Rilis
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # membangun public/build (app.css, crm.css, app.js)
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Sebelum merge: `vendor/bin/phpstan analyse` dan `vendor/bin/phpunit` harus hijau.
