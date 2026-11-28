<?php

declare(strict_types=1);

namespace App\Docs;

use RuntimeException;
use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;

/**
 * Clones or updates getcarrier/docs (one branch per version) into storage/docs/{version}.
 * The docs are edited in the monorepo's docs/ folder and split to getcarrier/docs; the site
 * only ever reads them. A version pointed at a local folder with DOCS_PATH is left alone.
 */
final readonly class PullDocsCommand
{
    public function __construct(
        private Console $console,
        private DocsConfig $config,
    ) {
    }

    #[ConsoleCommand(
        name: 'docs:pull',
        description: 'Clone or update the documentation from getcarrier/docs',
    )]
    public function __invoke(): ExitCode
    {
        foreach ($this->config->versions as $version) {
            if ($version->isLocal) {
                $this->console->info("{$version->name}: reading {$version->path} (DOCS_PATH), nothing to pull");

                continue;
            }

            try {
                $commit = $this->pull($version);
            } catch (RuntimeException $exception) {
                $this->console->error("{$version->name}: {$exception->getMessage()}");

                return ExitCode::ERROR;
            }

            if (! $version->isPulled()) {
                $this->console->error("{$version->name}: {$version->path} has no README.md");

                return ExitCode::ERROR;
            }

            $this->console->success("{$version->name}: {$this->config->repository} {$version->branch} at {$commit}");
        }

        return ExitCode::SUCCESS;
    }

    private function pull(DocsVersion $version): string
    {
        if (is_dir($version->file('.git'))) {
            $this->git(
                '-C',
                $version->path,
                'fetch',
                '--depth=1',
                'origin',
                $version->branch,
            );
            $this->git(
                '-C',
                $version->path,
                'reset',
                '--hard',
                'FETCH_HEAD',
            );
            $this->git(
                '-C',
                $version->path,
                'clean',
                '-fdx',
            );
        } else {
            if (is_dir($version->path)) {
                throw new RuntimeException("{$version->path} exists but is not a git checkout; remove it first");
            }

            $parent = dirname($version->path);

            if (! is_dir($parent) && ! mkdir($parent, recursive: true) && ! is_dir($parent)) {
                throw new RuntimeException("cannot create {$parent}");
            }

            $this->git(
                'clone',
                '--depth=1',
                '--single-branch',
                '--branch',
                $version->branch,
                $this->config->repository,
                $version->path,
            );
        }

        return trim($this->git(
            '-C',
            $version->path,
            'rev-parse',
            '--short',
            'HEAD',
        ));
    }

    private function git(string ...$arguments): string
    {
        $process = proc_open(
            ['git', ...array_values($arguments)],
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('cannot run git');
        }

        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        if (proc_close($process) !== 0) {
            throw new RuntimeException(trim('git ' . implode(' ', $arguments) . ' failed: ' . $errors));
        }

        return $output;
    }
}
