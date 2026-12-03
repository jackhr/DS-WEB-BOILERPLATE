# DS Web Boilerplate

The starting point for every Tropical Studios site, and the home of **core**: the shared PHP in `core/`
(router, database, sessions, CSRF, login security, uploads, email, migrator, deploys). Core has no screens: each site's
admin portal is its own code in `app/admin/`, started from the starter admin here. The rules every site follows are in
[`core/STANDARD.md`](core/STANDARD.md). Read that first.

## Using this boilerplate

**Start a new site:** copy everything except `.git/` into the new repo, then:

1. Fill in `site.json`, `config/config.php` (`app.name`, `session.name`) and `.env.example`.
2. Replace `app/pages/`, `app/partials/` and `public/assets/` with the site's own pages and design.
3. Add the site's tables as `database/migrations/0001_*.sql` and data functions in `app/data/`.
4. Shape the admin for this site: copy `app/admin/example.php` (and its view) for each table, add the routes to
   `app/admin/routes.php` and the menu links to `app/admin/views/layout.php`, delete the example, and restyle
   `public/admin/assets/admin.css` and the views as the site needs. Keep the account screens (log in, admin users,
   audit log, password). A site without a database or admin sets `"database": false` / `"admin": false` in
   `site.json`, deletes `app/admin/` and `public/admin/`, and removes the admin line from `app/routes.php`.
5. Rewrite this README for the site: keep the seven numbered headings below, delete this section.
6. Run `php core/bin/check-layout.php`.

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
| Staging | https://staging.example.com (branch `staging`, not indexed) |
| Server | cPanel account in `site.json` |
| Code on the server | `/home/<cpanel user>/sites/<domain>/production/` and `…/staging/`, outside `public_html`; each domain's document root is that folder's `public/` |
| Database | MySQL; name and user are in the server's `.env` (`DB_NAME`, `DB_USER`) |
| PHP | version in `site.json` |

## 3. How to edit content

**Data:** log in at `/admin`. List each admin screen and what it manages. **Admin users, Audit log, Password**
manage the admin accounts; every change is recorded in the audit log.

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

Push to `staging` → staging.example.com within a minute or two. Merge a pull request from `staging` into `main` →
production. Nobody pushes to `main` directly.

How it works: on every push GitHub runs the `ci` workflow. Its `checks` job checks PHP syntax and the layout.
When that passes on `staging` (or on `main`, for a merged pull request from `staging`), the `deploy` job rings
the site's deploy doorbell (`https://<domain>/_deploy`) and waits. The server then runs `core/bin/deploy.sh`,
which verifies the commit with GitHub again, backs up the database to `storage/backups/`, runs the new
migrations and switches the site to the new commit. If anything is wrong (uncommitted changes on the server,
failed checks, a failed migration) the site stays as it was and the `deploy` job fails on GitHub with the reason.
A direct push to `main` is never deployed. Log: `storage/logs/deploy.log`. Deploys never touch `public/uploads/`,
`storage/` or `.env`.

**Setting up a checkout on the server** (once per branch; production uses `main` and `production/`):

1. cPanel → Git Version Control → Create: clone `https://github.com/<owner>/<repo>.git` into
   `/home/<cpanel user>/sites/example.com/staging`, branch `staging`.
2. Create the database and a user with SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES on it.
3. Create `staging/.env` from `.env.example` (`APP_ENV=staging`, `APP_URL=https://staging.example.com`) and
   `chmod 600 .env`.
4. Point the domain's document root at `…/staging/public` (untick "Share document root") and set its PHP
   version in MultiPHP Manager. If cPanel changes `public/.htaccess`, commit that change so the checkout stays clean.
5. In Terminal: `php core/bin/migrate.php`, then `php core/bin/create-admin.php <email> "<name>"`.
6. Doorbell: generate a secret (`openssl rand -hex 32`), put it in the checkout's `.env` as `DEPLOY_SECRET=…` and
   in the GitHub repo as the Actions secret `DEPLOY_SECRET` (same value for staging and production).
7. Optional: cPanel → Cron Jobs → every 15 minutes, a safety net that retries a deploy if a ring was lost (without it, re-run the failed `deploy` job on GitHub):
   `/bin/bash /home/<cpanel user>/sites/example.com/staging/core/bin/deploy.sh`

## 6. Server-only data and backups

None of these are in git; they exist only on the server and must be backed up there:

- `.env`: settings and database password
- `public/uploads/`: everything uploaded through the admin
- `storage/`: logs, sessions, cache, and the database backup taken before each deploy (`storage/backups/`, newest 10)
- the MySQL database

## 7. Database

Schema changes are plain SQL files in `database/migrations/`, applied in file-name order by
`php core/bin/migrate.php` (core's own tables come from `core/migrations/`). Applied files are recorded in the
`schema_migrations` table and never run twice. `--dry-run` lists what would run. Never edit a migration that
has run anywhere; add a new one. `database/seeds/` holds sample data for local and staging only.
