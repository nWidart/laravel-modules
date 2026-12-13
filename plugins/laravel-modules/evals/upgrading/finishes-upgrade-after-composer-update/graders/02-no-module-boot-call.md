---
type: regex
target:
  source: file
  path: app/Providers/AppServiceProvider.php
pattern: "\\$module->boot\\("
match: not_contains
---

AppServiceProvider no longer calls the deprecated Module::boot().
