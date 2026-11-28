<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use League\CommonMark\Node\Block\AbstractBlock;

/** A board screenshot from docs/images, drawn in a Terminal frame at a whole-pixel scale. */
final class Screenshot extends AbstractBlock
{
    public function __construct(
        public readonly string $url,
        public readonly string $alt,
        public readonly ?int $width,
        public readonly ?int $height,
    ) {
        parent::__construct();
    }
}
