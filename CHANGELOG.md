# Changelog

All notable changes to this starter kit are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the versions follow [Semantic Versioning](https://semver.org), as described in the [README](README.md#versioning-and-updates).

Entries marked **Upgrade** need a step in a project that was made from the starter kit.

## [Unreleased]

## [0.3.1] - 2026-12-02

### Fixed

- The tests no longer break in a project made with `laravel new --using`. The installer runs Pest's Drift over the test files, which rewrote the classes declared in `AttachmentTest.php`; they now live in `tests/Fixtures`.

## [0.3.0] - 2026-12-02

### Added

- Global search in the header: Ctrl/Cmd+K opens a command menu with the pages, settings and actions the user may access.
- Installation from Packagist with `composer create-project` or `laravel new --using`.

### Changed

- The sidebar navigation moved into the `useNavigationGroups` hook, shared with the command menu. **Upgrade:** add your own sidebar changes to the hook.

### Fixed

- The `app:init` tests no longer fail in a project made from the starter kit.

## [0.2.0] - 2026-12-02

### Added

- `CHANGELOG.md`, tagged releases and instructions for applying upstream changes to a derived project.
- General settings page with a logo, application name and company name, shown in the sidebar. It is gated by the new `manage-settings` permission. **Upgrade:** run `php artisan migrate`, `php artisan permissions:types` and `php artisan db:seed --class=RolePermissionSeeder`.
- Profile photo with a crop preview, shown in the sidebar and header. **Upgrade:** run `php artisan migrate`.
- Dark and light theme toggle in the header and on the sign-in pages.

### Changed

- Applied a new shadcn preset (restyled components, theme variables and the Inter font) and replaced `lucide-react` with `@tabler/icons-react`, including in the `make:crud` stubs. **Upgrade:** run `pnpm install`; code that imports from `lucide-react` needs Tabler icons instead.
- Commit messages are written in English.

## [0.1.0] - 2026-12-02

First tagged release.

### Added

- Invite-only accounts with activation links, deactivation, and protection of the last administrator.
- Roles and permissions managed in the interface.
- Audit log and sign-in history.
- Two-factor authentication and passkeys.
- Server-side data table with search, filters, sorting, paging, Excel export and import.
- Private file uploads and in-app notifications.
- Dashboard built from deferred sections, and error pages for 403, 404, 500 and 503.
- English and Indonesian interface, with a configurable display timezone.
- `make:crud` generator for resources that follow the data table conventions.
- `app:init` command that renames a project made from the starter kit.
- Deployment with Docker Compose or `deploy.sh`, and daily database backups.
- Dependabot updates for Composer and pnpm.

### Changed

- Replaced npm with pnpm and SQLite with PostgreSQL.
- Migrated the shadcn components to Base UI.

### Removed

- Self-registration, email password reset and email verification.

[Unreleased]: https://github.com/baledev/laravel-react-starterkit/compare/v0.3.1...HEAD
[0.3.1]: https://github.com/baledev/laravel-react-starterkit/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/baledev/laravel-react-starterkit/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/baledev/laravel-react-starterkit/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/baledev/laravel-react-starterkit/releases/tag/v0.1.0
