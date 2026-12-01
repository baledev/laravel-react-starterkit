# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository. The `laravel-boost-guidelines` block at the end is rewritten by `php artisan boost:update`; edit only the text above it.

## Stack

Laravel 13 + Inertia v3 + React 19 (TypeScript), Fortify, spatie/laravel-permission, Wayfinder, Tailwind v4, shadcn components built on Base UI, PostgreSQL, Pest. JavaScript packages use **pnpm**, and Vite runs through **Vite+** (`vp`). Built on the Laravel React starter kit.

## Commands

```bash
composer setup          # install, create .env and key, migrate, seed roles, generate agent skills, build
composer dev            # all dev processes (php artisan dev)

php artisan test --compact                                       # all tests
php artisan test --compact tests/Feature/Auth/ActivationTest.php # one file
php artisan test --compact --filter="accepts a link only once"   # one test

composer lint           # Pint, fixes files
composer types:check    # PHPStan/Larastan, level 7 (tests/ is not analysed)
pnpm run check          # frontend lint + format check (check:fix to apply)
pnpm run types:check    # tsc
pnpm run build

composer test           # Pint check + PHPStan + tests
composer ci:check       # what CI runs: frontend check, tsc, composer test
```

- Tests run against a real PostgreSQL database, `laravel_starterkit_testing` (see `phpunit.xml`), which must exist.
- Feature tests render the Blade root view, so they need either `pnpm run build` output or a running Vite dev server. Inertia assertions also fail if the page component file does not exist.
- `resources/js/{actions,routes,wayfinder}` are generated and gitignored. After changing routes or controllers, run `php artisan wayfinder:generate --with-form` (the Vite dev server and build also do it) before type checking.
- `resources/js/types/permissions.ts` is generated too, but committed. Run `php artisan permissions:types` after changing the `Permission` enum; a test fails while it is stale.

## Architecture

### This is a starter kit

New projects are made from this repository and renamed with `php artisan app:init`, which rewrites the name in `.env`, `.env.example`, `phpunit.xml`, the CI workflow, `composer.json` (including `license`, `proprietary` unless `--license` is given). On the first run only it also deletes the files listed in `InitializeProject::STARTER_FILES` (changelog, community files and templates) and replaces `README.md` with a short project README; `LICENSE` is always kept. Do not remove those files from the starter kit repository by hand. A project counts as not yet initialized while `composer.json` is named `InitializeProject::STARTER_PACKAGE`.

- Read the application name from `config('app.name')` (the `name` shared prop in React) instead of writing it into files. When a file must contain the name or something derived from it, teach `app:init` to rewrite it and cover it in `tests/Feature/Console/InitializeProjectTest.php`.
- The web app manifest is a route in `routes/web.php`, not a file in `public/`.
- `DatabaseSeeder` creates its test administrator only in the `local` environment.

### Accounts are invite-only

There is no self-registration, email password reset or email verification: those Fortify features are disabled in `config/fortify.php`, and the application has no actions for them.

Lifecycle:

1. An admin creates a user at `/admin/users`, or `php artisan user:create-admin {email}` bootstraps or recovers an administrator.
2. `Actions/Invitations/GenerateActivationLink` is the single way into the pending state. It revokes every credential, so regenerating a link for an active user resets the account. It is also how a deactivated account is reactivated.
3. `activation_token` holds only the SHA-256 hash. The plain link exists once, flashed to the UI as `activationLink`.
4. `Actions/Invitations/ActivateAccount` consumes the token under a row lock and sets `is_active`.

`Actions/Users/DeactivateAccount` shuts an account out: it sets `deactivated_at`, clears `is_active` and any activation link, and revokes every credential. `Actions/Users/RevokeCredentials` (password, sessions, remember token, 2FA, passkeys) is shared by both actions, so a new kind of credential must be revoked there. The status shown for an account (`active`, `deactivated`, `pending`, `expired`) comes from `User::activationStatus()` and its matching `withActivationStatus` scope.

