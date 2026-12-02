# Deploying to your own server

Since 3.0 this repository is a product: people sign up, build love pages in a dashboard and publish them with a plan.
Every page is served at `/p/<id>`. A **Sweetheart** or **Forever** page can also claim its own address, `<name>.<SAAS_DOMAIN>`,
but that is **switched off for now** behind a feature flag (`SUBDOMAINS_ENABLED`, see
[Own addresses](#own-addresses-feature-flag)). The original single page can be moved into the product on a domain of its own
(see [Moving the original site into the product](#moving-the-original-site-into-the-product)).

The product runs at **https://loveofmylife.love**, as the Swarm stack `loveofmylife` (image `taliffsss/loveofmylife`).

## What the server needs

| Thing | Why |
|---|---|
| `APP_URL` | the product's address: landing page, sign-in, dashboard (`https://loveofmylife.love`) |
| `SAAS_DOMAIN` | the domain page addresses live under (defaults to the host of `APP_URL`: `loveofmylife.love`) |
| DNS `A` record for `loveofmylife.love` | the product itself |
| `SUBDOMAINS_ENABLED` | **off by default.** When `true`: a wildcard `A` record `*.loveofmylife.love` and a **wildcard** TLS certificate (DNS-01 challenge, see below) |
| A database | SQLite in the `storage` volume by default (`storage/database.sqlite`); MySQL/PostgreSQL work too (`DB_*`) |
| DigitalOcean Spaces (`SPACES_*`) | where photos are stored; without it photos go to `public/storage` (development only) |

How a request finds its page: `App\Http\Middleware\ResolveSiteHost` runs before routing. `SAAS_DOMAIN`, `www.`,
`localhost` and IP addresses are the product. With the subdomain feature on, `<name>.SAAS_DOMAIN` is the Sweetheart or Forever page
that claimed `<name>` (404 when none did); with it off, every `<name>.SAAS_DOMAIN` is a 404. Any other host is looked up as a page's
custom domain (set by an admin, e.g. by the import below), otherwise it is the product. On a page's own host only `/`, `/unlock`,
`/robots.txt` and `/sitemap.xml` exist: the dashboard and sign-in are never served there.

## Docker Swarm + Traefik

Same pattern as hris-api and dink: a Swarm stack (`deploy/docker-stack.yml`) with Traefik labels, the shared external
`app_network`, the `redirect-to-https@file` middleware from your main Traefik stack. The image (`Dockerfile`) runs nginx
+ PHP-FPM under Supervisor; `deploy/entrypoint.sh` runs pending migrations at start (`RUN_MIGRATIONS=false` to skip).

> **The stack is named `loveofmylife`.** Swarm prefixes volumes with the stack name, so this stack gets its own, empty
> `loveofmylife_lom_storage` volume. If an older stack under another name holds data you want (SQLite database, uploaded
> files), copy its `…_lom_storage` volume into the new one before the first deploy, and remove the old stack afterwards.

### One-time setup

1. **DNS** (your DNS provider): an `A` record `loveofmylife.love` pointing at the server running Traefik. Check:
   `dig +short loveofmylife.love`. The existing `letsencrypt` resolver (HTTP challenge) issues its certificate, so nothing
   else is needed in the main Traefik stack while own addresses are off.
2. **Server folder** (the value of the `SAAS_DEPLOY_PATH` variable, e.g. `/opt/loveofmylife`):
   ```bash
   mkdir -p /opt/loveofmylife/deploy
   cp deploy/.env.production.example /opt/loveofmylife/deploy/.env.production   # then fill it in
   chmod 600 /opt/loveofmylife/deploy/.env.production
   ```
   Fill in `APP_KEY`, `JWT_SECRET`, the `SPACES_*` values and `PAYMENTS_MANUAL_INSTRUCTIONS` (`APP_URL` and `SAAS_DOMAIN` are
   already `loveofmylife.love`; leave `SUBDOMAINS_ENABLED=false`).
   Generate the keys with `php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"` (`APP_KEY`) and
   `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` (`JWT_SECRET`). Write values **without quotes**.
   Keep `PAYMENTS_DRIVER=none` in production (`fake` is refused there).
3. **GitHub** (repo → Settings), as in `.github/workflows/release.yml`:
   - Secrets: `DOCKERHUB_USERNAME`, `DOCKERHUB_TOKEN` (a release of branch `main-v2` uses **`SAAS_DOCKERHUB_TOKEN`** instead, falling back to `DOCKERHUB_TOKEN` when it is empty); for deploys also `DEPLOY_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_USER`.
   - Variables: `DOCKER_IMAGE` (default `taliffsss/loveofmylife`; **`SAAS_DOCKER_IMAGE`** for a release of branch `main-v2`, same default; either may be a variable or a secret), `AUTO_DEPLOY` (`true` turns the deploy job on),
     `SITE_URL` (checked after each deploy; default `https://loveofmylife.love`; `/api/ping` answers on every host).
   - **Deploy path and image:** a release of **branch `main-v2`** pushes the image named by **`SAAS_DOCKER_IMAGE`** and deploys to **`SAAS_DEPLOY_PATH`** (variable or secret; required, with no
     default). A release of any other branch uses `DOCKER_IMAGE` and `DEPLOY_PATH` (default `/opt/love-of-my-life`). The deploy job decides from
     the tagged commit: a manual run started from `main-v2`, or a tag whose commit is in `main-v2` and not in `main`.
   - **Spaces (photo storage) for `main-v2`:** the secrets `SAAS_SPACES_ACCESS_KEY`, `SAAS_SPACES_SECRET_KEY`, `SAAS_SPACES_BUCKET`, `SAAS_SPACES_REGION`,
     `SAAS_SPACES_ENDPOINT_URL`, `SAAS_SPACES_FOLDER`, `SAAS_SPACES_CDN_URL`. On every `main-v2` deploy they are written to the server's
     `deploy/.env.production` as `SPACES_*` (replacing older lines), so the server file does not need them. Leave `SAAS_SPACES_ACCESS_KEY`
     unset to keep the server's own `SPACES_*` values.
   - Environment `production` with required reviewers, so every deploy needs a human approval.

### Own addresses (feature flag)

`SUBDOMAINS_ENABLED=false` (the default, in `config/saas.php` → `features.subdomains`) means: the Sweetheart and Forever plans
do not mention or sell an address, the dashboard's "Dedicated address" section and the landing page's FAQ entry are hidden,
the `/dashboard/subdomains/check` and `/dashboard/pages/{page}/subdomain` routes answer 404, and `<name>.loveofmylife.love`
answers 404. The plans keep their `subdomain` entitlement in `config/saas.php`, so nothing needs migrating when it is turned on.
Addresses already claimed stay in the database but are not served while the flag is off.

To turn it on:
1. DNS: add a wildcard `A` record `*.loveofmylife.love` at the server.
2. Wildcard certificate: Let's Encrypt only issues wildcards through the DNS-01 challenge. Add a resolver named
   `letsencrypt-dns` to the main Traefik stack:
   ```yaml
   # Traefik static configuration (command flags or traefik.yml); use your DNS provider's name and token
   - "--certificatesresolvers.letsencrypt-dns.acme.email=you@example.com"
   - "--certificatesresolvers.letsencrypt-dns.acme.storage=/letsencrypt/acme-dns.json"
   - "--certificatesresolvers.letsencrypt-dns.acme.dnschallenge.provider=digitalocean"
   # and, on the Traefik service only (never in the app's .env.production): the provider's token, e.g. DO_AUTH_TOKEN=...
   ```
3. Uncomment the `loveofmylife-pages` labels in `deploy/docker-stack.yml` (in that file a literal `$` is written `$$`:
   `docker stack deploy` refuses a lone `$`).
4. Set `SUBDOMAINS_ENABLED=true` in `.env.production` and run `docker stack deploy` again.

### Releasing

```bash
git tag v3.0.0 && git push origin v3.0.0
```

(or Actions → Release → Run workflow with the tag). The pipeline runs the tests and a Docker smoke test (migrations,
landing page, demo, subdomain 404s, private files), pushes the image, creates the GitHub Release and, if
`AUTO_DEPLOY=true` and you approve the `production` environment, rolls the stack. A tag with a hyphen (`v3.0.0-rc.1`) is
a pre-release: no `latest`, no deploy.

### Manual build and deploy

```bash
docker build -t taliffsss/loveofmylife:3.0.0 .
docker push taliffsss/loveofmylife:3.0.0
# on the server, in the SAAS_DEPLOY_PATH folder (with deploy/docker-stack.yml and deploy/.env.production):
LOM_IMAGE=taliffsss/loveofmylife LOM_VERSION=3.0.0 docker stack deploy -c deploy/docker-stack.yml --with-registry-auth loveofmylife
docker service logs -f loveofmylife_web
```

After editing `.env.production`, run `docker stack deploy` again: Swarm copies the env file into the service definition.

### Notes

- `storage/` is a named volume (`lom_storage`): the SQLite database, logs and sessions survive redeploys. **Back up the
  database** (accounts, pages, orders), e.g. daily from cron:
  `docker exec $(docker ps -q -f name=loveofmylife_web) php bin/backup-db.php` writes a consistent copy to
  `storage/backups/`; copy it off the server. Photos are in Spaces.
- **Empty the photo trash**, e.g. daily from cron, next to the backup:
  `docker exec $(docker ps -q -f name=loveofmylife_web) php bin/empty-trash.php`. Deleted photos' files are normally removed
  at once; this retries any that Spaces refused or that a cut-off request left behind (it exits 1 while some still
  fail, so cron mails you).
- One replica: SQLite in a volume is fine for one container. Before scaling out, move to MySQL/PostgreSQL (`DB_*`).
- Traefik terminates TLS; nginx passes `HTTPS=on` to PHP when it sees `X-Forwarded-Proto: https`, so cookies are
  `Secure` and HSTS is sent (with `includeSubDomains`, which the wildcard certificate covers).
- No health checks (neither Docker's nor Traefik's), on purpose: see 2.2.1 in the changelog. `/api/ping` is never
  rate-limited.
- Rollback: deploy the previous image. 3.0's migrations only add tables, so 2.x ignores them; but 2.x does not know about
  accounts or pages, so anything made in the dashboard is invisible until you roll forward again.

## Vercel (free Hobby plan, Singapore)

The same app can run on Vercel instead of the server. Vercel has no PHP runtime, so it runs the container image of `Dockerfile.vercel`
(nginx + PHP-FPM, port 80) as a Function in **Singapore (`sin1`, set in `vercel.json`)**. The server image (`Dockerfile`, `deploy/`) is not touched.

A Vercel container keeps nothing: it starts on a request, stops after about 5 minutes without traffic, and several can run at once. So on
Vercel the database is the server's **DigitalOcean PostgreSQL** (`saas_loveofmylife`, no data moves), sessions are in that database
(`SESSION_DRIVER=database`, the `sessions` table, `app/Support/DatabaseSessionHandler.php`), photos are in Spaces, logs go to the container
log, and nothing runs at start-up (migrations are run by hand). The file-session default of the server is unchanged.

### What the Hobby plan means

- **One region** (`sin1`), **no fixed outgoing IP**: DigitalOcean's trusted sources cannot name Vercel, so the database accepts any address (SSL on,
  password as the protection, hence the dedicated user in step 1). With Vercel Pro and Static IPs you would allow only those and close it again.
- **Request bodies up to 4.5 MB** (tested: 6 MB gets `413 FUNCTION_PAYLOAD_TOO_LARGE` from Vercel). Photos are resized in the browser (2200 px
  JPEG) and sent one per request, so they are normally far below it. The 10 MiB limit in the app is unchanged.
- **Hobby is for personal, non-commercial use** (Vercel's terms, as understood: confirm them). Move to Pro before taking real payments.
- A request after a quiet spell waits while a container starts. Rate-limit counters are per container (the file cache), not shared.
- Never connect the GitHub repository to the Vercel project: every push would deploy. Deploy with the CLI (`vercel deploy`).

### One-time setup

1. **DigitalOcean database** (dashboard → Databases → `saas_loveofmylife`):
   - Add a user for the app, e.g. `lom_app`, and give it only what the app uses. As `doadmin`, in `saas_loveofmylife`:
     ```sql
     GRANT CONNECT ON DATABASE saas_loveofmylife TO lom_app;
     GRANT USAGE ON SCHEMA public TO lom_app;
     GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO lom_app;
     GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO lom_app;
     ALTER DEFAULT PRIVILEGES FOR ROLE doadmin IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO lom_app;
     ALTER DEFAULT PRIVILEGES FOR ROLE doadmin IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO lom_app;
     ```
   - Settings → Trusted sources: remove the restriction (Hobby has no fixed IP). Keep "Require SSL".
   - Rotate `doadmin`'s password **after the server is off** (the server uses it; rotating first would stop the site), or update the server's
     `.env.production` and redeploy it at the same moment.
2. **Create the `sessions` table**, once, as `doadmin` from your machine (the server ignores the table; `lom_app` has no right to create tables).
   The image has no `.env`, so nothing local leaks in:
   ```bash
   docker build -f Dockerfile.vercel -t lom-vercel:local .
   docker run --rm -e APP_KEY=base64:x -e DB_CONNECTION=pgsql -e DB_HOST=<host> -e DB_PORT=25060 -e DB_DATABASE=saas_loveofmylife \
     -e DB_USERNAME=doadmin -e DB_PASSWORD='<password>' --entrypoint php lom-vercel:local naluz migrate
   ```
3. **Environment variables.** Copy the server's `deploy/.env.production` to a file **outside this repository**, change it as in
   `deploy/.env.vercel.example` (the dedicated user, `SESSION_DRIVER=database`, `APP_URL` = the project's `https://<project>.vercel.app` until the
   domain moves), then:
   ```bash
   bin/vercel-env-push.sh ~/lom-vercel.env production --dry-run     # names only, nothing is sent
   bin/vercel-env-push.sh ~/lom-vercel.env production               # values go in on stdin, never printed; secrets are "sensitive"
   rm ~/lom-vercel.env
   ```
   `APP_KEY` must be the server's: payment data is sealed with it.
4. **Deploy and check** (the project is `love-of-my-life`; `vercel link` once per machine):
   ```bash
   vercel deploy --prod
   vercel curl /api/ping -- -i      # 200, and x-vercel-id starts with sin1::sin1::
   ```
   Until a domain is added the site is only on the `vercel.app` address, behind Vercel's own sign-in. Try sign-up, sign-in, the dashboard, a page's
   unlock and a photo upload there. The server keeps serving everything meanwhile.

### Moving the domain, and turning the server off

Both sites use the same database, so there is no freeze. Everyone is signed out once (sessions move from files to the database).

1. A day before: lower the TTL of the `loveofmylife.love` and `www` records at DigitalOcean DNS (e.g. to 60 s).
2. Set `APP_URL=https://loveofmylife.love` in the Vercel production variables, `vercel deploy --prod`, then
   `vercel domains add loveofmylife.love love-of-my-life` and `vercel domains add www.loveofmylife.love love-of-my-life`.
3. DigitalOcean DNS: `A` for `loveofmylife.love` → the address Vercel shows (76.76.21.21), `CNAME` for `www` → `cname.vercel-dns.com.`. Leave the `MX` and
   `TXT` records alone (mail). Vercel issues the certificate; `www` is sent to the bare domain by `vercel.json`, as Traefik does on the server.
4. Check `https://loveofmylife.love/api/ping` (200, `x-vercel-id` `sin1`), then the sign-in and an order page.
5. Turn the server off, keeping everything for a way back: `ssh prod-rrm 'docker service scale loveofmylife_web=0'` (the stack and the
   `lom_storage` volume stay), and set the GitHub variable `AUTO_DEPLOY` to `false` so a version tag no longer deploys there.
   The cron jobs of the server (`bin/empty-trash.php`, see Notes above) stop with it: the photo trash is then emptied by nobody until a new job is set up.
6. **Back to the server:** `docker service scale loveofmylife_web=1`, point the `A` record back at `152.42.252.125`, `AUTO_DEPLOY=true`.

## Moving the original site into the product

The old single page (letter, song, photos, the `yam` answer) becomes a Forever page owned by your account and keeps its
domain. Run this once, after the first 3.0 deploy (until then that domain shows the landing page):

```bash
docker exec -it $(docker ps -q -f name=loveofmylife_web) php bin/import-legacy.php \
  --email=you@example.com --domain=old-site.example.com --answer=yam --name="Your Name"
```

It reads `config/site.php`, `storage/app/{carousel,letter,song}.json` and `public/photos`, creates your account if it does
not exist (the random password is printed once), and serves the page on that domain behind the same answer, in the
original Classic layout and Rose colours. Then sign in and manage it like any other page. Running it twice is refused.
The stack file has no router for that domain any more: add Traefik labels for its `Host()` (copy the `loveofmylife` router pair) and point its DNS at the server.

What changes for that page: the answer is now checked on the server and the photos and letter are sent only after it,
so the image sitemap of 2.x is gone (the photos are no longer public). The page stays indexable (`searchable`), and the
in-page edit buttons are replaced by the dashboard.

## Payments

There is no online checkout yet (`PAYMENTS_DRIVER=none`). Choosing a plan in the dashboard creates an order with a
reference (e.g. `LM-7KQ2-9XDA`) and shows `PAYMENTS_MANUAL_INSTRUCTIONS`. When the money arrives:

```bash
docker exec -it $(docker ps -q -f name=loveofmylife_web) php bin/grant-plan.php LM-7KQ2-9XDA --ref="GCash 1234567890"
# no order yet? php bin/grant-plan.php --page=<page id from the URL> --plan=sweetheart --period=month --ref=...
#   periods: month or year (Sweet, Sweetheart), once (Forever)
```

The plan starts at once: a month or a year added to any time left (Jan 31 + 1 month is the end of February), or, for
Forever, never expires. Monthly plans are paid again each month the same way until online recurring billing exists
(see `marketing/PRICING.md`). Running it twice
changes nothing. Prices and limits are in `config/saas.php`. For testing, `PAYMENTS_DRIVER=fake` adds a "pay (test)"
button; it refuses to run with `APP_ENV=production`.

### GitHub settings for PayMongo and the QA account (branch main-v2)

The release workflow writes these to the server's `deploy/.env.production` on every deploy, replacing the old values (nothing is kept in the repo):

| Where | Name | Meaning |
|---|---|---|
| Secret | `PAYMENTS_DRIVER`, `PAYMONGO_SECRET_KEY`, `PAYMONGO_PUBLIC_KEY`, `PAYMONGO_WEBHOOK_SECRET` | the live keys; the step runs only when the secret key is set |
| Variable | `PAYMONGO_EWALLET` | `true` adds GCash and PayMaya to the order page once PayMongo approves them; anything else (or unset) = false, so **QR Ph is the only way to pay** |
| Variable | `PAYMONGO_SUBSCRIPTIONS` | `true` once PayMongo has enabled Subscriptions on the account; anything else (or unset) = false |
| Secret | `QA_EMAIL`, `QA_PASSWORD` | a normal test account (never an administrator), created once at container start by `bin/ensure-qa.php`, the way `ensure-admin.php` makes the administrator; an existing account is left as it is. 12+ characters |

Cards (Visa, Mastercard) stay hidden unless `PAYMONGO_CARDS=true`. QR Ph is always offered.

**The QA account pays at most ₱1.** Every order made by the account named in `QA_EMAIL` (plans, renewals, photo packs) is charged at most ₱1.00
(`saas.qa.amount` in `config/saas.php`, 100 centavos), so the live checkout can be tried for real with almost nothing. The plan, period and
photos bought are the real ones; only the money changes. Nobody else is affected, and with `QA_EMAIL` unset there is no effect. To stop it,
remove the `QA_EMAIL` secret (and `QA_*` from the server's `.env.production`) and redeploy.

### GCash, PayMaya and cards, and subscriptions (PayMongo, the default)

`PAYMENTS_DRIVER=auto` (the default) uses PayMongo as soon as `PAYMONGO_SECRET_KEY` is set. With `PAYMONGO_PUBLIC_KEY` as
well, the order page lists **GCash, PayMaya, Credit card and Mastercard**; choosing one opens its form beneath it:

| | What the customer does | Subscription |
|---|---|---|
| GCash, PayMaya | enters their mobile number, then approves the payment in the wallet | *Subscribe* is selected by default; *One-time payment* is the other choice |
| Credit card, Mastercard | enters the card on the page | always a subscription |

A plan bought once (Forever) is always one-time. A renewal always continues its subscription. The card number goes from the
browser straight to PayMongo with the public key (the form's fields have no `name`, so it is never posted here; CSP
`connect-src` allows `api.paymongo.com`); this server only starts the payment and learns whether it was paid.

The order page waits for the payment: PayMongo's `payment.paid` webhook credits the order (register
`<APP_URL>/api/webhooks/paymongo` for `payment.paid` and `checkout_session.payment.paid`), and while the page waits it also
asks PayMongo every few seconds, so it works before the webhook is set up. A customer who changes method starts another
payment; paying an earlier one still reaches the order.

**Who charges a subscription, by method** (docs.paymongo.com, Subscriptions):

- **Cards and PayMaya: PayMongo charges them automatically** each period, once you set `PAYMONGO_SUBSCRIPTIONS=true`.
  PayMongo support has to enable Subscriptions on your account first (and Card Vaulting for cards), so it is off by default.
  This app starts the subscription (customer, plan, subscription; the plan and customer are made once and reused), the
  customer pays the first invoice, and from then on it only asks PayMongo about the subscription (hourly by
  `php naluz schedule:run`, and whenever the owner opens the dashboard): each new paid invoice extends the page, and a
  subscription PayMongo cancels or gives up on ends here. PayMongo's subscription webhooks are not documented, so this is polling.
- **GCash cannot be charged again by itself** (PayMongo does not list it as recurring), and neither can anything while
  `PAYMONGO_SUBSCRIPTIONS` is off. Those subscriptions are *manual*: three days before the page expires a renewal order is
  made, the dashboard shows "Renewal due: pay …", and the customer approves each payment. The pages say which kind a
  subscription is.
- **Unsubscribing:** the dashboard lists every subscription with an *Unsubscribe* button (and the page's Plan section has
  one). For an automatic subscription PayMongo is told to stop first; if that fails the subscription stays on and the
  customer is told, so it is never shown as cancelled while it can still be charged. The time already paid stays.

I could not try any of this against live PayMongo here; run it with sandbox keys first. The PayMongo response fields it reads
(`next_action.redirect.url`, `latest_invoice.payment_intent.id`, `latest_invoice.status`, subscription `status`) are the ones in
its documentation.

### Payment data is encrypted

What identifies a payment at the provider is stored **encrypted** in the database (XChaCha20-Poly1305, with `APP_KEY`) and is
decrypted when the app reads it: the provider's payment, subscription, invoice and customer ids, and the pages that approve a
payment (`orders.provider_ref`/`checkout_url`, `payment_attempts.provider_ref`/`redirect_url`/`subscription_ref`,
`subscriptions.provider_ref`/`last_invoice_ref`, `provider_refs.ref`). Card numbers and phone numbers are never stored. The
amounts, status, plan and the order reference stay readable on purpose: they are what the dashboards add up and what
customers quote.

- **An encrypted id cannot be searched or made unique**, so each provider id also has a *blind index* (an HMAC of it under a
  key derived from `APP_KEY`): webhooks find their payment by it. On the admin Payments page a provider id is therefore found
  by the whole id, not a part of it.
- **Back up `APP_KEY` with the database.** Without it these ids cannot be read, and a webhook can no longer find its payment.
- **Rotating `APP_KEY`:** put the old key in `APP_PREVIOUS_KEYS` (comma separated), set the new `APP_KEY`, and run
  `php bin/reseal-payments.php` at once (until then webhooks cannot find payments sealed under the old key). It stops
  without changing anything if a value cannot be read. When it reports success the old key can go.
- The migration that introduced this seals the values already in the database.

### PayMongo or Xendit (hosted checkout)

Both are built in and off until you choose one with `PAYMENTS_DRIVER` (they have not been tried against the live
providers; test with each one's sandbox keys first).

| | PayMongo | Xendit |
|---|---|---|
| `PAYMENTS_DRIVER` | `paymongo` | `xendit` |
| Keys in `.env` | `PAYMONGO_SECRET_KEY`, `PAYMONGO_WEBHOOK_SECRET` | `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN` |
| Webhook URL to register | `<APP_URL>/api/webhooks/paymongo`, event `checkout_session.payment.paid` | `<APP_URL>/api/webhooks/xendit`, Invoices paid and expired |
| Checks | `Paymongo-Signature` (HMAC-SHA256, test vs live) | `x-callback-token` |

Choosing a plan creates the order, opens a checkout at the provider and sends the customer there. The order turns paid
(and the plan starts) only when the provider's webhook arrives and checks out: signature or token, our order reference,
the checkout id we stored, and the exact amount. A wrong amount is logged and not credited. Delivering a webhook twice
changes nothing. If the provider is down the customer is told and the order stays pending. The checkout host is added
to the page's `form-action` CSP for the active provider only. `/admin/payments` lists every order and its status.

## Without Docker (bare metal)

Requirements: PHP 8.2+ (`mbstring`, `openssl`, `sodium`, `fileinfo`, `curl`, `pdo_sqlite` or your database's driver),
Composer, nginx or Apache.

```bash
git clone https://github.com/taliffsss/love-of-my-life.git /var/www/love-of-my-life
cd /var/www/love-of-my-life
composer install --no-dev --optimize-autoloader
cp .env.example .env
php naluz key:generate --jwt           # fills APP_KEY and JWT_SECRET
# edit .env: APP_URL, SAAS_DOMAIN, SPACES_*, PAYMENTS_MANUAL_INSTRUCTIONS
php naluz migrate
chown -R www-data:www-data storage && chmod -R u+rwX storage
```

Point the web server at **`public/`** (see `deploy/nginx.conf`, or the bundled `public/.htaccess` on Apache) for
`SAAS_DOMAIN`, `*.SAAS_DOMAIN` and any custom domain.

## Photo storage (DigitalOcean Spaces)

| `.env` | Meaning |
|---|---|
| `SPACES_ACCESS_KEY` / `SPACES_SECRET_KEY` | the Spaces key pair |
| `SPACES_BUCKET` | bucket name (keep file listing private) |
| `SPACES_REGION` | e.g. `nyc3`, `sgp1` |
| `SPACES_ENDPOINT_URL` | `https://<region>.digitaloceanspaces.com` (no bucket name) |
| `SPACES_FOLDER` | folder inside the bucket; page photos go to `<folder>/pages/<page id>/<random>.jpg` |
| `SPACES_CDN_URL` | CDN origin used in photo links; leave empty to use the bucket URL |

Photos are resized in the browser (longest side 2200 px, JPEG) before they upload, checked from their bytes on the
server, and stored public-read under unguessable names; their URLs are only sent to a visitor after the page's answer.
Deleting a photo or a page deletes the files too.

## SEO

- The landing page (`/`) is indexable: title, description, canonical, Open Graph, `/sitemap.xml` (landing, demo, sign-up)
  and `/robots.txt`, which keeps `/p/`, `/dashboard` and `/api/` out.
- Pages are `noindex` unless their owner's page is marked `searchable` (the imported original site is). A searchable page
  gets `index, follow`, a canonical link to its own address and its own `robots.txt`/`sitemap.xml` on its host.

## Updating

```bash
git pull && composer install --no-dev --optimize-autoloader && php naluz migrate && php naluz view:clear
```

## Notes

- Keep `APP_DEBUG=false` in production. Serve over HTTPS.
- PHP limits: `upload_max_filesize` and `post_max_size` of at least 16M. Photos are refused above 10 MB
  (`saas.max_upload_bytes`); the higher PHP limit lets the app answer larger files with a clear message.
- `bin/migrate-photos.php` (2.3.0) still copies `public/photos` to Spaces for the original site; run it before the import
  if you want those photos on Spaces too.
