// The demo page's terminal: the board's own browser client (Carrier's web kit, app.js) on
// xterm.js. 80×25 like a real BBS screen. Binary websocket frames carry keystrokes and screen
// output; text frames carry JSON control messages ({"type":"hello","cols":80,"rows":25}).

const COLS = 80;
const ROWS = 25;

// VGA palette in ANSI order: the exact values the board sends to 24-bit terminals.
const theme = {
    background: '#000000', foreground: '#aaaaaa', cursor: '#aaaaaa',
    black: '#000000', red: '#aa0000', green: '#00aa00', yellow: '#aa5500',
    blue: '#0000aa', magenta: '#aa00aa', cyan: '#00aaaa', white: '#aaaaaa',
    brightBlack: '#555555', brightRed: '#ff5555', brightGreen: '#55ff55', brightYellow: '#ffff55',
    brightBlue: '#5555ff', brightMagenta: '#ff55ff', brightCyan: '#55ffff', brightWhite: '#ffffff',
};

const element = document.getElementById('terminal');
const status = document.querySelector('[data-status]');
const statusText = document.querySelector('[data-status-text]');
const reconnect = document.querySelector('[data-reconnect]');
const encoder = new TextEncoder();
let socket = null;

const setStatus = (state, label) => {
    status.textContent = label;
    status.dataset.state = state;
    statusText.textContent = `Demo board: ${label}`;
};

// Where the board's websocket is: a path is resolved against this page, so `/ws` means the
// same host (nginx proxies it to the board); a ws:// or wss:// URL is used as it is.
const socketUrl = () => {
    const configured = element.dataset.ws || '/ws';

    if (/^wss?:\/\//.test(configured)) {
        return configured;
    }

    const url = new URL(configured, location.href);
    url.protocol = location.protocol === 'https:' ? 'wss:' : 'ws:';

    return url.toString();
};

// Whole multiples of the 8×16 font only: 16px (640×400) or 32px (1280×800).
const fontSize = () => {
    const available = element.closest('.demo').getBoundingClientRect().width - 2 * 8;
    const byWidth = Math.floor(available / COLS / 8) * 16;
    const byHeight = Math.floor((window.innerHeight - 200) / ROWS / 16) * 16;

    return Math.max(16, Math.min(byWidth, byHeight, 32));
};

const term = new Terminal({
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

function connect() {
    reconnect.hidden = true;
    term.reset();
    setStatus('dialing', 'dialing');

    try {
        socket = new WebSocket(socketUrl());
    } catch (error) {
        setStatus('closed', 'no carrier');
        reconnect.hidden = false;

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
        reconnect.hidden = false;
    };
}

term.onData((data) => {
    if (socket?.readyState === WebSocket.OPEN) {
        socket.send(encoder.encode(data));
    }
});

reconnect.addEventListener('click', connect);

document.fonts.load('16px "Web437 IBM VGA 8x16"').finally(() => {
    term.open(element);
    term.options.fontSize = fontSize();
    connect();
});

window.addEventListener('resize', () => {
    term.options.fontSize = fontSize();
});
