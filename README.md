# Laravel Starterkit

An open source starter kit for internal applications: Laravel 13, Inertia v3, React 19 (TypeScript), Tailwind v4, PostgreSQL and Pest.

"Internal" means software used by a known group of people, such as the staff of an organization, not a public application with open sign-up. Anyone is welcome to use it for their own internal applications.

Included: invite-only accounts with activation links, roles and permissions, an audit log and sign-in history, two-factor authentication, passkeys, account settings, and a server-side data table.

## Requirements

- PHP 8.5 with `pdo_pgsql`
- Composer 2
- Node.js 22 and pnpm
- PostgreSQL

## Create a new project

### From a clone or a GitHub template

```bash
git clone https://github.com/baledev/laravel-react-starterkit.git my-app
cd my-app
composer install
php artisan app:init "My App"
```

Check the database settings in `.env`, then:

```bash
composer setup
php artisan user:create-admin admin@example.com
```

`composer setup` creates the database if it does not exist and generates the coding agent skills in `.claude` with Laravel Boost. The last command prints the activation link of the first administrator.

### With Composer

The project is named after its directory.

```bash
composer create-project baledev/laravel-react-starterkit my-app --repository='{"type":"vcs","url":"https://github.com/baledev/laravel-react-starterkit.git"}' --stability=dev --remove-vcs
cd my-app
```

Check the database settings in `.env`, then run `composer setup` and `php artisan user:create-admin` as above.

`laravel new my-app --using=...` also runs the Composer hooks, but pass `--database=pgsql`. Without it the Laravel installer switches the project to SQLite.

### What `app:init` changes

| File                                                                                                                 | Change                                |
| -------------------------------------------------------------------------------------------------------------------- | ------------------------------------- |
| `.env`, `.env.example`                                                                                               | `APP_NAME`, `DB_DATABASE`             |
| `phpunit.xml`, `.github/workflows/tests.yml`                                                                         | Test database name                    |
| `composer.json`, `composer.lock`                                                                                     | Package name, description and license |
| `README.md`                                                                                                          | Replaced by a short project README    |
| `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, `SECURITY.md`, `.github/ISSUE_TEMPLATE`, `.github/PULL_REQUEST_TEMPLATE.md` | Removed                               |

The license in `composer.json` becomes `proprietary`; pass `--license=MIT` (or another SPDX identifier) to choose another. `LICENSE` stays, as the MIT License requires its notice to remain with the code that comes from this starter kit. The files are only removed and the README only replaced the first time a project is initialized, never by `--force`.

The page title, sidebar, web app manifest, mail sender, cache prefix and session cookie follow `APP_NAME`.

Options: `--package=vendor/name` sets the Composer package name, and `--force` renames a project that was already initialized. Rebuild the frontend afterwards.

### After initializing

- Replace `logo.svg`, the favicons and the `web-app-manifest-*.png` icons in `public/`.
- Extend the generated README, and add your own `SECURITY.md` or issue templates if the project needs them.
- Keep the notice in `LICENSE`; you may add your own copyright line.

## Development

```bash
composer dev        # server, queue worker, logs and Vite
composer ci:check   # everything CI runs
```

Tests use a real PostgreSQL database named in `phpunit.xml` (`<database>_testing`). Create it once:

```bash
createdb -U postgres laravel_starterkit_testing
```

Seeding in the `local` environment (`php artisan db:seed`) creates the administrator `test@example.com` with the password `password`.

Conventions are described in `CLAUDE.md`.

### Generate a resource

```bash
php artisan make:crud PurchaseOrder --fields="number,total:decimal?,is_urgent:boolean" --form=sheet
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
```

This creates the model, migration, factory, data table index page, create and edit forms (in a sheet, or on their own pages with `--form=page`), delete dialog, permission, sidebar link and Pest tests, following the conventions in `CLAUDE.md`. Field types are `string`, `text`, `integer`, `decimal`, `boolean` and `date`; add `?` to make a field optional. The stubs are in `stubs/crud`.

## Deployment

- Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL`.
- Behind a reverse proxy, set `TRUSTED_PROXIES`.
- Administrators create roles and choose their permissions on the Roles page. Deploying does not undo those changes.
- Administrators can deactivate or permanently delete other accounts. Deactivate people who leave, so their records are kept.
- Users cannot delete their own account. Set `ACCOUNT_SELF_DELETION=true` to allow it.
- The Audit log and Sign-ins pages show changes to accounts and roles, and who signed in, to roles with the "View audit log" permission. Changes are kept for 365 days (`AUDIT_LOG_RETENTION_DAYS`) and sign-ins for 90 (`SIGN_IN_RETENTION_DAYS`); `0` keeps them forever. They include names, email addresses and IP addresses, also of deleted accounts.
- Run the scheduler, which deletes expired records, with a cron entry: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`.
- On every deploy, run `php artisan migrate --force` and `php artisan db:seed --class=RolePermissionSeeder --force`.
- Build the frontend with `pnpm run build`, and keep a queue worker running (`php artisan queue:work`).

## Contributing

Bug reports, ideas and pull requests are welcome.

- [Contributing guide](CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Security policy](SECURITY.md): report vulnerabilities privately

## Credits

Built on the [Laravel React starter kit](https://github.com/laravel/react-starter-kit).

## License

Released under the [MIT License](LICENSE). Copyright (c) 2026 Hermansyah, Aplikantara.
