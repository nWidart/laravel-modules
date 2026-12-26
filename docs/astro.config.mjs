// @ts-check
import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';
import starlightLinksValidator from 'starlight-links-validator';
import starlightLlmsTxt from 'starlight-llms-txt';

// PostHog loader snippet, from https://posthog.com/docs/libraries/js.
const posthogLoader = '!function(t,e){var o,n,p,r;e.__SV||(window.posthog=e,e._i=[],e.init=function(i,s,a){function g(t,e){var o=e.split(".");2==o.length&&(t=t[o[0]],e=o[1]),t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}}(p=t.createElement("script")).type="text/javascript",p.crossOrigin="anonymous",p.async=!0,p.src=s.api_host.replace(".i.posthog.com","-assets.i.posthog.com")+"/static/array.js",(r=t.getElementsByTagName("script")[0]).parentNode.insertBefore(p,r);var u=e;for(void 0!==a?u=e[a]=[]:a="posthog",u.people=u.people||[],Object.defineProperty(u,"toString",{configurable:!0,enumerable:!0,writable:!0,value:function(t){var e="posthog";return"posthog"!==a&&(e+="."+a),t||(e+=" (stub)"),e}}),Object.defineProperty(u.people,"toString",{configurable:!0,enumerable:!0,writable:!0,value:function(){return u.toString(1)+".people (stub)"}}),o="init capture register register_once register_for_session unregister unregister_for_session getFeatureFlag getFeatureFlagResult isFeatureEnabled reloadFeatureFlags updateEarlyAccessFeatureEnrollment getEarlyAccessFeatures on onFeatureFlags onSessionId getSurveys getActiveMatchingSurveys renderSurvey canRenderSurvey getNextSurveyStep identify setPersonProperties group resetGroups setPersonPropertiesForFlags resetPersonPropertiesForFlags setGroupPropertiesForFlags resetGroupPropertiesForFlags reset get_distinct_id getGroups get_session_id get_session_replay_url alias set_config startSessionRecording stopSessionRecording sessionRecordingStarted captureException loadToolbar get_property getSessionProperty createPersonProfile opt_in_capturing opt_out_capturing has_opted_in_capturing has_opted_out_capturing clear_opt_in_out_capturing debug".split(" "),n=0;n<o.length;n++)g(u,o[n]);e._i.push([i,s,a])},e.__SV=1)}(document,window.posthog||[]);';

