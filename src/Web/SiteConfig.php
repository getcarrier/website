<?php

declare(strict_types=1);

namespace App\Web;

final readonly class SiteConfig
{
    public function __construct(
        public string $baseUrl = 'https://carrierbbs.com',
        public string $repository = 'https://github.com/getcarrier/carrier',
        public string $packagist = 'https://packagist.org/packages/carrier/app',
        public string $demoWebsocketUrl = '/ws',
        public string $demoHost = 'carrierbbs.com',
        public ?int $demoTelnetPort = 23,
        public ?int $demoSshPort = 22,
    ) {
    }

    public function telnetCommand(): ?string
    {
        if ($this->demoHost === '' || $this->demoTelnetPort === null) {
            return null;
        }

        return $this->demoTelnetPort === 23
            ? "telnet {$this->demoHost}"
            : "telnet {$this->demoHost} {$this->demoTelnetPort}";
    }

    public function sshCommand(): ?string
    {
        if ($this->demoHost === '' || $this->demoSshPort === null) {
            return null;
        }

        return $this->demoSshPort === 22
            ? "ssh new@{$this->demoHost}"
            : "ssh -p {$this->demoSshPort} new@{$this->demoHost}";
    }
}
