// The Worker in front of the docs site, https://laravel-modules.nwidart.com.
//
// Workers Static Assets serves the Astro build (`dist/`) without running this script.
// `run_worker_first` in `wrangler.jsonc` sends only these paths here:
// - `/laravel-modules*` on nwidart.com and www.nwidart.com, where the old docs lived: 301 to the new site.
// - `/ingest/*`: a same-origin proxy to PostHog EU, so fewer ad blockers drop the analytics.
//   It follows https://posthog.com/docs/advanced/proxy/cloudflare.

const SITE = 'https://laravel-modules.nwidart.com/';
const OLD_HOSTS = new Set(['nwidart.com', 'www.nwidart.com']);
const OLD_PREFIX = '/laravel-modules';

const PROXY_PREFIX = '/ingest';
const POSTHOG_API_HOST = 'eu.i.posthog.com';
const POSTHOG_ASSET_HOST = 'eu-assets.i.posthog.com';

export default {
    async fetch(request, env, ctx) {
        const url = new URL(request.url);

        // The old pages do not map to the new ones, so every old URL goes to the home page.
        if (OLD_HOSTS.has(url.hostname) && url.pathname.startsWith(OLD_PREFIX)) {
            return Response.redirect(SITE, 301);
        }

        if (url.pathname.startsWith(`${PROXY_PREFIX}/`)) {
            return proxyPostHog(request, url.pathname.slice(PROXY_PREFIX.length) + url.search, ctx);
        }

        return env.ASSETS.fetch(request);
    },
};

async function proxyPostHog(request, path, ctx) {
    // The JS library (`/static/`) and remote config (`/array/`) come from the asset host.
    if (path.startsWith('/static/') || path.startsWith('/array/')) {
        return retrieveAsset(request, `https://${POSTHOG_ASSET_HOST}${path}`, ctx);
    }

    return forwardRequest(request, `https://${POSTHOG_API_HOST}${path}`);
}

async function retrieveAsset(request, upstream, ctx) {
    const cache = caches.default;
    const cached = await cache.match(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(upstream, { method: request.method });
    // The cache keeps the asset host's cache-control headers.
    if (request.method === 'GET' && response.ok) {
        ctx.waitUntil(cache.put(request, response.clone()));
    }

    return response;
}

async function forwardRequest(request, upstream) {
    const headers = new Headers(request.headers);
    // Send PostHog no site cookies and no credentials other than a PostHog key.
    headers.delete('cookie');
    const authorization = headers.get('authorization');
    if (authorization && !/^Bearer ph[csx]_/.test(authorization)) {
        headers.delete('authorization');
    }
    // PostHog reads the visitor's IP from X-Forwarded-For, for GeoIP.
    const ip = request.headers.get('cf-connecting-ip');
    if (ip) {
        headers.set('x-forwarded-for', ip);
    }

    const hasBody = request.method !== 'GET' && request.method !== 'HEAD';

    return fetch(upstream, {
        method: request.method,
        headers,
        body: hasBody ? await request.arrayBuffer() : null,
        redirect: request.redirect,
    });
}
