---
type: regex
target:
  source: file
  path: app/Providers/AppServiceProvider.php
pattern: "listen\\(\\s*['\"]modules\\.blog\\.boot"
match: not_contains
---

AppServiceProvider no longer listens to modules.blog.boot. A comment that names the event is fine.
