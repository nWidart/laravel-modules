---
name: using-laravel-modules
description: "Builds features in a Laravel app that uses nwidart/laravel-modules: creating a module (php artisan module:make, never by hand), generating classes with module:make-*, and adding routes, config, migrations, event listeners, tests or assets inside Modules/<Name>. Load it before writing or changing any code under a Modules/ folder, before running a module:* command, and whenever the user asks for a new module or a change to one, even when the request does not say \"module\"."
license: MIT
compatibility: nwidart/laravel-modules ^13 (Laravel 13, PHP 8.3+)
---

# Using laravel-modules

## First, check the version

```bash
composer show nwidart/laravel-modules | grep versions
```

This skill describes 13.x. On 12.x or older, commands and defaults differ: say so, and confirm each command with `php artisan help <command>` before you rely on it. To move to 13, use the upgrading-laravel-modules skill.

## How a module is laid out

- A module is a folder `Modules/<Name>` with its own `module.json`, `composer.json`, providers, routes, config, migrations, views and tests.
- The namespace `Modules\<Name>\` maps to `Modules/<Name>/app/`. There is no `App` segment: `Modules\Blog\Models\Post` lives in `Modules/Blog/app/Models/Post.php`. Factories, seeders and tests have their own roots (`Modules\Blog\Database\Factories\`, `Modules\Blog\Tests\`).
- `modules_statuses.json` in the app root says which modules are enabled. A disabled module loads no provider, route, config, view or translation. Its classes still autoload.
- The module's lower-case name is its key everywhere: config `blog.*`, views `blog::index`, translations `blog::messages.key`. `BlogPost` becomes `blogpost`.

Keep a module's code inside its folder. Do not put module code in the app's `app/`.

## Generate classes, do not hand-write them

Create a module with `php artisan module:make <Name>`, never by writing its folders, `module.json` or providers yourself: the command also registers its status and autoloading. Every Laravel `make:*` command has a module version: `php artisan module:make-<thing> <Name> <Module>`. The generators put the file in the right folder with the right namespace, and register what needs registering.

```bash
php artisan module:make Blog                                   # new module
php artisan module:make-model Post Blog --migration --factory  # model, migration, factory with #[UseFactory]
php artisan module:make-controller Api/PostController Blog --api
php artisan module:make-test PostIndexTest Blog --feature      # the name must end in Test
php artisan module:make-config stripe Blog                     # Modules/Blog/config/stripe.php
```

For a module without listener mappings, `php artisan module:make Catalog --without-event-provider` skips the empty provider and its registration. To add it later, run `php artisan module:make-event-provider Catalog` and add `EventServiceProvider::class` to the main provider's `$providers` array.

For the full list, with arguments and options, ask the installed package instead of guessing:

```bash
php artisan module:generators --json
php artisan help module:make-<thing>
```

Every generator takes `--dry-run`, which lists the files it would write.

## Rules that agents get wrong

Each rule names the check that proves it.

**Routes.** The module's `RouteServiceProvider` loads `routes/web.php` (group `web`) and `routes/api.php` (group `api`, URL prefix `api/`, name prefix `api.`). The generated `api.php` wraps its routes in `auth:sanctum` and `prefix('v1')`. Sanctum may not be installed, and a public endpoint must not keep that middleware. Route names are global, so prefix them with the module (`blog.posts.index`). Check with `php artisan route:list --path=<uri>`.

**Tests.** The app's `phpunit.xml` lists only `tests/Unit` and `tests/Feature`, so `php artisan test` skips module tests. Run them with `php artisan module:test Blog` (or `--filter=X`), or pass the path: `php artisan test Modules/Blog/tests/Feature/PostIndexTest.php`. Module tests extend the app's `Tests\TestCase`. To run them with the app's tests, add `Modules/*/tests/Unit` and `Modules/*/tests/Feature` to the suites in `phpunit.xml`.

**Migrations.** Plain `php artisan migrate` also runs every module's pending migrations. To touch one module only:

```bash
php artisan module:migrate-status Blog
php artisan module:migrate Blog
php artisan module:migrate-rollback Blog
php artisan module:seed Blog
```

Check with `php artisan module:migrate-status <Module>` (or `migrate:status`) before and after.

**Config.** The module's provider merges every PHP file in `Modules/<Name>/config/`: `config.php` under `<name>`, any other file under `<name>.<file>`. So `Modules/Billing/config/stripe.php` is read as `config('billing.stripe.secret')`. Call `env()` only inside config files, never in classes, or values disappear after `config:cache`. A published copy (`config/billing.php`, `config/billing/stripe.php`) overrides the module's values. Check with `php artisan config:show billing`.

**Event listeners.** A module's `EventServiceProvider` registers only what its `$listen` array lists. It never discovers listeners, and setting `$shouldDiscoverEvents` on it has no effect. To discover listeners in every module, add their folders to the app's discovery paths in `bootstrap/app.php`:

```php
->withEvents(discover: [
    __DIR__.'/../app/Listeners',
    __DIR__.'/../Modules/*/app/Listeners',
])
```

Do not also list a discovered listener in a `$listen` array, or it runs twice. Check with `php artisan event:list`: each listener shows once under its event. In production, run `php artisan event:cache` again after a module is enabled or disabled.

**Autoloading.** Each module's `composer.json` holds its PSR-4 map, which `wikimedia/composer-merge-plugin` merges. After you add a module by hand or change its `composer.json`, run `composer dump-autoload`. `module:make` runs it for you.

**Status.** Use `php artisan module:list`, `module:enable <Name>` and `module:disable <Name>`. Do not edit `modules_statuses.json` by hand unless it is broken. It must be a JSON object such as `{"Blog": true}`.

## Before you finish

Run the checks for what you changed: `route:list`, `module:test <Module>`, `module:migrate-status <Module>`, `config:show <name>` or `event:list`. Then report what you ran and what it showed.

For changes that cross module boundaries (one module using another's classes, data or events), also use the architecting-laravel-modules skill.

## Reference

- [references/frontend.md](references/frontend.md): Vite builds of module assets, and Inertia pages and components in modules. Read it when the task touches `resources/assets`, `vite.config.js`, `module_vite()` or Inertia.
- [references/actuator.md](references/actuator.md): module health indicators and the `modules` endpoint with `nwidart/laravel-actuator`. Read it when the app has that package.
