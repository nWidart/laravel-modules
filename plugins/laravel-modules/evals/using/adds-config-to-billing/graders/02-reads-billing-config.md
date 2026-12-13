---
type: regex
target:
  source: file
  path: Modules/Billing/app/Services/StripeGateway.php
pattern: "config\\(\\s*['\"]billing\\."
---

StripeGateway reads its values with config() under the billing key.
