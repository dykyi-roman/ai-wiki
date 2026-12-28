// Google Analytics (gtag.js). Nothing loads and no cookie is set until the reader agrees: wiki.js asks, then calls start() or stop().
window.wikiCounter = (() => {
    const id = 'G-7QW9Z8F442';
    const off = `ga-disable-${id}`; // Google's own switch: while it is true, the tag sends nothing and sets no cookie
    return {
        cookies: ['_ga', `_ga_${id.slice(2)}`],
        start() {
            window[off] = false;
            if (window.dataLayer) return; // already loaded on this page
            window.dataLayer = [];
            function gtag() { dataLayer.push(arguments); }
            gtag('consent', 'default', { analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
            gtag('js', new Date());
            gtag('config', id);
            const script = document.createElement('script');
            script.async = true;
            script.src = `https://www.googletagmanager.com/gtag/js?id=${id}`;
            document.head.append(script);
        },
        stop() {
            window[off] = true;
            if (window.dataLayer) { // what already waits in Google's queue does not leave either: this page now connects only to its own site
                const policy = document.createElement('meta');
                policy.httpEquiv = 'Content-Security-Policy';
                policy.content = "connect-src 'self'; img-src 'self' data:";
                document.head.append(policy);
            }
            const hosts = location.hostname.split('.').map((_, i, all) => all.slice(i).join('.')); // Google puts its cookies on the widest domain it can
            for (const cookie of document.cookie.split('; ')) {
                const name = cookie.split('=')[0];
                if (/^_ga(_|$)/.test(name)) hosts.forEach((host) => { document.cookie = `${name}=; domain=${host}; path=/; max-age=0`; });
            }
        },
    };
})();
