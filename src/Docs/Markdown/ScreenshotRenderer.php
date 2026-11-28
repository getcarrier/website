<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use App\Web\Screens;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

final class ScreenshotRenderer implements NodeRendererInterface
{
    public function render(
        Node $node,
        ChildNodeRendererInterface $childRenderer,
    ): string {
        if ($node instanceof ScreenshotGallery) {
            return '<div class="shots">' . $childRenderer->renderNodes($node->children()) . '</div>';
        }

        if (! $node instanceof Screenshot) {
            throw new \InvalidArgumentException('Expected a screenshot');
        }

        return Screens::frame(
            src: $node->url,
            alt: $node->alt,
            width: $node->width,
            height: $node->height,
        );
    }
}
