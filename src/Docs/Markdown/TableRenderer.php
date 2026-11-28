<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use League\CommonMark\Extension\Table\TableRenderer as CommonMarkTableRenderer;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/** Wraps tables so a wide one scrolls sideways on its own instead of the page. */
final class TableRenderer implements NodeRendererInterface
{
    private CommonMarkTableRenderer $inner;

    public function __construct()
    {
        $this->inner = new CommonMarkTableRenderer();
    }

    public function render(
        Node $node,
        ChildNodeRendererInterface $childRenderer,
    ): string {
        if (! $node instanceof Table) {
            throw new \InvalidArgumentException('Expected a table');
        }

        return '<div class="table">' . $this->inner->render($node, $childRenderer) . '</div>';
    }
}
