const controls = document.querySelector('[data-cookie-controls]');

if (controls) {
    const storageKey = 'pincer-consent-v1';
    const lifetime = 180 * 24 * 60 * 60 * 1000;
    const banner = controls.querySelector('[data-cookie-banner]');
    const dialog = controls.querySelector('[data-cookie-dialog]');
    const form = controls.querySelector('[data-cookie-form]');
    const query = new URLSearchParams(location.search);
    const eligible = controls.dataset.trackingEnabled === 'true'
        && location.hostname === 'pinkpincer.co.uk' && location.protocol === 'https:'
        && ! /^\/(?:preview|!)(?:\/|$)/.test(location.pathname)
        && !query.has('live-preview') && !query.has('token');
    const nonce = document.querySelector('script[nonce]')?.nonce;
    let analyticsLoaded = false;
    let recordingsLoaded = false;
    let opener;

    const read = () => {
        try {
            const value = JSON.parse(localStorage.getItem(storageKey));
            return value && typeof value.analytics === 'boolean' && typeof value.recordings === 'boolean'
                && Number.isFinite(value.expires) && value.expires > Date.now()
                && value.expires <= Date.now() + lifetime ? value : null;
        } catch {
            return null;
        }
    };

    const addScript = (src, attributes = {}) => {
        const script = document.createElement('script');
        script.src = src;
        script.async = true;
        if (nonce) script.nonce = nonce;
        Object.entries(attributes).forEach(([name, value]) => script.setAttribute(name, value));
        document.head.append(script);
    };

    const googleConsent = (allowed) => ({
        analytics_storage: allowed ? 'granted' : 'denied',
        ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
    });

    const start = (choice) => {
        if (!eligible) return;
        if (choice.analytics && !analyticsLoaded) {
            analyticsLoaded = true;
            window.dataLayer = window.dataLayer || [];
            window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
            window.gtag('consent', 'default', googleConsent(false));
            window.gtag('consent', 'update', googleConsent(true));
            window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
            addScript(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(controls.dataset.gtmId)}`);
        }
        if (choice.recordings && !recordingsLoaded) {
            recordingsLoaded = true;
            window.clarity = window.clarity || function () { (window.clarity.q = window.clarity.q || []).push(arguments); };
            window.clarity('consentv2', { analytics_Storage: 'granted', ad_Storage: 'denied' });
            addScript(`https://www.clarity.ms/tag/${encodeURIComponent(controls.dataset.clarityId)}`);
        }
    };

    const clearAnalyticsCookies = () => {
        const domains = ['', location.hostname, `.${location.hostname}`];
        const parts = location.hostname.split('.');
        while (parts.length > 2) {
            parts.shift();
            domains.push(`.${parts.join('.')}`);
        }
        for (const cookie of document.cookie.split(';')) {
            const name = cookie.trim().split('=')[0];
            if (!/^(?:_ga(?:_|$)|_gid$|_gat(?:_|$)|_clck$|_clsk$)/.test(name)) continue;
            for (const domain of domains) {
                document.cookie = `${name}=; Max-Age=0; Path=/; SameSite=Lax${domain ? `; Domain=${domain}` : ''}`;
            }
        }
    };

    let choice = read();
    const save = (analytics, recordings) => {
        const revoked = (choice?.analytics && !analytics) || (choice?.recordings && !recordings);
        choice = { analytics, recordings, expires: Date.now() + lifetime };
        try { localStorage.setItem(storageKey, JSON.stringify(choice)); } catch { /* Choice lasts for this page if storage is unavailable. */ }
        banner.hidden = true;
        dialog.close();
        opener?.focus();
        if (revoked || ((!analytics || !recordings) && (analyticsLoaded || recordingsLoaded))) {
            window.gtag?.('consent', 'update', googleConsent(analytics));
            window.clarity?.('consentv2', { analytics_Storage: recordings ? 'granted' : 'denied', ad_Storage: 'denied' });
            clearAnalyticsCookies();
            // A new document removes already-running third-party scripts.
            location.reload();
            return;
        }
        if (!analytics && !recordings) clearAnalyticsCookies();
        start(choice);
    };

    document.querySelectorAll('[data-cookie-settings]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => {
            opener = button;
            form.elements.analytics.checked = choice?.analytics ?? false;
            form.elements.recordings.checked = choice?.recordings ?? false;
            dialog.showModal();
        });
    });
    controls.querySelector('[data-cookie-accept]').addEventListener('click', () => save(true, true));
    controls.querySelectorAll('[data-cookie-reject]').forEach((button) => button.addEventListener('click', () => save(false, false)));
    controls.querySelector('[data-cookie-close]').addEventListener('click', () => { dialog.close(); opener?.focus(); });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save(form.elements.analytics.checked, form.elements.recordings.checked);
    });
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) location.reload();
    });

    banner.hidden = choice !== null;
    if (eligible) {
        addScript('https://stats.pinkcrab.co.uk/script.js', {
            'data-website-id': controls.dataset.umamiId,
            'data-domains': 'pinkpincer.co.uk', 'data-exclude-search': 'true', 'data-exclude-hash': 'true',
            'data-do-not-track': 'true',
        });
        if (choice) start(choice);
    }
}
