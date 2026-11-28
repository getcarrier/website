<?php

declare(strict_types=1);

namespace App\Docs;

use Tempest\Http\Response;
use Tempest\Http\Responses\File;
use Tempest\Http\Responses\NotFound;
use Tempest\Router\Get;
use Tempest\Router\Stateless;
use Tempest\Router\StaticPage;

/**
 * /docs is docs/README.md, /docs/{slug} is docs/{slug}.md. A later version would live at
 * /docs/{version}/{slug}, with its own entry in docs.config.php.
 */
#[Stateless]
final readonly class DocsController
{
    public function __construct(
        private DocsConfig $config,
        private Documentation $documentation,
    ) {
    }

    #[StaticPage]
    #[Get('/docs')]
    public function index(): DocsView|Response
    {
        return $this->show('');
    }

    #[StaticPage(DocsPages::class)]
    #[Get('/docs/{slug}')]
    public function page(string $slug): DocsView|Response
    {
        return $this->show($slug);
    }

    /** Images straight from the pulled docs. A static build copies them to public/docs/images. */
    #[Get('/docs/images/{file}')]
    public function image(string $file): Response
    {
        $version = $this->config->default();

        if (! in_array($file, $this->documentation->images($version), true)) {
            return new NotFound();
        }

        return new File($version->file('images/' . $file));
    }

    private function show(string $slug): DocsView|Response
    {
        $version = $this->config->default();
        $page = $this->documentation->page(
            $version,
            $slug,
        );

        if ($page === null) {
            return new NotFound();
        }

        [$previous, $next] = $this->documentation->neighbours($page);

        return new DocsView(
            page: $page,
            navigation: $this->documentation->navigation($version),
            previous: $previous,
            next: $next,
            editUrl: $this->config->editUrl($page->file),
            labels: fn (string $slug): ?string => $this->documentation->label($version, $slug),
        );
    }
}
