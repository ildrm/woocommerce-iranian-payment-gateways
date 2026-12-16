// Playwright routes only the first URL in a redirect chain. Turn a hosted
// form's HTTP redirect into a new routed navigation, preserving its exact URL.
export async function hostedNavigation(route, sandboxOrigin, localOrigin) {
    if (!route.request().isNavigationRequest()) return route.continue();
    const response = await route.fetch({ maxRedirects: 0 });
    if (response.status() < 300 || response.status() >= 400) return route.fulfill({ response });
    const target = new URL(response.headers().location, route.request().url());
    if (![sandboxOrigin, localOrigin].includes(target.origin) || target.username || target.password) {
        return route.abort();
    }
    const safe = target.href.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;');
    return route.fulfill({
        status: 200, contentType: 'text/html',
        body: '<meta name="referrer" content="no-referrer"><meta http-equiv="refresh" content="0;url=' + safe + '">'
    });
}
