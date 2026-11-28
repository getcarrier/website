# Carrier website

The homepage, documentation and demo page for [Carrier](https://github.com/getcarrier/carrier),
a framework for bulletin board systems in PHP 8.5. A [Tempest](https://tempestphp.com) app whose
pages are generated to static HTML with `#[StaticPage]` and served by nginx. It will live at
https://carrierbbs.com.

The documentation is not in this repository. It is written in the monorepo's `docs/` folder,
split read-only to [getcarrier/docs](https://github.com/getcarrier/docs), and pulled from there
at build time.

## Run it

```bash
composer install
cp .env.example .env
```

Point `DOCS_PATH` in `.env` at the monorepo's docs folder, or pull them:

```bash
composer docs          # php tempest docs:pull: clone or update getcarrier/docs into storage/docs/main
```

```bash
composer dev           # http://localhost:8000, every page rendered on request
```

Locally there is no nginx in front of a board, so `/ws` goes nowhere and /demo says "no
carrier". Point the demo straight at a running board's web listener instead (the board accepts
a websocket from another origin):

```ini
DEMO_WS_URL=ws://127.0.0.1:8080/ws
```

Then run `composer build` again if you serve the static pages (Herd serves `public/`, so it
shows the built `public/demo/index.html`): the URL is baked into the page. Production keeps
the default `/ws`, proxied by nginx.

## Build it

```bash
composer build         # static pages, docs images, sitemap.xml and robots.txt into public/
composer check         # every internal link, anchor and asset in the build resolves
```

The build output is gitignored. Deploying, nginx and the demo board are in [DEPLOY.md](DEPLOY.md).

## Layout

```
src/Docs/            docs:pull, navigation from docs/README.md, pages, the /docs routes
src/Docs/Markdown/   league/commonmark (GFM): GitHub heading anchors, link rewriting,
                     tempest/highlight code blocks, screenshots in Terminal frames
src/Home/            the homepage: words, code samples from the kits, the wiring diagram
src/Home/art/        stock art with its markers, from `php carrier art:show <name> --html`
src/Demo/            /demo: the board's browser client on xterm.js
src/Web/             page shell, site config, 404 page, site:check, site:sitemap
public/assets/       tokens.css (from design/tokens.json via bin/tokens), components.css,
                     site.css, scripts, fonts, logos, xterm.js
design/              the design system's tokens and component CSS
deploy/              nginx location blocks
tools/shoot.mjs      screenshots and a contrast audit in headless Chrome
```

## Credits

The VGA font is from *The Ultimate Oldschool PC Font Pack* by VileR (CC BY-SA 4.0), Inter is by
Rasmus Andersson (SIL OFL 1.1) and xterm.js is MIT; the licences are next to the files in
`public/assets/`.
