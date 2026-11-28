<?php

declare(strict_types=1);

namespace App\Docs;

use Tempest\View\IsView;
use Tempest\View\View;

final class DocsView implements View
{
    use IsView;

    /**
     * @param list<NavSection> $navigation
     * @param \Closure(string): ?string $labels
     */
    public function __construct(
        public readonly DocPage $page,
        public readonly array $navigation,
        public readonly ?DocPage $previous,
        public readonly ?DocPage $next,
        public readonly string $editUrl,
        private readonly \Closure $labels,
    ) {
        $this->path = __DIR__ . '/docs.view.php';
    }

    public function isCurrent(string $slug): bool
    {
        return $this->page->slug === $slug;
    }

    /** The sidebar's short name for a page, falling back to its title. */
    public function label(DocPage $page): string
    {
        if ($page->slug === '') {
            return 'Overview';
        }

        return ($this->labels)($page->slug) ?? $page->title;
    }
}
