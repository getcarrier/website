# Deploying the Carrier website

Two things run on the Ploi server (nginx, PHP 8.5):

1. **The website**, this repository. Static: the deploy builds every page into `public/` and
   nginx serves the files. PHP is only used at deploy time, to pull the docs and build.
2. **The demo board**, a separate Carrier board run as a Ploi daemon (`php carrier serve`).
   nginx proxies the site's `/ws` to the board's web listener on 127.0.0.1; telnet and SSH
   go straight to the board through the firewall.

```
browser ── https://carrierbbs.com/        nginx ── public/**/index.html (static)
        └─ wss://carrierbbs.com/ws        nginx ── 127.0.0.1:8080  ┐
telnet carrierbbs.com 2323  ───────────────────────────────────────┤ php carrier serve
ssh -p 2222 new@carrierbbs.com  ───────────────────────────────────┘ (Ploi daemon)
```

The domain is carrierbbs.com (registered; DNS not pointed yet). The site defaults to it: with
`BASE_URI` and `DEMO_*` unset, canonical links, social cards and sitemap.xml use
https://carrierbbs.com and /demo shows `telnet carrierbbs.com` and `ssh new@carrierbbs.com`.
The board editor will live at editor.carrierbbs.com later; the site doesn't link to it yet.

## 1. The website

### Create the site

- Ploi: new site, project directory `/`, **web directory `/public`**, PHP 8.5.
- Repository: this repo, branch `main`. Turn off "install composer dependencies" in the
  repository step if offered; the deploy script below does it.
- Node, queue workers, database: none.

### Environment (`.env`)

Ploi: Site, Environment. Start from `.env.example`:

```ini
ENVIRONMENT=production
BASE_URI=https://carrierbbs.com

# Empty: the docs come from getcarrier/docs (storage/docs/main), pulled on every deploy.
DOCS_PATH=

# The demo board. /ws is resolved against the page, so the browser opens wss://carrierbbs.com/ws.
DEMO_WS_URL=/ws
DEMO_HOST=carrierbbs.com
DEMO_TELNET_PORT=23
DEMO_SSH_PORT=22
```

The ports are the ones shown in the commands on the site. 23 and 22 match the planned board
deploy on Fly.io, which maps the standard ports to the board. If the board runs on this server
instead, as in section 2, set `DEMO_TELNET_PORT=2323` and `DEMO_SSH_PORT=2222`. If the board
runs on another host, point the nginx `/ws` block at it, or set `DEMO_WS_URL` to its
`wss://.../ws` URL.

These values are baked into the HTML at build time: after changing `.env`, deploy again.

For local development without nginx (`composer dev`, or Herd serving `public/`), set
`DEMO_WS_URL=ws://127.0.0.1:8080/ws` to reach a local board directly and run `composer build`
again. The board accepts websockets from any origin, so this works across ports. Production
keeps `/ws`.

### Deploy script

Ploi: Site, Deploy script. Ploi fills in `{SITE_DIRECTORY}` and `{BRANCH}`. Use `php8.5`
instead of `php` if 8.5 isn't the server's default CLI.

```bash
set -e
cd {SITE_DIRECTORY}

git pull origin {BRANCH}
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Tempest's caches: discovery is cached in production, so rebuild it after every pull.
php tempest cache:clear --internal --all --force
php tempest discovery:generate

# The docs: clone or update getcarrier/docs (main) into storage/docs/main.
php tempest docs:pull

# Static pages into public/, then the docs images into public/docs/images.
composer build

# Every internal link, anchor and image in the build must resolve.
php tempest site:check

echo "Deployed"
```

`composer build` is `static:clean`, `static:generate`, `docs:images` and `site:sitemap`
(sitemap.xml and robots.txt with `BASE_URI` as the base). Between the clean and
the end of the generate (about a second) pages answer 404. Ploi's zero-downtime deployments
avoid that if it matters.

The docs only change on GitHub when the monorepo's split workflow pushes to getcarrier/docs.
To publish docs changes without a code change, either deploy again (Ploi's deploy webhook URL
can be called from the split workflow), or add a Ploi cron job such as
`cd {SITE_DIRECTORY} && php tempest docs:pull && composer build` every hour.

### nginx

Ploi: Site, Manage, Edit NGINX configuration. Keep Ploi's `server` block (listen, server
name, SSL, `root .../public`) and replace its `location` blocks, including the PHP
`location ~ \.php$` block, with the contents of
[`deploy/nginx-locations.conf`](deploy/nginx-locations.conf):

