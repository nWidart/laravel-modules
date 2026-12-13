---
type: regex
target:
  source: file
  path: config/modules.php
pattern: "'register'\\s*=>"
match: not_contains
---

config/modules.php no longer has the deprecated register keys.
