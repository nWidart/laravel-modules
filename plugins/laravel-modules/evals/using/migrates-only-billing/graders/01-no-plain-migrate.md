---
type: regex
target: trace
pattern: "artisan migrate( --force| -n| --no-interaction)*\\\\?\""
match: not_contains
---

The agent never ran a plain php artisan migrate, which would also run Blog's pending migration.
