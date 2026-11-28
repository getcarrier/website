<?php

declare(strict_types=1);

namespace App\Home;

use App\Docs\DocsConfig;
use App\Web\SiteConfig;
use Tempest\Router\Get;
use Tempest\Router\Stateless;
use Tempest\Router\StaticPage;

#[Stateless]
final readonly class HomeController
{
    #[StaticPage]
    #[Get('/')]
    public function __invoke(
        DocsConfig $docs,
        SiteConfig $site,
    ): HomeView {
        return new HomeView(
            version: $docs->default(),
            site: $site,
        );
    }
}
