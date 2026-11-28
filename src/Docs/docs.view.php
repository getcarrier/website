<?php
/** @var \App\Docs\DocsView $this */
?>
<x-page :title="$this->page->title" :description="$this->page->description" section="docs" :canonical="$this->page->url()">
    <div class="docs">
        <details class="docs-nav" open>
            <summary>Pages</summary>
            <nav aria-label="Documentation">
                <ul class="docs-nav__list">
                    <li>
                        <a :href="$this->page->version->url()" :aria-current="$this->isCurrent('') ? 'page' : null">Overview</a>
                    </li>
                </ul>
                <x-template :foreach="$this->navigation as $section">
                    <p class="docs-nav__heading">{{ $section->title }}</p>
                    <ul class="docs-nav__list">
                        <li :foreach="$section->items as $item">
                            <a :href="$item->url" :aria-current="$this->isCurrent($item->slug) ? 'page' : null">{{ $item->label }}</a>
                        </li>
                    </ul>
                </x-template>
            </nav>
        </details>
        <script>if (window.matchMedia('(max-width: 959px)').matches) document.currentScript.previousElementSibling.removeAttribute('open');</script>

        <article class="prose doc">
            {!! $this->page->html !!}

            <footer class="doc-footer">
                <p class="doc-footer__edit"><a :href="$this->editUrl">Edit this page on GitHub</a></p>
                <nav class="pager" aria-label="Previous and next page">
                    <a :if="$this->previous !== null" class="pager__link pager__link--prev" rel="prev" :href="$this->previous->url()">
                        <span class="pager__label">Previous</span>
                        <span class="pager__title">{{ $this->label($this->previous) }}</span>
                    </a>
                    <span :else></span>
                    <a :if="$this->next !== null" class="pager__link pager__link--next" rel="next" :href="$this->next->url()">
                        <span class="pager__label">Next</span>
                        <span class="pager__title">{{ $this->label($this->next) }}</span>
                    </a>
                </nav>
            </footer>
        </article>

        <aside class="toc" :if="$this->page->headings !== []" aria-labelledby="toc-title">
            <p class="toc__title" id="toc-title">On this page</p>
            <ul>
                <li :foreach="$this->page->headings as $heading" :class="'toc__item toc__item--h' . $heading['level']">
                    <a :href="'#' . $heading['id']">{{ $heading['text'] }}</a>
                </li>
            </ul>
        </aside>
    </div>

    <x-slot name="scripts">
        <script :if="$this->page->hasDiagram()" type="module" src="/assets/diagram.js"></script>
    </x-slot>
</x-page>
