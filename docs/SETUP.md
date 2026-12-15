# Install and run the Class Replacement System

Use this guide to run the project on your own computer. The setup creates a private local database with fictional data. You do not need a university database or a public server.

The application was tested on Linux. The Windows 11 steps below use WSL 2, which runs Linux inside Windows, and those steps have not been run on a Windows computer. The package versions named here are the ones Debian 13 provides. If a step fails, stop there and report the command and its message instead of adapting the setup.

## 1. Set up WSL 2 on Windows 11

If you are already on Linux, skip to step 2. On Windows, open **PowerShell as administrator** and run:

```powershell
wsl --install -d Debian
```

Restart Windows if prompted. Open **Debian** from the Start menu and create a Linux user when asked. Use a simple name such as `crsuser`. Run `wsl --list --verbose` in PowerShell to confirm that Debian is using **version 2**. If it shows version 1, run `wsl --set-version Debian 2`. See [Microsoft's WSL installation guide](https://learn.microsoft.com/en-us/windows/wsl/install) if WSL is not available.

## 2. Install the required software

Run the remaining commands in the **Debian terminal**, not PowerShell. Run `cat /etc/os-release` to check that Debian shows `VERSION_ID="13"`. On Debian 13, install the tools with:

```sh
sudo apt update
sudo apt install composer nodejs npm php-cli php-curl php-mbstring php-pgsql php-xml php-zip postgresql unzip
export PATH="/usr/lib/postgresql/17/bin:$PATH"
```

Run the `export` line again in any new terminal that will start or stop the database. On another Linux distribution, install the same tools using its package manager and add its PostgreSQL tools to `PATH` if needed.

Check the installed versions before continuing:

```sh
php -v
composer --version
node -v
npm -v
pg_ctl --version
```

This copy needs **PHP 8.4.1 or later within PHP 8.4 or 8.5**, with PostgreSQL support. It also needs **Node.js 20.19 or later in the 20.x series, or 22.12 or later**. Debian 13 provides compatible packages. The default PHP 8.3 from Ubuntu 24.04 is not enough for this release.

## 3. Set up the project and database

Copy or extract `CRS-portfolio-release` into your Linux home folder. On Windows, you can open `\\wsl.localhost\Debian\home` in File Explorer to find that folder. Keep the project in Linux rather than running it from a Windows drive.

In the Linux terminal, go to the folder that contains `artisan`, then run:

```sh
cd ~/CRS-portfolio-release
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
npm run build
bash scripts/setup-local-postgres.sh demo
```

Run the last command **once**. It creates and starts a private PostgreSQL database, loads the fictional data, and writes the local settings to `.env`. The script stops if a database or `.env` already exists for this setup. Do not copy someone else's `.env` or connect this copy to another application's database.

## 4. Start and open the website

From the project folder, run:

```sh
(
  cd public
  env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_RUNTIME=1 \
    php -S 127.0.0.1:18080 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
)
```

Leave the terminal open. On Windows, open the site in Edge or Chrome:

- [Staff Login](http://127.0.0.1:18080/login/staff). Use `9011` for the demo lecturer or `9001` for the demo Programme Leader.
- [Student Login](http://127.0.0.1:18080/login/student). Use `99DFT0001` for the demo student.

The shared demo-only password is `DEFAULT_PASSWORD` in [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php).

## 5. Set up email (optional)

By default, `MAIL_MAILER=log` in `.env` keeps emails on your computer. The worker writes them to `storage/logs/laravel.log`. No email account is needed for this setting.

For real inbox delivery, use an approved outgoing mail service that only allows delivery to your own test inbox. An approval can also produce notices for the fictional student accounts, so keep log mode if your mail service cannot restrict recipients.

1. In your local `.env`, set `MAIL_MAILER=smtp`. Enter `MAIL_HOST`, `MAIL_PORT`, and `MAIL_FROM_ADDRESS` as supplied by the mail service. Set `MAIL_SCHEME`, `MAIL_USERNAME`, and `MAIL_PASSWORD` if the service requires them.
2. For a lecturer's approval email, set the demo lecturer's **Email** to your test inbox in **Settings → Profile** before the email is created. Keep `.env` and its mail credentials private.
3. Restart the local website after editing `.env`. In a second Linux terminal, from the project folder, run this command whenever there are emails waiting:

   ```sh
   env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_RUNTIME=1 \
     php artisan queue:work --stop-when-empty
   ```

The worker also works in log mode. It stops after processing the waiting messages. Class cancellation emails stay in the log even if real delivery is enabled.

## 6. Stop or start again later

Press **Ctrl+C** in the website terminal to stop the website. To stop the local database as well, run:

```sh
pg_ctl -D "$HOME/.local/state/crs-portfolio-pg/data" -m fast -w stop
```

To start it again later, run the command below if the database is not already running, then follow step 4 to start the website. Do not run the setup script again.

```sh
pg_ctl -D "$HOME/.local/state/crs-portfolio-pg/data" \
  -l "$HOME/.local/state/crs-portfolio-pg/postgresql.log" -w start
```
