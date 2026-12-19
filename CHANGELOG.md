# Changelog

## Unreleased (branch `feat/ewallets`)

- **GrabPay and ShopeePay** on the order page, beside GCash and Maya (shown as "Maya", no longer "PayMaya"). Which e-wallets are offered is `PAYMONGO_WALLETS` (with `PAYMONGO_EWALLET=true`); the default is `gcash,paymaya`, so a deploy switches nothing new on. Both renew like GCash: the customer approves each payment.
- **Money that bought nothing is listed for the admin** (Payments page, "Payments to refund"): a second payment of an already paid order, or a payment of a cancelled order. It is refunded by hand. Nothing is refunded automatically. When that second payment started a PayMongo (Maya or card) subscription, the subscription is stopped so it does not charge again.
- A wallet payment that was declined or ran out shows the ways to pay again within seconds, and each wallet is waited for as long as it allows (GCash 4 hours, Maya 30 minutes, GrabPay 15, ShopeePay 20).
- The order page no longer promises a renewal reminder (none is sent), and a new renewal order no longer says a payment was not completed.
- Terms and Privacy name the new ways to pay, say a card or Maya subscription is charged automatically only where the order page says so, and mention the wallet mobile number (version 1.3).
- The waiting order page checks every 30 seconds after the first two minutes, and no longer reloads while a form is open.
- **Migration** `2026_12_19_000022_flag_extra_payments` (two columns on `payment_attempts`).

## 3.19.1 (2026-11-28, branch `main-v2`)

- **The production image runs PHP 8.5.13** (was 8.3). OPcache is built into PHP 8.5, and Composer in the build is 2.9. CI also tests PHP 8.5.
- Fixed two PHP 8.5 deprecation notices for a page with no template or theme chosen.
- **Tests run on local PostgreSQL by default** (`lovable_test`) and refuse any other host; `TEST_DB_CONNECTION=sqlite` keeps the in-memory run.

## Unreleased (branch `feat/seo-christmas`)

- **`/christmas`: a Christmas landing page** with its own wording, message ideas, questions and eight templates. It stays up all year; the snow globe is listed only from 25 November to Christmas Day.
- **`/tagalog-monthsary` is declared and written in Filipino** (`lang="fil"`), including the headings, buttons, template descriptions and plan text.
- **`/mothers-day` lists its own templates** instead of the birthday ones.
- **`/monthsary` is titled "Monthsary message for your boyfriend or girlfriend"**, and the partner page's description no longer competes for "monthsary".
- The sitemap's `lastmod` for the public pages is 28 November 2026.

## Unreleased (branch `feat/logo-heart-flap`)

- **New logo: "Heart Flap".** A heart with a keyhole tucked into an envelope replaces the glossy keyhole heart: header and footer, favicons, app icons, Safari/Windows icons and the share image. The name is now set in Bricolage
  Grotesque as outlines. The kit and the usage guide are in `marketing/brand/redesign-2026-11/`; `marketing/brand/build_brand.py` builds the site's files from it.
- **The Christmas season opens on 25 November** (30 days ahead, until 25 December) instead of 11 December: the landing look, Lettie and the Christmas template. Halloween and Valentine keep their two weeks. An event in
  `config/saas.php` `seasons.events` may now give its own number of lead days.

## 3.13.0 (2026-10-29, branch `main-v2`)

