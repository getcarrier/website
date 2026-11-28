<?php

declare(strict_types=1);

namespace App\Docs;

final readonly class DocPage
{
    /**
     * @param list<array{level: int, id: string, text: string}> $headings
     */
    public function __construct(
        public DocsVersion $version,
        public string $slug,
        public string $file,
        public string $title,
        public string $description,
        public string $html,
        public array $headings,
    ) {
    }

    public function url(): string
    {
        return $this->version->url($this->slug);
    }

    public function hasDiagram(): bool
    {
        return str_contains($this->html, 'data-mermaid');
    }
}
