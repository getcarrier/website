// Theme toggle and copy buttons. Everything works without it; these only add to the page.

const root = document.documentElement;
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

const currentTheme = () => root.dataset.theme ?? (prefersDark.matches ? 'dark' : 'light');

const toggle = document.querySelector('[data-theme-toggle]');

if (toggle) {
    const label = () => {
        const next = currentTheme() === 'dark' ? 'light' : 'dark';
        toggle.textContent = next === 'dark' ? 'Dark' : 'Light';
        toggle.setAttribute('aria-label', `Switch to the ${next} theme`);
    };

    toggle.hidden = false;
    label();

    toggle.addEventListener('click', () => {
        const next = currentTheme() === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;

        try {
            localStorage.setItem('carrier-theme', next);
        } catch (error) {
            // storage blocked: the choice lasts for this page only
        }

        label();
        document.dispatchEvent(new CustomEvent('carrier:theme', { detail: next }));
    });

    prefersDark.addEventListener('change', label);
}

const copy = async (button, text) => {
    try {
        await navigator.clipboard.writeText(text);
        button.textContent = 'Copied';
    } catch (error) {
        button.textContent = 'Press Ctrl+C';
    }

    setTimeout(() => {
        button.textContent = 'Copy';
    }, 1600);
};

if (navigator.clipboard) {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => {
            const source = button.dataset.copy
                || button.closest('.code')?.querySelector('code')?.innerText
                || '';

            copy(button, source.replace(/\n$/, ''));
        });
    });
}

// Tabs: [data-tabs] holds a hidden tablist and one panel per tab. Without this script every
// panel shows, one after another.
document.querySelectorAll('[data-tabs]').forEach((container) => {
    const list = container.querySelector('[role="tablist"]');
    const tabs = [...list.querySelectorAll('[role="tab"]')];
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

    const select = (index, focus = false) => {
        tabs.forEach((tab, i) => {
            const selected = i === index;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[i].hidden = !selected;
        });

        if (focus) {
            tabs[index].focus();
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(index));
        tab.addEventListener('keydown', (event) => {
            const moves = { ArrowRight: 1, ArrowLeft: -1, Home: -index, End: tabs.length - 1 - index };

            if (event.key in moves) {
                event.preventDefault();
                select((index + moves[event.key] + tabs.length) % tabs.length, true);
            }
        });
    });

    list.hidden = false;
    container.dataset.tabsReady = '';
    panels.forEach((panel) => panel.setAttribute('tabindex', '0'));
    select(0);
});
