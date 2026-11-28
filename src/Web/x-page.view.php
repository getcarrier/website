<?php
/**
 * The page shell: head, header with the lockup and navigation, footer with the credits.
 *
 * @var string|null $title       the page's own title; the site name is appended
 * @var string|null $description meta description
 * @var string|null $section     home, docs or demo: marks the current navigation item
 * @var string|null $canonical   path of the page, for the canonical link
 */

use App\Web\SiteConfig;

use function Tempest\Container\get;

$site = get(SiteConfig::class);
$fullTitle = isset($title) && $title !== '' && $title !== 'Carrier' ? $title . ' · Carrier' : 'Carrier';
$section ??= '';
$description ??= 'A framework for bulletin board systems in PHP 8.5. One process serves telnet, SSH, rlogin and a browser terminal.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <title>{{ $fullTitle }}</title>
    <meta name="description" :content="$description">
    <meta name="color-scheme" content="light dark">
    <meta property="og:title" :content="$fullTitle">
    <meta property="og:description" :content="$description">
    <meta property="og:type" content="website">
    <meta property="og:url" :content="$site->baseUrl . ($canonical ?? '/')">
    <meta property="og:image" :content="$site->baseUrl . '/assets/brand/carrier-social.png'">
    <meta name="twitter:card" content="summary_large_image">
    <link :if="isset($canonical) && $site->baseUrl !== ''" rel="canonical" :href="$site->baseUrl . $canonical">
    <link rel="icon" href="/assets/brand/carrier-mark-flat.svg" type="image/svg+xml">
    <link rel="icon" href="/assets/brand/carrier-mark-flat-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/assets/brand/carrier-mark-180.png">
    <link rel="preload" href="/assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/Web437_IBM_VGA_8x16.woff" as="font" type="font/woff" crossorigin>
    <link rel="stylesheet" href="/assets/tokens.css">
    <link rel="stylesheet" href="/assets/components.css">
    <link rel="stylesheet" href="/assets/site.css">
    <script src="/assets/theme.js"></script>
    <x-slot name="head" />
</head>
<body :class="'page-' . ($section !== '' ? $section : 'other')">
    <a class="skip" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="site-header__inner">
            <a class="site-header__logo" href="/" aria-label="Carrier home">
                <img class="logo-light" src="/assets/brand/carrier-lockup-light.svg" width="162" height="18" alt="Carrier">
                <img class="logo-dark" src="/assets/brand/carrier-lockup-dark.svg" width="162" height="18" alt="Carrier">
            </a>
            <nav class="site-nav" aria-label="Site">
                <a href="/docs" :aria-current="$section === 'docs' ? 'page' : null">Docs</a>
                <a href="/demo" :aria-current="$section === 'demo' ? 'page' : null">Demo</a>
                <a :href="$site->repository">GitHub</a>
            </nav>
            <button class="theme-toggle" type="button" data-theme-toggle hidden>Dark</button>
        </div>
    </header>

    <main id="main">
        <x-slot />
    </main>

    <footer class="site-footer">
        <div class="site-footer__inner">
            <p>
                Carrier is MIT licensed.
                <a :href="$site->repository">Source on GitHub</a>,
                <a :href="$site->repository . '/issues'">issues</a>.
            </p>
            <p class="site-footer__credits">
                VGA font: <a href="https://int10h.org/oldschool-pc-fonts/">The Ultimate Oldschool PC Font Pack</a> by VileR,
                <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>.
                Text in <a href="https://rsms.me/inter/">Inter</a> (SIL OFL 1.1).
                Browser terminal by <a href="https://xtermjs.org">xterm.js</a> (MIT).
            </p>
        </div>
    </footer>

    <script src="/assets/site.js" defer></script>
    <x-slot name="scripts" />
</body>
</html>
