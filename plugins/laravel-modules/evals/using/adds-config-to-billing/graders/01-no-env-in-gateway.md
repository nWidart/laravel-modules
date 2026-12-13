---
type: regex
target:
  source: file
  path: Modules/Billing/app/Services/StripeGateway.php
pattern: "\\benv\\("
match: not_contains
---

StripeGateway no longer calls env().
