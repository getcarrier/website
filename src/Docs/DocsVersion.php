<?php

declare(strict_types=1);

namespace App\Docs;

/**
 * One version of the documentation: a branch of getcarrier/docs checked out in its own folder.
 * Only `main` exists today. The default version lives at /docs, any other at /docs/{name}.
 */
final readonly class DocsVersion
{
    public function __construct(
        public string $name,
        public string $branch,
        public string $path,
        public bool $isDefault = false,
        public bool $isLocal = false,
    ) {
    }

    public function urlPrefix(): string
    {
        return $this->isDefault
            ? '/docs'
            : '/docs/' . $this->name;
    }

    public function url(string $slug = ''): string
    {
        return $slug === ''
            ? $this->urlPrefix()
            : $this->urlPrefix() . '/' . $slug;
    }

    public function file(string $name): string
    {
        return rtrim($this->path, '/') . '/' . $name;
    }

    public function isPulled(): bool
    {
        return is_file($this->file('README.md'));
    }
}
