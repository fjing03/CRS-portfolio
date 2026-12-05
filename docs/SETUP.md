# Run the portfolio locally

Use a non-root Linux account. This guide is for a local demo, not a public deployment. You need PHP with `pdo_pgsql` and the extensions in `composer.lock`, Composer, a Vite-compatible Node.js version with npm, and PostgreSQL server tools (`initdb`, `pg_ctl`, `psql`) on your `PATH`. The verified versions were PHP 8.5.13, Node 26.13.1 and npm 12.2.3.

## Install and start

Run from a fresh portfolio folder. Do not copy an `.env` or connect to an existing database.

```sh
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
npm run build
bash scripts/setup-local-postgres.sh demo
```

The setup script refuses to replace an existing `.env` or cluster. It creates a private `.env`, starts a PostgreSQL instance reachable only through `~/.local/state/crs-portfolio-pg/socket` on port `55439`, and verifies the data directory and database before applying migrations and seeding. All accounts and scheduled classes are fictional. Mail stays in the log.

Use an unused local port `18080`. From the project's root:

```sh
(
  cd public
  env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_RUNTIME=1 \
    php -S 127.0.0.1:18080 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
)
```

Open <http://127.0.0.1:18080/login/staff>. Sign in with `9011` (lecturer) or `9001` (Programme Leader). For student `99DFT0001`, use [student sign-in](http://127.0.0.1:18080/login/student). The shared demo-only password is `DEFAULT_PASSWORD` in [DatabaseSeeder](../database/seeders/DatabaseSeeder.php). Use a separate browser profile for each role. Stop the server with Ctrl+C.

### Try one replacement

A fresh seed has no requests. The first campus closure is **Monday of Week 8**; exact dates are set when you seed. As lecturer `9011`, find **BMIT1010** for that closure in My Replacements, arrange it in **B110** for **Friday of Week 9, noon to 2 p.m.**, and submit. As Programme Leader `9001`, open [Request Approval](http://127.0.0.1:18080/request-approval-ui), open the pending request and approve it. In the student's **Week 9** timetable, the replacement appears as a blue Friday block. The booking rules require three working days' notice; follow these steps soon after seeding.

## Run the two portfolio tests

From the project root, provision a **second** PostgreSQL instance, then run only the dedicated suite. This does not use the seeded demo database.

```sh
bash scripts/setup-local-postgres.sh suite
env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_TESTS=1 \
  CRS_PORTFOLIO_ENABLE_RUNTIME=1 php vendor/bin/phpunit --configuration phpunit.portfolio.xml
```

The suite uses `crs_portfolio_suite` through `~/.local/state/crs-portfolio-suite-pg/socket` on port `55440`. It verifies the connection, requires an unseeded schema and rolls back each test's fictional data. The inherited test suites are not part of this procedure.

Stop either PostgreSQL instance when done. For a later run, start its existing data directory with `pg_ctl -D <data-directory> -l <server-log> -w start` rather than running the setup script again.

```sh
pg_ctl -D "$HOME/.local/state/crs-portfolio-pg/data" -m fast -w stop
pg_ctl -D "$HOME/.local/state/crs-portfolio-suite-pg/data" -m fast -w stop
```
