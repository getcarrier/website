<?php

declare(strict_types=1);

namespace App\Docs\Markdown;

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableRow;
use League\CommonMark\Extension\Table\TableSection;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;

/**
 * Runs once per parsed page: gives headings GitHub's anchors and collects them for the table
 * of contents, rewrites links for the site, and turns standalone screenshots and tables of
 * screenshots into Terminal frames.
 */
final class DocumentProcessor
{
    public ?string $title = null;

    /** @var list<array{level: int, id: string, text: string}> */
    public array $headings = [];

    /**
     * @param \Closure(string): array{?int, ?int} $imageSize
     */
    public function __construct(
        private readonly DocLinks $links,
        private readonly \Closure $imageSize,
    ) {
    }

    public function __invoke(DocumentParsedEvent $event): void
    {
        $document = $event->getDocument();
        $slugger = new GithubSlugger();
        $headings = [];
        $links = [];
        $paragraphs = [];
        $tables = [];

        foreach ($document->iterator() as $node) {
            match (true) {
                $node instanceof Heading => $headings[] = $node,
                $node instanceof Link, $node instanceof Image => $links[] = $node,
                $node instanceof Paragraph => $paragraphs[] = $node,
                $node instanceof Table => $tables[] = $node,
                default => null,
            };
        }

        foreach ($headings as $heading) {
            $text = trim(self::text($heading));
            $id = $slugger->slug($text);
            $heading->data->set('attributes/id', $id);

            if ($heading->getLevel() === 1 && $this->title === null) {
                $this->title = $text;

                continue;
            }

            if ($heading->getLevel() === 2 || $heading->getLevel() === 3) {
                $this->headings[] = [
                    'level' => $heading->getLevel(),
                    'id' => $id,
                    'text' => $text,
                ];
            }
        }

        foreach ($links as $link) {
            $link->setUrl($this->links->rewrite($link->getUrl()));
        }

        foreach ($paragraphs as $paragraph) {
            $image = self::onlyImage($paragraph);

            if ($image !== null) {
                $paragraph->replaceWith($this->screenshot($image));
            }
        }

        foreach ($tables as $table) {
            $images = self::tableOfImages($table);

            if ($images === null) {
                continue;
            }

            $gallery = new ScreenshotGallery();

            foreach ($images as $image) {
                $gallery->appendChild($this->screenshot($image));
            }

            $table->replaceWith($gallery);
        }
    }

    /** The plain text of a node, as GitHub sees it when it makes the anchor. */
    public static function text(Node $node): string
    {
        $text = '';

        foreach ($node->children() as $child) {
            $text .= match (true) {
                $child instanceof Text, $child instanceof Code => $child->getLiteral(),
                $child instanceof Newline => ' ',
                default => self::text($child),
            };
        }

        return $text;
    }

    private function screenshot(Image $image): Screenshot
    {
        [$width, $height] = ($this->imageSize)($image->getUrl());

        return new Screenshot(
            url: $image->getUrl(),
            alt: trim(self::text($image)),
            width: $width,
            height: $height,
        );
    }

    private static function onlyImage(Node $node): ?Image
    {
        $image = null;

        foreach ($node->children() as $child) {
            if ($child instanceof Text && trim($child->getLiteral()) === '') {
                continue;
            }

            if ($child instanceof Image && $image === null) {
                $image = $child;

                continue;
            }

            return null;
        }

        return $image;
    }

    /**
     * The images of a table whose body cells hold only images (header labels are dropped:
     * each image's alt text names it), or null for any other table.
     *
     * @return list<Image>|null
     */
    private static function tableOfImages(Table $table): ?array
    {
        $images = [];

        foreach ($table->children() as $section) {
            if (! $section instanceof TableSection) {
                return null;
            }

            foreach ($section->children() as $row) {
                if (! $row instanceof TableRow) {
                    return null;
                }

                foreach ($row->children() as $cell) {
                    if (! $cell instanceof TableCell) {
                        return null;
                    }

                    $image = self::onlyImage($cell);

                    if ($image !== null) {
                        $images[] = $image;

                        continue;
                    }

                    if ($section->isBody() && trim(self::text($cell)) !== '') {
                        return null;
                    }
                }
            }
        }

        return $images === [] ? null : $images;
    }
}
