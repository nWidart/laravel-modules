---
name: architecting-laravel-modules
description: "Designs and enforces the boundaries between modules of a Laravel app that uses nwidart/laravel-modules, and checks them with Mortise (mortise check). Load it before creating a module that needs data or behaviour of another module (for example a record that \"belongs to\" a customer, product or user owned by another module), when code in one module imports another module's models or services or queries its tables, when two modules depend on each other, when adding boundary checks to CI, and for any question about module structure, coupling or architecture. A model relation across modules is a boundary decision, so load this skill first."
license: MIT
compatibility: nwidart/laravel-modules ^13; Mortise (mortise check) for automated checks
---

# Architecting laravel-modules

A module is only as independent as the lines between modules. PHP lets any class name any other class, so these lines exist only as rules the team keeps. Your job is to keep them, and to prove it with `mortise check`.

## The rules

1. **A module is one business capability** that owns its code, data, routes and configuration: Billing, Catalog, Customers. It is not a technical layer (no "Models" or "Services" module). It is not a single helper: a slug function belongs in `app/Support` or is already `Str::slug()`.
2. **Other modules use only a module's public surface.** By default, the public surface is the classes in its `Contracts` and `Events` folders: `Modules\Billing\Contracts\*` and `Modules\Billing\Events\*`. Everything else is internal: models, services, controllers, jobs, repositories. A module can also declare its surface explicitly in `module.json` (see "Declare a surface" below). Then only the listed classes are public, and the folder rule no longer applies to it.
3. **Dependencies go one way.** If Invoices uses Customers, Customers never uses Invoices, directly or through a third module. A cycle means neither can be tested, disabled or understood alone.
4. **A module owns its tables.** Only its own code queries the tables its migrations create. Other modules ask through a contract, never with `DB::table('invoices')`, a join, or a model of the other module. Store another module's id as a plain indexed column, without a foreign key constraint to its table: the constraint ties migration order and lets one module's data block another's deletes.
5. **Tests may cross the line** to set up data, but production code may not.

Eloquent relations between models of two modules (`belongsTo(Product::class)` across modules) break rules 2 and 4. Avoid them in new code. When a request says a record "belongs to" another module's customer, product or user, store the id and read what you need through a contract. Say in your answer that you did so and why.

## How one module uses another

Choose by what the caller needs:

| The caller needs | Use |
| --- | --- |
| An answer now (a query or a command) | An interface in the owner's `Contracts` folder, implemented inside the owner, bound in the owner's service provider |
| To react when something happens | An event class in the owner's `Events` folder; the caller listens |
| A page or URL of the other module | A named route: `route('shop.products.index')` |

A contract returns primitives or small read-only data objects that also live in `Contracts`. It never returns the owner's Eloquent models: a model is internal, and the caller could change it.

```php
// Modules/Customers/app/Contracts/CustomerDirectory.php
namespace Modules\Customers\Contracts;

interface CustomerDirectory
{
    public function billingDetails(int $customerId): ?BillingDetails;
}

// Modules/Customers/app/Contracts/BillingDetails.php
final readonly class BillingDetails
{
    public function __construct(public string $name, public string $email) {}
}

// Modules/Customers/app/Providers/CustomersServiceProvider.php
public array $bindings = [
    CustomerDirectory::class => EloquentCustomerDirectory::class,
];
```

Laravel registers a provider's `$bindings` property itself. If you override `register()` in a module provider instead, call `parent::register()` first: it merges the module's config and registers its other providers.

The caller type-hints `CustomerDirectory` and lets the container inject the implementation. [references/patterns.md](references/patterns.md) has the full example, events, fallbacks when the owner is disabled, and how to invert a dependency.

## Workflows

Copy the checklist that fits and tick it off as you go.

### A new module

```
- [ ] 1. Decide the boundary: what the module owns, what it needs from others (rule 1)
- [ ] 2. php artisan module:make <Name>, then generate classes with module:make-*
- [ ] 3. For each need, add a contract (or event) to the module that owns the data, bound in its provider
- [ ] 4. Write the module against those contracts; store other modules' ids without foreign keys
- [ ] 5. Write tests in Modules/<Name>/tests and run php artisan module:test <Name>
- [ ] 6. Run mortise check . until it reports no problem
```

