# Demo mode (branch `demo`)

Everything here exists only on the `demo` branch. `main` is untouched by it, and the demo is off
unless `DEMO_MODE=true`, so a checkout of this branch with the flag off behaves exactly like main.

## What the demo does

- **Its own identity.** The demo name, mark, favicon and colours replace the client's on the login
  page, the admin sidebar, the storefront header, page titles and the Filament panel. The client's
  logo files are never referenced while the flag is on.
- **Accounts without passwords.** `/admin/login` lists one card per demo account; a click signs that
  user in. `/login` and the ordinary staff form still work for anyone who has a password.
- **Signed links.** `php artisan demo:link` prints a time-limited signed link per account, for
  sending to someone who should land straight in a role.
- **A timer that puts the data back.** `php artisan demo:reset` wipes the database, re-seeds it,
  wipes uploads and marks the date. The scheduler runs the check once a day and only acts when
  `DEMO_RESET_DAYS` have passed. A banner on every signed-in page says it is a demo and how long is
  left.
- **A brand you can change from the settings screen.** Settings → Demo identity edits the name in
  both languages, the taglines, the two colours and the contact details. The brand is stored in
  `storage/app/demo/brand.json`, outside the database, so a reset cannot take it: the seeder reads
  it back on every reset. That is the acceptance test in
  `tests/Feature/DemoResetAcceptanceTest.php`.

## Environment

```dotenv
APP_ENV=production
APP_DEBUG=false
DEMO_MODE=true
DEMO_RESET_DAYS=3          # 0 = never reset automatically
DEMO_RESET_TIME=03:00      # the scheduler checks once a day at this time
MAIL_MAILER=log            # a demo must not send real mail
MAIL_FROM_ADDRESS=hello@demo.test   # the domain the demo's contact addresses hang off
APP_NAME="Nova Pharma"     # every name the demo shows comes from this one value
```

`APP_NAME` is the demo's identity: the login page, the admin sidebar, the storefront, the page
titles, the legal line on the contact page, the contact addresses and the mail sender are all
derived from it. Change it and the whole demo changes name; nothing is typed into a view. The
Arabic name is the one thing `APP_NAME` cannot carry, so it has its own value
(`DEMO_BRAND_NAME_AR`).

Changing `DEMO_MODE` (or any `DEMO_*` value) needs `php artisan config:cache` and a PHP reload
before it takes effect: the config is cached, and the Filament panel reads the flag when it boots.
The login page, the colours and the banner follow the flag on the next request.

Optional overrides: `DEMO_BRAND_NAME`, `DEMO_BRAND_NAME_AR`, `DEMO_BRAND_TAGLINE`,
`DEMO_BRAND_TAGLINE_AR`, `DEMO_BRAND_COLOR`, `DEMO_BRAND_COLOR_DARK`, `DEMO_BRAND_EMAIL`,
`DEMO_BRAND_PHONE`.

Use the demo's **own database**. A reset runs `migrate:fresh`, so pointing `DB_*` at any database
that holds real data destroys it.

## First run on a new box

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan demo:reset --force        # wipe, seed, mark the date
php artisan demo:link                 # print the four signed links
php artisan config:cache && php artisan route:cache
```

Serve `public/` with the web server. The scheduler needs cron:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

`demo:reset` puts the app down, wipes, re-seeds and brings it back up; it refuses to run unless
`DEMO_MODE=true` and refuses without `--force` when the app is not in maintenance.

## Tests

```bash
php artisan test --filter=Demo
```

The demo tests cover the login cards, the SSO links (valid, tampered, expired), the identity on every
surface, the reset and its timer, the settings screen and the acceptance test above.

## Undoing it

The demo lives on this branch only. Nothing is merged to `main`, no client files were deleted, and
turning `DEMO_MODE` off restores the client's own identity and login without a code change.
