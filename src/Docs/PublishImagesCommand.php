<?php

declare(strict_types=1);

namespace App\Docs;

use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;

use function Tempest\root_path;

/**
 * Copies docs/images from the pulled docs to public/docs/images (per version), so nginx serves
 * the screenshots next to the static pages. The copy is build output and gitignored.
 */
final readonly class PublishImagesCommand
{
    public function __construct(
        private Console $console,
        private DocsConfig $config,
        private Documentation $documentation,
    ) {
    }

    #[ConsoleCommand(
        name: 'docs:images',
        description: 'Copy the docs images into public/ for the static site',
    )]
    public function __invoke(): ExitCode
    {
        foreach ($this->config->versions as $version) {
            $target = root_path('public' . $version->url('images'));

            if (is_dir($target)) {
                foreach (glob($target . '/*') ?: [] as $old) {
                    unlink($old);
                }
            } elseif (! mkdir($target, recursive: true) && ! is_dir($target)) {
                $this->console->error("Cannot create {$target}");

                return ExitCode::ERROR;
            }

            $images = $this->documentation->images($version);

            foreach ($images as $image) {
                copy(
                    $version->file('images/' . $image),
                    $target . '/' . $image,
                );
            }

            $this->console->success(sprintf(
                '%s: %d images in public%s',
                $version->name,
                count($images),
                $version->url('images'),
            ));
        }

        return ExitCode::SUCCESS;
    }
}
