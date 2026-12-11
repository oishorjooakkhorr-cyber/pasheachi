# PasheAchi: Your Hands Back Home

PasheAchi ("I am beside you") is a web app that lets Bangladeshi expatriates (probashis) arrange everyday help for their family members back home: doctor-visit escorts, medicine and grocery delivery, bill payment, property checks and more. Verified local runners accept the errands and upload photo proof. The family member confirms the handover with a one-time code, and the client's payment is held in escrow until then.

Built for CSE470 (Software Engineering), Section 5. The full requirements are in the team's SRS document (PasheAchi_SRS on Google Docs).

## Tech stack

- PHP 8.3+ and Laravel 13 (MVC)
- Blade templates styled with Bootstrap 5
- MariaDB 10.4 (the MySQL-compatible server bundled with XAMPP)
- Laravel Breeze for login and registration

## Team

- Oishorjo Akkhor: client and family side
- Antik Mahmud: pricing, matching and payments
- Wahida Hujaifa Satu: runner side
- Mohammad Jawad Bin Mujib: admin and system

## Setup

### 1. Install the tools (once)

| Tool | Check it works with |
|---|---|
| [Git](https://git-scm.com/) | `git --version` |
| PHP 8.3 or newer | `php -v` |
| [Composer](https://getcomposer.org/) | `composer -V` |
| [Node.js](https://nodejs.org/) (LTS) | `node -v` |
| [XAMPP](https://www.apachefriends.org/) | Start **MySQL** in the XAMPP Control Panel |

The whole team uses XAMPP's MySQL (MariaDB 10.4) so everyone has the same database server. XAMPP's own PHP can be older than 8.3. If `php -v` shows 8.2 or lower, install PHP 8.3+ separately and make sure your terminal uses it; you only need XAMPP for MySQL.

### 2. Get the code

Ask Oishorjo to add you as a collaborator on GitHub, then:

```bash
git clone https://github.com/oishorjooakkhorr-cyber/pasheachi.git
cd pasheachi
```

### 3. Install the libraries

This creates `vendor/` and `node_modules/`, which are not on GitHub.

```bash
composer install
npm install
```

### 4. Create your settings file

`.env` holds your private settings and is not on GitHub. Copy the template and generate the app key:

```bash
cp .env.example .env
php artisan key:generate
```

In Windows Command Prompt, use `copy .env.example .env` instead of `cp`.

`.env.example` connects to MySQL as `root` with no password, which is XAMPP's default. If your MySQL has a password, set `DB_PASSWORD` in `.env`.

### 5. Create the database

With MySQL running in XAMPP, open http://localhost/phpmyadmin, click **New**, name the database `pasheachi` and click **Create**. Leave it empty.

### 6. Build the tables and add the demo data

```bash
php artisan migrate --seed
```

This creates all the tables and fills in the errand categories, currency rates and the demo accounts below.

Then link the storage folder, so the proof photos and runner profile photos can be shown in the browser:

```bash
php artisan storage:link
```

On Windows this needs Developer Mode turned on, or a terminal opened as Administrator.

### 7. Start the app

Run each command in its own terminal and keep both open:

```bash
npm run dev
```

```bash
php artisan serve
```

Open http://localhost:8000.

### 8. Log in with a demo account

Every demo password is `password`.

| Role | Email |
|---|---|
| Admin | `admin@pasheachi.test` |
| Client | `client@pasheachi.test` |
| Runner (Dhaka) | `runner.dhaka@pasheachi.test` |
| Runner (Sylhet) | `runner.sylhet@pasheachi.test` |
| Runner (Chattogram) | `runner.chattogram@pasheachi.test` |
| Runner waiting for approval | `runner.pending@pasheachi.test` |

New sign-ups through the register page are always clients.

## After pulling new work

```bash
git pull
composer install
npm install
php artisan migrate:fresh --seed
```

`migrate:fresh --seed` wipes your local database and rebuilds it with fresh demo data, so any accounts you registered yourself are deleted.

## Tests

```bash
php artisan test
```

The tests use their own in-memory SQLite database, so they never touch your `pasheachi` data.

## Common problems

| Error | Fix |
|---|---|
| `Vite manifest not found` | `npm run dev` isn't running. Start it. |
| `SQLSTATE[HY000] [2002]` or "Connection refused" | MySQL isn't started in XAMPP. |
| `Unknown database 'pasheachi'` | Create the database (step 5). |
| Proof or profile photos show as broken images | Run `php artisan storage:link` (step 6). |
| `Access denied for user 'root'` | Your MySQL password doesn't match `DB_PASSWORD` in `.env`. |
| `Your PHP version does not satisfy…` during `composer install` | Your PHP is older than 8.3 (see step 1). |
