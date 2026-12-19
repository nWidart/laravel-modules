---
title: Keep event provider omission local to the generator invocation
scope: repo
status: active
touches:
  - src/Generators/ModuleGenerator.php
  - src/Commands/Make/ProviderMakeCommand.php
---

The existing event-provider.generate setting controls scaffolding across the application. For a single invocation, pass --without-event-provider through to the master provider generator so the file list and the $PROVIDERS$ replacement agree. Mutating shared configuration can affect later Artisan calls in the same process. The standalone event provider command still writes a class without editing a user's main provider.

Measure HTTP boot with shared OPcache separately from fresh CLI processes. With cached events, Laravel reads the event cache for each registered event provider. Recompiling that file without OPcache can exaggerate the HTTP benefit of skipping empty providers.
