<?php

declare(strict_types=1);

namespace App\Home;

/**
 * The homepage's words, taken from the monorepo README ("What's in the box", "A taste",
 * "Screenshots"). Inline Markdown; the view renders it. The docs themselves are never copied
 * here: they are pulled from getcarrier/docs.
 */
final class HomeContent
{
    public const string SUMMARY = 'Carrier is a framework for bulletin board systems in PHP 8.5: one process serves telnet, SSH, rlogin and a browser terminal at the same time, so a caller on SyncTERM can chat with one in Chrome.';

    public const string INSTALL = 'composer create-project carrier/app my-board';

    public const string REQUIREMENTS = 'Needs PHP 8.5 (CLI) with the `gmp`, `mbstring`, `openssl`, `pdo_sqlite`, `sodium` and `pcntl` extensions, and Composer 2.';

    /** @var list<array{file: string, alt: string, caption: string}> */
    public const array SCREENSHOTS = [
        [
            'file' => 'matrix.png',
            'alt' => 'Login matrix',
            'caption' => 'The login matrix. The art marks where the lightbar goes with `%VM1`.',
        ],
        [
            'file' => 'main-menu.png',
            'alt' => 'Main menu',
            'caption' => 'The main menu. Display codes fill the side panel.',
        ],
        [
            'file' => 'message-read.png',
            'alt' => 'Reading a message',
            'caption' => 'Message areas with last-read pointers and quoting.',
        ],
        [
            'file' => 'editor.png',
            'alt' => 'Full-screen editor',
            'caption' => 'The full-screen editor, here with a quoted reply.',
        ],
        [
            'file' => 'teleconference.png',
            'alt' => 'Teleconference',
            'caption' => 'Teleconference: two telnet callers and one in the browser.',
        ],
        [
            'file' => 'glowcrawl.png',
            'alt' => 'Glowcrawl',
            'caption' => 'Glowcrawl, one of three native door games.',
        ],
        [
            'file' => 'whos-online.png',
            'alt' => "Who's online",
            'caption' => "Who's online, across every transport.",
        ],
        [
            'file' => 'main-menu-amber.png',
            'alt' => 'Amber theme',
            'caption' => 'The same board in the amber theme.',
        ],
    ];

    /** @var list<array{area: string, what: string}> */
    public const array IN_THE_BOX = [
        [
            'area' => 'Transports',
            'what' => 'Telnet with option negotiation (NAWS, TTYPE, binary, raw-TCP fallback). An SSH-2 server written in PHP. RLogin with auto-login. A websocket + xterm.js browser terminal.',
        ],
        [
            'area' => 'SSH',
            'what' => 'curve25519-sha256 and diffie-hellman-group14-sha256 key exchange. ssh-ed25519 and rsa-sha2-256/512 host keys. AES-GCM, and AES-CTR with HMAC-SHA2/SHA1. Strict KEX (Terrapin). Password and keyboard-interactive auth against the user table. Guest logins (`new`, `guest`, `bbs`) go to the matrix.',
        ],
        [
            'area' => 'Terminal',
            'what' => 'Probes for ANSI, screen size, UTF-8 vs CP437 and CTerm/SyncTERM. CP437 ⇄ UTF-8 conversion on the way out. Colours go out as exact VGA (24-bit or 256-colour) on modern terminals, so the caller\'s colour theme can\'t turn dark gray into black. A key decoder for arrows, function keys and the telnet CR/LF rules. Line editing, hotkeys, prompts, baud-rate emulation.',
        ],
        [
            'area' => 'Art',
            'what' => '`.ans`/`.asc` (CP437) and `.pipe`/`.utf8ans` (UTF-8) files, with SAUCE read and write and iCE colours. A canvas renderer that is correct on xterm-style and CTerm-style terminals. Random art variants and terminal-width variants. HTML export.',
        ],
        [
            'area' => 'Codes',
            'what' => 'Mystic/Renegade pipe colours (`|00`–`|31`), screen codes (`|CL |PA |[X10 |$R20`), and ENiGMA-style display codes (`%UN`, `|BN`, …).',
        ],
        [
            'area' => 'Views',
            'what' => 'Art can hold ENiGMA-style view markers: `%ET1` for an input field, `%VM1` for a lightbar menu, `%TL1` for a text label. The BBS draws its widgets wherever the artist placed them.',
        ],
        [
            'area' => 'Menus',
            'what' => 'Hotkey or lightbar style, history, fallback menus, on-enter steps, forwarding, global commands, and ACS on menus and options.',
        ],
        [
            'area' => 'ACS',
            'what' => 'ENiGMA syntax: `SL20`, `GM[sysops]`, `FL[A]`, `!`, `&`, `|`, parentheses, and adjacent terms ANDed.',
        ],
        [
            'area' => 'Doors',
            'what' => 'Native PHP doors are modules marked `#[Door]`. External doors run over stdio with DOOR.SYS, DOOR32.SYS, DORINFO*n*.DEF or CHAIN.TXT drop files. Node limits and minimum time left are enforced.',
        ],
        [
            'area' => 'BBS',
            'what' => 'Login matrix, apply, logon sequence, message conferences and areas with last-read pointers and quoting, a full-screen editor, private e-mail, oneliners, last callers, who\'s online, user list, teleconference, node paging, bulletins, voting booth, settings (theme, menu style, charset, colours, baud), system stats, and sysop tools (user editor, broadcast, kick, new areas, log viewer).',
        ],
        [
            'area' => 'Games',
            'what' => 'Glowcrawl (roguelike), Viper (snake), Hi-Lo (cards, with credits saved between calls), and The Oracle (an external door that reads DOOR32.SYS).',
        ],
    ];