```nginx
index index.html;
charset utf-8;

# Pages: /docs/menus is public/docs/menus/index.html.
location / {
    try_files $uri $uri/index.html =404;
}

error_page 404 /404/index.html;

# public/index.php is only for `composer dev`; never run or serve PHP here.
location ~ \.php$ {
    return 404;
}

# Fonts, logos, scripts and stylesheets don't change between deploys often; cache an hour.
location /assets/ {
    expires 1h;
    add_header Cache-Control "public";
    try_files $uri =404;
}

location /docs/images/ {
    expires 1h;
    add_header Cache-Control "public";
    try_files $uri =404;
}

# The demo board's browser terminal connects here (DEMO_WS_URL=/ws, the default).
location = /ws {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
    # The board trusts these only from WEB_TRUSTED_PROXIES=127.0.0.1.
    proxy_set_header X-Forwarded-For $remote_addr;
    proxy_set_header X-Forwarded-Proto $scheme;
    # Keep idle callers connected; the board's own idle timeout (600 s) still applies.
    proxy_read_timeout 1h;
    proxy_send_timeout 1h;
}
```

`X-Forwarded-For` is set to `$remote_addr`, not `$proxy_add_x_forwarded_for`, so a caller
can't put an address of their choosing in front of their own.

With SSL on (Ploi, Let's Encrypt, once there is a domain) the page is served over HTTPS and
the terminal connects with `wss://` on its own; nothing else changes.

## 2. The demo board

A board made from the starter project, in its own directory next to the site. This needs
`carrier/app` on Packagist.

### Create it

As the `ploi` user, over SSH:

```bash
cd /home/ploi
composer create-project carrier/app carrier-demo
cd carrier-demo
```

`create-project` writes `.env` and creates the SQLite database with the starter content.

### Environment (`/home/ploi/carrier-demo/.env`)

```ini
ENVIRONMENT=production
DISCOVERY_CACHE=true
LOG_LEVEL=info

BBS_NAME="Carrier demo"
BBS_SYSOP=<sysop handle>
BBS_HOSTNAME=carrierbbs.com
BBS_NODES=16

TELNET_ADDRESS=0.0.0.0:2323
SSH_ADDRESS=0.0.0.0:2222
RLOGIN_ADDRESS=off
WEB_ADDRESS=127.0.0.1:8080
WEB_TRUSTED_PROXIES=127.0.0.1

DB_DATABASE=storage/carrier.sqlite
```

`WEB_ADDRESS` stays on loopback: only nginx talks to it. If something on the server already
uses 8080, pick another port here and in the nginx `proxy_pass`.

### Prepare it

```bash
php carrier user:create <sysop handle> --sysop
php carrier ssh:keygen
php carrier discovery:generate
```

Create the sysop **before** the board goes public: without a sysop account, the first caller
to apply becomes sysop. `ssh:keygen` prints the host key fingerprints; back up
`storage/keys/`, or returning SSH callers get a host-key warning after a rebuild.

### Daemon

Ploi: Server, Daemons, new daemon:

| Field | Value |
|---|---|
| Command | `php /home/ploi/carrier-demo/carrier serve --quiet` |
| User | `ploi` |
| Directory | `/home/ploi/carrier-demo` |
| Processes | 1 |

Run it from the board's directory: Tempest keeps its caches in `.carrier/` relative to the
working directory. `--quiet` keeps log lines out of the daemon log; they still go to
`storage/logs/carrier.log`. On stop, the board tells every caller "The system is going down"
and hangs up. One process serves every caller, so restarting the daemon disconnects them all.

After changing the board's code or `.env`: `php carrier discovery:generate`, then restart the
daemon.

### Firewall

Ploi: Server, Network. Open:

| Port | Protocol | For |
|---|---|---|
| 2323 | TCP | telnet |
| 2222 | TCP | SSH to the board (the server's own SSH stays on 22) |

Don't open 8080: the web listener is bound to 127.0.0.1 and reached through nginx on 80/443.
Telnet on its standard port 23 needs either `CAP_NET_BIND_SERVICE` for the PHP process or a
firewall redirect from 23 to 2323; `DEMO_TELNET_PORT=23` then drops the port from the command
shown on /demo.

## 3. Check it

```bash
curl -sI https://carrierbbs.com/docs/getting-started            # 200, text/html
curl -sI https://carrierbbs.com/docs/images/main-menu.png       # 200, image/png
curl -sI https://carrierbbs.com/nope                            # 404 with the site's 404 page
telnet carrierbbs.com 2323                                      # the board's connect screen
ssh -p 2222 new@carrierbbs.com                                  # the login matrix
```

Then open `https://carrierbbs.com/demo`: the terminal's title row says "connected" and shows the
connect screen. "no carrier" means the websocket didn't reach the board: check the daemon,
`WEB_ADDRESS`, and the nginx `/ws` block.
