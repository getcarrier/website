<?php

declare(strict_types=1);

namespace App\Docs;

final readonly class NavItem
{
    public function __construct(
        public string $slug,
        public string $label,
        public string $url,
    ) {
    }
}
