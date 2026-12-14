---
name: upgrading-laravel-modules
description: "Upgrades a Laravel app that uses nwidart/laravel-modules from version 12 to 13 (with Laravel 13 and PHP 8.3), or to a newer 13.x release, and fixes what breaks afterwards. Covers composer constraints, the modules_statuses.json format, published config and stubs, deprecated Module::boot()/register() code and module events, and errors after the update. Use when the user mentions upgrading or updating laravel-modules or Laravel with modules, or reports a module error that started after an update."
license: MIT
compatibility: upgrades to nwidart/laravel-modules ^13
---

# Upgrading laravel-modules

The package major follows the Laravel major: 12.x is for Laravel 12, 13.x for Laravel 13. Upgrade both together.

## Workflow

Copy this checklist and tick it off:

```
- [ ] 1. Find where the app is
- [ ] 2. Update composer (skip when already done)
- [ ] 3. Fix what throws
- [ ] 4. Walk the 13.x changes that apply to this app
- [ ] 5. Remove deprecated code
- [ ] 6. Verify, then report
```

### 1. Find where the app is

```bash
php -v                                              # 13 needs PHP ^8.3
composer show nwidart/laravel-modules | grep versions
composer show laravel/framework | grep versions
grep -n '"nwidart/laravel-modules"\|"laravel/framework"' composer.json
ls config/modules.php stubs/nwidart-stubs 2>/dev/null   # published config? published stubs?
git status --short                                  # start from a clean tree when you can
```

### 2. Update composer

In `composer.json`, require `"laravel/framework": "^13.0"` and `"nwidart/laravel-modules": "^13.0"`, then:

```bash
composer update laravel/framework nwidart/laravel-modules --with-all-dependencies
```

- Keep `wikimedia/composer-merge-plugin` in `allow-plugins` and `extra.merge-plugin.include` (`Modules/*/composer.json`): 13 autoloads modules the same way.
- Follow the Laravel 13 upgrade guide for the app itself.
- A conflict usually names another package without Laravel 13 support, or a `config.platform.php` older than 8.3.

### 3. Fix what throws

| Error | Cause | Fix |
| --- | --- | --- |
| `InvalidJsonException` naming `modules_statuses.json` | Since 13.2 the file must be a JSON object. A list such as `["Blog"]` or invalid JSON throws. | Rewrite it as `{"Blog": true, "Shop": false}`, keeping each module's previous status. Empty file and `{}` mean no statuses. |
| A module's classes are not found | Autoloader not rebuilt, or the merge plugin not allowed | `composer dump-autoload`, and check `allow-plugins` |
| `No module given. Pass a module name or --all.` in a script | Since 13.2, non-interactive module commands need a name or `--all` | Pass the module name |
| `The "--path" option does not exist.` from `module:prune` | Removed in 13.4 (it did nothing) | Drop the option |

After each fix, run `php artisan module:list` until it lists every module with its status.

### 4. Walk the 13.x changes

Read [references/changes-in-13.md](references/changes-in-13.md) and check each item against this app. Most apply only if the app published config or stubs, customised generator paths, scripts module commands, or extends package classes. Note each item you checked, including those that needed nothing.

### 5. Remove deprecated code

These remain in 13.x, do nothing or never fire, and are removed in 14:

```bash
grep -rnE -- '->boot\(\)|->register\(\)|registerTranslation|isLoadFilesOnBoot|ModuleEvent::(BOOT|REGISTER)|modules\.[a-z0-9_-]+\.(boot|register)|MigrationLoaderTrait|ContractsServiceProvider|LumenModulesServiceProvider|[gs]etStubPath' app Modules config routes bootstrap
grep -n "'register' =>" config/modules.php
```

- A call to `$module->boot()` or `->register()` on a module instance: delete it. The package already registers each enabled module's providers and files, and each module's service provider loads its translations, config and views.
- A listener on `modules.<name>.boot` or `modules.<name>.register`: only the deprecated methods fire these, so the listener never runs (or runs only because the app calls the deprecated method). Move its work into code that runs: the module's service provider `boot()` (call `parent::boot()` first) or the app's `AppServiceProvider::boot()`.
- The `register` block in `config/modules.php`: delete it. Nothing reads it.
- Keep the behaviour: anything the removed code did must still happen.

Other module events (`modules.<name>.enabled`, `disabled`, `created`, `deleted`, `used`, `unused`) still fire.

### 6. Verify, then report

```bash
php artisan module:list
php artisan route:list
php artisan event:list
php artisan module:test --all          # or php artisan test with module suites
php artisan config:show modules
```

Report to the user, in this order:

1. What you changed, file by file, and why.
2. What you checked that needed no change.
3. What the user must still do, such as merging published stubs by hand or deploying with `--force` on production migrations.
