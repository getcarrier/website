// The demo terminal: the board's own browser client (Carrier's web kit, app.js) on xterm.js.
// 80×25 like a real BBS screen. Binary websocket frames carry keystrokes and screen output;
// text frames carry JSON control messages ({"type":"hello","cols":80,"rows":25}).
//
// <div data-call> holds the terminal ([data-terminal]) and a key bar ([data-keys]). On /demo it
// dials as soon as the page loads; with data-dial="click" (the homepage) it waits for the Call
// button and loads xterm.js then.
//
// On a phone the whole 80×25 screen is scaled to fit, the key bar supplies the keys a phone
// keyboard lacks, and taps reach the board as mouse clicks (the board turns SGR mouse tracking
// on for web callers), so menu items, list rows and "press any key" prompts can be tapped.

const COLS = 80;
const ROWS = 25;
const CELL_W = 8;
const CELL_H = 16;
const XTERM = '/assets/vendor/xterm/xterm.js';
const XTERM_CSS = '/assets/vendor/xterm/xterm.css';

// VGA palette in ANSI order: the exact values the board sends to 24-bit terminals.
const theme = {
    background: '#000000', foreground: '#aaaaaa', cursor: '#aaaaaa',
    black: '#000000', red: '#aa0000', green: '#00aa00', yellow: '#aa5500',
    blue: '#0000aa', magenta: '#aa00aa', cyan: '#00aaaa', white: '#aaaaaa',
    brightBlack: '#555555', brightRed: '#ff5555', brightGreen: '#55ff55', brightYellow: '#ffff55',
    brightBlue: '#5555ff', brightMagenta: '#ff55ff', brightCyan: '#55ffff', brightWhite: '#ffffff',
};

const SEQUENCES = {
    esc: '\x1b',
    tab: '\t',
    up: '\x1b[A',
    down: '\x1b[B',
    right: '\x1b[C',
    left: '\x1b[D',
    enter: '\r',
    backspace: '\x7f',
};

const touch = window.matchMedia('(pointer: coarse)').matches;

const loadXterm = () => {
    if (window.Terminal) {
        return Promise.resolve();
    }

    if (!document.querySelector(`link[href="${XTERM_CSS}"]`)) {
        document.head.append(Object.assign(document.createElement('link'), { rel: 'stylesheet', href: XTERM_CSS }));
    }

    return new Promise((resolve, reject) => {
        const script = Object.assign(document.createElement('script'), { src: XTERM });
        script.onload = resolve;
        script.onerror = reject;
        document.head.append(script);
    });
};

// Where the board's websocket is: a path is resolved against this page, so `/ws` means the
// same host (nginx proxies it to the board); a ws:// or wss:// URL is used as it is.
const socketUrl = (configured) => {
    if (/^wss?:\/\//.test(configured)) {
        return configured;
    }

    const url = new URL(configured || '/ws', location.href);
    url.protocol = location.protocol === 'https:' ? 'wss:' : 'ws:';

    return url.toString();
};

const px = (value) => parseFloat(value) || 0;

