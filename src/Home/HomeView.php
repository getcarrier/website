<?php

declare(strict_types=1);

namespace App\Home;

use App\Docs\DocsVersion;
use App\Web\CodeBlocks;
use App\Web\Inline;
use App\Web\Screens;
use App\Web\SiteConfig;
use Tempest\View\IsView;
use Tempest\View\View;

final class HomeView implements View
{
    use IsView;

    public function __construct(
        public readonly DocsVersion $version,
        public readonly SiteConfig $site,
    ) {
        $this->path = __DIR__ . '/home.view.php';
    }

    public function inline(string $markdown): string
    {
        return Inline::render($markdown);
    }

    public function code(
        string $code,
        string $language,
    ): string {
        return CodeBlocks::render(
            $code,
            $language,
        );
    }

    public function screenshot(
        string $file,
        string $alt,
        ?string $caption = null,
        bool $lazy = true,
        ?string $title = null,
    ): string {
        $size = is_file($this->version->file('images/' . $file))
            ? getimagesize($this->version->file('images/' . $file))
            : false;

        return Screens::frame(
            src: $this->version->url('images/' . $file),
            alt: $alt,
            width: $size === false ? null : $size[0],
            height: $size === false ? null : $size[1],
            lazy: $lazy,
            caption: $caption === null ? null : $this->inline($caption),
            title: $title,
        );
    }

    /**
     * Stock art from the board kit as `php carrier art:show <name> --html` renders it, kept in
     * src/Home/art: the board name, sysop and tagline are filled in and every other code
     * (`%VM1`, `%ET1`, `%ND`, …) is left as the artist typed it.
     */
    public function art(
        string $name,
        string $title,
        string $label,
    ): string {
        return sprintf(
            '<figure class="cr-term art-frame" role="img" aria-label="%s">%s<pre class="cr-term__body art-frame__body">%s</pre></figure>',
            htmlspecialchars($label),
            Screens::title($title),
            rtrim((string) file_get_contents(__DIR__ . '/art/' . $name . '.html')),
        );
    }

    public function installCommand(string $kit): string
    {
        return '<code>php carrier install ' . htmlspecialchars($kit) . '</code>';
    }

    public function wiring(): string
    {
        return Wiring::render();
    }

    public function rule(string $pattern = '░░▒▒▓▓██▓▓▒▒░░'): string
    {
        return '<div class="cr-rule" aria-hidden="true">' . str_repeat($pattern, 16) . '</div>';
    }
}
