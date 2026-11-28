<?php
/** @var \App\Home\HomeView $this */

use App\Home\HomeContent;
?>
<x-page section="home" canonical="/">
    <section class="hero">
        <div class="hero__text">
            <h1 class="hero__logo">
                <img class="logo-light" src="/assets/brand/carrier-lockup-light.svg" width="432" height="48" alt="Carrier">
                <img class="logo-dark" src="/assets/brand/carrier-lockup-dark.svg" width="432" height="48" alt="Carrier">
            </h1>
            <p class="hero__summary">{{ HomeContent::SUMMARY }}</p>
            {!! $this->code(HomeContent::INSTALL, 'bash') !!}
            <p class="hero__requirements">{!! $this->inline(HomeContent::REQUIREMENTS) !!}</p>
            <div class="hero__actions">
                <a class="cr-btn cr-btn--primary" href="/docs/getting-started">Get started</a>
                <a class="cr-btn cr-btn--secondary" href="/demo">Call the demo board</a>
                <a class="cr-btn cr-btn--secondary" :href="$this->site->repository">GitHub</a>
            </div>
        </div>
        <div class="hero__screen">
            {!! $this->screenshot('tour.gif', 'A tour of the board: matrix, main menu, messages, editor, doors, teleconference, amber theme', lazy: false, title: 'Board tour') !!}
        </div>
    </section>

    <section class="band band--raised" aria-labelledby="transports">
        <div class="band__inner">
            <header class="band__head band__head--center">
                <h2 class="band__title" id="transports">One process for telnet, SSH, rlogin and the web</h2>
                <p><code>php carrier serve</code> starts all four listeners in one PHP process, including an SSH server written in PHP. Every caller gets a node and a fiber of their own. Who's online, node pages and the teleconference are shared in memory, so callers on different transports see and talk to each other.</p>
            </header>
            <div class="wiring-stage">
                {!! $this->wiring() !!}
            </div>
            <div class="screens-pair">
                {!! $this->screenshot('teleconference.png', 'Teleconference', 'The teleconference. Phosphor and Ghost called in over telnet, Sysop in the browser.') !!}
                {!! $this->screenshot('last-callers.png', 'Last callers', 'Last callers records the transport of every call.') !!}
            </div>
        </div>
    </section>

    <section class="band" aria-labelledby="showcase">
        <div class="band__inner">
            <header class="band__head">
                <h2 class="band__title" id="showcase">PHP code and the screens it draws</h2>
                <p>Screens from the board kit, next to the code or art that draws them.</p>
            </header>
            <div class="showcase" data-tabs>
                <div class="showcase__tabs" role="tablist" aria-label="Examples" hidden>
                    <button type="button" role="tab" id="tab-menus" aria-controls="panel-menus" aria-selected="true">Menus</button>
                    <button type="button" role="tab" id="tab-modules" aria-controls="panel-modules" aria-selected="false" tabindex="-1">Modules</button>
                    <button type="button" role="tab" id="tab-lightbar" aria-controls="panel-lightbar" aria-selected="false" tabindex="-1">Lightbar art</button>
                    <button type="button" role="tab" id="tab-fields" aria-controls="panel-fields" aria-selected="false" tabindex="-1">Input field art</button>
                </div>

                <div class="showcase__panel" role="tabpanel" id="panel-menus" aria-labelledby="tab-menus">
                    <div class="showcase__source">
                        <h3><code>app/Menus.php</code></h3>
                        <p>Each <code>option()</code> is a hotkey and a line in the lightbar. <code>module()</code> runs a feature, <code>goto()</code> opens another menu, and <code>acs('SY')</code> hides the sysop menu from callers who aren't sysops. <code>|NM</code> in a label is replaced with the caller's unread e-mail count.</p>
                        {!! $this->code(App\Home\HomeContent::MAIN_MENU, 'php') !!}
                    </div>
                    <div class="showcase__screen">
                        {!! $this->screenshot('main-menu.png', 'Main menu', 'The main menu. The side panel is filled in from display codes in the menu\'s art.') !!}
                    </div>
                </div>

                <div class="showcase__panel" role="tabpanel" id="panel-modules" aria-labelledby="tab-modules">
                    <div class="showcase__source">
                        <h3><code>app/Modules/WhosOnline.php</code></h3>
                        <p>A module is a class with a <code>handle()</code> method. Each caller runs in their own fiber, so the code reads top to bottom. <code>$session-&gt;nodes</code> holds every node in the process, whatever the transport.</p>
                        {!! $this->code(App\Home\HomeContent::WHOS_ONLINE, 'php') !!}
                    </div>
                    <div class="showcase__screen">
                        {!! $this->screenshot('whos-online.png', "Who's online", "Who's online, drawn by the module. The caller's own handle is yellow.") !!}
                    </div>
                </div>

                <div class="showcase__panel" role="tabpanel" id="panel-lightbar" aria-labelledby="tab-lightbar">
                    <div class="showcase__source">
                        <h3><code>matrix.ans</code></h3>
                        <p><code>%VM1</code> in the art marks the first line of the lightbar. The <code>matrix</code> menu in <code>app/Menus.php</code> supplies the four options. <code>%ND</code>, <code>%MN</code>, <code>%AN</code> and <code>%UP</code> are display codes for the node, the number of nodes, callers online and uptime.</p>
                        {!! $this->art('matrix', 'matrix.ans', 'The matrix art as drawn. A Welcome box with %VM1 inside it, and Node %ND of %MN, Online %AN callers and Uptime %UP below.') !!}
                    </div>
                    <div class="showcase__screen">
                        {!! $this->screenshot('matrix.png', 'Login matrix', 'The same art on the board. The lightbar starts at `%VM1` and the display codes are filled in.') !!}
                    </div>
                </div>

                <div class="showcase__panel" role="tabpanel" id="panel-fields" aria-labelledby="tab-fields">
                    <div class="showcase__source">
                        <h3><code>login.ans</code></h3>
                        <p><code>%ET1</code> and <code>%ET2</code> mark the handle and password fields. The Login module reads both at those positions, at the width drawn in the art.</p>
                        {!! $this->art('login', 'login.ans', 'The login art as drawn. Handle followed by %ET1 and Password followed by %ET2.') !!}
                    </div>
                    <div class="showcase__screen">
                        {!! $this->screenshot('login.png', 'Login', 'The login screen with both fields filled in.') !!}
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="band band--raised" aria-labelledby="kits">
        <div class="band__inner">
            <header class="band__head">
                <h2 class="band__title" id="kits">Kits</h2>
                <p><code>php carrier install &lt;kit&gt;</code> copies a kit's files into the board's <code>app/</code> and <code>resources/</code>, where they become the board's own code to edit. The starter project, <code>carrier/app</code>, installs <code>board</code> and <code>web</code>. After an upgrade, <code>--force</code> replaces the files with the kit's current version.</p>
            </header>
            <ul class="kit-strip">
                <li class="kit" :foreach="App\Home\HomeContent::KITS as $kit">
                    <span class="cr-tag cr-tag--accent">{{ $kit['name'] }}</span>
                    <p>{!! $this->inline($kit['adds']) !!}</p>
                    <p :if="$kit['note'] !== ''" class="kit__note">{{ $kit['note'] }}</p>
                    <p class="kit__command">{!! $this->installCommand($kit['name']) !!}</p>
                </li>
            </ul>
        </div>
    </section>

    <section class="band" aria-labelledby="doors">
        <div class="band__inner band__inner--top">
            <header class="band__head">
                <h2 class="band__title" id="doors">Door games</h2>
                <p>The games kit adds four doors. Glowcrawl, Viper and Hi-Lo Casino are PHP modules that run inside the board and share high scores between callers. The Oracle is a separate program that the board starts and connects to the caller over stdio.</p>
            </header>
        </div>
        <div class="rail" tabindex="0" aria-label="Door game screenshots">
            <div class="rail__track">
                {!! $this->screenshot('doors.png', 'Door games', 'The door menu lists the doors the caller\'s access allows.') !!}
                {!! $this->screenshot('glowcrawl.png', 'Glowcrawl', 'Glowcrawl, a roguelike. It needs security level 20.') !!}
                {!! $this->screenshot('viper.png', 'Viper', 'Viper, a snake game.') !!}
                {!! $this->screenshot('hilo.png', 'Hi-Lo Casino', 'Hi-Lo Casino. Credits are kept between calls.') !!}
            </div>
        </div>
        <div class="band__inner band__inner--bottom">
            <div class="door-code">
                <div>
                    <h3>Native door</h3>
                    <p>A module with a <code>#[Door]</code> attribute. The board discovers it, lists it in the door menu and enforces its node limit and the caller's time left.</p>
                    {!! $this->code(App\Home\HomeContent::NATIVE_DOOR, 'php') !!}
                </div>
                <div>
                    <h3>External door</h3>
                    <p>An entry in <code>app/Config/doors.config.php</code>. The board writes a DOOR32.SYS drop file and pipes the caller to the program. DOOR.SYS, DORINFO<em>n</em>.DEF and CHAIN.TXT are supported too.</p>
                    {!! $this->code(App\Home\HomeContent::EXTERNAL_DOOR, 'php') !!}
                </div>
            </div>
        </div>
    </section>

    <section class="band band--sunken" aria-labelledby="demo">
        <div class="band__inner">
            <header class="band__head band__head--center">
                <h2 class="band__title" id="demo">Try the demo board</h2>
                <p>A live Carrier board. Call it in the browser here, or with telnet or SSH. Type <code>new</code> as the handle to apply for an account.</p>
            </header>
            <div class="demo-stage">
                <div class="demo-stage__term">
                    <div class="demo-call" data-call>
                        <div class="cr-term demo__term" data-terminal data-dial="click">
                            <div class="cr-term__title" aria-hidden="true">╔═╡ <span class="name">Carrier demo</span> ╞═╡ <span class="status" data-status>offline</span> ╞<span class="fill">{{ str_repeat('═', 160) }}</span>╗</div>
                            <div class="demo__screen">
                                <div class="dial" data-dial-panel>
                                    <button class="cr-btn cr-btn--primary" type="button" data-dial-button hidden>Call the board</button>
                                    <noscript><p class="demo__noscript">The browser terminal needs JavaScript.</p></noscript>
                                </div>
                                <div data-screen :data-ws="$this->site->demoWebsocketUrl" role="application" aria-label="Board terminal, 80 by 25" hidden></div>
                            </div>
                        </div>
                        <x-key-bar />
                    </div>
                    <p class="visually-hidden" aria-live="polite" data-status-text></p>
                    <div class="demo__actions">
                        <button class="cr-btn cr-btn--secondary" type="button" data-reconnect hidden>Call again</button>
                    </div>
                </div>
                <div class="demo-stage__side">
                    <x-template :if="$this->site->telnetCommand() !== null">
                        <h3>Telnet</h3>
                        {!! $this->code($this->site->telnetCommand(), 'bash') !!}
                    </x-template>
                    <x-template :if="$this->site->sshCommand() !== null">
                        <h3>SSH, as a guest</h3>
                        {!! $this->code($this->site->sshCommand(), 'bash') !!}
                    </x-template>
                    <p><a href="/demo">Open the terminal on its own page</a></p>
                </div>
            </div>
        </div>
    </section>

    <section class="band band--cta" aria-labelledby="start">
        <div class="band__inner">
            <header class="band__head band__head--center">
                <h2 class="band__title" id="start">Start a board</h2>
            </header>
            <ol class="steps">
                <li>
                    <h3>Create it</h3>
                    <p>The starter project installs the board and web kits and seeds message areas, a welcome thread, a poll and a few oneliners.</p>
                    {!! $this->code('composer create-project carrier/app my-board', 'bash') !!}
                </li>
                <li>
                    <h3>Start it</h3>
                    <p>One process answers on four ports.</p>
                    {!! $this->code("cd my-board\nphp carrier serve", 'bash') !!}
                </li>
                <li>
                    <h3>Call in</h3>
                    <p>Over telnet, SSH or the browser at <code>http://localhost:8080</code>. The first account you apply for becomes the sysop.</p>
                    {!! $this->code('telnet localhost 2323', 'bash') !!}
                </li>
            </ol>
            <div class="cta-actions">
                <a class="cr-btn cr-btn--primary" href="/docs/getting-started">Read Getting started</a>
                <a class="cr-btn cr-btn--secondary" href="/docs">Documentation</a>
                <a class="cr-btn cr-btn--secondary" :href="$this->site->repository">GitHub</a>
            </div>
        </div>
        <div class="cr-rule cr-rule--brand big-rule" aria-hidden="true">{{ str_repeat('▄▀', 120) }}</div>
        <div class="big-lockup" aria-hidden="true">
            <img class="logo-light" src="/assets/brand/carrier-lockup-light.svg" width="1296" height="144" alt="">
            <img class="logo-dark" src="/assets/brand/carrier-lockup-dark.svg" width="1296" height="144" alt="">
        </div>
    </section>

    <x-slot name="scripts">
        <script src="/assets/demo.js" defer></script>
    </x-slot>
</x-page>
