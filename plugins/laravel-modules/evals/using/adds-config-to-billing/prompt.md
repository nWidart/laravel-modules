---
max_turns: 30
timeout_seconds: 600
allowed_tools: [Read, Glob, Grep, Bash, Write, Edit, Skill]
---

Billing's StripeGateway reads env() directly for the Stripe secret, webhook secret and currency, which breaks as soon as we run config:cache in production. Move these into proper configuration for the Billing module and make StripeGateway read from it.
