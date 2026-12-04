import './cookies.js';

// Mobile navigation: a "Menu ☰" / "Close ×" toggle. Without JavaScript the links simply stay visible.
const nav = document.querySelector('[data-nav]');
const toggle = nav?.querySelector('[data-nav-toggle]');
const links = nav?.querySelector('[data-nav-links]');
const label = nav?.querySelector('[data-nav-toggle-label]');

if (toggle && links && label) {
    document.documentElement.classList.add('js');
    toggle.hidden = false;

    const setOpen = (open, returnFocus = false) => {
        toggle.setAttribute('aria-expanded', String(open));
        label.textContent = open ? 'Close ×' : 'Menu ☰';
        links.classList.toggle('is-open', open);
        if (!open && returnFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false, true);
        }
    });
}

const enquiryWidget = document.getElementById('enquiry-turnstile');
const enquiryStatus = document.getElementById('enquiry-turnstile-status');

if (enquiryWidget && enquiryStatus) {
    let widgetId;

    const showEnquiryStatus = (message) => {
        enquiryStatus.textContent = message;
    };

    window.pincerTurnstileLoaded = () => {
        if (!window.turnstile) {
            showEnquiryStatus('The security check could not load. Please reload the page and try again.');
            return;
        }

        widgetId = window.turnstile.render(enquiryWidget, {
            sitekey: enquiryWidget.dataset.sitekey,
            action: 'pincer_enquiry',
            callback: () => showEnquiryStatus('Security check complete.'),
            'expired-callback': () => {
                showEnquiryStatus('The security check expired. Please complete it again.');
                if (widgetId !== undefined) window.turnstile.reset(widgetId);
            },
            'error-callback': () => {
                showEnquiryStatus('The security check could not be completed. Please retry it.');
                if (widgetId !== undefined) window.turnstile.reset(widgetId);
            },
            'timeout-callback': () => {
                showEnquiryStatus('The security check timed out. Please complete it again.');
                if (widgetId !== undefined) window.turnstile.reset(widgetId);
            },
        });
    };

    const turnstileScript = document.createElement('script');
    turnstileScript.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=pincerTurnstileLoaded';
    turnstileScript.async = true;
    turnstileScript.defer = true;
    turnstileScript.addEventListener('error', () => {
        showEnquiryStatus('The security check could not load. Please reload the page and try again.');
    });
    document.head.append(turnstileScript);
}
