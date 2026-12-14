# Changes in 13.x that can need action

Grouped by what the app has. Check a group only when the app has that thing.

## Contents

- Always
- Published config/modules.php
- Published module config files
- Published stubs
- Translations
- Scripts, CI and deploys
- Events
- Frontend: Vite and Inertia
- Code that extends package classes

## Always

- PHP `^8.3` (13.0).
- `modules_statuses.json` must be a JSON object; invalid JSON, a non-empty list, an unknown activator name or a missing activator class throws (13.2).
- New modules' `routes/web.php` no longer wraps routes in `auth` and `verified` (13.4); existing modules are untouched.
- `aliases` in `module.json` are now registered for enabled modules (13.2): check for alias collisions.

## Published config/modules.php

A 12.x copy keeps working; no key was removed or renamed.

- `stubs.path` is ignored unless `stubs.enabled` is `true` (13.2).
- A generator `path` outside `paths.app_folder` makes `module:make` exit 1 and list the invalid keys (13.2). With `app_folder => ''`, paths must match their StudlyCase namespace (`Providers`, not `app/Providers`).
- `actions`, `casts`, `enums`, `exceptions`, `helpers`, `interfaces`, `repository`, `services` and `traits` derive their namespace from `path` when `namespace` is unset (13.2). Set `namespace` to keep an older value.
- `generate => false` for `assets`, `routes`, `views` or `config` also skips their stub files (13.2), for example `vite.config.js` and `package.json` for `assets`.
- The `register` keys are deprecated and do nothing: delete them.
- Optional new keys: `paths.generator.job-middleware` (13.3), `actuator.enabled` (13.4).

## Published module config files

- A published `config/<module>.php` now overrides the module's own config (13.4). Associative arrays merge recursively; scalars, lists and `[]` replace. Review published copies and delete stale ones.
- Files other than `config.php` now publish to `config/<module>/<file>.php`, not `config/<file>.php` (13.2). Delete stale copies and publish again with `php artisan module:publish-config <Module>`.

## Published stubs

Published stubs (`stubs/nwidart-stubs/`) never update. Compare each with `vendor/nwidart/laravel-modules/src/Commands/stubs/` and merge what you want:

- Changed in 13.2–13.3: `command.stub`, `config.stub`, `job.stub`, `job-queued.stub`, `model.stub`, `route-provider.stub`, `scaffold/provider.stub`.
- Changed in 13.4: `package.stub`, `vite.stub`, `views/master.stub`, `inertia/*`, `middleware/handle-inertia-requests.stub`, `scaffold/provider.stub`, `event-provider.stub`, `routes/web.stub`, `replacement.stub`.
- New stubs fall back to package copies: nothing to do.

Report stub differences to the user rather than overwriting customised stubs.

## Translations

- `module:publish-translation` writes to `lang/modules/{module}` instead of `resources/lang/{module}` (13.2). Move published files, and delete an empty `resources/lang` (while it exists, `lang_path()` points there).
- Old module providers that read `resource_path('lang/modules/{module}')` should read `lang_path('modules/{module}')`.
- Translation auto-discovery defaults to `false` (13.2). Modules with a `ModuleServiceProvider` are unaffected; a `--plain` or custom module may need `'auto-discover' => ['translations' => true]`.

## Scripts, CI and deploys

- Non-interactive module commands without a name or `--all` exit 1 with `No module given. Pass a module name or --all.` (13.2).
- `--all` with `-n` selects every module, also for destructive commands (13.2).
- Failures exit 1: failing seeders, nested command failures, missing translations in `module:lang`, existing files in `module:make-middleware` and `module:make-observer` (13.2); unknown or missing modules print one error line and exit 1 instead of throwing `ModuleNotFoundException` (13.4).
- `module:migrate-fresh` and `module:migrate-rollback` ask for confirmation in production: pass `--force` in scripts (13.1).
- `module:prune --path` is removed (13.4).
- `module:seed` output changed: a header line, then `INFO Module [X] seeded.` or `ERROR ... seeding failed.` (13.4).
- On 12.x, `module:install` passed inputs through a shell (fixed in 13.1). Upgrade if you use it.

## Events

- Laravel event discovery now resolves module listeners listed in `withEvents(discover: [...])` (13.2). Remove manual registrations of the same listeners, or they run twice, and run `php artisan event:cache` again.
- `modules.<name>.boot` and `modules.<name>.register` never fire unless the app calls the deprecated `Module::boot()`/`register()`.

## Frontend: Vite and Inertia

- Module `vite.config.js` must `export const paths` for the root build; without it the loader warns `Skipping the assets of module X` (13.4). Run `php artisan vendor:publish --tag=vite --force`, then port `paths` and `import.meta.url` into each module's `vite.config.js`.
- Module dev servers: add `hotFile: storage/vite-<module>.hot` to each module's `vite.config.js` and pass `storage_path('vite-<module>.hot')` as the third argument of `module_vite()` (13.4).
- On Vite 5+, set `build.manifest: 'manifest.json'` in older module configs.
- Inertia stubs target v3 only (13.4). On Inertia v3 with an older published `resources/js/app.js`, run `module:publish-inertia --force`. On Inertia v2, keep `app.js`.

## Code that extends package classes

Only when the app subclasses package classes:

- `Installer`, `Publisher`: redeclare properties as nullable (13.2).
- `BaseCommand` subclasses that override `initialize()`: call `parent::initialize()` (13.2).
- `GeneratorCommand` subclasses: remove a duplicate `force` option (13.2). Methods named `reportError`, `enterJsonMode`, `inJsonMode`, `writeJson` or `addGeneratorRunOptions` may clash (13.4).
- `MigrateCommand` subclasses: the constructor, `$migrator` and `$migration_list` are gone (13.2).
- `UnUseCommand` no longer extends `BaseCommand` (13.4).
- `InstallCommand::install()` gains `?string $path = null`; `validateModules()` returns `bool` (13.4).
- A custom `registerConfig()` runs during `register()` now (13.4): no boot-only services in it.