Administrators delete accounts permanently (no soft deletes); deactivation is the way to keep the account of someone who has left. Tables that must keep their history should reference users with a restricting foreign key. Administrators cannot edit, deactivate, delete or reset their own account from `/admin/users`.

`is_active` is enforced in two places: `Fortify::authenticateUsing` (password login) and the `EnsureAccountIsActive` web middleware (existing sessions and passkey login). The column defaults to `false`, so code that creates a usable user outside this flow must set it. The factory defaults to active; use `->pending($token)` for the other state.

Activation links must follow the host the admin is browsing, so the app runs unchanged on a LAN IP or a public domain. Do not force a root URL. `APP_URL` applies only to console-generated links (and to the passkey relying party); reverse proxies are configured with `TRUSTED_PROXIES`.

Users cannot delete their own account unless `ACCOUNT_SELF_DELETION` is enabled (`config/account.php`).

### The last administrator

An active account with `manage-users` must always remain. The `ProtectsLastAdministrator` concern (used by `User` instead of `HasRoles`) makes `delete()`, deactivating through `save()`, `removeRole()`, `syncRoles()`, `revokePermissionTo()` and `syncPermissions()` throw `LastAdministratorException`, which returns the user to the previous page with an error toast. Change accounts through these model methods: query builder writes and `roles()->detach()` skip the check. `user:create-admin` is the only exception, so that access can be recovered from the console.

`App\Models\Role` (set in `config/permission.php`; use it instead of the Spatie class) applies the same check to `delete()`, `revokePermissionTo()` and `syncPermissions()` on a role. It also throws `ProtectedRoleException` when the administrator role (`Role::ADMINISTRATOR`) would be renamed, deleted or lose a permission in `Permission::essential()`. `permissions()->detach()` and changes made from the permission's side skip both checks.

### Authorization

Routes are gated by permission (`can:manage-users`), not role name. Permissions are defined only in the `App\Enums\Permission` enum. To add one:

1. Add the case with its `label()` and `description()`.
2. Run `php artisan permissions:types`.
3. Gate the routes with it. The seeder, the role pages, the `auth.can.*` shared props and their `Can` type follow the enum.

Roles and their permissions are managed at `/admin/roles` (`manage-roles`), so the database, not the code, says what a role may do. `RolePermissionSeeder` must be run on deploy and seeded in any test that relies on roles. It only adds what is missing: the administrator role receives each new permission once and always has the essential ones, and other starting roles are created only together with the administrator role. Keep it from undoing changes made in the interface.

The frontend only learns what the user may do from `auth.can.*`; `auth.user` is deliberately sent without relations.

### Audit log and sign-in history

`audit_logs` holds changes to accounts, roles and permissions, and `sign_ins` successful and failed sign-ins. Both are shown at `/admin/audit-log` and `/admin/sign-ins` (`view-audit-log`). It is our own implementation, without a package.

- `Actions/Audit/RecordAuditLog` writes a change. Creating, renaming and deleting a `User` or `Role` is recorded by its observer, and role and permission changes by the `RecordsAccessChanges` concern, so the model methods that the last administrator checks rely on are also what gets recorded. Query builder writes, `roles()->detach()` and changes from the role's or permission's side leave no trace.
- Anything else is recorded by the code that means it: add an `AuditEvent` case with its `label()` and call the action there, inside the same transaction as the change. Two-factor and passkey changes are picked up from their events in `Listeners/RecordAccountSecurityChanges`. A new kind of credential needs its own events.
- Never put secrets in `changes`.
- Outside an HTTP request (console, seeders, queued jobs) a change has no actor and no IP address.
- Sign-ins come from auth events (`Listeners/RecordSignIns`), except a rejected passkey, which is recorded in `bootstrap/app.php`. Attempts stopped by rate limiting are not recorded. A new way of signing in needs a `SignInMethod` case.
- Neither table has a foreign key to users, unlike other history: accounts stay deletable, so records keep a copy of the actor, subject and email address.
- Records are pruned by the scheduled `model:prune` after the periods in `config/audit.php`.

