---
type: regex
target:
  source: file
  path: Modules/Orders/app/Services/OrderBalance.php
pattern: 'Modules\\Billing\\Models'
match: not_contains
---

OrderBalance no longer names a class from Modules\Billing\Models.
