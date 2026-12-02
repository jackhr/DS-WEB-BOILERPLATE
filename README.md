# DS Web Boilerplate

The starting point for every Tropical Studios site, and the home of **core**: the shared PHP in `core/`
(router, database, sessions, CSRF, login, uploads, migrator, admin portal). The rules every site follows are in
[`core/STANDARD.md`](core/STANDARD.md). Read that first.

## Using this boilerplate

**Start a new site:** copy everything except `.git/` into the new repo, then:

1. Fill in `site.json`, `config/config.php` (`app.name`, `session.name`) and `.env.example`.
2. Replace `app/pages/`, `app/partials/` and `public/assets/` with the site's own pages and design.
3. Add the site's tables as `database/migrations/0001_*.sql`, data functions in `app/data/`, admin screens in
   `app/admin/`. A site without a database or admin sets `"database": false` / `"admin": false` in `site.json`
   and removes the `Panel::mount` line from `app/routes.php`.
4. Rewrite this README for the site: keep the seven numbered headings below, delete this section.
5. Run `php core/bin/check-layout.php`.

**Change core:** only here, never inside a site. After the change:

1. Bump `core/VERSION` and run `php core/bin/build-manifest.php`.
2. Commit, tag the release (`core-vX.Y.Z`) and push.
3. In each site, replace `core/` with the new release and run its migrations and layout check.

**Convert an existing site:** read its live schema first (as the baseline migration), keep every old URL working
with a redirect in `app/redirects.php` or `app/routes.php`, and change no page copy or design while converting.

## 1. What this site is

One paragraph: who the client is, what the site does, which parts come from the database.

## 2. Where it lives

| | |
|---|---|
| Production | https://example.com (branch `main`) |
| Staging | https://staging.example.com (branch `staging`, password-protected, not indexed) |
| Server | cPanel account in `site.json` |
| Document root | `public/`: the only folder the web server may serve |
| Database | MySQL; name and user are in the server's `.env` (`DB_NAME`, `DB_USER`) |
| PHP | version in `site.json` |

## 3. How to edit content

**Data:** log in at `/admin`. List each admin screen and what it manages. **Admin users, Audit log, Password**
are shared admin tools; every change is recorded in the audit log.

**Page text** lives in `app/pages/` and the menus/footer in `app/partials/`. These are HTML files: edit the
words between the tags. Leave anything inside `<?= ... ?>` or `<?php ... ?>` alone. Then: commit → push to
`staging` → check the staging site → open a pull request from `staging` into `main` on GitHub → merge.

## 4. Running it locally

Needs PHP 8.3 (with `mysqli` and `gd`) and a local MySQL or MariaDB (MAMP is fine).

```sh
cp .env.example .env              # set APP_ENV=local, APP_URL=http://127.0.0.1:8080 and your DB_* values
php core/bin/migrate.php          # creates all tables in an empty database
php core/bin/create-admin.php you@example.com "Your Name"        # asks for a password
php -S 127.0.0.1:8080 -t public public/index.php
```

Then open http://127.0.0.1:8080 and http://127.0.0.1:8080/admin. Copy `public/uploads/` from the server (or a
backup) to see uploaded images locally.

Before pushing, run `php core/bin/check-layout.php`.

## 5. Deploying

Push to `staging` → staging site. Merge a pull request from `staging` into `main` → production.

**The pipeline is not live yet.** Until it is, nothing deploys automatically.

When it is: a deploy runs `php -l` on every file and `core/bin/check-layout.php`, builds `frontend/` if present,
backs up the database, runs `php core/bin/migrate.php`, and copies the code into place. It never touches
`public/uploads/`, `storage/` or `.env`.

## 6. Server-only data and backups

None of these are in git; they exist only on the server and must be backed up there:

- `.env`: settings and database password
- `public/uploads/`: everything uploaded through the admin
- `storage/`: logs, sessions, cache
- the MySQL database

## 7. Database

Schema changes are plain SQL files in `database/migrations/`, applied in file-name order by
`php core/bin/migrate.php` (core's own tables come from `core/migrations/`). Applied files are recorded in the
`schema_migrations` table and never run twice. `--dry-run` lists what would run. Never edit a migration that
has run anywhere; add a new one. `database/seeds/` holds sample data for local and staging only.
