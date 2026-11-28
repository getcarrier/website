<?php

declare(strict_types=1);

namespace App\Home;

use App\Web\Screens;

/**
 * The homepage's wiring diagram, drawn in VGA cells: the four listeners of `php carrier serve`
 * (with the default ports of the starter project's servers.config.php) leading into the one
 * process that holds every node. The nodes match the Who's online screenshot. 42 columns, so
 * it fits a phone at the font's native 16px.
 */
final class Wiring
{
    private const array LINES = [
        ' {c}telnet{/}  {w}2323{/} ─┐',
        ' {c}ssh{/}     {w}2222{/} ─┤   ╔═════════════════════╗',
        ' {c}rlogin{/}  {w}2513{/} ─┼──►║  {w}php carrier serve{/}  ║',
        ' {c}web{/}     {w}8080{/} ─┘   ║                     ║',
        '                   ║  {w}1{/} telnet  {c}Phosphor{/} ║',
        '                   ║  {w}2{/} telnet  {c}Ghost{/}    ║',
        '                   ║  {w}3{/} web     {y}Sysop{/}    ║',
        '                   ║  {w}4{/} waiting          ║',
        '                   ╚══════════╤══════════╝',
        '                              │',
        '                       {w}teleconference{/}',
    ];

    public static function render(): string
    {
        $body = strtr(
            implode("\n", self::LINES),
            [
                '{c}' => '<span class="c-cyan">',
                '{w}' => '<span class="c-white">',
                '{y}' => '<span class="c-yellow">',
                '{/}' => '</span>',
            ],
        );

        return sprintf(
            '<figure class="cr-term wiring" role="img" aria-label="%s">%s<pre class="cr-term__body">%s</pre></figure>',
            'Telnet on port 2323, SSH on 2222, rlogin on 2513 and the web terminal on 8080 all lead into one php carrier serve process. It holds every node: Phosphor and Ghost over telnet, Sysop over the web, node 4 waiting. All of them share the teleconference.',
            Screens::title('one process'),
            $body,
        );
    }

    /** @return list<int> the width of every line in cells, for checking it stays within 42 */
    public static function widths(): array
    {
        return array_map(
            static fn (string $line): int => mb_strlen((string) preg_replace('/\{\/?[a-z]?\}/', '', $line)),
            self::LINES,
        );
    }
}
