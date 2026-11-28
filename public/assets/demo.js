// The demo terminal: the board's own browser client (Carrier's web kit, app.js) on xterm.js.
// 80×25 like a real BBS screen. Binary websocket frames carry keystrokes and screen output;
// text frames carry JSON control messages ({"type":"hello","cols":80,"rows":25}).
//
// <div data-terminal data-ws="/ws">: on /demo it dials as soon as the page loads; with
// data-dial="click" (the homepage) it waits for the Call button and loads xterm.js then.

const COLS = 80;
const ROWS = 25;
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

function setUp(root) {
    const screen = root.querySelector('[data-screen]');
    const status = root.querySelector('[data-status]');
    const statusText = document.querySelector('[data-status-text]');
    const reconnect = document.querySelector('[data-reconnect]');
    const dialPanel = root.querySelector('[data-dial-panel]');
    const encoder = new TextEncoder();
    let socket = null;
    let term = null;

    const setStatus = (state, label) => {
        status.textContent = label;
        status.dataset.state = state;

        if (statusText) {
            statusText.textContent = `Demo board: ${label}`;
        }
    };

    // Whole multiples of the 8×16 font only: 16px (640×400) or 32px (1280×800).
    const fontSize = () => {
        const available = root.parentElement.getBoundingClientRect().width - 2 * 8;
        const byWidth = Math.floor(available / COLS / 8) * 16;
        const byHeight = Math.floor((window.innerHeight - 200) / ROWS / 16) * 16;

        return Math.max(16, Math.min(byWidth, byHeight, 32));
    };

    const connect = () => {
        if (reconnect) {
            reconnect.hidden = true;
        }

        term.reset();
        setStatus('dialing', 'dialing');

        try {
            socket = new WebSocket(socketUrl(screen.dataset.ws));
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
            term.focus();
        };

        socket.onmessage = (event) => {
            if (event.data instanceof ArrayBuffer) {
                term.write(new Uint8Array(event.data));
            }
        };

        socket.onclose = () => {
            setStatus('closed', 'no carrier');

            if (reconnect) {
                reconnect.hidden = false;
            }
        };
    };

    const start = async () => {
        await loadXterm();
        await document.fonts.load('16px "Web437 IBM VGA 8x16"');

        term = new window.Terminal({
            cols: COLS,
            rows: ROWS,
            fontFamily: '"Web437 IBM VGA 8x16", monospace',
            fontSize: 16,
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
            if (socket?.readyState === WebSocket.OPEN) {
                socket.send(encoder.encode(data));
            }
        });

        if (dialPanel) {
            dialPanel.hidden = true;
        }

        screen.hidden = false;
        term.open(screen);
        term.options.fontSize = fontSize();
        connect();

        window.addEventListener('resize', () => {
            term.options.fontSize = fontSize();
        });
    };

    reconnect?.addEventListener('click', connect);

    if (root.dataset.dial === 'click') {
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
