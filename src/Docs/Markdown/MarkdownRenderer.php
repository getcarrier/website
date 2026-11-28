<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\MarkdownConverter;

/**
 * league/commonmark with GitHub Flavored Markdown, so a page renders here as it does on GitHub,
 * plus the site's own handling of anchors, links, code and screenshots.
 */
final class MarkdownRenderer
{
    /**
     * @param \Closure(string): array{?int, ?int} $imageSize the stored size of an image URL
     */
    public function render(
        string $markdown,
        DocLinks $links,
        \Closure $imageSize,
    ): RenderedMarkdown {
        $processor = new DocumentProcessor(
            $links,
            $imageSize,
        );

        $environment = new Environment([
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addEventListener(
            DocumentParsedEvent::class,
            $processor,
        );
        $environment->addRenderer(
            FencedCode::class,
            new FencedCodeRenderer(),
            10,
        );
        $environment->addRenderer(
            IndentedCode::class,
            new FencedCodeRenderer(),
            10,
        );
        $environment->addRenderer(
            Table::class,
            new TableRenderer(),
            10,
        );
        $environment->addRenderer(
            Screenshot::class,
            new ScreenshotRenderer(),
        );
        $environment->addRenderer(
            ScreenshotGallery::class,
            new ScreenshotRenderer(),
        );

        $html = (string) new MarkdownConverter($environment)->convert($markdown);

        return new RenderedMarkdown(
            html: $html,
            title: $processor->title,
            headings: $processor->headings,
        );
    }
}
