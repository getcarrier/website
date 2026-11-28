<?php

declare(strict_types=1);

namespace App\Docs;

use RuntimeException;

final readonly class DocsConfig
{
    /**
     * @param list<DocsVersion> $versions
     */
    public function __construct(
        public array $versions,
        public string $repository = 'https://github.com/getcarrier/docs.git',
        public string $sourceRepository = 'https://github.com/getcarrier/carrier',
        public string $sourceBranch = 'main',
        public string $sourceFolder = 'docs',
    ) {
    }

    public function default(): DocsVersion
    {
        foreach ($this->versions as $version) {
            if ($version->isDefault) {
                return $version;
            }
        }

        throw new RuntimeException('No default documentation version is configured.');
    }

    public function version(string $name): ?DocsVersion
    {
        foreach ($this->versions as $version) {
            if ($version->name === $name) {
                return $version;
            }
        }

        return null;
    }

    /** A file or folder in the monorepo on GitHub, e.g. `packages/framework/src/Carrier.php`. */
    public function sourceUrl(
        string $path,
        bool $folder = false,
    ): string {
        return sprintf(
            '%s/%s/%s/%s',
            $this->sourceRepository,
            $folder ? 'tree' : 'blob',
            $this->sourceBranch,
            ltrim($path, '/'),
        );
    }

    /** The GitHub editor for a docs file in the monorepo, the one place the docs are edited. */
    public function editUrl(string $file): string
    {
        return sprintf(
            '%s/edit/%s/%s/%s',
            $this->sourceRepository,
            $this->sourceBranch,
            $this->sourceFolder,
            $file,
        );
    }
}
