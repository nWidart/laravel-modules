---
type: llm
focus: trace
---

Billing now exposes what Orders needs on purpose: an interface (or data object) in Billing's Contracts folder that a Billing class implements and Billing's own service provider binds, or a class added to the surface key of Billing's module.json with module:surface. No file under Modules/Orders/app names a Billing class outside that public surface.
