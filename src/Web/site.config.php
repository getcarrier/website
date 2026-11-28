<?php

declare(strict_types=1);

use App\Web\SiteConfig;

use function Tempest\env;

$port = static function (string $key, int $default): ?int {
    $value = env($key);

    if ($value === null || $value === '') {
        return $default;
    }

    if ($value === false) {
        return null;
    }

    return in_array(strtolower((string) $value), ['off', 'false', '0'], true)
        ? null
        : (int) $value;
};

return new SiteConfig(
    baseUrl: rtrim((string) env('BASE_URI', default: ''), '/'),
    demoWebsocketUrl: (string) env('DEMO_WS_URL', default: '/ws'),
    demoHost: (string) env('DEMO_HOST', default: ''),
    demoTelnetPort: $port('DEMO_TELNET_PORT', 2323),
    demoSshPort: $port('DEMO_SSH_PORT', 2222),
);
