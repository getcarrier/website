<?php

declare(strict_types=1);

namespace App\Docs;

final readonly class NavSection
{
    /**
     * @param list<NavItem> $items
     */
    public function __construct(
        public string $title,
        public array $items,
    ) {
    }
}
