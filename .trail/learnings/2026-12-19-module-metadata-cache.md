---
title: Keep module metadata caching opt-in and separate from the provider manifest
scope: repo
status: active
touches:
  - src/FileRepository.php
  - src/Support/ModuleMetadataCache.php
  - src/ModuleManifest.php
---

The default still scans once per application. On large deployments, `module:cache` snapshots the ordered scan before filtering. Keep repeated paths and invalid JSON diagnostics so that a cache hit can reproduce overlapping paths and the current broken-module policy. Snapshotting the enabled provider list would freeze activator decisions.

Artisan reads live files so a deleted provider in a stale snapshot cannot prevent a rebuild. A data file replaced in the same directory avoids PHP bytecode invalidation across CLI and web processes. External edits require a deployment rebuild. A repository reset bypasses the snapshot locally without deleting another request's cache.
