#!/bin/sh
set -e
cd /var/www/html

# Render geeft de poort via $PORT.
sed -ri "s/^Listen .*/Listen ${PORT:-10000}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-10000}>/" /etc/apache2/sites-available/000-default.conf

# Geen sleutel ingesteld? Dan per start een nieuwe (sessies vervallen bij herstart; prima voor een demo).
if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(head -c32 /dev/urandom | base64)"
fi

# Render zet het publieke adres in RENDER_EXTERNAL_URL (links in sitemap/mails).
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

# Gratis Render Postgres verloopt na 30 dagen. Zonder deze terugval start de site dan niet meer
# (storing van 26 dec 2026). Vijf pogingen: een korte hapering mag de inbox niet omzetten.
postgres_reachable() {
    for wait in 0 5 10 15 20; do
        sleep $wait
        php -r '
            $u = parse_url(getenv("DB_URL"));
            try {
                new PDO(sprintf("pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;connect_timeout=5", $u["host"], $u["port"] ?? 5432, ltrim($u["path"], "/"), getenv("DB_SSLMODE") ?: "prefer"), urldecode($u["user"]), urldecode($u["pass"]));
            } catch (Throwable $e) {
                exit(1);
            }' && return 0
    done
    return 1
}
if [ "$DB_CONNECTION" = "pgsql" ] && ! postgres_reachable; then
    echo "LET OP: Postgres onbereikbaar (verlopen?). De site draait op de voorraad uit de build; nieuwe aanvragen verdwijnen bij een herstart. Zie docs/inbox-render.md." >&2
    export DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/database/database.sqlite
    # Ook ADMIN_PASSWORD: anders werkt een later gewijzigd wachtwoord weer, zonder tweestapsverificatie.
    # De seeder maakt nu een willekeurig wachtwoord en toont het alleen in de Render-logs.
    unset DB_URL ADMIN_PASSWORD
fi

# Met Render Postgres blijft de inbox buiten deze tijdelijke container bewaard.
# De lokale build-snapshot bevat alleen de voorraad en foto's, nooit aanvragen of instellingen.
php artisan migrate --force
if [ "$DB_CONNECTION" = "pgsql" ]; then
    php artisan demo:restore-catalog
fi

# Beheeraccount uit ADMIN_EMAIL / ADMIN_PASSWORD (zie DatabaseSeeder).
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

# Het gratis plan heeft geen cron: de scheduler draait daarom in deze container (de
# uptimebot houdt hem wakker). De build haalde de hele voorraad al op, met galerijen; hier
# alleen wat sindsdien bij- of afging, de specs uit Marktplaats (cars:enrich), en daarna elk
# uur (SYNC_CRON) plus de rest van routes/console.php.
# Als www-data, zodat Apache de nieuwe foto's en database-rijen kan lezen en schrijven.
su -s /bin/sh www-data -c "php artisan cars:sync --isolated --max-photos=${SYNC_MAX_PHOTOS:-12}; php artisan cars:enrich || true; exec php artisan schedule:work" &

exec apache2-foreground