// https://astro.build/config
export default defineConfig({
    // Served from the site root by a Cloudflare Worker (wrangler.jsonc).
    site: 'https://laravel-modules.nwidart.com',

    integrations: [
        starlight({
            title: 'Laravel Modules',
            description: 'Split a large Laravel application into self-contained modules, each with its own routes, views, migrations and providers.',
            logo: {
                light: './src/assets/logo-light.svg',
                dark: './src/assets/logo-dark.svg',
            },
            social: [
                { icon: 'github', label: 'GitHub', href: 'https://github.com/nWidart/laravel-modules' },
            ],
            editLink: {
                baseUrl: 'https://github.com/nWidart/laravel-modules/edit/master/docs/',
            },
            lastUpdated: true,
            // Open Graph images: src/pages/og/ renders them, src/routeData.ts adds their meta tags.
            routeMiddleware: './src/routeData.ts',
            head: [
                { tag: 'link', attrs: { rel: 'apple-touch-icon', href: '/apple-touch-icon.png' } },
                { tag: 'meta', attrs: { name: 'theme-color', content: '#0B1220' } },
                // PostHog analytics, in production builds only: Astro sets NODE_ENV to `production` for
                // `astro build` and `development` for `astro dev` before it loads this file.
                // Cookieless mode sets no cookies and uses no browser storage, so the site needs no cookie banner.
                // The PostHog project must have cookieless mode turned on in its settings, or PostHog drops every event.
                // Requests go to /ingest on this site, which the Worker (worker/index.js) forwards to PostHog EU,
                // so fewer ad blockers drop them. `ui_host` keeps links to the PostHog app (toolbar) working.
                ...(process.env.NODE_ENV === 'production'
                    ? [{
                        tag: 'script',
                        content: `${posthogLoader}
posthog.init('phc_pwHRf3R3f3xaoEBt9dqfVxD9xfZYtdtnhcyS4A9mGQRV', {
    api_host: '/ingest',
    ui_host: 'https://eu.posthog.com',
    defaults: '2026-08-30',
    cookieless_mode: 'always',
});`,
                    }]
                    : []),
            ],
            customCss: [
                '@fontsource-variable/space-grotesk',
                '@fontsource-variable/jetbrains-mono',
                './src/styles/custom.css',
            ],
            plugins: [
                // Fails `astro build` on broken internal links and anchors.
                starlightLinksValidator(),
                // Writes llms.txt, llms-full.txt and llms-small.txt to the build output.
                starlightLlmsTxt(),
            ],
            // Explicit order. A slug string uses the page title as its label.
            // All groups are present: Start here, Concepts, Guides, Reference, Upgrading, Ecosystem.
            sidebar: [
                {
                    label: 'Start here',
                    items: [
                        'start-here/introduction',
                        'start-here/installation',
                        'start-here/first-module',
                        'start-here/work-with-an-agent',
                    ],
                },
                {
                    label: 'Concepts',
                    items: [
                        'concepts/module-anatomy',
                        'concepts/how-modules-boot',
                        'concepts/status-and-activators',
                        'concepts/autoloading',
                        'concepts/generators-and-stubs',
                    ],
                },
                {
                    label: 'Guides',
                    items: [
                        {
                            label: 'Modules',
                            collapsed: true,
                            items: [
                                'guides/modules/create-a-module',
                                'guides/modules/enable-and-disable-modules',
                                'guides/modules/delete-a-module',
                                'guides/modules/set-a-default-module',
                                'guides/modules/change-the-folder-layout',
                                'guides/modules/change-the-location-and-namespace',
                                'guides/modules/control-the-load-order',
                                'guides/modules/scan-extra-locations',
                            ],
                        },
                        {
                            label: 'HTTP and UI',
                            collapsed: true,
                            items: [
                                'guides/http/routes',
                                'guides/http/controllers',
                                'guides/http/middleware',
                                'guides/http/views-and-components',
                                'guides/http/translations',
                                'guides/http/config',
                            ],
                        },
                        {
                            label: 'Database',
                            collapsed: true,
                            items: [
                                'guides/database/migrations',
                                'guides/database/models',
                                'guides/database/factories-and-seeders',
                                'guides/database/prune-models',
                            ],
                        },
                        {
                            label: 'Front end',
                            collapsed: true,
                            items: [
                                'guides/frontend/vite',
                                'guides/frontend/inertia',
                            ],
                        },
                        {
                            label: 'Console and events',
                            collapsed: true,
                            items: [
                                'guides/console-and-events/commands',
                                'guides/console-and-events/schedules',
                                'guides/console-and-events/events-and-listeners',
                                'guides/console-and-events/lifecycle-events',
                            ],
                        },
                        {
                            label: 'Testing',
                            collapsed: true,
                            items: [
                                'guides/testing/run-module-tests',
                                'guides/testing/coverage',
                            ],
                        },
                        {
                            label: 'Customise',
                            collapsed: true,
                            items: [
                                'guides/customise/stubs',
                                'guides/customise/replacement-tokens',
                                'guides/customise/custom-activator',
                                'guides/customise/custom-commands',
                                'guides/customise/macros',
                            ],
                        },
                        {
                            label: 'Distribute',
                            collapsed: true,
                            items: [
                                'guides/distribute/publish-a-module-as-a-package',
                                'guides/distribute/install-modules',
                            ],
                        },
                        {
                            label: 'Production',
                            collapsed: true,
                            items: [
                                'guides/production/deploy',
                                'guides/production/prohibit-destructive-commands',
                                'guides/production/health-checks',
                                'guides/production/actuator-modules-endpoint',
                            ],
                        },
                    ],
                },
                {
                    label: 'Reference',
                    items: [
                        {
                            label: 'Artisan commands',
                            items: [
                                { label: 'Overview', slug: 'reference/commands' },
                                'reference/commands/module-management',
                                'reference/commands/generators',
                                'reference/commands/database',
                                'reference/commands/publish',
                                'reference/commands/utility',
                            ],
                        },
                        'reference/configuration',
                        'reference/module-json',
                        {
                            label: 'PHP API',
                            items: [
                                'reference/api/repository',
                                'reference/api/module',
                                'reference/api/module-service-provider',
                                'reference/api/helpers',
                                'reference/api/events',
                                'reference/api/contracts',
                                'reference/api/exceptions',
                                'reference/api/actuator',
                            ],
                        },
                        'reference/stubs',
                    ],
                },
                {
                    label: 'Upgrading',
                    items: [
                        'upgrading/compatibility',
                        'upgrading/upgrade-to-13',
                        'upgrading/13-x-release-notes',
                        'upgrading/deprecations',
                    ],
                },
                {
                    label: 'Ecosystem',
                    items: [
                        'ecosystem/ai-assistants',
                        'ecosystem/community-packages',
                        'ecosystem/contributing-and-support',
                    ],
                },
            ],
        }),
    ],
});
