<?php

declare(strict_types=1);

namespace App\Web;

use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;

use function Tempest\root_path;

/**
 * Writes public/sitemap.xml (every built page except the 404 page) and public/robots.txt
 * pointing at it, both with BASE_URI as the base. Part of `composer build`.
 */
final readonly class SitemapCommand
{
    public function __construct(
        private Console $console,
        private SiteConfig $site,
    ) {
    }

    #[ConsoleCommand(
        name: 'site:sitemap',
        description: 'Write sitemap.xml and robots.txt for the built pages',
    )]
    public function __invoke(): ExitCode
    {
        $public = root_path('public');
        $urls = [];

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            $public,
            \FilesystemIterator::SKIP_DOTS,
        ));

        foreach ($iterator as $file) {
            if ($file->getFilename() !== 'index.html') {
                continue;
            }

            $path = substr($file->getPath(), strlen($public));

            if ($path === '/404') {
                continue;
            }

            $urls[] = $path === '' ? '/' : $path;
        }

        if ($urls === []) {
            $this->console->error('No pages in public/. Run static:generate first.');

            return ExitCode::ERROR;
        }

        sort($urls);

        $entries = array_map(
            fn (string $path): string => sprintf(
                "  <url><loc>%s</loc></url>\n",
                htmlspecialchars($this->site->baseUrl . $path, ENT_XML1),
            ),
            $urls,
        );

        file_put_contents(
            $public . '/sitemap.xml',
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n" . implode('', $entries) . "</urlset>\n",
        );

        file_put_contents(
            $public . '/robots.txt',
            "User-agent: *\nAllow: /\n\nSitemap: {$this->site->baseUrl}/sitemap.xml\n",
        );

        $this->console->success(sprintf(
            '%d pages in public/sitemap.xml, base %s',
            count($urls),
            $this->site->baseUrl,
        ));

        return ExitCode::SUCCESS;
    }
}
