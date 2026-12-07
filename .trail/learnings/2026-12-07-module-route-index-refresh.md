---
title: A module route provider should not rebuild the application's route indexes
scope: repo
status: active
touches:
  - src/Commands/stubs/route-provider.stub
---

Laravel's foundation `RouteServiceProvider` runs the application's routing callback and schedules a full name and action index refresh. In an uncached request on Laravel 13.45, instrumenting those two refresh methods counted 502 calls with 250 generated modules and 1,002 with 500. Each call traverses the whole route collection. A module needs to map its own routes, not repeat the application provider's work.

Keep `withRouting()` (or an equivalent application route provider) responsible for the final lookup refresh and the compiled route cache. When checking this path, compare the actual web and API routes before and after `route:cache`, not just the command's exit status. Changing the generator does not rewrite existing providers.
