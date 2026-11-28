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

    {!! $this->rule() !!}

    <section class="home-section" aria-labelledby="screenshots">
        <h2 id="screenshots">Screenshots</h2>
        <div class="shots shots--home">
            <x-template :foreach="HomeContent::SCREENSHOTS as $shot">
                {!! $this->screenshot($shot['file'], $shot['alt'], $shot['caption']) !!}
            </x-template>
        </div>
        <p class="home-section__more"><a href="/docs#screenshots">Every screen is in the screenshot gallery</a></p>
    </section>

    {!! $this->rule() !!}

    <section class="home-section" aria-labelledby="whats-in-the-box">
        <h2 id="whats-in-the-box">What's in the box</h2>
        <div class="table">
            <table class="box">
                <thead>
                    <tr>
                        <th scope="col">Area</th>
                        <th scope="col">What you get</th>
                    </tr>
                </thead>
                <tbody>
                    <tr :foreach="HomeContent::IN_THE_BOX as $row">
                        <th scope="row">{{ $row['area'] }}</th>
                        <td>{!! $this->inline($row['what']) !!}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {!! $this->rule() !!}

    <section class="home-section" aria-labelledby="a-taste">
        <h2 id="a-taste">A taste</h2>
        <p class="home-section__lead">{!! $this->inline(HomeContent::TASTE_INTRO) !!}</p>
        <div class="taste">
            <div class="taste__item" :foreach="HomeContent::TASTE as $sample">
                <p>{!! $this->inline($sample['intro']) !!}</p>
                {!! $this->code($sample['code'], 'php') !!}
            </div>
        </div>
    </section>

    <section class="home-section home-next" aria-labelledby="next">
        <h2 id="next">Next</h2>
        <ul class="next-links">
            <li><a href="/docs/getting-started">Getting started</a>: create a board, call in, become the sysop and add a menu option.</li>
            <li><a href="/docs">Documentation</a>: menus, modules, art, doors, transports and deployment.</li>
            <li><a href="/demo">Demo board</a>: call a live Carrier board from the browser, or over telnet and SSH.</li>
            <li><a :href="$this->site->repository">getcarrier/carrier</a> on GitHub: the source, issues and pull requests.</li>
        </ul>
    </section>
</x-page>
