<?php

declare(strict_types=1);

use App\Web\SiteConfig;

use function Tempest\env;

// The demo board's ports as shown in the telnet and SSH commands on the site. `off` hides a
// command. The defaults are the standard ports, so the commands read `telnet carrierbbs.com`
// and `ssh new@carrierbbs.com`.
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

$string = static function (string $key, string $default): string {
    $value = env($key);

    return is_string($value) && $value !== '' ? $value : $default;
};

return new SiteConfig(
    baseUrl: rtrim($string('BASE_URI', 'https://carrierbbs.com'), '/'),
    demoWebsocketUrl: $string('DEMO_WS_URL', '/ws'),
    demoHost: $string('DEMO_HOST', 'carrierbbs.com'),
    demoTelnetPort: $port('DEMO_TELNET_PORT', 23),
    demoSshPort: $port('DEMO_SSH_PORT', 22),
);
