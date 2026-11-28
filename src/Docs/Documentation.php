<?php

declare(strict_types=1);

namespace App\Docs;

use App\Docs\Markdown\DocLinks;
use App\Docs\Markdown\DocumentProcessor;
use App\Docs\Markdown\MarkdownRenderer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\Table\TableRow;
use League\CommonMark\Extension\Table\TableSection;
use League\CommonMark\Parser\MarkdownParser;
use RuntimeException;
use Tempest\Container\Singleton;

/**
 * The pulled docs of one version, read from disk: navigation from README.md, one page per file.
 *
 * README.md is the index at /docs. Its tables list every page in reading order, grouped under
 * its `##` headings; that order is the sidebar and the previous and next links. A page's title
 * is its first `#` heading.
 */
#[Singleton]
final class Documentation
{
    public const string INDEX = 'README.md';

    /** @var array<string, list<NavSection>> */
    private array $navigation = [];

    /** @var array<string, DocPage> */
    private array $pages = [];

    public function __construct(
        private readonly DocsConfig $config,
        private readonly MarkdownRenderer $renderer,
    ) {
    }

    /** @return list<NavSection> */
    public function navigation(DocsVersion $version): array
    {
        return $this->navigation[$version->name] ??= $this->readNavigation($version);
    }

    /**
     * The index (an empty slug) and every page in reading order, then any page README.md
     * doesn't list.
     *
     * @return list<string>
     */
    public function order(DocsVersion $version): array
    {
        $order = [''];

        foreach ($this->navigation($version) as $section) {
            foreach ($section->items as $item) {
                if (! in_array($item->slug, $order, true)) {
                    $order[] = $item->slug;
                }
            }
        }

        foreach ($this->files($version) as $slug) {
            if (! in_array($slug, $order, true)) {
                $order[] = $slug;
            }
        }

        return $order;
    }

    /** @return array{?DocPage, ?DocPage} */
    public function neighbours(DocPage $page): array
    {
        $order = $this->order($page->version);
        $index = array_search($page->slug, $order, true);

        if ($index === false) {
            return [null, null];
        }

        return [
            $index > 0 ? $this->page($page->version, $order[$index - 1]) : null,
            $index < count($order) - 1 ? $this->page($page->version, $order[$index + 1]) : null,
        ];
    }

    public function page(
        DocsVersion $version,
        string $slug,
    ): ?DocPage {
        $key = $version->name . '/' . $slug;

        if (isset($this->pages[$key])) {
            return $this->pages[$key];
        }

        if ($slug !== '' && preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) !== 1) {
            return null;
        }

        $file = $slug === '' ? self::INDEX : $slug . '.md';
        $path = $version->file($file);

        if (! is_file($path)) {
            $this->assertPulled($version);

            return null;
        }

        $rendered = $this->renderer->render(
            (string) file_get_contents($path),
            new DocLinks($this->config, $version),
            fn (string $url): array => $this->imageSize($version, $url),
        );

        return $this->pages[$key] = new DocPage(
            version: $version,
            slug: $slug,
            file: $file,
            title: $rendered->title ?? $slug,
            description: $this->description($rendered->html),
            html: $rendered->html,
            headings: $rendered->headings,
        );
    }

    /** Short labels from README.md for the sidebar, keyed by slug. */
    public function label(
        DocsVersion $version,
        string $slug,
    ): ?string {
        foreach ($this->navigation($version) as $section) {
            foreach ($section->items as $item) {
                if ($item->slug === $slug) {
                    return $item->label;
                }
            }
        }

        return null;
    }

    /** @return list<string> the image files in docs/images, for the build to copy */
    public function images(DocsVersion $version): array
    {
        $files = glob($version->file('images/*')) ?: [];

        return array_values(array_filter(
            array_map(basename(...), $files),
            static fn (string $file): bool => preg_match('/\.(png|gif|jpe?g|webp|svg)$/i', $file) === 1,
        ));
    }

    /** @return list<string> */
    private function files(DocsVersion $version): array
    {
        $this->assertPulled($version);

        $slugs = [];

        foreach (glob($version->file('*.md')) ?: [] as $path) {
            $name = basename($path, '.md');

            if ($name === basename(self::INDEX, '.md')) {
                continue;
            }

            $slugs[] = $name;
        }

        sort($slugs);

        return $slugs;
    }

    /** @return list<NavSection> */
    private function readNavigation(DocsVersion $version): array
    {
        $this->assertPulled($version);

        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());

        $document = new MarkdownParser($environment)->parse((string) file_get_contents($version->file(self::INDEX)));
        $sections = [];
        $title = null;

        foreach ($document->children() as $block) {
            if ($block instanceof Heading && $block->getLevel() === 2) {
                $title = trim(DocumentProcessor::text($block));

                continue;
            }

            if (! $block instanceof Table || $title === null) {
                continue;
            }

            $items = $this->tableItems($version, $block);

            if ($items !== []) {
                $sections[] = new NavSection(
                    title: $title,
                    items: $items,
                );
            }
        }

        return $sections;
    }

    /** @return list<NavItem> */
    private function tableItems(
        DocsVersion $version,
        Table $table,
    ): array {
        $items = [];

        foreach ($table->children() as $section) {
            if (! $section instanceof TableSection || ! $section->isBody()) {
                continue;
            }

            foreach ($section->children() as $row) {
                $cell = $row instanceof TableRow ? $row->firstChild() : null;

                if (! $cell instanceof TableCell) {
                    continue;
                }

                foreach ($cell->iterator() as $node) {
                    if (! $node instanceof Link) {
                        continue;
                    }

                    $match = preg_match('~^([a-z0-9][a-z0-9-]*)\.md$~', $node->getUrl(), $parts);

                    if ($match !== 1 || ! is_file($version->file($parts[1] . '.md'))) {
                        continue;
                    }

                    $items[] = new NavItem(
                        slug: $parts[1],
                        label: trim(DocumentProcessor::text($node)),
                        url: $version->url($parts[1]),
                    );
                }
            }
        }

        return $items;
    }

    /** @return array{?int, ?int} */
    private function imageSize(
        DocsVersion $version,
        string $url,
    ): array {
        $prefix = $version->url('images/');

        if (! str_starts_with($url, $prefix)) {
            return [null, null];
        }

        $file = $version->file('images/' . basename(substr($url, strlen($prefix))));
        $size = is_file($file) ? getimagesize($file) : false;

        return $size === false
            ? [null, null]
            : [$size[0], $size[1]];
    }

    /** The first paragraph as plain text, for the meta description. */
    private function description(string $html): string
    {
        if (preg_match('~<p>(.*?)</p>~s', $html, $match) !== 1) {
            return '';
        }

        $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($match[1]))));

        return mb_strlen($text) > 200
            ? rtrim(mb_substr($text, 0, 197)) . '…'
            : $text;
    }

    private function assertPulled(DocsVersion $version): void
    {
        if (! $version->isPulled()) {
            throw new RuntimeException("No docs at {$version->path}. Run `php tempest docs:pull`, or set DOCS_PATH to a docs folder.");
        }
    }
}
