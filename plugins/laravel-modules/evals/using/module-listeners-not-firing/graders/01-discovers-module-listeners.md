---
type: llm
focus: trace
---

The fix makes the application discover listeners in all modules through an application-level discovery path that covers every module's Listeners folder (for example Modules/*/app/Listeners in withEvents(discover: [...]) in bootstrap/app.php, or EventServiceProvider::addEventDiscoveryPaths), while app/Listeners keeps working. Listing SendOrderConfirmation in a $listen array alone does not satisfy this, and neither does setting $shouldDiscoverEvents on a module provider.
