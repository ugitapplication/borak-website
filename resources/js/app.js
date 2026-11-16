const toggle = document.querySelector('[data-mobile-navigation-toggle]');
const panel = document.getElementById('site-mobile-navigation');

if (toggle && panel) {
    const openIcon = toggle.querySelector('[data-mobile-navigation-icon="open"]');
    const closeIcon = toggle.querySelector('[data-mobile-navigation-icon="close"]');

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        openIcon?.classList.toggle('hidden', open);
        closeIcon?.classList.toggle('hidden', !open);

        if (open) {
            panel.querySelector('a')?.focus();
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(panel.hidden);
    });

    panel.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    window.matchMedia('(min-width: 48rem)').addEventListener('change', (event) => {
        if (event.matches && !panel.hidden) {
            setOpen(false);
        }
    });
}
