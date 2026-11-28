<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

/**
 * Heading anchors the way GitHub makes them, so links written against GitHub's rendering of
 * the docs (`kits.md#create-a-board`) land on the same heading here. Lowercase, drop
 * everything but letters, marks, numbers, spaces, hyphens and underscores, turn each space
 * into a hyphen, and number repeats: `usage`, `usage-1`, `usage-2`.
 */
final class GithubSlugger
{
    /** @var array<string, int> */
    private array $seen = [];

    public function slug(string $text): string
    {
        $slug = mb_strtolower(trim($text));
        $slug = (string) preg_replace('/[^\p{L}\p{M}\p{N}\p{Pc}\- ]/u', '', $slug);
        $slug = str_replace(' ', '-', $slug);

        $unique = $slug;

        while (isset($this->seen[$unique])) {
            $this->seen[$slug]++;
            $unique = $slug . '-' . $this->seen[$slug];
        }

        $this->seen[$unique] = 0;

        return $unique;
    }
}
