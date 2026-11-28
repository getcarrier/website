<?php

declare(strict_types=1);

namespace App\Web;

use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Languages\Text\TextLanguage;
use Tempest\Highlight\Themes\CssTheme;

/**
 * The CodeBlock component: code on surface-sunken, a language label and a copy button,
 * highlighted by tempest/highlight into hl-* classes that the stylesheet maps to tokens.
 */
final class CodeBlocks
{
    private const array LANGUAGES = [
        'sh' => 'bash',
        'shell' => 'bash',
        'console' => 'bash',
        'zsh' => 'bash',
        'conf' => 'ini',
        'env' => 'dotenv',
    ];

    private const array PLAIN = [
        '',
        'text',
        'txt',
        'plain',
        'mermaid',
    ];

    private static ?Highlighter $highlighter = null;

    public static function render(
        string $code,
        string $language,
    ): string {
        $language = strtolower(trim($language));
        $label = $language === '' ? 'text' : $language;
        $code = rtrim($code, "\n");

        $body = in_array($language, self::PLAIN, true)
            ? htmlspecialchars($code)
            : self::highlighter()->parse(
                $code,
                self::LANGUAGES[$language] ?? $language,
            );

        return sprintf(
            '<div class="code"><pre class="cr-code" data-lang="%s"><code>%s</code></pre><div class="code__bar"><button type="button" class="code__copy" data-copy hidden>Copy</button><span class="cr-code__label" aria-hidden="true">%s</span></div></div>',
            htmlspecialchars($label),
            $body,
            htmlspecialchars($label),
        );
    }

    private static function highlighter(): Highlighter
    {
        return self::$highlighter ??= new Highlighter(
            theme: new CssTheme(),
            fallbackLanguage: new TextLanguage(),
        );
    }
}
