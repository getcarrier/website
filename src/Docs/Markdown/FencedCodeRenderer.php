<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use App\Web\CodeBlocks;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Fenced code goes through CodeBlocks. A `mermaid` block is kept as its source in a CodeBlock
 * and marked for the diagram script, which draws it in place when it loads.
 */
final class FencedCodeRenderer implements NodeRendererInterface
{
    public function render(
        Node $node,
        ChildNodeRendererInterface $childRenderer,
    ): string {
        if ($node instanceof IndentedCode) {
            return CodeBlocks::render(
                $node->getLiteral(),
                'text',
            );
        }

        if (! $node instanceof FencedCode) {
            throw new \InvalidArgumentException('Expected a code block');
        }

        $language = $node->getInfoWords()[0] ?? '';

        if (strtolower($language) === 'mermaid') {
            return sprintf(
                '<div class="diagram" data-mermaid>%s</div>',
                CodeBlocks::render(
                    $node->getLiteral(),
                    'mermaid',
                ),
            );
        }

        return CodeBlocks::render(
            $node->getLiteral(),
            $language,
        );
    }
}
