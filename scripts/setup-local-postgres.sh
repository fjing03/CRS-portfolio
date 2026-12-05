#!/usr/bin/env bash
# Create a new private PostgreSQL cluster. This script never resets an existing one.
set -euo pipefail

mode=${1:-}
case "$mode" in
  demo) name=crs_portfolio; role=crs_portfolio_app; port=55439; dir=crs-portfolio-pg ;;
  suite) name=crs_portfolio_suite; role=crs_portfolio_suite; port=55440; dir=crs-portfolio-suite-pg ;;
  *) printf 'Usage: bash scripts/setup-local-postgres.sh demo|suite\n' >&2; exit 2 ;;
esac

cd "$(dirname "${BASH_SOURCE[0]}")/.."
refuse() { printf '%s\n' "$*" >&2; exit 1; }
[[ -f vendor/autoload.php ]] || refuse 'Install Composer dependencies first.'
user=$(id -un)
[[ $EUID != 0 && "$user" =~ ^[a-zA-Z0-9_]+$ ]] || refuse 'Use a non-root local account with a simple username.'
[[ "${HOME:-}" =~ ^/[a-zA-Z0-9/_\ .-]+$ && "$(realpath "$HOME")" == "$HOME" ]] || refuse 'Use an absolute, non-symlinked HOME path.'
[[ ! -e bootstrap/cache/config.php && ! -L bootstrap/cache/config.php ]] || refuse 'Cached Laravel configuration is not allowed.'
for f in .env.portfolio-setup-unused .env.portfolio-setup-unused.testing; do
  [[ ! -e "$f" && ! -L "$f" ]] || refuse "Unexpected environment file: $f"
done
if [[ "$mode" == demo ]]; then
  [[ ! -e .env && ! -L .env ]] || refuse 'An .env already exists. Nothing was changed.'
fi
for tool in php initdb pg_ctl psql; do command -v "$tool" >/dev/null || refuse "Missing tool: $tool"; done

base="$HOME/.local/state/$dir"
socket="$base/socket"
data="$base/data"
[[ ! -e "$base" && ! -L "$base" ]] || refuse "Cluster path already exists: $base"
umask 077
mkdir -p "$HOME/.local/state"
[[ "$(realpath "$HOME/.local/state")" == "$HOME/.local/state" ]] || refuse 'The local state directory must not be symlinked.'
mkdir -m 700 "$base" "$socket"
clean=(env -i PATH="$PATH" HOME="$HOME" LC_ALL=C)
"${clean[@]}" initdb -D "$data" --username="$user" --auth-local=peer --auth-host=scram-sha-256 --encoding=UTF8 --locale=C > "$base/initdb.log" 2>&1
printf "\nlisten_addresses = ''\nport = %s\nunix_socket_directories = '%s'\nunix_socket_permissions = 0700\n" "$port" "$socket" >> "$data/postgresql.conf"
printf '\nportfolio_peer %s %s\n' "$user" "$role" >> "$data/pg_ident.conf"
{ printf 'local %s %s peer map=portfolio_peer\n' "$name" "$role"; awk '1' "$data/pg_hba.conf"; } > "$base/pg_hba.conf"
mv "$base/pg_hba.conf" "$data/pg_hba.conf"
"${clean[@]}" pg_ctl -D "$data" -l "$base/postgresql.log" -w start

admin=("${clean[@]}" psql -X -v ON_ERROR_STOP=1 -h "$socket" -p "$port" -U "$user")
probe="SELECT current_database(),current_setting('data_directory'),current_setting('port'),current_setting('unix_socket_directories'),current_setting('listen_addresses')='',inet_server_addr() IS NULL"
verify() { [[ $("${admin[@]}" -d "$1" -Atc "$probe") == "$1|$data|$port|$socket|t|t" ]] || refuse 'PostgreSQL target did not match the new local cluster.'; }
verify postgres
"${admin[@]}" -d postgres -c "CREATE ROLE $role LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;"
if [[ "$mode" == suite ]]; then
  "${admin[@]}" -d postgres -c "GRANT pg_read_all_settings TO $role;"
fi
"${admin[@]}" -d postgres -c "CREATE DATABASE $name OWNER $role TEMPLATE template0;"
verify "$name"

# No caller DB settings are inherited. The migrator verifies Laravel's resolved target.
key=$("${clean[@]}" php -r 'echo base64_encode(random_bytes(32));')
"${clean[@]}" CRS_PORTFOLIO_ENABLE_RUNTIME=1 PORTFOLIO_SETUP_MODE="$mode" \
  APP_CONFIG_CACHE="$PWD/bootstrap/cache/config.php" APP_ENV=local APP_KEY="base64:$key" \
  APP_DEBUG=false APP_MOCK_FALLBACK=false DB_CONNECTION=pgsql DB_URL= DB_HOST="$socket" \
  DB_PORT="$port" DB_DATABASE="$name" DB_USERNAME="$role" DB_PASSWORD= \
  MAIL_MAILER=log CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->loadEnvironmentFrom('.env.portfolio-setup-unused');
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$config = $app->make('config');
$settings = $config->get('database.connections.pgsql');
if ($config->get('database.default') !== 'pgsql' || $settings['driver'] !== 'pgsql' || ! empty($settings['url'])
    || $settings['host'] !== getenv('DB_HOST') || (string) $settings['port'] !== getenv('DB_PORT')
    || $settings['database'] !== getenv('DB_DATABASE') || $settings['username'] !== getenv('DB_USERNAME')) {
    throw new RuntimeException('Laravel database configuration did not match the verified cluster.');
}
$db = $app->make('db')->connection();
$identity = $db->selectOne("SELECT current_database() AS db, current_user AS role, current_setting('port') AS port, inet_server_addr() IS NULL AS socket");
if ($identity->db !== getenv('DB_DATABASE') || $identity->role !== getenv('DB_USERNAME')
    || $identity->port !== getenv('DB_PORT') || $identity->socket !== true) {
    throw new RuntimeException('Laravel connection identity check failed.');
}
if ($db->table('pg_tables')->where('schemaname', 'public')->exists()) {
    throw new RuntimeException('Target already has tables. Nothing was migrated.');
}
$commands = getenv('PORTFOLIO_SETUP_MODE') === 'demo' ? ['migrate', 'db:seed'] : ['migrate'];
foreach ($commands as $command) {
    $status = $kernel->call($command, ['--no-interaction' => true]);
    echo $kernel->output();
    if ($status !== 0) {
        exit($status);
    }
}
PHP

if [[ "$mode" == demo ]]; then
  (set -o noclobber; printf '%s\n' 'APP_NAME="CRS Portfolio"' 'APP_ENV=local' "APP_KEY=base64:$key" \
    'APP_DEBUG=false' 'APP_URL=http://127.0.0.1:18080' 'APP_MOCK_FALLBACK=false' \
    'DB_CONNECTION=pgsql' "DB_HOST=\"$socket\"" "DB_PORT=$port" "DB_DATABASE=$name" "DB_USERNAME=$role" \
    'SESSION_DRIVER=database' 'CACHE_STORE=database' 'QUEUE_CONNECTION=database' \
    'MAIL_MAILER=log' 'MAIL_FROM_ADDRESS=portfolio@example.test' > .env)
fi
printf 'Ready: %s, socket %s, port %s\n' "$name" "$socket" "$port"
printf 'Stop with: pg_ctl -D "%s" -m fast -w stop\n' "$data"
