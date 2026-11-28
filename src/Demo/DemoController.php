<?php

declare(strict_types=1);

namespace App\Demo;

use App\Web\SiteConfig;
use Tempest\Router\Get;
use Tempest\Router\Stateless;
use Tempest\Router\StaticPage;

use function Tempest\View\view;

#[Stateless]
final readonly class DemoController
{
    #[StaticPage]
    #[Get('/demo')]
    public function __invoke(SiteConfig $site): \Tempest\View\View
    {
        return view(
            __DIR__ . '/demo.view.php',
            site: $site,
        );
    }
}
