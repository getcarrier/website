#!/usr/bin/env node
// Screenshots of the site in headless Chrome over the DevTools protocol, no dependencies.
//
//   node tools/shoot.mjs <base-url> <out-dir> [path ...]
//
// Every path is captured full-page at desktop (1440) and phone (390) width, in the light and
// the dark theme (prefers-color-scheme), as <out-dir>/<name>-<width>-<theme>.png.
//
// CONTRAST=1 also checks every text element against WCAG AA. WAIT=<ms> waits longer after
// load (default 600), e.g. for the demo terminal to connect. CHROME overrides the browser.

import { spawn } from 'node:child_process';
import { mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [base, out, ...paths] = process.argv.slice(2);

if (!base || !out) {
    console.error('usage: node tools/shoot.mjs <base-url> <out-dir> [path ...]');
    process.exit(2);
}

const chrome = process.env.CHROME ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const port = 9300 + Math.floor(Math.random() * 500);
const profile = mkdtempSync(join(tmpdir(), 'carrier-shoot-'));
const browser = spawn(chrome, [
    '--headless=new',
    `--remote-debugging-port=${port}`,
    `--user-data-dir=${profile}`,
    '--no-first-run',
    '--hide-scrollbars',
    '--disable-gpu',
    'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function target() {
    for (let i = 0; i < 50; i++) {
        try {
            const list = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
            const page = list.find((t) => t.type === 'page');

            if (page) {
                return page.webSocketDebuggerUrl;
            }
        } catch {
            // not up yet
        }

        await sleep(200);
    }

    throw new Error('Chrome did not start');
}

const socket = new WebSocket(await target());
await new Promise((resolve) => socket.addEventListener('open', resolve, { once: true }));

let id = 0;
const pending = new Map();
const listeners = new Set();

socket.addEventListener('message', (event) => {
    const message = JSON.parse(event.data);

    if (message.id && pending.has(message.id)) {
        const { resolve, reject } = pending.get(message.id);
        pending.delete(message.id);
        message.error ? reject(new Error(message.error.message)) : resolve(message.result);
    } else {
        listeners.forEach((listener) => listener(message));
    }
});

const send = (method, params = {}) => new Promise((resolve, reject) => {
    const messageId = ++id;
    pending.set(messageId, { resolve, reject });
    socket.send(JSON.stringify({ id: messageId, method, params }));
});

const loaded = () => new Promise((resolve) => {
    const listener = (message) => {
        if (message.method === 'Page.loadEventFired') {
            listeners.delete(listener);
            resolve();
        }
    };
    listeners.add(listener);
});

await send('Page.enable');
await send('Runtime.enable');

const errors = [];
listeners.add((message) => {
    if (message.method === 'Runtime.exceptionThrown') {
        errors.push(message.params.exceptionDetails.exception?.description ?? message.params.exceptionDetails.text);
    }
});

mkdirSync(out, { recursive: true });

// With CONTRAST=1, every element with its own text is checked against WCAG 2 AA: 4.5:1, or
// 3:1 for large text (24px, or 18.66px bold). The ground is the first opaque background up
// the tree. Board screens (inside .cr-term) and aria-hidden decoration are skipped.
const contrastFailures = new Set();

function contrastAudit() {
    const parse = (value) => {
        const match = value.match(/rgba?\(([^)]+)\)/);

        if (!match) {
            return null;
        }

        const [r, g, b, a = 1] = match[1].split(/[ ,/]+/).filter(Boolean).map(Number);

        return { r, g, b, a };
    };
    const luminance = ({ r, g, b }) => {
        const channel = (c) => {
            c /= 255;

            return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
    };
    const ground = (element) => {
        for (let node = element; node; node = node.parentElement) {
            const color = parse(getComputedStyle(node).backgroundColor);

            if (color && color.a > 0.9) {
                return color;
            }
        }

        return parse(getComputedStyle(document.body).backgroundColor);
    };

    const failures = [];

    for (const element of document.querySelectorAll('body *')) {
        if (element.closest('.cr-term, script, style, noscript, svg, [hidden], .visually-hidden, [aria-hidden="true"]')) {
            continue;
        }

        const ownText = [...element.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim() !== '');

        if (!ownText || element.getClientRects().length === 0) {
            continue;
        }

        const style = getComputedStyle(element);
        const foreground = parse(style.color);
        const background = ground(element);

        if (!foreground || !background) {
            continue;
        }

        const [light, dark] = [luminance(foreground), luminance(background)].sort((a, b) => b - a);
        const ratio = (light + 0.05) / (dark + 0.05);
        const size = parseFloat(style.fontSize);
        const large = size >= 24 || (size >= 18.66 && Number(style.fontWeight) >= 700);

        if (ratio < (large ? 3 : 4.5)) {
            const text = element.textContent.trim().slice(0, 40);
            failures.push(`${ratio.toFixed(2)}:1 ${element.tagName.toLowerCase()}.${element.className} "${text}" ${style.color} on rgb(${background.r}, ${background.g}, ${background.b})`);
        }
    }

    return failures;
}

const widths = [
    { name: 1440, width: 1440, height: 900, scale: 1, mobile: false },
    { name: 390, width: 390, height: 844, scale: 2, mobile: true },
];

for (const path of paths.length ? paths : ['/']) {
    for (const size of widths) {
        for (const theme of ['light', 'dark']) {
            await send('Emulation.setDeviceMetricsOverride', {
                width: size.width,
                height: size.height,
                deviceScaleFactor: size.scale,
                mobile: size.mobile,
            });
            await send('Emulation.setEmulatedMedia', {
                features: [{ name: 'prefers-color-scheme', value: theme }],
            });

            const done = loaded();
            await send('Page.navigate', { url: base + path });
            await done;
            await send('Runtime.evaluate', { expression: 'document.fonts.ready', awaitPromise: true });
            await send('Runtime.evaluate', {
                expression: "Promise.all([...document.images].map((image) => { image.loading = 'eager'; return image.complete ? null : new Promise((done) => { image.onload = image.onerror = done; }); }))",
                awaitPromise: true,
            });
            // Scroll through the page once so every image is decoded before the full-page capture.
            await send('Runtime.evaluate', {
                expression: `(async () => {
                    for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight) {
                        scrollTo({ top: y, behavior: 'instant' });
                        await new Promise((done) => setTimeout(done, 60));
                    }
                    scrollTo({ top: 0, behavior: 'instant' });
                    await Promise.race([Promise.all([...document.images].map((image) => image.decode().catch(() => null))), new Promise((done) => setTimeout(done, 3000))]);
                })()`,
                awaitPromise: true,
            });
            await sleep(Number(process.env.WAIT ?? 600));
            const broken = await send('Runtime.evaluate', {
                expression: `[...document.images].filter((image) => image.complete && image.naturalWidth === 0).map((image) => image.src)`,
                returnByValue: true,
            });

            for (const src of broken.result.value) {
                errors.push(`image did not load on ${path}: ${src}`);
            }

            const { result } = await send('Runtime.evaluate', {
                expression: 'JSON.stringify([document.documentElement.scrollWidth, document.documentElement.scrollHeight, innerWidth])',
                returnByValue: true,
            });
            const [scrollWidth, scrollHeight, innerWidth] = JSON.parse(result.value);

            if (process.env.CONTRAST) {
                const audit = await send('Runtime.evaluate', {
                    expression: `(${contrastAudit.toString()})()`,
                    returnByValue: true,
                });

                for (const failure of audit.result.value) {
                    contrastFailures.add(`${path} ${theme} ${size.width}: ${failure}`);
                }
            }

            const shot = await send('Page.captureScreenshot', {
                format: 'png',
                captureBeyondViewport: true,
                clip: { x: 0, y: 0, width: size.width, height: Math.min(scrollHeight, 16000), scale: 1 },
            });

            const name = (path === '/' ? 'home' : path.replace(/^\/|\/$/g, '').replace(/[^a-z0-9]+/gi, '-')) + `-${size.name}-${theme}.png`;
            writeFileSync(join(out, name), Buffer.from(shot.data, 'base64'));

            const overflow = scrollWidth > innerWidth ? ` OVERFLOW ${scrollWidth}>${innerWidth}` : '';
            console.log(`${name} ${size.width}x${scrollHeight}${overflow}`);
        }
    }
}

if (process.env.CONTRAST) {
    console.log(contrastFailures.size
        ? `Contrast below WCAG AA:\n${[...contrastFailures].join('\n')}`
        : 'Contrast: every text element meets WCAG AA');
}

if (errors.length) {
    console.log('JavaScript errors:\n' + [...new Set(errors)].join('\n'));
}

socket.close();
browser.kill();