### Error pages

`AppServiceProvider::configureErrorPages` renders `pages/error.tsx` for 403, 404, 500 and 503, and sends an expired page (419) back with a toast. JSON responses are left alone, and with `APP_DEBUG` on a 500 keeps Laravel's debug page. The page has no layout and must not rely on shared props, which are missing when the error happens before `HandleInertiaRequests` runs. A new status needs both the list in the provider and an entry in the page.

### Routing and frontend

- `routes/web.php` requires `settings.php` and `admin.php`. Fortify registers the auth routes itself; its Inertia views are mapped in `FortifyServiceProvider`.
- Layouts are chosen from the page name in `resources/js/app.tsx` (`auth/*`, `settings/*`, otherwise the app layout). Pages set titles and breadcrumbs through a static `Page.layout` object.
- Shared props and flash data are typed in `resources/js/types/global.d.ts`; add new keys there. `Inertia::flash('toast', ...)` is displayed globally.
- Validation rules for profile and password fields are traits in `app/Concerns`, shared by Form Requests, actions and commands.
- `resources/js/components/ui` holds shadcn "base-nova" components, excluded from lint and format. They are Base UI primitives: compose with the `render` prop, not `asChild`.
- Install shadcn components only with `pnpm dlx shadcn@latest add <component>` (such as `pnpm dlx shadcn@latest add empty`). Do not write or copy their files by hand, and do not use another command such as `pnpm exec shadcn` or `npx shadcn`.
- Empty states use the `Empty` component from `components/ui/empty`; `DataTable` already renders one when there are no rows.
- UI text is written in English and translated, see Language and timezone. Commit messages are conventional commits written in Indonesian.

### Language and timezone

- The interface exists in English (US) and Indonesian (`App\Enums\SupportedLocale`). `APP_LOCALE` is the default and the language switcher in the header (`components/language-switcher.tsx`, `PUT /locale`) stores the visitor's choice in an unencrypted `locale` cookie, read by the `SetLocale` middleware. A new language needs an enum case, `lang/{locale}.json`, `lang/{locale}/*.php` and its entry in `resources/js/lib/format.ts`.
- English text is the translation key, in PHP (`__('Text')`) and in React (`t('Text')`). `lang/{locale}.json` is the single source: `HandleInertiaRequests` shares it as `translations` and `LocaleLayout` hands it to react-i18next. Server strings use no placeholders; React strings use `{{name}}`. Never build a sentence by concatenating, translate it whole.
- In a component, use `useTranslation()`. At module scope (table columns, constants) keep the English text as data and translate where it is rendered (`t(title)`), or use `i18n.t()` inside render functions. `Heading`, `Breadcrumbs`, `NavMain`, `DataTable` and its filters already translate the text they are given.
- Add every new string to `lang/id.json`. `tests/Feature/TranslationsTest.php` fails for a literal `__('…')` or `t('…')` without a translation. Keys built from variables are not found, so add those by hand.
- Dates are stored and handled in UTC (`config('app.timezone')` stays `UTC`). `APP_TIMEZONE` is only the display timezone (`config('app.display_timezone')`), shared as `timezone`. Format dates and numbers in React with `useFormatter()` (or `<DateTime />` in table cells), never with `toLocale*()`, which would follow the browser.

### Dashboard

`DashboardController` adds a prop only when the user has the permission to see its data, and defers it with `Inertia::defer`, grouped by section. `pages/dashboard.tsx` shows each section behind the matching `auth.can.*`, with a skeleton as the `Deferred` fallback, and a welcome state when the user may see none. Build sections from `SectionCards` (headline figures, inside an `@container/main` element) and `ListCard` (a few records with a link to their index page).

### Index pages use the data table

