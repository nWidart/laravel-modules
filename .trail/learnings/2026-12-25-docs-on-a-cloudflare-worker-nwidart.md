---
title: "Docs on a Cloudflare Worker at laravel-modules.nwidart.com"
author: Nwidart
date: 2026-12-25
branch: step/docs-cloudflare
id: l-7c3d91a4
scope: repo
status: active
src: agent
touches:
  - docs/wrangler.jsonc
  - docs/worker/index.js
  - docs/github-pages-redirect/index.html
  - docs/astro.config.mjs
  - .github/workflows/docs.yml
---

## Decided
- The docs moved from GitHub Pages (`/laravel-modules` base) to a Worker with Workers Static Assets, served from the root of https://laravel-modules.nwidart.com. Internal links are now `/<path>/`.
- `run_worker_first` lists only `/ingest/*` and `/laravel-modules*`, so static files never run the script. Wrangler rejects redundant entries: `/laravel-modules*` already covers `/laravel-modules` and `/laravel-modules/*`.
- `/ingest/*` proxies PostHog EU per https://posthog.com/docs/advanced/proxy/cloudflare. `/static/` and `/array/` (remote config) go to the asset host. With `api_host: '/ingest'` the loader snippet fetches `/ingest/static/array.js`.
- Old URLs on nwidart.com all 301 to the new home page: the old pages do not map to the new ones. The GitHub Pages copy keeps the path (JS redirect in `index.html`/`404.html`), because those URLs do map.

## Watch out
- `wrangler dev` builds `request.url` from `--host`, not from a curl `Host:` header. Test the nwidart.com redirect with `wrangler dev --host nwidart.com`.
- The zone routes on nwidart.com need the apex and www DNS records proxied (orange cloud) in the Cloudflare zone, or the Worker never sees those requests.
