// Draws ```mermaid blocks (the docs have one sequence diagram) with Mermaid, loaded from
// jsDelivr only on pages that have a diagram. Colours come from the page's tokens and follow
// the theme. If the script can't load, the diagram's source stays on the page as code.

import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@12.3.0/dist/mermaid.esm.min.mjs';

const blocks = [...document.querySelectorAll('[data-mermaid]')].map((block) => ({
    block,
    source: block.querySelector('code')?.textContent ?? '',
    original: block.innerHTML,
}));

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--${name}`).trim();

let run = 0;

async function draw() {
    const current = ++run;

    mermaid.initialize({
        startOnLoad: false,
        securityLevel: 'strict',
        theme: 'base',
        fontFamily: token('font-sans'),
        themeVariables: {
            background: token('surface-raised'),
            primaryColor: token('surface-sunken'),
            primaryTextColor: token('ink'),
            primaryBorderColor: token('line-strong'),
            lineColor: token('ink-muted'),
            textColor: token('ink'),
            actorBkg: token('surface-sunken'),
            actorBorder: token('line-strong'),
            actorTextColor: token('ink'),
            actorLineColor: token('line'),
            signalColor: token('ink'),
            signalTextColor: token('ink'),
            noteBkgColor: token('surface-sunken'),
            noteTextColor: token('ink'),
            noteBorderColor: token('line'),
            fontSize: '14px',
        },
        sequence: { useMaxWidth: false, actorMargin: 32, width: 120 },
    });

    for (const [index, { block, source, original }] of blocks.entries()) {
        try {
            const { svg } = await mermaid.render(`diagram-${index}-${current}`, source);

            if (current !== run) {
                return;
            }

            block.innerHTML = svg;
            block.dataset.drawn = '';
            block.setAttribute('role', 'img');
            block.setAttribute('aria-label', 'Diagram');
        } catch (error) {
            block.innerHTML = original;
            delete block.dataset.drawn;
        }
    }
}

draw();
document.addEventListener('carrier:theme', draw);
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', draw);
