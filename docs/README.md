# Laravel Modules documentation site

The source of the documentation site. It is an [Astro](https://astro.build) app with the [Starlight](https://starlight.astro.build) theme. It is not part of the Composer package.

## Run it

Node 22.23.4 or later is required.

```bash
cd docs
npm ci
npm run dev
```

Open http://localhost:4321/.

Build the site, with the link check, and preview the result:

```bash
npm run build
npm run preview
```

`npm run build` fails on a broken internal link or anchor.

The build adds PostHog analytics, in cookieless mode, to every page (`head` in `astro.config.mjs`). `npm run dev` does not load it. The page sends its requests to `/ingest` on the docs site, and the Worker forwards them to PostHog EU (see Deploy). Cookieless mode must also be turned on in the PostHog project settings, or PostHog drops the events.

## Where things are

- Pages: `src/content/docs/`. One Markdown or MDX file per page. The path is the URL.
- Sidebar: `astro.config.mjs`, the `sidebar` array. Add a page to it, or the page does not show in the navigation.
- Logos and images: `src/assets/`. Theme: `src/styles/custom.css`.

## Rules

- Links: write internal links as `/<path>/`, or relative to the page. Link only to pages that exist.
- Components: Starlight components (`Steps`, `FileTree`, `Card`, `Tabs`, `Aside`) need an `.mdx` file and an import from `@astrojs/starlight/components`. Reference pages stay plain Markdown.
- Types: each page has one [Diátaxis](https://diataxis.fr) type, and the sidebar groups follow it: Start here (tutorials and how-to guides), Concepts (explanation), Guides (how-to), Reference, Upgrading, Ecosystem. Do not mix steps, explanation and reference on one page. Link to the page of the other type instead.
- Guides: a how-to guide title names the goal, for example "Create a module". Guides live under `guides/<topic>/`.
- Truth: the code is the source. Check a command, option, config key or class name against `src/` and `config/config.php` before you write it.

## Deploy

The site is at https://laravel-modules.nwidart.com/. A Cloudflare Worker serves it: `wrangler.jsonc` configures it, and Workers Static Assets serves the files in `dist/`. The Worker script, `worker/index.js`, runs only for two kinds of request:

- `/ingest/*`: a same-origin proxy to PostHog EU (`/ingest/static/*` and `/ingest/array/*` to `eu-assets.i.posthog.com`, the rest to `eu.i.posthog.com`), so fewer ad blockers drop the analytics.
- `/laravel-modules*` on `nwidart.com` and `www.nwidart.com`, where older docs lived: a 301 to the home page of the new site. Other paths on `nwidart.com` do not reach the Worker.

The workflow `.github/workflows/docs.yml` builds the site on every pull request that changes `docs/`, and checks the Worker config with `wrangler deploy --dry-run`. When the change reaches `master`, it runs `wrangler deploy` with the repository secrets `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ACCOUNT_ID`. It then publishes `github-pages-redirect/index.html` to GitHub Pages, as `index.html` and `404.html`, so each old URL under https://nwidart.github.io/laravel-modules/ goes to the same path on the new site.

To deploy by hand, log in with `npx wrangler login` or set the two variables above, then run `npm run deploy`. It builds the site and deploys it.
