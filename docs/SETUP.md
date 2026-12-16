# Install and run the Class Replacement System

This guide shows how to run the project on your own computer. The setup builds a private local database with made-up data. You do not need a university database or an internet server.

The app was tested on Linux. The Windows 11 steps below use WSL 2. WSL 2 runs a small Linux space inside Windows. These Windows steps have not been run on a Windows computer yet. The software versions listed here are the ones Debian 13 gives you. If a step fails, stop there and tell me the command and the message. Do not change the setup to work around it.

## 1. Set up WSL 2 on Windows 11

If you already use Linux, skip to step 2. On Windows, open **PowerShell as administrator** and run:

```powershell
wsl --install -d Debian
```

Restart Windows if you are asked to. Open **Debian** from the Start menu. Make a Linux user name when asked. A simple name like `crsuser` is fine. To check the version, run `wsl --list --verbose` in PowerShell. Debian should show **version 2**. If it shows version 1, run `wsl --set-version Debian 2`.

If WSL is not on your computer, see [Microsoft's WSL guide](https://learn.microsoft.com/en-us/windows/wsl/install).

## 2. Install the required software

Run the rest of the commands in the **Debian terminal**, not in PowerShell. A terminal is the black text window where you type commands.

First, check your system. Run `cat /etc/os-release` and look for `VERSION_ID="13"`. Then, on Debian 13, run:

```sh
sudo apt update
sudo apt install composer nodejs npm php-cli php-curl php-mbstring php-pgsql php-xml php-zip postgresql unzip
export PATH="/usr/lib/postgresql/17/bin:$PATH"
```

Run the `export` line again in every new terminal that will start or stop the database. If you use another Linux system, install the same tools with its package manager. Add its PostgreSQL tools to `PATH` if needed.

Check the versions before you go on:

```sh
php -v
composer --version
node -v
npm -v
pg_ctl --version
```

This copy needs **PHP 8.4.1 or newer, but still PHP 8.4 or 8.5**, with PostgreSQL support. It also needs **Node.js 20.19 or newer in the 20.x series, or 22.12 or newer**. Debian 13 has the right packages. The default PHP 8.3 from Ubuntu 24.04 is too old for this release.

## 3. Set up the project and database

Copy or unpack the `CRS-portfolio-release` folder into your Linux home folder. On Windows, you can open `\\wsl.localhost\Debian\home` in File Explorer to find that folder. Keep the project in Linux. Do not run it from a Windows drive.

In the Linux terminal, go to the folder that holds `artisan`, then run:

```sh
cd ~/CRS-portfolio-release
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
npm run build
bash scripts/setup-local-postgres.sh demo
```

Run the last command **once**. It creates and starts a private PostgreSQL database, loads the made-up data, and writes your local settings to `.env`. The script stops if this setup already has a database or a `.env` file. Do not copy someone else's `.env`. Do not point this copy at another app's database.

## 4. Start and open the website

From the project folder, run:

```sh
(
  cd public
  env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_RUNTIME=1 \
    php -S 127.0.0.1:18080 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
)
```

Leave this terminal open. On Windows, open the site in Edge or Chrome:

- [Staff Login](http://127.0.0.1:18080/login/staff). Use `9011` for the demo lecturer or `9001` for the demo Programme Leader.
- [Student Login](http://127.0.0.1:18080/login/student). Use `99DFT0001` for the demo student.

All demo accounts use the same demo-only password. It is stored as `DEFAULT_PASSWORD` in [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php).

## 5. Set up email (optional)

By default, `.env` has `MAIL_MAILER=log`. With this setting, emails stay on your computer. The email worker writes them to `storage/logs/laravel.log`. You do not need an email account for this.

To send emails to a real inbox, use a mail service that only sends to your own test inbox. An approval can also send notices to the made-up student accounts. So keep log mode if your mail service cannot limit who gets the mail.

1. In your local `.env`, set `MAIL_MAILER=smtp`. Fill in `MAIL_HOST`, `MAIL_PORT` and `MAIL_FROM_ADDRESS` from your mail service. Set `MAIL_SCHEME`, `MAIL_USERNAME` and `MAIL_PASSWORD` if the service asks for them.
2. To get a lecturer's approval email, open **Settings → Profile** as the demo lecturer. Change **Email** to your test inbox before the email is made. Keep `.env` and its mail details private.
3. Restart the local website after you change `.env`. When emails are waiting, run this in a second Linux terminal, from the project folder:

   ```sh
   env -i PATH="$PATH" HOME="$HOME" CRS_PORTFOLIO_ENABLE_RUNTIME=1 \
     php artisan queue:work --stop-when-empty
   ```

The worker also works in log mode. It stops when the waiting messages are done. Class cancellation emails stay in the log even if real email is on.

## 6. Stop or start again later

Press **Ctrl+C** in the website terminal to stop the website. To stop the local database too, run:

```sh
pg_ctl -D "$HOME/.local/state/crs-portfolio-pg/data" -m fast -w stop
```

To start it again later, run the command below if the database is not running. Then do step 4 again to start the website. Do not run the setup script again.

```sh
pg_ctl -D "$HOME/.local/state/crs-portfolio-pg/data" \
  -l "$HOME/.local/state/crs-portfolio-pg/postgresql.log" -w start
```
