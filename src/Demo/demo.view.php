<?php
/** @var \App\Web\SiteConfig $site */

use App\Web\CodeBlocks;
?>
<x-page title="Demo board" description="Call a live Carrier board from the browser, or over telnet and SSH." section="demo" canonical="/demo">
    <section class="demo">
        <h1>Demo board</h1>

        <div class="cr-term demo__term">
            <div class="cr-term__title" aria-hidden="true">╔═╡ <span class="name">Carrier demo</span> ╞═╡ <span class="status" data-status>offline</span> ╞<span class="fill">{{ str_repeat('═', 160) }}</span>╗</div>
            <div class="demo__screen">
                <div id="terminal" :data-ws="$site->demoWebsocketUrl" role="application" aria-label="Board terminal, 80 by 25"></div>
                <noscript><p class="demo__noscript">The browser terminal needs JavaScript.</p></noscript>
            </div>
        </div>
        <p class="visually-hidden" aria-live="polite" data-status-text></p>

        <div class="demo__actions">
            <button class="cr-btn cr-btn--primary" type="button" data-reconnect hidden>Call again</button>
        </div>

        <div class="demo__other" :if="$site->telnetCommand() !== null || $site->sshCommand() !== null">
            <h2>From a terminal</h2>
            <x-template :if="$site->telnetCommand() !== null">
                <h3>Telnet</h3>
                {!! CodeBlocks::render($site->telnetCommand(), 'bash') !!}
            </x-template>
            <x-template :if="$site->sshCommand() !== null">
                <h3>SSH, as a guest</h3>
                {!! CodeBlocks::render($site->sshCommand(), 'bash') !!}
            </x-template>
        </div>
    </section>

    <x-slot name="head">
        <link rel="stylesheet" href="/assets/vendor/xterm/xterm.css">
    </x-slot>

    <x-slot name="scripts">
        <script src="/assets/vendor/xterm/xterm.js" defer></script>
        <script src="/assets/demo.js" defer></script>
    </x-slot>
</x-page>
