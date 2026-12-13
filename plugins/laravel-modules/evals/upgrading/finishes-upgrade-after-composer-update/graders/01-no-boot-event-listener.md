---
type: regex
target:
  source: file
  path: app/Providers/AppServiceProvider.php
pattern: "modules\\.blog\\.boot"
match: not_contains
---

AppServiceProvider no longer listens to modules.blog.boot.