Every index page that lists records uses `DataTable` from `resources/js/components/data-table` (modelled on https://ui.shadcn.com/examples/tasks, on TanStack Table v9). Do not hand-write `<table>` markup, pagination links or filter controls. Extend these components when something is missing. Reference: `pages/admin/users/index.tsx`, `UserController@index`, `UserIndexRequest`, `tests/Feature/Admin/UserIndexTest.php`.

Searching, filtering, sorting and paging happen on the server and live in the query string (`search`, `sort`, `direction`, `per_page`, `page`, `filters[key][]`).

Backend:

- Create a Form Request extending `App\Http\Requests\DataTableRequest`. List the sortable columns in `sortableColumns()` (the first is the default) and every filter with its allowed values in `filterOptions()`. Authorization stays on the route.
- Apply `searchPattern()` (with `ilike`), `selected('key')`, `sortColumn()`, `sortDirection()` and `perPage()` to the query, add a unique tie-breaker (`orderBy('id')`), and call `withQueryString()`.
- Send the paginator, with rows mapped through `through()` to only the fields the page needs, plus `'query' => $request->tableState()`.
- Use `paginate()` for the full paginator (page numbers and totals). Use `simplePaginate()` for large or fast-growing tables where counting is too expensive. The component picks the matching pagination from the response.

Frontend:

- `<DataTable columns paginator query />` is the minimum. `searchPlaceholder`, `filters` (faceted, multi-select; `key` matches `filterOptions()`), `actions` (toolbar buttons) and `bulkActions` are optional.
- Define columns with `createDataTableColumnHelper<Row>()`, at module scope or memoized. Rows need a unique `id`.
- Sorting is opt-in: set `enableSorting: true`, use `DataTableColumnHeader` as the header, and allow the column in the request class.
- Give hideable columns a `meta.title` for the View menu. Columns that must stay visible set `enableHiding: false`.
- Row actions are an `actions` display column rendering `DataTableRowActions` with `DropdownMenuItem` children. The menu unmounts on close, so keep the dialog or sheet state in the page.
- Add `selectColumn<Row>()` as the first column only when the page has bulk actions. The selection survives paging and sorting, and is cleared when the search or filters change.
- With the React Compiler, a component that receives a TanStack `column`, `row` or `cell` and calls its state methods needs the `'use no memo'` directive.

### Export and import

Excel files are read and written with `openspout/openspout`, which streams rows instead of loading the file.

- **Export**: an index page opts in by adding a `GET` route that takes its own `DataTableRequest`, builds the query with the same private method as `index`, and returns `App\Actions\Exports\StreamSpreadsheet` (headings plus a lazy iterable of rows, such as `->lazy(500)->map(...)`). The route is gated and throttled like the page. On the page, pass `exportUrl` to `DataTable`: the Export button adds the table's search, filters and sorting (not the page) to that URL. Reference: `UserController@export`. `make:crud` does not generate it.
- **Import**: `Actions/Imports/ReadSpreadsheet` reads the first sheet of an `.xlsx` or `.csv` (headings in row 1, lowercased) and an action per resource validates every row before it creates anything. Everything is one transaction: when a row is invalid nothing is imported and the problems are flashed as `importErrors` (`ImportErrorReport`, capped at 100 rows). Headings and the template stay in English since the file is read by those names. Reference: `ImportUsers`, `UserImportController`, `components/import-users-sheet.tsx`. Imported accounts start pending; their links are not shown, generate them from the users page.
- Neither is recorded in the audit log, except the accounts that the user observer records.

### File uploads

Files live on a private disk (`config/attachments.php`, default `local`, which is not served) and are only reachable through `AttachmentController`, never by URL.

- Upload is two steps. `components/file-upload.tsx` posts each file as soon as it is chosen (`attachments.store`, an `attachments` row owned by the uploader and attached to nothing) and puts the ids in hidden `{name}[]` inputs. The form then sends the ids; the Form Request uses `App\Concerns\AttachmentValidationRules` (own, unattached uploads only) and the controller calls `App\Actions\Attachments\AttachFiles`. Unattached uploads are removed by the scheduled `model:prune` after `attachments.unattached_ttl_hours`.
- A model that owns files uses `App\Concerns\HasAttachments` and needs a `view` and an `update` ability (policy or gate): reading a file asks `view` and removing it asks `update` on the owner, and until a file is attached only its uploader can read it. Files are deleted with their record.
- Downloads are always `attachment` with `nosniff`. Allowed types and size are in the config and checked on content, not on the name the browser sent.

### Notifications

In-app notifications use Laravel's `database` channel, listed at `/notifications` (every signed-in user, their own only) with an unread badge from the `unreadNotifications` shared prop (not `notifications`, which pages use for their own data).

- A `Notification` stores `message` as English text with `{{name}}` placeholders, `params` and a relative `url` in `toArray()`; the page translates it with `i18n.t(message, params)`. Add the text to `lang/id.json` by hand, since it is not a literal `t('…')`.
- Send it from the code that means it, as `AccountActivated` is from `ActivateAccount`. Find the recipients with a query, not `permission()`, which throws when the permission was never seeded.

### Create and edit forms

- **Simple form** (a few fields in one group, no line items, no steps): a `Sheet` opened from the index page, from the toolbar for create and from the row actions for edit.
- **Complex form** (many fields or several sections, line items or other repeatable rows, uploads, multiple steps, or something users need to link to): dedicated `create` and `edit` pages with their own routes, such as `pages/{resource}/create.tsx`.
- When unsure whether a form will stay simple, such as a transaction document, use a dedicated page.

Sheets follow `components/create-user-sheet.tsx`:

- Compose `Sheet`, `SheetTrigger render={<Button />}`, `SheetContent`, `SheetHeader` with `SheetTitle` and `SheetDescription`, the fields, and `SheetFooter` with the submit button and `SheetClose render={<Button variant="outline" />}`.
- The Inertia `<Form>` wraps both the fields and the footer, with `className="flex min-h-0 flex-1 flex-col"`. The fields container scrolls (`flex-1 overflow-y-auto px-4`).
- Control `open`, close the sheet in `onSuccess`, and show validation errors with `InputError`. An edit sheet takes the record (or `null`) as a prop, since its trigger is a row action.
- The controller returns `back()` so the table keeps its search, filters and page.

### Generating a resource

`php artisan make:crud {Model} --fields="name:string,notes:text?,price:decimal,is_active:boolean,released_on:date" --form=sheet|page` writes everything the two sections above describe, so a new resource does not start from a hand-copied one. The field types are `string`, `text`, `integer`, `decimal`, `boolean` and `date`, and a trailing `?` makes a field optional (not for `boolean`). Without the options it asks, and picks a sheet for up to five fields.

- It creates the model, migration, factory, `DataTableRequest`, store and update Form Requests, controller, `routes/{resources}.php` (required from `routes/web.php`), pages, components, TypeScript type and two Pest files. Search covers the `string` and `text` fields, every field is sortable and `boolean` fields become filters.
- It adds the `manage-{resources}` permission to the `Permission` enum, regenerates `permissions.ts`, and adds a sidebar link to `resources/js/lib/resource-nav-items.ts`, which `app-sidebar.tsx` shows for users with the permission.
- It stops before writing anything when a file, type or table of that name exists, and it never overwrites. Afterwards it formats the files, runs `wayfinder:generate`, and leaves `migrate` and `db:seed --class=RolePermissionSeeder` to you.
- The code comes from `stubs/crud/*.stub`, filled in by `app/Console/Crud`. **Change the stubs together with the conventions above**, or new resources drift from them. `tests/Feature/Console/MakeCrudTest.php` covers the command, and `composer ci:check` is the check for generated code.
- Existing tests must not list permissions by hand, since resources add them. Use `allPermissionNames()` from `tests/Pest.php` or the `Permission` enum.

### Production-only behavior

`AppServiceProvider` enforces a strong password policy (including the online breached-password check) and blocks destructive database commands only when the environment is production. It also makes all dates `CarbonImmutable`.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
