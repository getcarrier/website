<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use App\Docs\DocsConfig;
use App\Docs\DocsVersion;

/**
 * Rewrites the relative links the docs use on GitHub into links that work on the site:
 *
 * - `menus.md`, `menus.md#global-commands` become `/docs/menus`, `/docs/menus#global-commands`
 * - `README.md` becomes `/docs`
 * - `images/main-menu.png` becomes `/docs/images/main-menu.png`, served from the pulled docs
 * - anything that leaves docs/ (`../packages/…`, `../composer.json`) becomes the file or folder
 *   in the monorepo on GitHub
 */
final readonly class DocLinks
{
    public function __construct(
        private DocsConfig $config,
        private DocsVersion $version,
    ) {
    }

    public function rewrite(string $url): string
    {
        if ($url === '' || str_starts_with($url, '#') || preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) === 1 || str_starts_with($url, '//')) {
            return $url;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        [$path, $fragment] = $this->split($url);
        $folder = str_ends_with($path, '/');
        $resolved = $this->resolve($this->config->sourceFolder . '/' . $path);

        if ($resolved === null) {
            return $url;
        }

        $docsPrefix = $this->config->sourceFolder . '/';

        if (str_starts_with($resolved, $docsPrefix) && ! str_contains(substr($resolved, strlen($docsPrefix)), '/') && str_ends_with($resolved, '.md')) {
            $name = substr($resolved, strlen($docsPrefix), -3);
            $slug = strtolower($name) === 'readme' ? '' : $name;

            return $this->version->url($slug) . $fragment;
        }

        if (str_starts_with($resolved, $docsPrefix . 'images/') && ! $folder) {
            return $this->version->url(substr($resolved, strlen($docsPrefix))) . $fragment;
        }

        $isFolder = $folder || pathinfo($resolved, PATHINFO_EXTENSION) === '';

        return $this->config->sourceUrl(
            rtrim($resolved, '/'),
            folder: $isFolder,
        ) . $fragment;
    }

    /** @return array{string, string} */
    private function split(string $url): array
    {
        $hash = strpos($url, '#');

        if ($hash === false) {
            return [$url, ''];
        }

        return [
            substr($url, 0, $hash),
            substr($url, $hash),
        ];
    }

    /** Resolves `.` and `..` against the repository root; null if the path climbs above it. */
    private function resolve(string $path): ?string
    {
        $parts = [];

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                if ($parts === []) {
                    return null;
                }

                array_pop($parts);

                continue;
            }

            $parts[] = $part;
        }

        return implode('/', $parts);
    }
}
