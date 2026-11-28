<?php

declare(strict_types=1);

namespace App\Web;

use League\CommonMark\CommonMarkConverter;

/** One line of trusted inline Markdown (code spans, emphasis, links) as HTML. */
final class Inline
{
    private static ?CommonMarkConverter $converter = null;

    public static function render(string $markdown): string
    {
        self::$converter ??= new CommonMarkConverter([
            'html_input' => 'escape',
        ]);

        $html = trim((string) self::$converter->convert($markdown));

        return (string) preg_replace('~^<p>(.*)</p>$~s', '$1', $html);
    }
}
