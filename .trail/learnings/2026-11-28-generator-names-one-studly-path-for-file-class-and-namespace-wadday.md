---
title: "Generators take the file path, the class name and the namespace from one StudlyCase path, so nested names give classes PSR-4 can load"
author: wadday
date: 2026-11-28
branch: fix/generator-nested-names
id: l-ae9e85dc
scope: repo
status: active
src: agent
touches:
  - src/Commands/Make/GeneratorCommand.php
  - src/Commands/Make/ClassMakeCommand.php
  - src/Commands/Make/ComponentClassMakeCommand.php
  - src/Commands/Make/ControllerMakeCommand.php
  - src/Commands/Make/ModelMakeCommand.php
  - src/Commands/Make/FactoryMakeCommand.php
  - src/Commands/Make/ObserverMakeCommand.php
  - src/Commands/Make/RuleMakeCommand.php
  - src/Commands/Make/SeedMakeCommand.php
  - src/Commands/Make/HealthIndicatorMakeCommand.php
  - tests/Commands/Make/GeneratorNestedNameTest.php
---

## Decided
- `GeneratorCommand::getClassPath()` is the name argument with `\` turned into `/` and each segment StudlyCased (`studly_path()`, which also drops empty segments). `getClass()` is its basename, `getClassFolder()` the part before the last `/`, and `getClassNamespace()` is built from that folder. Generators call `getClassPath()` where they called `Str::studly($this->argument(...))` on the whole name, which only uppercased the first character (`api/v2/x` gave folder `Api/v2`, namespace `Api\V2`), and the old `getClassNamespace()` removed the class name with `str_replace` everywhere in the name (`Payments/Payments` lost its folder).
- `getClass()` is StudlyCase now, not the raw basename: generators that write `getFileName()` but pass `getClass()` as `CLASS` (event, job, mail and others) would otherwise name the class `payments` in `Payments.php`.
- `CLASS` or `NAME` must be a basename. Rule (`getFileName()`), seeder (`getSeederName()`), factory and observer passed the whole path, which wrote `class Api/V2/Payments`. Factory and observer also add the folder to the model namespace: `Admin/Post` refers to `Models\Admin\Post`, where `module:make-model Admin/Post` puts it.
- `module:make-migration` keeps `Str::studly()` and its own `getClass()`: a migration name is a file name, not a class path. View, component view, config and the Inertia generators do not name classes. Route and event providers are named by the module argument.
- `GeneratorNestedNameTest` runs every class generator (from `ConsoleServiceProvider::defaultCommands()`, minus a short list of generators whose argument does not name a class) with `api/v2/Payments`, `Payments/Payments` and `api\v2\payments`. It parses each new PHP file with `PhpToken::tokenize(..., TOKEN_PARSE)` and requires the file path to be the one the module's `composer.json` PSR-4 map gives for the declared class. On master 33 of 34 class generators failed it; only health indicator passed. A new generator is covered without changes; one that writes no class goes on the list.

- A suffix rule looks at the class name only, and `withClassFolder()` puts the folders back: controller (`Controller` unless the name contains it), seeder (`Database` with `--master`, then `Seeder` unless the name contains it) and class `--suffix`. On the whole path, a folder such as `Controllers/` or `Seeders/` dropped the suffix (`Controllers/Match` declared `class Match`), and `--suffix` removed `Services` from the folder too. The seeder looks at the basename as typed, before StudlyCase: StudlyCase turns `seeder` into `Seeder`, which contains the suffix and is then rejected as the base class, where master gave `SeederSeeder`.
- Factory and observer take the model namespace from `GenerateConfigReader::read('model')->getNamespace()`, as `module:make-model` does, so a configured `paths.generator.model.namespace` is followed. They used the model path, which ignored it.
- `HealthIndicatorMakeCommand` keeps the protected `getIndicatorName()` it had on master and sends `getClassPath()` through it, so a subclass that overrides it still places the file, the class and the namespace.
- The observer's event parameter is the lower-case model name, and `$model` for a model named `This`: `$this` cannot be a parameter.
- `module:make-model` builds the migration name from the class name only (`Admin/Post` gives `create_posts_table`, not `create_admin/_posts_table`). `module:make-component` writes `\` as `/` in the view name, as `module:make-component-view` does for the file.
- `GeneratorCommand::handle()` stops when the file, or a folder of the name argument, exists with a name that differs only in case (`findCaseConflict()`), with or without `--force`. StudlyCasing every segment changes the path of names typed in lower case: `api/payments` once wrote `Api/payments.php` and now targets `Api/Payments.php`, a second class on Linux and the old file on macOS. Only the levels of the name are checked; the generator paths are configuration.

## Watch out
- The suite runs on macOS's case-insensitive filesystem too, where `Api/v2` and `Api/V2` are the same folder. The test compares path strings, so it still catches a case mismatch there.
- One existing snapshot (`ClassMakeCommandTest` sub-namespace) had recorded `class Api\Demo`, which is not valid PHP; it now reads `class Demo`.
- A test that dies with a fatal error leaves `modules/Blog` and a `modules_statuses.json` naming it in the shared Testbench skeleton (`vendor/orchestra/testbench-core/laravel`), and every later test then fails. Remove both before running the suite again.
