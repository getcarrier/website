<?php

declare(strict_types=1);

namespace App\Web;

use Dom\Element;
use Dom\HTMLDocument;
use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;

use function Tempest\root_path;

/**
 * Crawls the built site in public/: every internal link, image, stylesheet and script must
 * resolve to a file, and every #anchor must exist on the page it points at. Run it after
 * `composer build`.
 */
final readonly class CheckSiteCommand
{
    public function __construct(
        private Console $console,
    ) {
    }

    #[ConsoleCommand(
        name: 'site:check',
        description: 'Check every internal link and anchor in the built site',
    )]
    public function __invoke(): ExitCode
    {
        $public = root_path('public');
        $pages = [];

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            $public,
            \FilesystemIterator::SKIP_DOTS,
        ));

        foreach ($iterator as $file) {
            if ($file->getFilename() === 'index.html') {
                $path = substr($file->getPath(), strlen($public));
                $pages[$path === '' ? '/' : $path] = $file->getPathname();
            }
        }

        if ($pages === []) {
            $this->console->error('No pages in public/. Run `composer build` first.');

            return ExitCode::ERROR;
        }

        ksort($pages);

        $ids = [];
        $references = [];

        foreach ($pages as $url => $file) {
            $document = HTMLDocument::createFromFile(
                $file,
                LIBXML_NOERROR,
            );

            $ids[$url] = [];

            foreach ($document->querySelectorAll('[id]') as $element) {
                $id = $element->getAttribute('id') ?? '';

                if (isset($ids[$url][$id])) {
                    $references[] = [$url, '#' . $id, 'duplicate id'];
                }

                $ids[$url][$id] = true;
            }

            foreach ($document->querySelectorAll('a[href], img[src], link[href], script[src]') as $element) {
                /** @var Element $element */
                $target = $element->getAttribute('href') ?? $element->getAttribute('src') ?? '';
                $references[] = [$url, $target, null];
            }
        }

        $checked = 0;
        $broken = [];
        $external = [];

        foreach ($references as [$page, $target, $problem]) {
            if ($problem !== null) {
                $broken[] = "{$page}: {$target} ({$problem})";

                continue;
            }

            if (preg_match('~^(https?:)?//~', $target) === 1) {
                $external[$target] = true;

                continue;
            }

            if (preg_match('~^[a-z]+:~i', $target) === 1) {
                continue;
            }

            $checked++;
            $hash = strpos($target, '#');
            $path = $hash === false ? $target : substr($target, 0, $hash);
            $fragment = $hash === false ? null : rawurldecode(substr($target, $hash + 1));
            $path = $path === '' ? $page : $path;

            if (! str_starts_with($path, '/')) {
                $broken[] = "{$page}: {$target} (relative link)";

                continue;
            }

            $path = rtrim(strtok($path, '?'), '/') ?: '/';

            if (isset($pages[$path])) {
                if ($fragment !== null && $fragment !== '' && ! isset($ids[$path][$fragment])) {
                    $broken[] = "{$page}: {$target} (no such anchor)";
                }

                continue;
            }

            if (! is_file($public . $path)) {
                $broken[] = "{$page}: {$target} (no such file)";
            }
        }

        $this->console->writeln(sprintf(
            '%d pages, %d internal references checked, %d external links not checked',
            count($pages),
            $checked,
            count($external),
        ));

        foreach ($broken as $line) {
            $this->console->error($line);
        }

        if ($broken !== []) {
            return ExitCode::ERROR;
        }

        $this->console->success('Every internal link, anchor and asset resolves');

        return ExitCode::SUCCESS;
    }
}
