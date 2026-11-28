<?php

declare(strict_types=1);

namespace App\Home;

/**
 * Words and code for the homepage. The code samples are real: each one is the code (or an
 * excerpt of it) in carrier/framework's kits that draws the screen shown next to it.
 */
final class HomeContent
{
    public const string SUMMARY = 'Carrier is a framework for bulletin board systems in PHP 8.5: one process serves telnet, SSH, rlogin and a browser terminal at the same time, so a caller on SyncTERM can chat with one in Chrome.';

    public const string INSTALL = 'composer create-project carrier/app my-board';

    public const string REQUIREMENTS = 'Needs PHP 8.5 (CLI) with the `gmp`, `mbstring`, `openssl`, `pdo_sqlite`, `sodium` and `pcntl` extensions, and Composer 2.';

    /** The main menu in the board kit's app/Menus.php. */
    public const string MAIN_MENU = <<<'PHP'
        $menus->define('main', function (MenuDefinition $menu) {
            $menu->title('Main menu')->art('main');
            $menu->option('M', 'Message areas')->goto('messages');
            $menu->option('E', 'E-mail  (|NM new)')->module(Modules\Mail::class);
            $menu->option('C', 'Teleconference')->module(Modules\Teleconference::class);
            $menu->option('D', 'Door games')->goto('doors');
            $menu->option('O', 'Oneliners')->module(Modules\Oneliners::class);
            $menu->option('B', 'Bulletins')->module(Modules\Bulletins::class);
            $menu->option('V', 'Voting booth')->module(Modules\Voting::class);
            $menu->option('W', "Who's online")->module(Modules\WhosOnline::class);
            $menu->option('L', 'Last callers')->module(Modules\LastCallers::class);
            $menu->option('U', 'User list')->module(Modules\UserList::class);
            $menu->option('P', 'Page a node')->module(Modules\PageNode::class);
            $menu->option('Y', 'Page the sysop')
                ->module(Modules\PageNode::class, ['sysop' => true]);
            $menu->option('F', 'Feedback to sysop')->module(Modules\Feedback::class);
            $menu->option('I', 'System info')->module(Modules\SystemInfo::class);
            $menu->option('S', 'Your settings')->module(Modules\Settings::class);
            $menu->option('!', 'Sysop menu')->goto('sysop')->acs('SY');
            $menu->option('G', 'Goodbye')->logoff();
        });
        PHP;

    /** The board kit's app/Modules/WhosOnline.php, whole. */
    public const string WHOS_ONLINE = <<<'PHP'
        final class WhosOnline extends Module
        {
            protected string $activity = "Checking who's online";

            public function handle(Session $session, Terminal $terminal): void
            {
                $this->header($terminal, $session, "Who's online", 'whosonline');
                $terminal->writeln('|08 Node  ' . Fmt::cell('Handle', 20) . Fmt::cell('Location', 18) . Fmt::cell('Doing', 26) . 'Via');
                $terminal->writeln(Fmt::rule(78));

                for ($node = 1; $node <= $session->nodes->maxNodes(); $node++) {
                    $other = $session->nodes->node($node);

                    if ($other === null) {
                        if ($node <= 4) {
                            $terminal->writeln(sprintf(' |08%4d  waiting for a call', $node));
                        }

                        continue;
                    }

                    $terminal->writeln(sprintf(
                        ' |15%4d  %s%s |03%s |07%s |08%s',
                        $node,
                        $other === $session ? '|14' : '|11',
                        Fmt::cell($other->user?->handle ?? '(logging in)', 19),
                        Fmt::cell($other->user?->location ?? '', 17),
                        Fmt::cell($other->activity, 25),
                        strtoupper($other->connection->protocol()),
                    ));
                }

                $terminal->writeln(Fmt::rule(78));
                $terminal->pause();
            }
        }
        PHP;

    /** The games kit's Viper: a native door is a module with an attribute. */
    public const string NATIVE_DOOR = <<<'PHP'
        #[Door(
            'viper',
            title: 'Viper',
            description: 'The snake game, at 2400 baud speeds.',
            order: 2,
        )]
        final class Viper extends DoorGame
        PHP;

    /** The games kit's app/Config/doors.config.php: The Oracle, a separate program. */
    public const string EXTERNAL_DOOR = <<<'PHP'
        new DoorDefinition(
            name: 'fortune',
            title: 'The Oracle (external door)',
            description: 'A separate program reading DOOR32.SYS over stdio.',
            command: [PHP_BINARY, root_path('doors/fortune/fortune.php'), '{dropFile}'],
            cwd: root_path('doors/fortune'),
            dropFile: 'door32',
            encoding: 'utf8',
            maxNodes: 4,
            order: 90,
        ),
        PHP;

    /**
     * The kits in carrier/framework, what `php carrier install <kit>` copies into a board.
     *
     * @var list<array{name: string, adds: string, note: string}>
     */
    public const array KITS = [
        [
            'name' => 'board',
            'adds' => 'The BBS. `app/Menus.php`, the config files, the modules (login, messages, e-mail, teleconference, oneliners, voting, bulletins, settings, sysop tools), models, migrations and the default theme.',
            'note' => 'Installed by create-project',
        ],
        [
            'name' => 'web',
            'adds' => 'The browser terminal. An xterm.js page with the VGA font, and `app/Web/StatusApi.php` for the who\'s online, last callers and oneliners panel beside it.',
            'note' => 'Installed by create-project',
        ],
        [
            'name' => 'games',
            'adds' => 'Glowcrawl, Viper and Hi-Lo Casino in `app/Doors/`, and The Oracle in `doors/fortune/` with its entry in `app/Config/doors.config.php`.',
            'note' => '',
        ],
        [
            'name' => 'amber',
            'adds' => 'A second theme in `resources/themes/amber/`, styled after an amber monochrome monitor. Callers choose it in their settings.',
            'note' => '',
        ],
    ];
}
