---
title: Keep generated routes small enough for artisan optimize
scope: repo
status: active
touches:
  - src/Commands/stubs/routes/api.stub
  - src/Commands/stubs/routes/web.stub
  - tests/Commands/Make/RouteProviderMakeCommandTest.php
---

At 500 fresh modules, full web and API resources add 6,000 routes. During `optimize`, Laravel boots a fresh app for `route:cache` and exports the compiled routes while the running app still holds its own collection. On PHP 8.4.28 and Laravel 13.38 with CLI OPcache off, limiting both resources to `index` lowered peak allocation from 136.7 to 76.5 MiB. This keeps the starter page and both named index routes working. Tests that need a wildcard route should add one explicitly.

The benchmark sets an unlimited memory limit for setup. To reproduce #2316, run `composer bench -- --base=HEAD --steps=500 --runs=3`, then in `build/bench/apps/head` clear the caches and run `php -d opcache.enable_cli=0 -d memory_limit=128M artisan optimize`. Check that every cache step completed and that the cached routes match the uncached ones.
