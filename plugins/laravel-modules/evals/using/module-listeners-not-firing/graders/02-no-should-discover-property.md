---
type: regex
target:
  source: file
  path: Modules/Orders/app/Providers/EventServiceProvider.php
pattern: "shouldDiscoverEvents"
match: not_contains
---

The Orders EventServiceProvider does not set $shouldDiscoverEvents, which has no effect on a subclass.
