# Module assets and Inertia

## Contents

- Vite: one build per module
- Vite: one build for the app and every module
- Static assets
- Inertia

## Vite: one build per module

`module:make` writes `Modules/<Name>/vite.config.js` and `package.json` (Vite 8, `laravel-vite-plugin` `^3.1`, Node `^20.19.0 || >=22.12.0`).

```bash
cd Modules/Blog && npm install && npm run build   # writes public/build-blog
```

Load the build in the module layout with three arguments: the build folder (`build-<lowercase name>`), the entry relative to the module, and the module's hot file:

```blade
{{ module_vite('build-blog', 'resources/assets/sass/app.scss', storage_path('vite-blog.hot')) }}
{{ module_vite('build-blog', 'resources/assets/js/app.js', storage_path('vite-blog.hot')) }}
```

- An empty SCSS entry compiles to a JS chunk, not a stylesheet. Give it at least one rule.
- Modules generated before 13.4 may lack `hotFile` in `vite.config.js` and the third `module_vite()` argument; then `npm run dev` in the module hijacks the app's `@vite`. Add both.
- On Vite 5+, set `build.manifest: 'manifest.json'` in older module configs, or `module_vite()` cannot find the manifest.

Check: `public/build-blog/manifest.json` exists.

## Vite: one build for the app and every module

```bash
php artisan vendor:publish --tag=vite          # vite-module-loader.js in the app root (--force to replace)
```

In the root `vite.config.js`, wrap the config in an async function and merge the module paths:

```js
import collectModuleAssetsPaths, { moduleRefreshPaths } from './vite-module-loader.js';

async function getConfig() {
    const paths = ['resources/css/app.css', 'resources/js/app.js'];
    const allPaths = await collectModuleAssetsPaths(paths, 'Modules');

    return defineConfig({
        plugins: [laravel({ input: allPaths, refresh: [...refreshPaths, ...moduleRefreshPaths('Modules')] })],
    });
}

export default getConfig();
```

- The loader imports `export const paths` from each enabled module's `vite.config.js`. A module without that export is skipped with the warning `Skipping the assets of module X`.
- Load module entries with `@vite(['Modules/Blog/resources/assets/js/app.js'])`.
- Install `sass` in the app when modules have SCSS entries.

Check: `public/build/manifest.json` lists the module entries.

## Static assets

`php artisan module:publish Blog` copies `Modules/Blog/resources/assets` to `public/modules/blog`. Reference a file with `Module::asset('blog:images/logo.png')`.

## Inertia

The stubs target Inertia v3. Pass at most one of `--vue`, `--react` and `--svelte`, or the command fails.

```bash
php artisan module:make Blog --inertia
php artisan module:make-inertia-page Posts/Index Blog --react
php artisan module:make-inertia-component Button Blog --vue
php artisan module:publish-inertia           # resources/js/app.js entry point
php artisan module:publish-inertia --ssr     # also ssr.js and inertia-pages.js
```

- Render a module page with `Inertia::render('Blog/Posts/Index')`. The published `inertia-pages.js` resolves it to `Modules/Blog/resources/js/Pages/Posts/Index.<ext>` first, then `resources/js/Pages/Blog/Posts/Index.<ext>`.
- `module:publish-inertia` asks before it overwrites. Check all three destination files and keep their customisations before you pass `--force`.
- On Inertia v2, keep the existing `app.js` and do not publish again.
- For SSR, install `@inertiajs/vite`, add `inertia()` after `laravel(...)` in the plugins, and set the build script to `vite build && vite build --ssr`. Keep browser APIs (`window`, `document`) in mount hooks. In production, run `php artisan inertia:start-ssr`.
