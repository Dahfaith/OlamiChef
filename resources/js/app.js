/**
 * Olami front-end behaviour. Everything here is progressive enhancement:
 * without JavaScript, all items show, menus are links and forms submit.
 */

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Filters --------------------------------------------------------------
 * <div data-filter-group>
 *   <button data-filter-value="all" aria-pressed="true">All</button> ...
 *   <ul data-filter-list><li data-filter-tags="west-coast karoo">...</li></ul>
 *   <p data-filter-status aria-live="polite"></p>
 * </div>
 */
function initFilters(root = document) {
    root.querySelectorAll('[data-filter-group]').forEach((group) => {
        const buttons = [...group.querySelectorAll('[data-filter-value]')];
        const items = [...group.querySelectorAll('[data-filter-tags]')];
        const status = group.querySelector('[data-filter-status]');
        const empty = group.querySelector('[data-filter-empty]');

        const apply = (value) => {
            buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.filterValue === value)));

            let shown = 0;
            items.forEach((item) => {
                const match = value === 'all' || item.dataset.filterTags.split(' ').includes(value);
                if (match) shown++;

                if (reduceMotion()) {
                    item.hidden = !match;
                    return;
                }
                if (match && item.hidden) {
                    item.hidden = false;
                    item.classList.add('is-leaving');
                    requestAnimationFrame(() => requestAnimationFrame(() => item.classList.remove('is-leaving')));
                } else if (!match && !item.hidden) {
                    item.classList.add('is-leaving');
                    setTimeout(() => {
                        item.hidden = true;
                        item.classList.remove('is-leaving');
                    }, 250);
                }
            });

            if (empty) empty.hidden = shown > 0;
            if (status) {
                const label = buttons.find((b) => b.dataset.filterValue === value)?.textContent.trim();
                status.textContent = `Showing ${shown} ${shown === 1 ? 'item' : 'items'}${value === 'all' ? '' : ` for ${label}`}.`;
            }
        };

        buttons.forEach((b) => {
            b.type = 'button';
            b.addEventListener('click', () => apply(b.dataset.filterValue));
        });
        group.dataset.filterReady = 'true';
    });
}

/* Moving strip: explicit pause button (hover/focus also pause via CSS). */
function initMarquees(root = document) {
    root.querySelectorAll('[data-marquee]').forEach((strip) => {
        const toggle = strip.querySelector('[data-marquee-toggle]');
        if (!toggle) return;
        const controls = toggle.closest('[data-marquee-controls]') || toggle;
        controls.hidden = reduceMotion();
        toggle.addEventListener('click', () => {
            const paused = strip.dataset.paused === 'true';
            strip.dataset.paused = String(!paused);
            toggle.setAttribute('aria-pressed', String(!paused));
            toggle.querySelector('[data-label]').textContent = paused ? 'Pause' : 'Play';
        });
    });
}

/* Mobile menu: disclosure pattern. The drawer follows the toggle in the DOM,
 * so Tab moves straight into it; the page behind is inert while it is open. */
function initMenu() {
    const button = document.querySelector('[data-menu-toggle]');
    const panel = document.getElementById(button?.getAttribute('aria-controls') || '');
    if (!button || !panel) return;

    const setOpen = (open) => {
        button.setAttribute('aria-expanded', String(open));
        button.querySelector('[data-label]').textContent = open ? 'Close' : 'Menu';
        panel.dataset.open = String(open);
        document.documentElement.classList.toggle('overflow-hidden', open);
        document.documentElement.classList.toggle('menu-open', open);
        document.querySelectorAll('main, body > footer').forEach((el) => {
            el.inert = open;
        });
    };

    button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            button.focus();
        }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => e.matches && setOpen(false));
}

/**
 * WhatsApp button: always the round icon. Hidden (and out of the tab order)
 * while the footer is on screen, so it never covers footer links.
 */
function initWhatsApp() {
    const button = document.querySelector('body > [data-whatsapp]');
    const footer = document.querySelector('body > footer');
    if (!button || !footer || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(([entry]) => {
        button.dataset.hidden = String(entry.isIntersecting);
        button.tabIndex = entry.isIntersecting ? -1 : 0;
    }).observe(footer);
}

/**
 * Booking form. Works without this: these only add comfort.
 * - Send / Continue can't be pressed twice while the page is loading.
 * - Copy button for the booking reference.
 */
function initForms() {
    document.querySelectorAll('form[data-once]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.sending === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.sending = 'true';
            const pressed = e.submitter;
            if (pressed && pressed.dataset.busyLabel) {
                pressed.setAttribute('aria-disabled', 'true');
                pressed.querySelector('[data-label]')?.replaceChildren(pressed.dataset.busyLabel);
            }
        });
    });

    document.querySelectorAll('[data-copy]').forEach((button) => {
        if (!navigator.clipboard) return;
        const status = document.getElementById(button.getAttribute('aria-describedby') || '') || button.nextElementSibling;
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                button.querySelector('[data-label]').textContent = 'Copied';
                if (status) status.textContent = 'Reference copied.';
                setTimeout(() => {
                    button.querySelector('[data-label]').textContent = 'Copy';
                    if (status) status.textContent = '';
                }, 2500);
            } catch {
                if (status) status.textContent = 'Couldn’t copy. Please select the reference and copy it.';
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initWhatsApp();
    initFilters();
    initMarquees();
    initMenu();
    initForms();
});
