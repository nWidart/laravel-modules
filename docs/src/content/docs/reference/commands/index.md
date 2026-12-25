---
title: Artisan commands
description: Every Artisan command the package registers, grouped by page, with its purpose and a link to its entry.
---

The package registers 75 Artisan commands. Each group has one page with the arguments, options and notes of every command. Open the group page for the shared behaviour of a group.

In a synopsis, `<name>` is a required argument, `[<name>]` an optional one, and `...` marks an argument that takes several values. Options follow the arguments.

`module:route-provider` is a generator even though its name has no `make-` prefix. It is listed with the generators.

## JSON output

A command with a `--json` option prints its result as JSON for scripts and agents. These rules hold for every such command:

- Standard output holds exactly one JSON document on one line, and nothing else.
- Every other message (progress, warnings, tables, output of called commands) goes to standard error.
- The output has no ANSI codes, even with `--ansi`.
- The exit code means the same as without `--json`: `0` on success, non-zero on failure.

Read the result by piping standard output only:

```bash
php artisan module:generators --json | jq '.generators | length'
```

The shape of the document is documented with each command.

## Module management

Commands that list, enable, disable, install, update and delete existing modules. Details: [Module management commands](/reference/commands/module-management/).

| Command | Purpose |
| --- | --- |
| [`module:list`](/reference/commands/module-management/#modulelist) | Lists the modules with their status, priority and path. |
| [`module:enable`](/reference/commands/module-management/#moduleenable) | Marks the given modules as enabled. |
| [`module:disable`](/reference/commands/module-management/#moduledisable) | Marks the given modules as disabled. |
| [`module:delete`](/reference/commands/module-management/#moduledelete) | Deletes the module directory and removes the module from the activator. |
| [`module:use`](/reference/commands/module-management/#moduleuse) | Stores a module name as the module to use when a generator command gets no `module` argument. |
| [`module:unuse`](/reference/commands/module-management/#moduleunuse) | Forgets the module stored by `module:use`. |
| [`module:install`](/reference/commands/module-management/#moduleinstall) | Installs a module from Composer or from a Git repository, then runs `module:update` for it. |
| [`module:update`](/reference/commands/module-management/#moduleupdate) | Installs the Composer dependencies a module declares. |
| [`module:dump`](/reference/commands/module-management/#moduledump) | Runs `composer dump -o -n -q` inside each module directory. |
| [`module:list-commands`](/reference/commands/module-management/#modulelist-commands) | Lists the Artisan command classes found in each module. |
| [`module:lang`](/reference/commands/module-management/#modulelang) | Compares the language directories of a module and reports missing files and keys. |
| [`module:surface`](/reference/commands/module-management/#modulesurface) | Shows, sets or clears the classes, routes and console commands a module offers, stored in its `module.json`. |
| [`module:prune`](/reference/commands/module-management/#moduleprune) | Prunes the prunable Eloquent models of the given modules. It wraps Laravel `model:prune`. |
| [`module:model-show`](/reference/commands/module-management/#modulemodel-show) | Shows information about an Eloquent model that lives in a module. It wraps Laravel `model:show`. |

## Generators

Commands that create a module or a file inside a module. Details: [Generator commands](/reference/commands/generators/).

| Command | Purpose |
| --- | --- |
| [`module:make`](/reference/commands/generators/#modulemake) | Creates one or more modules: the folder structure, `module.json`, `composer.json` and the starting classes. |
| [`module:make-action`](/reference/commands/generators/#modulemake-action) | Creates an action class in a module. |
| [`module:make-cast`](/reference/commands/generators/#modulemake-cast) | Creates an Eloquent cast class in a module. |
| [`module:make-channel`](/reference/commands/generators/#modulemake-channel) | Creates a broadcast channel class in a module. |
| [`module:make-class`](/reference/commands/generators/#modulemake-class) | Creates a class of any type in a module. The type decides the folder. |
| [`module:make-command`](/reference/commands/generators/#modulemake-command) | Creates an Artisan command class in a module. |
| [`module:make-component`](/reference/commands/generators/#modulemake-component) | Creates a Blade component class and its view in a module. |
| [`module:make-component-view`](/reference/commands/generators/#modulemake-component-view) | Creates a Blade component view in a module. |
| [`module:make-config`](/reference/commands/generators/#modulemake-config) | Creates a configuration file in a module. |
| [`module:make-controller`](/reference/commands/generators/#modulemake-controller) | Creates a controller in a module. |
| [`module:make-enum`](/reference/commands/generators/#modulemake-enum) | Creates an enum in a module. |
| [`module:make-event`](/reference/commands/generators/#modulemake-event) | Creates an event class in a module. |
| [`module:make-event-provider`](/reference/commands/generators/#modulemake-event-provider) | Creates the `EventServiceProvider` of a module. |
| [`module:make-exception`](/reference/commands/generators/#modulemake-exception) | Creates an exception class in a module. |
| [`module:make-factory`](/reference/commands/generators/#modulemake-factory) | Creates a model factory in a module. |
| [`module:make-helper`](/reference/commands/generators/#modulemake-helper) | Creates a helper class in a module. |
| [`module:make-health-indicator`](/reference/commands/generators/#modulemake-health-indicator) | Creates a health indicator class for the actuator in a module. |
| [`module:make-inertia-component`](/reference/commands/generators/#modulemake-inertia-component) | Creates an Inertia component in a module. |
| [`module:make-inertia-page`](/reference/commands/generators/#modulemake-inertia-page) | Creates an Inertia page in a module. |
| [`module:make-interface`](/reference/commands/generators/#modulemake-interface) | Creates an interface in a module. |
| [`module:make-job`](/reference/commands/generators/#modulemake-job) | Creates a queued job class in a module. |
| [`module:make-job-middleware`](/reference/commands/generators/#modulemake-job-middleware) | Creates a job middleware class in a module. |
| [`module:make-listener`](/reference/commands/generators/#modulemake-listener) | Creates an event listener in a module. |
| [`module:make-mail`](/reference/commands/generators/#modulemake-mail) | Creates a mailable class in a module. |
| [`module:make-middleware`](/reference/commands/generators/#modulemake-middleware) | Creates a middleware class in a module. |
| [`module:make-migration`](/reference/commands/generators/#modulemake-migration) | Creates a migration in a module. |
| [`module:make-model`](/reference/commands/generators/#modulemake-model) | Creates an Eloquent model in a module, and optionally the files that go with it. |
| [`module:make-notification`](/reference/commands/generators/#modulemake-notification) | Creates a notification class in a module. |
| [`module:make-observer`](/reference/commands/generators/#modulemake-observer) | Creates a model observer in a module. |
| [`module:make-policy`](/reference/commands/generators/#modulemake-policy) | Creates a policy class in a module. |
| [`module:make-provider`](/reference/commands/generators/#modulemake-provider) | Creates a service provider in a module. |
| [`module:make-replacement`](/reference/commands/generators/#modulemake-replacement) | Creates a replacement key class for stubs in a module. |
| [`module:make-repository`](/reference/commands/generators/#modulemake-repository) | Creates a repository class in a module. |
| [`module:make-request`](/reference/commands/generators/#modulemake-request) | Creates a form request class in a module. |
| [`module:make-resource`](/reference/commands/generators/#modulemake-resource) | Creates an API resource class in a module. |
| [`module:make-rule`](/reference/commands/generators/#modulemake-rule) | Creates a validation rule in a module. |
| [`module:make-scope`](/reference/commands/generators/#modulemake-scope) | Creates an Eloquent scope class in a module. |
| [`module:make-seed`](/reference/commands/generators/#modulemake-seed) | Creates a database seeder in a module. |
| [`module:make-service`](/reference/commands/generators/#modulemake-service) | Creates a service class in a module. |
| [`module:make-test`](/reference/commands/generators/#modulemake-test) | Creates a test class in a module. |
| [`module:make-trait`](/reference/commands/generators/#modulemake-trait) | Creates a trait in a module. |
| [`module:make-view`](/reference/commands/generators/#modulemake-view) | Creates a Blade view in a module. |
| [`module:route-provider`](/reference/commands/generators/#moduleroute-provider) | Creates the `RouteServiceProvider` of a module. |
| [`module:generators`](/reference/commands/generators/#modulegenerators) | Lists every generator with its arguments and options, as a table or as JSON. |

## Database

Commands that run, roll back, reset, refresh and seed module migrations. Details: [Database commands](/reference/commands/database/).

| Command | Purpose |
| --- | --- |
| [`module:migrate`](/reference/commands/database/#modulemigrate) | Runs the migrations of the given modules through Laravel `migrate`. |
| [`module:migrate-fresh`](/reference/commands/database/#modulemigrate-fresh) | Drops all tables of the database, then runs the application migrations and the migrations of the given modules. |
| [`module:migrate-refresh`](/reference/commands/database/#modulemigrate-refresh) | Resets and runs again the migrations of the given modules. |
| [`module:migrate-reset`](/reference/commands/database/#modulemigrate-reset) | Rolls back every migration of the given modules that ran. |
| [`module:migrate-rollback`](/reference/commands/database/#modulemigrate-rollback) | Rolls back the last batch of migrations of the given modules. |
| [`module:migrate-status`](/reference/commands/database/#modulemigrate-status) | Shows which migrations of the given modules ran. |
| [`module:seed`](/reference/commands/database/#moduleseed) | Runs the seeders of the given modules through Laravel `db:seed`. |

## Publish

Commands that copy module files to the application. Details: [Publish commands](/reference/commands/publish/).

| Command | Purpose |
| --- | --- |
| [`module:publish`](/reference/commands/publish/#modulepublish) | Copies the assets of a module to the public assets path. |
| [`module:publish-config`](/reference/commands/publish/#modulepublish-config) | Publishes the configuration files of a module to the application `config` directory. |
| [`module:publish-inertia`](/reference/commands/publish/#modulepublish-inertia) | Publishes the Inertia `app.js` entry file to `resources/js/app.js`. With `--ssr`, also publishes `ssr.js` and `inertia-pages.js` for server-side rendering. |
| [`module:publish-migration`](/reference/commands/publish/#modulepublish-migration) | Copies the migrations of a module to the application migration path. |
| [`module:publish-translation`](/reference/commands/publish/#modulepublish-translation) | Copies the language files of a module to the application `lang` directory. |

## Utility

Commands for setup, autoload rewriting, version 5 status migration, PHPUnit coverage and running module tests. Details: [Utility commands](/reference/commands/utility/).

| Command | Purpose |
| --- | --- |
| [`module:setup`](/reference/commands/utility/#modulesetup) | Creates the modules directory and the public assets directory when they do not exist. |
| [`module:composer-update`](/reference/commands/utility/#modulecomposer-update) | Rewrites the legacy `autoload.psr-4` entry of a module `composer.json` so that the module namespace maps to the app folder. |
| [`module:v6:migrate`](/reference/commands/utility/#modulev6migrate) | Copies the `active` field of each `module.json` (the version 5 way to store the status) into the activator. |
| [`module:update-phpunit-coverage`](/reference/commands/utility/#moduleupdate-phpunit-coverage) | Syncs `<source><include>` in `phpunit.xml` with the app folders of enabled modules. |
| [`module:test`](/reference/commands/utility/#moduletest) | Runs the tests in the `tests` folder of the given modules. |
