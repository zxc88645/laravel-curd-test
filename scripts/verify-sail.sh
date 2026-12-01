#!/usr/bin/env bash
set -euo pipefail
umask 077
cd "$(git rev-parse --show-toplevel)"
root="$(pwd)"
out="$(mktemp -d "${TMPDIR:-/tmp}/crud-sail-results.XXXXXXXX")"
work="$(mktemp -d "${TMPDIR:-/tmp}/crud-sail-work.XXXXXXXX")"
project="crudverify-$(basename "$work" | tr '[:upper:]' '[:lower:]' | tr -cd 'a-z0-9')"
git archive HEAD | tar -x -C "$work"
git rev-parse HEAD > "$out/commit.txt"
cd "$work"
# Never inherit database credentials or Compose overrides.
unset DB_URL DATABASE_URL DB_SOCKET DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD COMPOSE_FILE COMPOSE_ENV_FILES APP_ENV APP_KEY
export COMPOSE_PROJECT_NAME="$project"
export WWWUSER="$(id -u)" WWWGROUP="$(id -g)"
export DB_PASSWORD="$(openssl rand -hex 24)"
cp .env.testing.example .env
printf '\nDB_PASSWORD=%s\n' "$DB_PASSWORD" >> .env
docker run --rm -u "$WWWUSER:$WWWGROUP" -e COMPOSER_HOME=/tmp/composer -v "$work:/var/www/html" -w /var/www/html laravelsail/php83-composer:latest composer install --no-interaction --prefer-dist --no-scripts
dc() { docker compose --project-name "$project" --env-file .env -f docker-compose.yml -f compose.testing.yml "$@"; }
cleanup() {
  status=$?
  trap - EXIT
  if dc down -v --remove-orphans; then rm -rf -- "$work"; else echo "Cleanup failed: $work" >&2; status=1; fi
  echo "Reports: $out"
  exit "$status"
}
trap cleanup EXIT
dc build
dc up -d --wait --wait-timeout 180
app() { dc exec -T -u sail laravel.test "$@"; }
app php -r 'exit(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 3 && extension_loaded("pdo_mysql") ? 0 : 1);'
app php -v | tee "$out/php.txt"
app composer validate --strict
app composer check-platform-reqs --lock
app composer install --no-interaction --prefer-dist
app composer check-platform-reqs
app php artisan key:generate
app php artisan config:clear
app npm ci
app npm run build
app php vendor/bin/phpunit -c phpunit.mysql.xml --filter DatabaseCompatibilityTest
app php artisan migrate --env=testing
app php vendor/bin/phpunit -c phpunit.mysql.xml --fail-on-skipped --fail-on-incomplete --fail-on-warning --fail-on-risky --log-junit /var/www/html/mysql.xml | tee "$out/mysql.log"
cp mysql.xml "$out/"
app php artisan config:cache --env=testing
app php artisan config:show telescope
app php artisan config:clear
app php vendor/bin/pint --test
app composer audit --locked
app npm audit --audit-level=high
cmp composer.lock <(git -C "$root" show HEAD:composer.lock)
cmp package-lock.json <(git -C "$root" show HEAD:package-lock.json)
