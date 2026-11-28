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

    public function rule(string $pattern = '░░▒▒▓▓██▓▓▒▒░░'): string
    {
        return '<div class="cr-rule" aria-hidden="true">' . str_repeat($pattern, 16) . '</div>';
    }
}
