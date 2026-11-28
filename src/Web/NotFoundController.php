<?php

declare(strict_types=1);

namespace App\Web;

use Tempest\Router\Get;
use Tempest\Router\Stateless;
use Tempest\Router\StaticPage;
use Tempest\View\View;

use function Tempest\View\view;

/** Rendered to public/404/index.html; nginx serves it for every missing page. */
#[Stateless]
final readonly class NotFoundController
{
    #[StaticPage]
    #[Get('/404')]
    public function __invoke(): View
    {
        return view(__DIR__ . '/not-found.view.php');
    }
}
