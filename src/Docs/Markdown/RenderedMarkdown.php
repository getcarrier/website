<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

final readonly class RenderedMarkdown
{
    /**
     * @param list<array{level: int, id: string, text: string}> $headings
     */
    public function __construct(
        public string $html,
        public ?string $title,
        public array $headings,
    ) {
    }
}
