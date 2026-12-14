# Mortise: rules, mortise.json and CI

## Contents

- What mortise check reports
- mortise.json
- CI workflow
- Existing violations
- Runtime links

## What mortise check reports

`mortise check [PATH] [--format text|json|github] [--fail-on warnings]` reads the app without PHP and writes nothing.

| Check | Problem when |
| --- | --- |
| No circular use | Two modules use each other, directly or through others |
| Public surface only | A module names another module's class outside its `Contracts`/`Events` folders, or outside its declared `surface` |
| Allowed use (opt-in) | A module with a list in `mortise.json` uses a module not in its list |
| Own tables only (opt-in) | A module names another module's table in `DB::table`, `Schema::table`, `->from`, a join or a model's `$table` |
| Valid module.json, module names, namespace, statuses file | A broken `module.json`, two folders with one module name, a namespace that does not match its folder, or a status entry without a folder |

Text output: `<file>:<line>: problem: <sentence>`, then a summary such as `2 problems, 0 warnings. 3 modules checked against 2 rules and 4 checks.` A clean app prints `No findings.`

Exit codes: 0 no failing finding, 1 a problem (or a warning with `--fail-on warnings`), 2 wrong command line, 3 not a Laravel app with a `composer.lock` that uses the package.

## mortise.json

Optional, in the app root, committed. Without it the defaults apply: no circular use and public surface only (`Contracts`, `Events`).

```json
{
    "rules": {
        "no-circular-use": true,
        "public-surface-only": { "enabled": true, "folders": ["Contracts", "Events"] },
        "allowed-use": {
            "enabled": true,
            "modules": {
                "Customers": [],
                "Invoices": ["Customers"]
            }
        },
        "own-tables-only": true
    },
    "ci": { "fail": true }
}
```

- `allowed-use`: a module with a list may use only those modules. An empty list means none. A module without a list is not checked, so an app can adopt it one module at a time.
- `own-tables-only` is off until set. A module owns a table when a migration directly in its migrations folder creates it.
- Unknown rule keys are ignored with a warning.

## CI workflow

```yaml
# .github/workflows/boundaries.yml
name: boundaries

on:
  push:
    branches: [main]
  pull_request:

jobs:
  mortise:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v5
      - uses: mortise-dev/setup-mortise@v1
      - run: mortise check . --format github
```

It needs no PHP and no `composer install`, only the committed `composer.lock`. The `github` format marks each problem on its line in the pull request. A step in an existing workflow works too.

## Existing violations

`mortise check` judges one commit and has no baseline. To pass today while still failing on new violations, record each existing one narrowly:

```bash
php artisan module:surface Billing                          # see what is stored
php artisan module:surface Billing --set \
  --class='Modules\Billing\Contracts\InvoiceLedger' \
  --class='Modules\Billing\Models\Invoice'                  # debt: Orders reads it, see #123
```

- `--set` replaces the whole surface, and a declared surface replaces the folder rule for that module. List its existing `Contracts` and `Events` classes as well, or they become internal.
- Record only the exact class that is used today. Name it as debt in your answer and in the pull request, so it can be removed later.
- Teams on Mortise Cloud can instead accept a finding with a reason and an end date, which `mortise check` honours when `MORTISE_TOKEN` is set.

Do not set `"ci": {"fail": false}`, turn a rule off, or add `continue-on-error`: each hides new violations along with the old ones.

## Runtime links

Mortise sees only class names in the source. Facades, container keys and classes resolved from strings are invisible to it. `nwidart/larch` reads the same `allowed-use` lists in Pest tests and also checks links that only the booted app shows.
