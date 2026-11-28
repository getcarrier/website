<?php

declare(strict_types=1);

namespace App\Docs;

use Generator;
use Tempest\Router\DataProvider;

/** Every docs page for static generation: each file in the pulled docs except README.md. */
final readonly class DocsPages implements DataProvider
{
    public function __construct(
        private DocsConfig $config,
        private Documentation $documentation,
    ) {
    }

    public function provide(): Generator
    {
        foreach ($this->documentation->order($this->config->default()) as $slug) {
            if ($slug === '') {
                continue;
            }

            yield ['slug' => $slug];
        }
    }
}
