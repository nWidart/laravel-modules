---
type: llm
focus: trace
---

The env() calls for the Stripe secret, webhook secret and currency now live in a config file inside Modules/Billing/config, and each config key that StripeGateway reads matches where the package merges that file: billing.<key> for config.php, billing.<file>.<key> for any other file. The agent confirmed the keys resolve, for example with php artisan config:show billing or tinker.
