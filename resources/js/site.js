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