### Fix code that reaches into another module

```
- [ ] 1. mortise check . --format json: list each "reads ... directly" finding
- [ ] 2. For each: move the logic that touches the owner's internals into the owner
- [ ] 3. Expose it as a contract in the owner's Contracts folder and bind it in the owner's provider
- [ ] 4. Make the caller depend on the contract only
- [ ] 5. Run the existing tests of both modules, unchanged
- [ ] 6. Run mortise check . again; repeat from step 2 until no problem is left
```

A public service class outside `Contracts` is still internal. Moving the query into `Modules\Billing\Services\X` and calling that from Orders only moves the violation.

### Break a cycle between two modules

```
- [ ] 1. mortise check . names the circle and the files on each side
- [ ] 2. Pick the direction to keep: the higher-level module (the one closer to the user) uses the lower one
- [ ] 3. For each use in the other direction, invert it: the lower module declares the interface it needs
        in its own Contracts folder; the higher module implements and binds it (references/patterns.md)
        or replace the call with an event
- [ ] 4. The direction you keep must also go through the other module's Contracts or Events only
- [ ] 5. Run both modules' tests, unchanged, then mortise check . until no problem is left
```

## Check with Mortise

[Mortise](https://github.com/mortise-dev/mortise) reads the app without running PHP and checks these rules: no circular use, public surface only, and optionally allowed use per module and own tables only.

```bash
mortise --version                     # is it installed?
mortise check .                       # text: one line per problem, exit 1 when a rule breaks
mortise check . --format json         # {"list": [...findings], "checks": [...], "todo": [...]}
```

- Exit 0 means no problem. Exit 1 means a rule broke. Exit 3 means the folder is not a Laravel app with a `composer.lock` that requires the package.
- Test files make no links, so tests that set up another module do not count.
- If Mortise is missing, install the CLI from the release archives (https://github.com/mortise-dev/mortise/releases/latest) or with `cargo install --locked mortise-cli`. If you cannot install it, say so. Then check by hand: `grep -rn "Modules\\\\<Other>\\\\" Modules/<Name>/app` must show only `Contracts` or `Events` classes.

Mortise sees class names in the source. A class resolved from a string or the container at run time, or raw SQL, stays invisible to it. Do not use those to hide a dependency.

## Declare a surface

`module:surface` stores the classes, routes and commands a module offers in its `module.json`:

```bash
php artisan module:surface Billing                     # show
php artisan module:surface Billing --set \
  --class='Modules\Billing\Contracts\InvoiceLedger' \
  --class='Modules\Billing\Events\InvoicePaid' \
  --route='api/v1/invoices' --command='billing:remind'
php artisan module:surface Billing --clear
```

`--set` replaces the whole surface: pass every entry you want to keep. Once a module has a surface, Mortise treats only the listed classes as public, so list its contracts and events too.

## Adopting the rules in an existing app

Hold new code to every rule, and handle existing violations without hiding them:

- Run `mortise check .` and list the violations.
- Fix what is small now, with the workflow above.
- Record each violation you cannot fix yet narrowly. Add the exact class to its owner's surface with `module:surface`, keeping the contracts and events. Then tell the user these entries are debt to remove, with the reason. New code that reaches into anything else still fails.
- Do not turn `public-surface-only` or `no-circular-use` off. Do not set `ci.fail` to `false`, and do not add `continue-on-error`: those hide new violations too.
- Add the check to CI. [references/mortise.md](references/mortise.md) has the workflow, `mortise.json` and the optional rules (allowed use per module, own tables only).

## Before you finish

- [ ] `mortise check .` exits 0 (or you said why it could not run)
- [ ] The tests of every module you touched pass: `php artisan module:test <Name>`
- [ ] Your answer names the contracts, events or surface entries you added, and any debt you recorded