function setUp(root) {
    const call = root.closest('[data-call]') ?? root.parentElement;
    const keys = call.querySelector('[data-keys]');
    const wrap = root.querySelector('.demo__screen');
    const holder = root.querySelector('[data-screen]');
    const title = root.querySelector('.cr-term__title');
    const status = root.querySelector('[data-status]');
    const statusText = document.querySelector('[data-status-text]');
    const reconnect = document.querySelector('[data-reconnect]');
    const dialPanel = root.querySelector('[data-dial-panel]');
    const embedded = root.dataset.dial === 'click';
    const encoder = new TextEncoder();
    let socket = null;
    let term = null;
    let ctrlArmed = false;
    let lastPointer = 'mouse';

    const send = (data) => {
        if (socket?.readyState === WebSocket.OPEN) {
            socket.send(encoder.encode(data));
        }
    };

    const setStatus = (state, label) => {
        status.textContent = label;
        status.dataset.state = state;

        if (statusText) {
            statusText.textContent = `Demo board: ${label}`;
        }
    };

    // ------------------------------------------------------------------- fitting

    const fullscreen = () => call.classList.contains('is-fullscreen');

    // The space the screen may use: the visible part of the page (which shrinks while a phone
    // keyboard is open), minus what sits above the screen, the frame's own title and padding,
    // and the key bar when it is below the screen.
    const available = () => {
        const viewport = window.visualViewport;
        const viewportHeight = viewport ? viewport.height : window.innerHeight;
        const wrapStyle = getComputedStyle(wrap);
        const padX = px(wrapStyle.paddingLeft) + px(wrapStyle.paddingRight);
        const padY = px(wrapStyle.paddingTop) + px(wrapStyle.paddingBottom);
        const chrome = (title?.offsetHeight ?? 0) + padY;
        const keysShown = keys && !keys.hidden;
        const beside = keysShown && getComputedStyle(call).gridTemplateColumns.trim().split(/\s+/).length > 1;
        const callStyle = getComputedStyle(call);
        const gap = px(callStyle.columnGap) || 0;
        const keysWidth = beside ? keys.getBoundingClientRect().width + gap : 0;
        const keysHeight = keysShown && !beside ? keys.getBoundingClientRect().height + (px(callStyle.rowGap) || 0) : 0;
        const width = call.clientWidth - px(callStyle.paddingLeft) - px(callStyle.paddingRight) - keysWidth - padX;
        let height;

        if (fullscreen()) {
            height = call.clientHeight - px(callStyle.paddingTop) - px(callStyle.paddingBottom) - chrome - keysHeight;
        } else if (embedded) {
            // The homepage embed sits far down the page: size it for the viewport it will be
            // scrolled into, not for where it is now.
            height = viewportHeight - chrome - keysHeight - 24;
        } else {
            const top = root.getBoundingClientRect().top + window.scrollY;
            height = viewportHeight - Math.max(0, top) - chrome - keysHeight - 16;
        }

        return { width, height };
    };

    // Whole 16px or 32px steps keep the VGA font sharp; below 1× the screen is scaled down
    // instead, so all 80 columns stay visible on a phone. The holder is clipped to the scaled
    // size, because a scaled element keeps its full layout size.
    const fit = () => {
        if (!term) {
            return;
        }

        const { width, height } = available();
        const scale = Math.min(width / (COLS * CELL_W), height / (ROWS * CELL_H));
        const xterm = holder.querySelector('.xterm');

        if (scale >= 1) {
            term.options.fontSize = Math.min(2, Math.floor(scale)) * CELL_H;

            if (xterm) {
                xterm.style.transform = '';
            }

            holder.style.width = '';
            holder.style.height = '';

            return;
        }

        term.options.fontSize = CELL_H;

        if (xterm) {
            const factor = Math.max(0.3, scale);
            xterm.style.transformOrigin = '0 0';
            xterm.style.transform = `scale(${factor})`;
            holder.style.width = `${Math.floor(COLS * CELL_W * factor)}px`;
            holder.style.height = `${Math.floor(ROWS * CELL_H * factor)}px`;
        }
    };

    const refit = () => requestAnimationFrame(fit);

    // ---------------------------------------------------------------- connection

    const connect = () => {
        if (reconnect) {
            reconnect.hidden = true;
        }

        term.reset();
        setStatus('dialing', 'dialing');

        try {
            socket = new WebSocket(socketUrl(holder.dataset.ws));
        } catch (error) {
            setStatus('closed', 'no carrier');

            if (reconnect) {
                reconnect.hidden = false;
            }

            return;
        }

        socket.binaryType = 'arraybuffer';

        socket.onopen = () => {
            setStatus('connected', 'connected');
            socket.send(JSON.stringify({ type: 'hello', cols: COLS, rows: ROWS }));

            if (!touch) {
                term.focus();
            }
        };

        socket.onmessage = (event) => {
            if (event.data instanceof ArrayBuffer) {
                term.write(new Uint8Array(event.data));
            } else if (typeof event.data === 'string') {
                control(event.data);
            }
        };

        socket.onclose = () => {
            setStatus('closed', 'no carrier');
            closeTransfer();

            if (reconnect) {
                reconnect.hidden = false;
            }
        };
    };

    // ------------------------------------------------------------ file transfers

    // The board sends {"type":"download"} or {"type":"upload"} from its file areas, with links to
    // its web listener (relative, so they resolve against the socket's host). A panel over the
    // screen saves the file or picks one; Cancel sends Escape, the key the board waits for.
    let transfer = null;
    let uploading = null;

    const boardUrl = (path) => {
        const url = new URL(socket?.url ?? location.href);
        url.protocol = url.protocol === 'wss:' ? 'https:' : url.protocol === 'ws:' ? 'http:' : url.protocol;

        return new URL(path, url).toString();
    };

    const element = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);

        return node;
    };

    const bytes = (size) => size < 1024 ? `${size} B` : size < 1048576 ? `${(size / 1024).toFixed(1)} KB` : `${(size / 1048576).toFixed(1)} MB`;

    const openTransfer = (...children) => {
        transfer ??= wrap.appendChild(element('div', { className: 'demo-transfer', role: 'dialog' }));
        transfer.replaceChildren(...children);
        transfer.hidden = false;
        transfer.setAttribute('aria-labelledby', 'demo-transfer-title');
    };

    const closeTransfer = () => {
        uploading?.abort();
        uploading = null;

        if (transfer) {
            transfer.hidden = true;
            transfer.replaceChildren();
        }

        if (!touch) {
            term?.focus();
        }
    };

    const showDownload = ({ url, name, size }) => {
        const save = element('a', { href: boardUrl(url), download: name, className: 'cr-btn cr-btn--primary', textContent: 'Save file' });

        openTransfer(
            element('h3', { id: 'demo-transfer-title', textContent: 'Download' }),
            element('p', {}, name, ' ', element('span', { className: 'demo-transfer__dim', textContent: `(${bytes(size)})` })),
            element('p', { className: 'demo-transfer__dim', textContent: 'Your browser should start saving it. If it doesn’t, use the button.' }),
            element('div', { className: 'demo-transfer__actions' },
                element('button', { type: 'button', className: 'cr-btn cr-btn--secondary', textContent: 'Close', onclick: closeTransfer }),
                save,
            ),
        );
        save.click();
    };

    const showUpload = ({ url, label, maxBytes, accept }) => {
        const input = element('input', { type: 'file', accept });
        const picked = element('span', { textContent: touch ? 'Tap to choose a file' : 'Choose a file or drop it here' });
        const drop = element('label', { className: 'demo-transfer__drop' }, picked, input);
        const progress = element('progress', { value: 0, max: 1, hidden: true });
        const state = element('p', { role: 'status' });
        const cancel = element('button', {
            type: 'button',
            className: 'cr-btn cr-btn--secondary',
            textContent: 'Cancel',
            onclick: () => {
                send('\x1b');
                closeTransfer();
            },
        });

        const start = (file) => {
            if (!file || uploading) {
                return;
            }

            if (file.size > maxBytes) {
                state.className = 'demo-transfer__error';
                state.textContent = `${file.name} is larger than ${bytes(maxBytes)}.`;

                return;
            }

            picked.textContent = `${file.name} (${bytes(file.size)})`;
            state.className = '';
            state.textContent = 'Uploading…';
            progress.hidden = false;

            const xhr = new XMLHttpRequest();
            uploading = xhr;
            xhr.open('POST', `${boardUrl(url)}?name=${encodeURIComponent(file.name)}`);
            xhr.upload.onprogress = (event) => {
                progress.value = event.loaded / (event.total || file.size);
            };
            xhr.onload = () => {
                let reply = {};

                try {
                    reply = JSON.parse(xhr.responseText);
                } catch {
                    // a proxy's error page
                }

                uploading = null;
                state.className = reply.ok ? 'demo-transfer__ok' : 'demo-transfer__error';
                state.textContent = reply.ok ? 'Received.' : (reply.message || 'The upload failed.');

                if (reply.ok) {
                    setTimeout(closeTransfer, 700);
                } else {
                    progress.hidden = true;
                    cancel.textContent = 'Close';
                    cancel.onclick = closeTransfer;
                }
            };
            xhr.onerror = () => {
                uploading = null;
                progress.hidden = true;
                state.className = 'demo-transfer__error';
                state.textContent = 'The upload failed.';
            };
            xhr.send(file);
        };

        input.addEventListener('change', () => start(input.files[0]));
        drop.addEventListener('dragover', (event) => {
            event.preventDefault();
            drop.classList.add('is-over');
        });
        drop.addEventListener('dragleave', () => drop.classList.remove('is-over'));
        drop.addEventListener('drop', (event) => {
            event.preventDefault();
            drop.classList.remove('is-over');
            start(event.dataTransfer.files[0]);
        });

        openTransfer(
            element('h3', { id: 'demo-transfer-title', textContent: `Upload to ${label}` }),
            element('p', { className: 'demo-transfer__dim', textContent: `Up to ${bytes(maxBytes)}${accept ? ` · ${accept.replaceAll(',', ' ')}` : ''}` }),
            drop,
            progress,
            state,
            element('div', { className: 'demo-transfer__actions' }, cancel),
        );
    };

    const control = (text) => {
        let message;

        try {
            message = JSON.parse(text);
        } catch {
            return;
        }

        if (message.type === 'download') {
            showDownload(message);
        } else if (message.type === 'upload') {
            showUpload(message);
        } else if (message.type === 'transfer-cancel') {
            closeTransfer();
        }
    };

    // ---------------------------------------------------------------------- taps

    // On a scaled screen xterm.js works out the wrong cell from a tap (it uses its unscaled cell
    // size), so taps are handled here: the cell comes from the screen's size on the page, and the
    // click goes to the board in SGR form, as xterm.js sends a mouse click. Desktop mice keep
    // xterm's own handling. Taps don't focus the terminal, so the phone keyboard stays closed.
    const mouseTracking = () => {
        const mode = term?.modes?.mouseTrackingMode;

        return mode !== undefined && mode !== 'none';
    };

    holder.addEventListener('pointerdown', (event) => {
        lastPointer = event.pointerType;

        if (event.pointerType !== 'mouse') {
            event.preventDefault(); // no emulated mousedown/mouseup for xterm.js
        }
    }, { capture: true });

    holder.addEventListener('click', (event) => {
        if (lastPointer === 'mouse' || !mouseTracking()) {
            return;
        }

        const rect = holder.querySelector('.xterm-screen').getBoundingClientRect();
        const col = Math.min(COLS, Math.max(1, Math.floor((event.clientX - rect.left) / (rect.width / COLS)) + 1));
        const line = Math.min(ROWS, Math.max(1, Math.floor((event.clientY - rect.top) / (rect.height / ROWS)) + 1));

        send(`\x1b[<0;${col};${line}M\x1b[<0;${col};${line}m`);
    }, { capture: true });

    // ------------------------------------------------------------------- key bar

    const textarea = () => holder.querySelector('.xterm-helper-textarea');

    const setCtrl = (on) => {
        ctrlArmed = on;
        keys?.querySelector('[data-key="ctrl"]')?.setAttribute('aria-pressed', String(on));
    };

    // The phone keyboard stays closed while menus are tapped; the Keyboard key opens and closes it.
    const setKeyboard = (open) => {
        const input = textarea();

        if (!input) {
            return;
        }

        input.setAttribute('inputmode', open ? 'text' : 'none');
        keys?.querySelector('[data-key="keyboard"]')?.setAttribute('aria-pressed', String(open));
        input.blur();

        if (open) {
            input.focus();
        }
    };

    const setFullscreen = async (on) => {
        call.classList.toggle('is-fullscreen', on);
        document.documentElement.classList.toggle('has-fullscreen-call', on);
        keys?.querySelector('[data-key="fullscreen"]')?.setAttribute('aria-pressed', String(on));

        try {
            if (on && !document.fullscreenElement && call.requestFullscreen) {
                await call.requestFullscreen({ navigationUI: 'hide' });
            } else if (!on && document.fullscreenElement) {
                await document.exitFullscreen();
            }
        } catch (error) {
            // iOS Safari has no element fullscreen; the fixed full-page layout stands in for it.
        }

        refit();
    };

    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement && fullscreen()) {
            setFullscreen(false);
        }

        refit();
    });

    if (keys) {
        keys.addEventListener('pointerdown', (event) => event.preventDefault()); // keep focus where it is

        keys.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-key]');

            if (!button || !term) {
                return;
            }

            const key = button.dataset.key;

            if (key === 'ctrl') {
                setCtrl(!ctrlArmed);
            } else if (key === 'keyboard') {
                setKeyboard(textarea()?.getAttribute('inputmode') === 'none');
            } else if (key === 'fullscreen') {
                setFullscreen(!fullscreen());
            } else if (SEQUENCES[key]) {
                send(SEQUENCES[key]);
                setCtrl(false);
            }
        });
    }

    // --------------------------------------------------------------------- start

    const start = async () => {
        await loadXterm();
        await document.fonts.load('16px "Web437 IBM VGA 8x16"');

        term = new window.Terminal({
            cols: COLS,
            rows: ROWS,
            fontFamily: '"Web437 IBM VGA 8x16", monospace',
            fontSize: CELL_H,
            lineHeight: 1,
            letterSpacing: 0,
            fontWeightBold: 'normal',
            drawBoldTextInBrightColors: true,
            cursorBlink: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            scrollback: 0,
            allowProposedApi: true,
            theme,
        });

        term.onData((data) => {
            // Ctrl on the key bar applies to the next key, including letters from the phone keyboard.
            if (ctrlArmed && data.length === 1 && /[a-z@[\\\]^_]/i.test(data)) {
                setCtrl(false);
                send(String.fromCharCode(data.toUpperCase().charCodeAt(0) & 0x1f));

                return;
            }

            send(data);
        });

        if (dialPanel) {
            dialPanel.hidden = true;
        }

        if (keys) {
            keys.hidden = !touch;
        }

        holder.hidden = false;
        term.open(holder);

        if (touch) {
            textarea()?.setAttribute('inputmode', 'none');
            textarea()?.setAttribute('enterkeyhint', 'send');
        }

        fit();
        connect();

        window.addEventListener('resize', refit);
        window.addEventListener('orientationchange', () => setTimeout(fit, 150));
        window.visualViewport?.addEventListener('resize', refit);
    };

    reconnect?.addEventListener('click', connect);

    if (embedded) {
        const button = root.querySelector('[data-dial-button]');
        button.hidden = false;
        button.addEventListener('click', () => {
            if (term) {
                return;
            }

            button.disabled = true;
            setStatus('dialing', 'dialing');
            start().catch(() => {
                setStatus('closed', 'no carrier');
                button.disabled = false;
            });
        });
    } else {
        start().catch(() => setStatus('closed', 'no carrier'));
    }
}

document.querySelectorAll('[data-terminal]').forEach(setUp);