    public const string TASTE_INTRO = 'Nothing is registered by hand: Tempest discovers config files, menus, doors, display codes, access checks, web routes, event handlers and console commands in `app/`.';

    /** @var list<array{intro: string, code: string}> */
    public const array TASTE = [
        [
            'intro' => 'The board\'s structure is one class:',
            'code' => <<<'PHP'
                final class Menus implements \Carrier\Menu\Menus
                {
                    public function define(MenuRegistry $menus): void
                    {
                        $menus->define('main', function (MenuDefinition $menu) {
                            $menu->title('Main menu')->art('main');
                            $menu->option('M', 'Message areas')->goto('messages');
                            $menu->option('E', 'E-mail  (|NM new)')->module(Modules\Mail::class);
                            $menu->option('!', 'Sysop menu')->goto('sysop')->acs('SY');
                            $menu->option('G', 'Goodbye')->logoff();
                        });
                    }
                }
                PHP,
        ],
        [
            'intro' => 'A feature is a module. Each caller runs in its own fiber, so the code reads top to bottom, and `ask()` waits for this caller while every other node keeps going:',
            'code' => <<<'PHP'
                final class Rumors extends Module
                {
                    public function handle(Session $session, Terminal $terminal): ?Next
                    {
                        $this->header($terminal, $session, 'Rumors');
                        $rumor = trim((string) $terminal->ask('|03Your rumor |08» |15', 72));

                        if ($rumor !== '') {
                            $terminal->writeln("\r\n|07Thanks, |15|UN|07. Your secret is safe with us.");
                        }

                        $terminal->pause();

                        return null; // back to the menu
                    }
                }
                PHP,
        ],
        [
            'intro' => 'A display code works in art (`%NM`), in strings (`|NM`) and, with a matching `#[AccessCheck]`, in ACS strings (`NM1`):',
            'code' => <<<'PHP'
                #[DisplayCode('NM')]
                public function newMail(Session $session): int
                {
                    return Mail::unreadFor($session->user()->key());
                }
                PHP,
        ],
        [
            'intro' => 'A door game is a module with an attribute:',
            'code' => <<<'PHP'
                #[Door('glowcrawl', title: 'Glowcrawl', acs: 'SL20', order: 1)]
                final class Glowcrawl extends DoorGame { … }
                PHP,
        ],
    ];
}
