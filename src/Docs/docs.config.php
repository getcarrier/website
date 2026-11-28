<?php

declare(strict_types=1);

use App\Docs\DocsConfig;
use App\Docs\DocsVersion;

use function Tempest\env;
use function Tempest\root_path;

// DOCS_PATH points the site at a docs folder on disk, e.g. the monorepo's docs/ during
// development. Without it, `php tempest docs:pull` clones getcarrier/docs into storage/docs.
$localPath = env('DOCS_PATH');

return new DocsConfig(
    versions: [
        new DocsVersion(
            name: 'main',
            branch: 'main',
            path: is_string($localPath) && $localPath !== ''
                ? $localPath
                : root_path('storage/docs/main'),
            isDefault: true,
            isLocal: is_string($localPath) && $localPath !== '',
        ),
    ],
);