- **`/invitations`: a page for invitations.** Weddings, debuts, christenings, baby showers and more: the hook, three steps, the invitation templates (each says which plan sends it), the plans and an FAQ that says plainly that guests cannot reply in the app. It is in the sitemap and linked from the main page.
- **`/demo?occasion=invitation`** opens any template as a sample invitation (addressed to "Our family and friends", made-up hosts, one tap to open, no question).
- **Invitation pages talk about an invitation, not a love letter.** "An invitation for…", "You are invited", "See you there" and the screen-reader announcements follow the page's occasion (`content.occasion`, `kit.invitation` / `kit.thing` in `site.js`). Love-letter pages are unchanged.
- **Marketing:** the invitation campaign kit in `marketing/invitation/` (plan, copy, brand review, cards, the video, Lettie's four invitation looks), and updates to the social and interactive kits.

## 3.11.2 (2026-10-22, branch `main-v2`)

- **sitemap.xml lists only indexable pages** (the landing page, Terms and Privacy). It used to list `/demo` and `/register`, which are noindex, an error in Google Search Console. `lastmod` is given only where it is true;
  the invented `priority` / `changefreq` are gone.
- **robots.txt** also keeps `/account`, `/email/`, `/forgot-password`, `/reset-password` and `/auth/` out, puts the `Sitemap:` line after a blank line, and blocks everything on any environment that is not production.
- robots.txt, sitemap.xml and the manifest no longer set a session cookie.

## 3.11.1 (2026-10-22, branch `main-v2`)

- **Fix: the Docker image build.** v3.11.0 did not build: Alpine had published a newer `musl` than the base image carries, so `apk add postgresql-dev` failed ("musl breaks musl-dev"). The Dockerfile now runs
  `apk upgrade` first. There is no other change from 3.11.0, whose notes follow (it was never deployed).

## 3.11.0 (2026-10-22, branch `main-v2`)

- **Profile for every account (users and administrators): `/account`.** Name, e-mail, phone number, postal address and a profile photo can all be changed, and a password changed (an account made with
  Google or Facebook can add one). Changing the e-mail asks for a 6-digit code sent to the new address first. The administrator's user screen shows the same details.
- **Billing page: `/account/billing`.** Running subscriptions (with Cancel), renewals waiting to be paid, the photo allowance and packs, the billing details receipts use, and the payment history.
- **E-mail confirmation by one-time code.** A manual sign-up is mailed a 6-digit code and enters it before using the dashboard. Codes live 15 minutes, allow 5 wrong tries, can be re-sent after a minute, and only a keyed hash
  is stored. Google/Facebook accounts are confirmed by the provider; accounts that exist already are marked confirmed by the migration. It is on when a real mailer is set (`EMAIL_VERIFICATION=auto|true|false`).
- **Forgot password, also by code:** `/forgot-password` mails a code, `/reset-password` takes it with the new password. It never says whether an account exists.
- **Mail through Resend SMTP** (`MAIL_*`, or the `EMAIL_*` names): `no-reply@loveofmylife.love`. The release workflow writes `MAIL_*` to the server from the `SAAS_MAIL_PASSWORD` secret (and optional `SAAS_MAIL_*`).
- **Profile photo dropzone:** drag a photo in or browse, see a preview, and the type and size (10 MB at most) are checked before anything uploads; the server checks them too, with a clear message.
- **Every form validates as you go:** sign up, sign in, forgot/reset password, the confirmation code, the profile, the password form, the admin user screen and "new page". Fields are checked when left and on submit,
  with messages in plain words; the server still checks everything. A code that is not 6 digits never uses up one of the 5 tries.
- **Show/hide password is an eye icon** on every password field, including the profile's.
- **First administrator on deploy:** the `ADMIN_EMAIL` / `ADMIN_PASSWORD` secrets are written to the server and `bin/ensure-admin.php` (run by the entrypoint) creates that administrator when no account has the e-mail.
  It never changes an existing account, so a password changed in the profile survives every deploy.
- **Uploads are filed per account, and the database keeps only the key.** Page photos go to `users/<user id>/photos/<random>.<ext>` and profile photos to `users/<user id>/avatar/...` in the bucket. `photos.path` /
  `users.avatar_path` hold the key; the address (the CDN's when `SPACES_CDN_URL` is set) is made from it when a page is drawn (`PhotoStorage::url()`), so a CDN change needs no data change. Photos uploaded before this keep
  working from their old key; imported photos keep their own URL.

## 3.10.0 (2026-10-22, branch `main-v2`)

- **Lettie is 3D, and she wears the season.** On the sign-in and sign-up pages the mascot is a live 3D character (`public/assets/lettie3d.js`, source in `resources/js/lettie3d.src.js`):
  she follows the pointer, blinks, talks while the letter types and hugs a heart when clicked. Her look follows the same windows as the site: default (rose seal), Halloween (witch hat),
  Christmas (Santa hat) and Valentine's (halo and wings). The flat Lettie stays as the fallback when WebGL is off.
- `Seasons::look()` picks the theme for the landing page and both auth pages (`?theme=` previews outside production, or with `THEME_PREVIEW=true`).
- **Marketing:** `marketing/make.sh lettie3d` renders 3D Lettie stickers for every look; `marketing/brand/build_clips.py` builds short vertical clips where her mouth follows the narration
  (`marketing/brand/halloween-clips.json` holds three Halloween clips). Both are described in `marketing/brand/LETTIE.md`.

## 3.9.0 (2026-10-21, branch `main-v2`)

- **Four looks for the landing page:** the default (midnight, wax red, gilt), Halloween (purple night, pumpkin), Christmas (pine night, berry red, gold) and Valentine's Day (burgundy night, rose).
  The look follows the season that is on (`App\Services\Seasons::theme`: Halloween 17 – 31 Oct, Christmas 11 – 25 Dec, Valentine's 31 Jan – 14 Feb) and goes back to the default after it.
  A look is only a set of colour tokens in `landing.css`. Outside production (or with `THEME_PREVIEW=true`), `/?theme=halloween|christmas|valentine|default` previews any of them, and
  `marketing/make.sh themes` photographs all four into `marketing/out/theme-preview/index.html`.
- **Each season has a backdrop, like the Halloween template's scene.** The landing hero and its closing section carry layered decoration that drifts and shifts with the pointer: Halloween (moon, bats, pumpkins, a ghost, candles), Christmas
  (moon, twinkling stars, a string of lights, snowfall, pines, presents) and Valentine's Day (a soft heart glow, hearts rising, petals, love letters). The Christmas and Valentine templates get the same kind of scene
  (moon, stars, snowfall, snowy hills, pines, presents; hearts, petals, love letters) behind the globe and the flower, so all three seasonal templates are as rich as the Halloween door.

## 3.8.0 (2026-10-21, branch `main-v2`)

- **Deleting is always soft.** Deleting a photo, a page or (as an administrator) an account only hides it: the row gets `deleted_at` and the file stays in storage. A deleted page's link
  stops working, its photos stop counting towards the account, a deleted account cannot sign in (it is told so once its password is right, also for Google and Facebook) and its pages
  and photos are hidden with it. Rows deleted together share one timestamp, so restoring an account or a page brings back exactly what went with it. Unpaid orders of a deleted account are
  cancelled, not erased; paid orders and the account-with-paid-orders rule are unchanged. An upload that loses a race for the last photo place is still undone for good (it was never shown).
- **Restoring and erasing:** `php bin/trash.php list`, `restore user|page|photo <id>`, and (only for a privacy request, only for something already deleted, with `--yes`) `erase user|page|photo <id>`,
  the only way anything is removed for good. The delete dialogs and the Privacy Policy (now version 1.2, section 7) say so. New column `deleted_at` on `users`, `pages` and `photos` (migration `2026_10_21_000018`).

## 3.7.0 (2026-10-21, branch `main-v2`)

- **The dashboard, editor, admin and sign-in follow the same look** (`public/assets/app.css`): a midnight top bar, vellum and paper surfaces, one red for actions, Bricolage Grotesque, pages as letters with varied corners.
- **The Create page button is now next to the name field**, in the first row of the dashboard form, so it is the first thing you reach; the optional occasion and template choice sits below it. The first-visit tour follows the new order.
- **Sign in and sign up:** the form is a sheet of paper on vellum beside the sample panel (now in the midnight and wax colours), a show/hide button on password fields, and the "at least 8 characters" hint ticks itself.

- **A new look for the landing page.** One idea: it is a letter that opens. A midnight page, paper for the words and one red (the wax seal) for every action; Bricolage
  Grotesque for what you read and press, Newsreader italic only where a letter speaks. The headline un-blurs once on load (the product's own moment), the sample letter in the
  hero is bigger and sits on stacked paper, a plain strip says what is true (no app, private, editable, free to start), the three steps are a numbered sequence beside a sticky
  heading, the 13 templates are a 3D ring plus an index you can filter, the plan finder is a sentence you finish ("I will add up to 12 photos, keep it online for good and want every
  templates"), the featured plan is inverted, the questions sit beside a sticky title, and the page closes on one button. Same content, plans, prices and behaviour; the scroll fades are gone.

## 3.6.0 (2026-10-21, branch `main-v2`)

- **UTM tracking and a Traffic page for administrators.** Links with `utm_source`, `utm_medium`, `utm_campaign` and `utm_content` are recorded when someone visits the
  landing page, the demo, sign-in or sign-up (or, without tags, the website that sent them); the first campaign is kept for 30 days and saved on the account when they sign up.
  **Admin → Traffic** shows visitors, sign-ups, customers and revenue by source, campaign and ad or post, for 7, 30 or 90 days. No IP address or device details are stored; bots and the pages people
  make for each other are not counted. New tables and columns: `visits`, `users.utm_*` (migration `2026_10_21_000017`). The Privacy Policy (section 6, now version 1.1) describes the two first-party cookies.
- Marketing: the Halloween captions use tagged links (`marketing/social/utm.py`, `marketing/make.sh links`), plus a step-by-step ads guide, a campaign plan, a brand review, an SEO audit, e-mail sequences and a blog draft.

## 3.5.0 (2026-10-21, branch `main-v2`)

- **The seasonal templates appear two weeks before their day.** Halloween (31 Oct), Christmas (25 Dec) and Valentine (14 Feb) are shown on the landing page
  (grid, theater, hero chips), offered in the design picker and can be newly chosen only from 14 days before until the day itself (`App\Services\Seasons`,
  `config/saas.php` `seasons`). Outside that window they are hidden and cannot be picked ("Christmas opens on 11 December"). A page that already uses one keeps it,
  can save it again and keeps working, and the `/demo?layout=` links still open. `SEASONS_ALWAYS=true` shows them all year (for testing).
- Plan blurbs say "every template" instead of a number, since the count changes with the season.
- The sample card on the landing page's phone stays inside the phone.

## 3.4.0 (2026-10-21, branch `main-v2`)

- **Three seasonal templates:** Halloween (knock three times on a haunted door), Christmas (shake a snow globe until the tree lights up) and Valentine
  (loves me, loves me not: pluck the petals). Each is a module like the others (13 templates now; Sweetheart and Forever include them, Sweet is unchanged),
  with a design for every occasion.
- **They wear their own season, from the lock screen on.** Each has its own colours (new themes `halloween`, `christmas`, `valentine`, always used by that
  template and not offered in the colour picker), the lock screen shows the season's emoji instead of the heart, and the floating and bursting emoji are the
  season's. The lock screen card and the scenes are in 3D: they lean towards the pointer, with layers of depth (petals that cup and fly out, a tilting snow
  globe, a door that turns, a moon and bats at different distances). Visitors who prefer reduced motion get the flat version.
- **The landing page is interactive.** The sample phone is real: type a name, pick Everyday, Valentine's, Halloween or Christmas (the season that is on is
  chosen for you), unlock it and the letter is typed out, with emoji drifting and trailing the pointer. The templates can be filtered (slideshows, little games,
  seasonal), this season's comes first with an "In season now" badge, and "Try it" opens the live template in a dialog with theme chips, previous and next.
  A three-question plan finder highlights the plan that fits, and sections reveal as you scroll.
- **A template theater on the landing page:** all 13 templates on a 3D ring you drag, step through with the arrow keys, buttons or dots (it turns by itself
  until you touch it), and "Try it live" opens the real template.
- **The dashboard and editor have depth.** Page cards, template and design cards, the photos box and the plan cards lean towards the pointer with a light
  that follows it; choosing a template makes it lift and settle; grids flip up one after another; and the live preview sits in a phone that turns in 3D
  with the pointer. Pointer devices only: phones and visitors who prefer reduced motion get the flat page.

## 3.3.0 (2026-10-21, branch `main-v2`)

- **The plan you pick on the pricing section follows you.** "Start with Sweet" now goes to `/register?plan=sweet` (or `/dashboard?plan=sweet` when already
  signed in). The choice is kept through sign-up or sign-in, including Google and Facebook, and saved with the account (`users.intended_plan`, migration
  `2026_10_21_000016`). Only plans that can be bought are kept.
- **Only the templates of that plan are shown.** With Sweet chosen, the dashboard's occasion templates (5 of 10 per occasion) and a draft page's Design picker
  (5 of 10 layouts) list just what Sweet includes, with a "Show all" link. Plans with every template, accounts that chose none, and pages that are already
  live behave as before.

## 3.2.0 (2026-10-21, branch `main-v2`)

- **First-visit tour.** A new account sees a six-step popover tour on its dashboard (welcome, who the page is for, occasions, creating the page, photos and
  plans, done), with spotlight, Back / Next / End tour, arrow keys and Esc. Finishing or skipping it is remembered (`users.tour_seen_at`), so it shows once;
  accounts that exist already are marked as having seen it. New migration `2026_10_21_000014_add_tour_seen_at_to_users`.
- **The page editor has its own tour**, shown the first time an account opens an editor: the tabs, letter, photos (a plan first), song, lock question, design,
  the live preview, sharing and the plan, ten steps. Remembered separately (`users.editor_tour_seen_at`, migration `2026_10_21_000015`); a step whose target is
  not on screen (the preview on a phone) is shown centred.

## 3.1.1 (2026-10-21, branch `main-v2`)

- The landing page header is transparent again (no added colour), stays at the top while scrolling, and takes the hero's dark gradient (`--night` to `--night-2`) as its background once a light section is under it.

## 3.1.0 (2026-10-20, branch `main-v2`)

- **Photos need a plan first.** An account with no live plan (and no photo packs bought earlier) can no longer upload photos: the server refuses
  the upload before it reaches storage (`subscription_required`), and the editor opens a "Subscribe first" dialog instead of the file picker.
  The free preview's photos are gone; the letter, song and design stay free to build.
- "Add photos" shows how many photos are left; a selection larger than that uploads only the first ones that fit.
- The landing page header stays at the top while scrolling.

## 3.0.2 (2026-10-20, branch `main-v2`)

- **Sign in with Facebook is ready to switch on:** set `FACEBOOK_APP_ID` and `FACEBOOK_APP_SECRET` in the server's `.env.production` (placeholders added to
  the example) and register `https://loveofmylife.love/auth/facebook/callback` at Meta; Google works the same way with `/auth/google/callback`.
- The Privacy Policy's rights section has an anchor (`/privacy#rights`) for Meta's data-deletion instructions URL.

## 3.0.1 (2026-10-20, branch `main-v2`)

- **Docker image has the PostgreSQL and MySQL drivers** (`pdo_pgsql`, `pdo_mysql`). The first deploy of 3.0.0 crashed with "could not find driver" when `DB_CONNECTION` was not `sqlite`.

## 3.0.0 (2026-10-20, branch `main-v2`)

The single page becomes a product: anyone can sign up, make love pages and publish them.

- **Occasion templates.** A new page can start from one of 40 ready-made templates: ten each for Anniversary, Wedding,
  Boyfriend / Girlfriend and Birthday. A template fills in the letter, the lock-screen heading and question, and a
  layout and colour theme that suit it; all of it stays editable. Choosing none keeps the old starter letter.
- **Occasion designs.** The Design tab has an occasion (Plain, Anniversary, Wedding, Boyfriend / Girlfriend, Birthday); each
  occasion offers the ten templates as ten designs of its own (typeface plus two ornaments placed differently per
  template, `public/assets/occasions.css`). New column `pages.occasion`; plans still decide by template, so they are unchanged.
- **Seeders.** `php naluz db:seed` makes the administrator (`ADMIN_EMAIL` / `ADMIN_PASSWORD`; the password is required outside
  local environments) and, outside production, the demo account `demo@lovable.local` / `demo1234` with a page per occasion.
- **Sign in with Google or Facebook.** One flow for sign-in and sign-up, server-side OAuth (no provider scripts), `state`
  checked and used once, PKCE for Google. A provider account is identified by its own id; a new one makes an account only
  with an address the provider vouches for. Never linked to an existing account by e-mail (accounts made by password are
  not e-mail verified, so linking would allow a pre-hijack), never into an administrator, and the account gets an unusable
  password. New: `users.login_type`, `social_accounts`, `config/social.php`, `GOOGLE_*` / `FACEBOOK_*` in `.env`.
- **Admin dashboard** at `/admin` (administrators only, anyone else gets a 404): users, new users, subscribers (accounts with
  a live paid page), pages by status and plan, revenue, a 30-day sign-up chart, how people sign up; and `/admin/users` with
  search, filters (sign-up method, subscribers, administrators) and paging. Read-only.
- **Payments, prepared for PayMongo and Xendit.** `PAYMENTS_DRIVER=paymongo|xendit` opens a hosted checkout per order and
  the provider's webhook (`/api/webhooks/paymongo`, `/api/webhooks/xendit`, signature/token checked, amount and checkout id
  matched, idempotent) marks it paid; expired Xendit invoices cancel the order. A pending order keeps its checkout
  (`orders.checkout_url`). `/admin/payments` lists every order with totals, search and filters. Manual and fake drivers unchanged.
- **Managing users (admin).** Each row of `/admin/users` has icons for Edit, Deactivate / Reactivate, Suspend and Delete (a
  dialog; without script they open the user's edit page, which has the same actions). Deactivated and suspended accounts
  cannot sign in (password or Google/Facebook) and are signed out on their next request; a suspension can carry a reason shown
  to them. Not on yourself, and not a status change on another administrator. Delete removes the account, pages, photos and
  files, and is refused for accounts with paid orders. New: `users.status`, `status_reason`, `status_changed_at`.
- **GCash, PayMaya, Credit card and Mastercard, with subscriptions.** PayMongo is the default (`PAYMENTS_DRIVER=auto`). The
  order page lists the four ways to pay and opens the chosen one's form beneath it. GCash and PayMaya take the mobile number
  and offer Subscribe (default) or One-time; a card always subscribes (a card number goes from the browser straight to
  PayMongo and never reaches this server). Cards and PayMaya subscriptions are charged automatically by PayMongo
  (`PAYMONGO_SUBSCRIPTIONS=true` once PayMongo enables them); GCash cannot be charged again by itself, so its subscription
  asks the customer to approve each renewal. The dashboard lists every subscription with an Unsubscribe button. New:
  `payment_attempts`, `subscriptions`, `provider_refs`, `orders.method/billing/subscription_id`, `PAYMONGO_PUBLIC_KEY`.
- **Payment data is encrypted in the database.** The provider's payment, subscription, invoice and customer ids and the
  approval pages are sealed with APP_KEY (authenticated XChaCha20-Poly1305) and read back decrypted by the models; provider ids
  keep a keyed blind index so webhooks can still find a payment and an id stays unique. `bin/reseal-payments.php` re-seals
  after a key rotation (`APP_PREVIOUS_KEYS`); a migration seals what was already stored. Card and phone numbers are never stored.
- **Photos can be bought again, paid like a plan.** "Need more photos? 12 for ₱100" is back on the photos box (dashboard and page),
  now sending the customer to the same order page as a plan: GCash, PayMaya or card, one-time. Beside it, an *Upgrade plan* button
  appears when a higher plan is on sale.
- **Invitation occasion.** A fifth occasion with ten invitations (wedding, debut, baptism, baby shower, engagement party, save the
  date, wedding program, gender reveal, class reunion, graduation): starter letters with [blanks] to fill in, ten designs, and
  a formal look (small caps headings, ornaments).
- **"Current" plan.** The Plan section now marks the plan a page is on (once its payment went through) with a *Current* tag and when
  it is online until, or *Expired* when it has run out; a plan above it is offered as an upgrade, and Forever shows as current.
- **Layout fixes.** Plan price buttons and the "Add photos" tile are centred, the photo count no longer wraps, the landing plans no
  longer overflow at tablet width, and a hidden header cell no longer made the admin users page scroll sideways on phones, and on a phone the page editor's cards no longer stretch wider than the screen (which pushed the *Buy photos* button off the edge).
- **Logo and icons, ready for search engines.** A new mark (a heart with a keyhole: the question that opens a page) and logo (`/logo.svg`,
  `/logo-dark.svg`, `/logo-mark.svg`, with the name drawn as outlines, so no font is needed), `favicon.ico` (16/32/48), `favicon.svg`,
  PNG favicons, a 180 px Apple icon, rounded and *maskable* 192/512 app icons, a Safari pinned-tab icon, a Windows tile, and a new
  1200x630 link-preview image. Every page links the icons (with a version so browsers fetch the new ones), the manifest lists them
  with the right `purpose`, and the landing page carries schema.org `Organization` (with the logo) and `WebSite` data plus fuller
  Open Graph and Twitter tags. All of it is built by `python3 marketing/brand/build_brand.py` (needs `fonttools` and `pillow`).
- **Terms and Conditions and Privacy Policy.** Public, indexable pages at `/terms` and `/privacy` (text in `resources/views/legal/`), linked from
  the footer and the sign-up form, listed in the sitemap, written for this service (private pages with a lock, plans and renewals, GCash/Maya/card
  through PayMongo/Xendit, Google/Facebook sign-in, Google Analytics, cloud storage, ages 16+ with a parent under 18) under the Data Privacy Act. The
  operator and contact come from `LEGAL_OPERATOR_NAME`, `LEGAL_ADDRESS`, `LEGAL_CONTACT_EMAIL`, `LEGAL_DPO_NAME`. `docs/legal/` has the risk
  assessment, a review of the Terms and ready reply templates. Also a 1024 px store icon at `marketing/brand/app-icon-1024.png`.
- **Own addresses are behind a feature flag, off for now.** `SUBDOMAINS_ENABLED` (`config/saas.php` → `features.subdomains`, default
  false). While it is off the Sweetheart and Forever plans keep their `subdomain` entitlement but nothing sells, shows, claims or
  serves an address: the landing page lists none, the dashboard's "Dedicated address" section and the FAQ entry are hidden, the
  subdomain routes answer 404 and `<name>.<domain>` is a 404. Turning it on later needs no migration (DEPLOY.md, "Own addresses").
- **Deployment renamed to `loveofmylife`.** The product is `https://loveofmylife.love`; the stack, image (`taliffsss/loveofmylife`),
  Traefik routers and docs no longer name the original site, and the wildcard routers are comments until the flag is on. A release of
  branch `main-v2` uses the `SAAS_DOCKER_IMAGE` and `SAAS_DEPLOY_PATH` variables (release workflow, DEPLOY.md).
- **Google Analytics.** The Google tag (`G-M62J7X95ED`, `GA_MEASUREMENT_ID`) is on the landing page, sign-in, sign-up and dashboard, only in
  production unless you set the variable. It is never on a page someone made for their loved one or in the admin area, its start-up is
  `/assets/analytics.js` (the CSP has no inline scripts), and the CSP allows Google's hosts only while analytics is on.
- **Accounts and dashboard.** Sign up and sign in (e-mail + password, Argon2id, rate limited). Each account lists its
  pages and edits every part of one: who it is for and the letter, photos (uploaded from the phone, resized in the
  browser, reordered and deleted), a YouTube song, the lock screen (on/off, small heading, question, answer), the design
  with a live preview, sharing (link, printable QR code) and the plan. Someone else's page always answers 404.
- **10 templates and 4 colour themes**, any template with any theme; switch any time, the dashboard previews a choice
  before it is saved:
  - slideshows: Classic (the 2.x look), Cinematic (full-screen photos, the letter floats over them like subtitles) and
    Polaroid (an instant-photo frame next to a handwritten letter);
  - interactive: Envelope (break the heart seal; the letter slides out with the photos tucked in), Scratch card (scratch
    the foil off the first photo), Storybook (turn the pages of a book: a photo and a part of the letter each), Memory
    game (find the pairs of photos to open the letter), Timeline (chapters that appear as you scroll), Gift box (untie the
    present, flick through the photos) and Starry sky (stars in a heart, each holding a photo and a line);
  - colours Rose, Midnight, Sunset and Blush (light).
  Each template is a module: an entry in `App\Services\Designs`, its own `public/assets/templates/<key>.css` and `.js`
  (registered as `window.LoveTemplates.<key>`) and its markup in `resources/views/site/templates/`; only the page's own
  template is loaded. Themes are blocks of CSS variables in `public/assets/themes.css`, which is all a template uses for
  colour. Every interaction has a keyboard way (and a way to skip a game), respects reduced motion, and the content still
  arrives only after the answer. If a template's script fails, the page opens on the plain letter and photos.
  With reduced motion turned on, the zoom out of the lock screen's blur takes 0.4 s instead of 2.8 s, so the page can be
  used as soon as it opens.
- **Private by design.** The answer is checked on the server (normalised and hashed like a password; case and spaces
  don't matter) and the photos and letter are only sent after it, so the page's HTML and script contain neither. Guessing
  is limited to 10 tries a minute. Pages are `noindex` unless marked searchable. 2.x kept the answer in `app.js`.
- **Plans** (`config/saas.php`, reasoning in `marketing/PRICING.md`), monthly, yearly or once, from ₱200 a month; a year
  costs twelve months (no yearly discount):
  - a free draft only its owner can preview, with every template to try;
  - **Sweet**, ₱200 a month or ₱2,400 a year: 12 photos, 5 templates (Classic, Cinematic, Polaroid, Envelope,
    Timeline);
  - **Sweetheart**, ₱350 a month or ₱4,200 a year: 40 photos, all 10 templates, its own address;
  - **Forever**, ₱4,999 once: never expires, 60 photos, everything.

  Renewing adds a calendar month or year to the time left, and a monthly page can renew for a year. A late payment for
  a lower plan never downgrades a page. Payment activation happens exactly once (a conditional update), whatever
  confirms it. A live page shows only its plan's templates; the owner can still preview the others. Orders record their
  period (`orders.period`); a migration renames the first plans of 3.0 development (Basic, Plus) to Sweet and
  Sweetheart.
- **Photos belong to the account** (`App\Services\PhotoAllowance`). Every photo on every page counts, and deleting one,
  or its page, frees its place. The allowance is the photos of the plans of the account's live pages, added up (6 from
  the free preview while none is live), plus photo packs: **12 more photos for ₱100**, 1 to 10 packs an order, paid
  once, kept for good, shared by all pages (an order with plan `photos`; `orders.photos` says how many it adds). A plan
  that ends stops counting: nothing is deleted or hidden, but no photo can be added until the account fits again. The
  server checks the allowance before storing an upload and again after saving it, so two uploads at once can't go past
  it. The dashboard and the editor show used, of, left, where the allowance comes from, and offer packs when it runs low.
- **Photos up to 10 MB each** (`saas.max_upload_bytes`), with a clear message ("This photo is 14.2 MB. Photos can be up
  to 10 MB each.") from the browser before uploading and from the server, including files PHP itself refused. The
  browser shrinks photos to 2,200 px on the long side, keeping their proportions and the way the camera held them,
  with high-quality resampling, JPEG quality 0.9, white instead of black behind transparent parts, and no location or
  other camera data. Every template shows them with `object-fit` (cover or contain): checked in all 10 templates at
  phone and desktop width with panoramas, tall screenshots, tiny and rotated photos.
- **Deleted photos leave storage.** A photo's file is deleted after its row, through a trash table written in the same
  transaction (`storage_trash`), so a delete that fails or is cut short is retried by `php bin/empty-trash.php` instead
  of leaving a file behind. A file another photo still uses is kept. A file whose photo could not be saved is deleted
  again. Photo packs bought from a deleted page stay on the account.
- **Dedicated addresses.** A Sweetheart or Forever page can claim `<name>.<SAAS_DOMAIN>` (3–30 lowercase letters, digits or dashes; reserved
  names refused; one page per name). It works as soon as it is saved: `ResolveSiteHost` maps the host to the page before
  routing, and only the page itself is reachable on that host. The product runs at `love.markanthonynaluz.com`: the
  stack file routes it and `*.love.markanthonynaluz.com` to the app on a wildcard certificate (Traefik DNS challenge with
  DigitalOcean); the two DNS records and the resolver are set up once (DEPLOY.md).
- **Payments.** Choosing a plan or a photo pack creates an order with a reference; with `PAYMENTS_DRIVER=none` the
  customer sees how to pay (GCash/Maya) and an admin activates it with `php bin/grant-plan.php <reference>` (or
  `--email=<e-mail> --packs=<n>` for packs paid without an order). `PAYMENTS_DRIVER=fake` is a test
  checkout and refuses to run in production. Online checkout (PayMongo) is next.
- **The original site** moves in with `php bin/import-legacy.php`: a Forever page owned by your account, on its old
  domain, with the same letter, song, photos and answer.
- Landing page with the templates, prices and FAQ, and a `/demo` anyone can open in every template and theme.
- Database: SQLite in the storage volume (migrations run at container start; `RUN_MIGRATIONS=false` to skip);
  `php bin/backup-db.php` takes a consistent copy.
- Removed: the in-page upload/song/message dialogs and their upload key (`UPLOAD_KEY`), `POST /upload|/song|/letter`,
  `GET /api/photos`, and the 2.x image sitemap.
- Hardening found in review before release:
  - the rate limiter counts `/unlock`, `/unlock/` and `/%75nlock` as one path (they reach the same route), so guessing
    can't dodge the limit by respelling the URL;
  - nginx takes the visitor's address from Traefik's `X-Forwarded-For`, so limits are per visitor instead of one counter
    shared by everyone (one person could otherwise lock all sign-ins);
  - Argon2id uses 19 MiB per hash instead of PHP's 64 MiB default and the container gets 512M, so parallel sign-ins can't
    exhaust it;
  - when a plan starts, pending orders it made pointless (a cheaper plan, anything after Forever) are cancelled;
  - the QR code opens the permanent `/p/` link (a released subdomain could later belong to someone else) and lives at
    `/qr` (nginx serves `*.svg` itself);
  - the fake checkout only runs with `APP_ENV` local/testing/development/staging;
  - the lock-screen answer is never flashed back into the session after a failed save;
  - `/api/ping` answers on page hosts too, so the release check still passes on the original domain after the import.
- Tests no longer read Spaces settings from a developer's `.env` (the 2.3.2 suite failed locally when `SPACES_FOLDER`
  was set); every test gets an in-memory disk.

## 2.3.2

- Lighter carousel, so it no longer stalls or goes black while it plays. Photos are shown as they are: the blurred copy that sat behind every photo (a second image per slide with a 34px blur, so each photo was downloaded, decoded and blurred twice) is gone, and the blur now belongs to the password screen only. The soft fade between photos and the slow zoom stay. Slides that are not on screen are no longer rendered at all (`visibility: hidden`), only the playing photo gets its own compositing layer, and the glow over the photo uses plain transparency instead of a blend mode, which made the browser re-mix the photo underneath on every frame.

## 2.3.1

- Fix for the carousel going black: a slide used to fade in when its timer fired even if its photo had not finished loading (a big photo on a slow connection, a photo that is gone, or one the browser had dropped from memory while hidden), so the screen stayed black until the photo arrived. Now the next two photos are prepared while the current one is shown, a slide only fades in once its photo is loaded and decoded, and a photo that is still not ready after 6 seconds, or that fails to load, is skipped (the next one plays; it comes back on the next round). Measured in a browser with photo 2 delayed 25 seconds and with photo 2 answering 404: the old script showed it (black), the new one goes straight to photo 3.

## 2.3.0

- `bin/migrate-photos.php` copies the 14 photos of `public/photos` to Spaces (public-read, key `<folder>/legacy-NN.jpg`) and lists them in `storage/app/carousel.json`, so they are served from Spaces and render exactly like uploaded photos. Run it once on the server (`--dry-run` shows what it would do); running it again skips photos already migrated. The carousel hides a `public/photos` file once its copy is listed, so nothing shows twice, and the order stays: new uploads first (newest on top), then the migrated photos in filename order.

## 2.2.2

- The first photo is now the first thing seen after the password. The slideshow used to start its 8-second timer when the page loaded, behind the blurred password screen, so by the time `yam` was typed it had moved on (after 20 seconds it was on photo 3 and then 4, and photo 1 was never shown). Now the first photo waits, still, behind the blur; when the blur starts to clear its slow zoom is replayed from the beginning and the timer starts, delayed by the 2.8 seconds the blur takes, so photo 1 stays fully clear for the full 8 seconds before the carousel moves on. The same applies to the reload after a saved change.

## 2.2.1

- **Root cause of the outage found and fixed.** The framework's `throttle` middleware reads a rate-limit counter back from the file cache without checking whether its window has ended, so the count only ever grows. With `storage/` in a persistent volume, the counters of `/api/ping` (probed every 30 seconds by the Docker and the Traefik health checks) passed 60 and the probe was answered with HTTP 429 for good: Swarm stopped the "unhealthy" container, and later Traefik answered 503. The app now uses its own limiter (`App\Http\Middleware\RateLimit`, registered as `throttle`) whose counter starts again every window, and `/api/ping` is never rate-limited. Counter files left on a server by the old limiter are ignored once their window has ended, so nothing has to be cleaned up by hand.
- All health checks are removed, as requested: Docker's (since 2.2.0) and now Traefik's labels in `deploy/docker-stack.yml`. The release workflow still requests the live site after every deploy.
- Tests reproduce the failure (a counter file whose window ended long ago, a health probe every 30 seconds for two hours) and guard that no health check comes back.

## 2.2.0

- The message form has a second required field, **Name**, shown in the panel as "A letter for …" (it starts filled with the current name). The name is saved with the message in `storage/app/letter.json`, and the backup file of the replaced message says who that letter was for. Saving only a new name (same message) counts as a change and backs up the old letter too. A letter saved before names existed keeps the default name from `config/site.php`.

- Fix for the production outage after 2.0.2 / 2.1.0: on the Swarm server the Docker `HEALTHCHECK` marked a working container unhealthy and Swarm stopped it (SIGQUIT, task "Complete"), leaving `jinelin_web` at 0/1 replicas. The image no longer has a Docker health check and `deploy/docker-stack.yml` keeps `healthcheck: disable: true`, so a normal deploy can no longer switch it back on. Traefik still health-checks `/api/ping`.
- The release workflow now requests the live site (`/api/ping` and `/` over HTTPS, `SITE_URL` variable) after every deploy, so a green deploy means the site really answers.
- nginx writes its access and error logs to the container log (`docker service logs jinelin_web`).
- Tests guard the above (no `HEALTHCHECK`, health check disabled in the stack, image name matches the release, live-site check present).

## 2.1.0

- New photos go to the very beginning of the carousel: uploaded photos come first, the newest upload on top, followed by the photos in `public/photos`. A batch picked together keeps the order it was picked in. The sitemap, the structured data, the first-photo preload and `GET /api/photos` follow the same order. `storage/app/carousel.json` still lists uploads oldest first.
- After a photo upload, a song change or a message change succeeds, the page reloads to show the saved state and skips the password screen for that one reload, so "yam" is not typed twice. The hint is a one-shot flag in the tab's session storage that expires after 30 seconds; a normal visit, a later refresh or a failed save still asks for the password. If the browser blocks autoplay after the reload, the music button shows the real state and one tap plays the song.

## 2.0.2

- The upload key defaults to `jinelin basela` when `UPLOAD_KEY` is missing or empty, and quotes or a carriage return around the configured key are ignored (Docker's `env_file` keeps quotes literally, so `UPLOAD_KEY="jinelin basela"` used to be rejected).
- SEO: image sitemap, `robots.txt` that hides the action endpoints, richer structured data (`WebSite`, `WebPage`, `Person`, `ImageGallery`), `hreflang`, web manifest, PNG icons and Apple touch icon, first-photo preload, descriptive alt text and `noindex` headers on the JSON endpoints.

## 2.0.1

- The Docker image is `taliffsss/jinelin-basela` everywhere (stack file, release workflow, docs, local compose); the stack deploys exactly the image the release pushed.
- The deploy step now waits until the service runs the new image and fails if it never does or the update rolls back.

## 2.0.0

Rebuilt on the NaluzPHP framework (PHP) to be deployed on your own server. The design is unchanged.

- Server-side photo upload (`POST /upload`) to DigitalOcean Spaces (signed with AWS Signature V4, no SDK), with the file type checked from its bytes, CSRF protection, rate limiting and an `UPLOAD_KEY`.
- Every uploaded photo URL is stored in `storage/app/carousel.json`; the carousel reads it, and `GET /api/photos` returns it.
- Change the song from the page: paste a YouTube link (watch, youtu.be, embed, shorts or music links); it is validated, saved to `storage/app/song.json` and becomes the default.
- Change the message from the page: the old message is uploaded to Spaces as a private text file first, then the new one is saved to `storage/app/letter.json` and shown.
- Docker image (nginx + PHP-FPM + Supervisor), a Swarm stack file with Traefik labels for `jinelin-basela.markanthonynaluz.com` (same pattern as hris-api), and a tag-driven release pipeline (same as dink): CI + Docker smoke test, image push, GitHub Release, optional approved deploy.
- The GitHub token, the upload workflow, the GitHub Pages deploy and the Astro/Node build are removed.
- Added `DEPLOY.md`, an nginx example, a PHP CI workflow and tests.

## 1.2.0

- Upload photos to DigitalOcean Spaces: use the upload button in the slideshow, or drop images in `uploads/` and push to `main` (or run the "Upload photos to Spaces" workflow).
- Uploaded photo URLs are stored in `src/data/carousel.json` and shown in the carousel after the local photos.
- The site redeploys automatically after an upload.

## 1.0.0

First release.

- Password-protected photo slideshow ("What is your endearment?") built with Astro.
- The carousel plays heavily blurred behind a frosted modal; the correct password lifts the modal, clears the blur, and starts the music.
- Slow cross-fading, drifting photo transitions, floating hearts, a progress line and a photo counter.
- Right-hand panel with a letter that rises in from the bottom and scrolls slowly (stacked under the photos on phones).
- Background music streamed through YouTube's official embed, with a "Now playing" title and a ♪ pause button.
- SEO: title, description, canonical URL, Open Graph and Twitter tags, JSON-LD, sitemap, and a share-preview image.
- Mobile friendly, with reduced-motion support.
- Deployed to GitHub Pages from `main` by GitHub Actions.
