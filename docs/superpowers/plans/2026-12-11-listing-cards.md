# Listing Cards Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A Teme plugin, `krafty-sprouts/listing-cards`, whose article card shows a wordpress.org, App Store or Google Play listing (icon, name, developer, rating, price, store button). The data comes from a library the plugin fetches and refreshes in the background.

**Architecture:** One `Source` class per catalog turns a store link into an ID (no network) and fetches a `Fetched` value (in jobs only). Listings live in the plugin's own table. `ContentPublished` queues a job that reads the published body, finds the plugin's cards, and adds their links to the library. The card's `render()` draws only from stored rows. An admin area lists, adds and refreshes listings.

**Tech Stack:** PHP 8.4, `teme/contracts` (Teme ≥ 1.21), Laravel query builder on the plugin's own tables (one class), PostgreSQL, Pest (unit tests in the package, kit tests in a Teme checkout).

**Spec:** `docs/superpowers/specs/2026-12-11-listing-cards-design.md` (approved 2026-12-11).

## Global Constraints

- Package `krafty-sprouts/listing-cards`, namespace `KraftySprouts\ListingCards\`, plugin code `listing-cards`, tables prefixed `listing_cards_`.
- Code only against `Teme\Contracts\…`. The one class that touches Laravel is `src/Store/Db.php`, on this plugin's tables only. No other Composer libraries at runtime.
- `requires.teme`: `^1.21` (article placement of plugin cards. The highest Since among the contracts used is 1.11.0, so 1.21 is the floor).
- `render()` never calls the network or queues anything. It reads stored rows only (100 ms budget).
- The article stores only the pasted link. Store data never goes into the document. No `content.write`.
- Tests never reach the network: unit tests use `tests/Support/FakeHttp.php`, kit tests use the kit's `outbound()`.
- **Never run tests inside balafama** (`C:\Users\kings\Herd\balafama`). Kit tests run in a separate Teme checkout at v1.21 or later, with its own database (Task 0).
- Every PHP file opens with the short header (purpose, `@package KraftySprouts\ListingCards`, `@since 0.1.0`), before `declare(strict_types=1)`. Every class has a 1–3 sentence docblock. Strings people read go through `__()`.
- Commit after every task, Conventional Commits, in `plugins/listing-cards` only, ending with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- A Teme bug or gap found while building goes to `temecms/teme` per `workshop/AGENTS.md` and into `FINDINGS.md`. It is never worked around.

## Review Focus

1. **A link with extra bits**: `https://wordpress.org/plugins/akismet/#reviews`, `http://` instead of `https://`, a missing trailing slash, `WordPress.org` in capitals, `?utm_source=x`. All of these parse to the same listing (`wordpress-plugin`, `akismet`). Pinned in Task 2.
2. **The same listing in two articles, or twice in one.** One library row, and `uses` has one row per (listing, item). Pinned in Task 6.
3. **A wordpress.org answer with missing fields** (no icons, `rating` 0, `num_ratings` 0, no screenshots). The card draws without the missing parts and never shows "0.0 ★ (0)". Pinned in Tasks 3 and 4.
4. **Markup in store data**: a plugin named `<script>alert(1)</script>` and HTML in `short_description`. The card escapes everything, and `summary` is stripped to plain text at fetch. Pinned in Tasks 3 and 4.
5. **An article republished with a card removed.** Its `uses` row goes, and the listing's "Used in" drops. Pinned in Task 6.

---

## Task 0: A Teme checkout for kit tests (the person decides)

Kit tests need Teme ≥ 1.21 on PostgreSQL, in a database that isn't balafama's. `C:\Users\kings\Herd\postlinkly-teme` is at v1.1.0, too old. **Ask the person** before creating anything. The proposal:

- [ ] **Step 1:** Ask: "May I clone temecms/teme to `C:\Users\kings\Herd\teme-dev` at tag v1.23.0, with its own database `listing_cards_test`, for the plugin's kit tests?"
- [ ] **Step 2 (after a yes):** `git clone https://github.com/temecms/teme C:\Users\kings\Herd\teme-dev`, `git -C C:\Users\kings\Herd\teme-dev checkout v1.23.0`, `composer install`. Create the UTF-8 database as `workshop/AGENTS.md` says (`CREATE DATABASE listing_cards_test ENCODING 'UTF8' TEMPLATE template0 LC_COLLATE 'C' LC_CTYPE 'C';` as `root`). Set `.env` `DB_DATABASE=listing_cards_test`.
- [ ] **Step 3:** Check: `php artisan config:show database.connections.pgsql.database` in teme-dev prints `listing_cards_test`.

Until Task 0 is done, build the unit-tested tasks (1–4) and stop before Task 5.

## File structure

```
listing-cards/
  composer.json  phpunit.xml  teme-plugin.json  README.md  CHANGELOG.md  AGENTS.md
  database/migrations/2026_12_11_000000_create_listing_cards_tables.php
  dist/listing.css                      ← hand-written, shipped as is (no build step)
  src/
    ListingCards.php                    ← plugin class: Plugin, HasCards, PluginHasJobs, HasPluginArea
    Config.php                          ← reads settings: country, language, newTab
    Sources/
      Source.php  Fetched.php  Parsed.php  Gone.php  FetchFailed.php
      Sources.php                       ← registry: parse(link) → ?Parsed, get(key) → Source
      WordPressPlugin.php  WordPressTheme.php  WordPressOrg.php (shared fetch helpers)
    Store/
      Db.php                            ← the only Laravel touch point
      Listing.php                       ← row value
      FindsListing.php                  ← interface, so render() is unit-testable
      Listings.php                      ← implements FindsListing; writes and pages rows
      Uses.php
    Card/
      ListingCard.php                   ← PluginCard
      CardMarkup.php                    ← pure: (Listing|null, Parsed, values, Source, Config) → HTML
    Body/CardLinks.php                  ← walk a Tiptap document → list<string> links
    Jobs/SyncItem.php  ForgetItem.php  FetchListing.php  RefreshListings.php
    Admin/ListingsArea.php              ← PluginArea, HasRowById
  tests/
    Pest.php  Support/FakeHttp.php  Support/MemoryListings.php
    Fixtures/wp-plugin-akismet.json  wp-theme-astra.json  wp-plugin-sparse.json
    Unit/…  Kit/…
```

---

### Task 1: Package skeleton that Teme accepts

**Files:**
- Create: `composer.json`, `phpunit.xml`, `tests/Pest.php`, `teme-plugin.json`, `src/ListingCards.php`, `src/Card/ListingCard.php` (render returns `''` for now), `README.md`, `CHANGELOG.md` (`## 0.1.0 — unreleased`), `AGENTS.md` (copy Sharely's "Run the tests" and "Rules" sections, adapted)
- Test: `tests/Unit/ManifestTest.php`

**Interfaces:**
- Produces: `final class ListingCards implements Plugin, HasCards` with `__construct(…doors…)`, `register(Hooks $hooks): void`, `cards(): array{listing: ListingCard}`. Later tasks add `PluginHasJobs`, `HasPluginArea` and constructor doors.
- Card key on the page: `listing-cards:listing`.

- [ ] **Step 1: Write the failing test** `tests/Unit/ManifestTest.php`:
  - `it('declares one article card named listing')`: decode `teme-plugin.json`. Expect `name` = `krafty-sprouts/listing-cards`, `code` = `listing-cards`, `requires.teme` = `^1.21`, `contributes.cards[0].id` = `listing`, `places` = `['articles']`, and field keys = `['link','style','button']`. `link` is `{type:text, required:true, maxLength:500}`. `style` is a select with `compact` (default) and `full`. `button` is text with `maxLength` 30.
  - `it('answers a card for each declared id')`: the keys of `(new ListingCards(...fakes))->cards()` equal the declared ids.
- [ ] **Step 2:** In the plugin folder, run `composer install`, then `vendor\bin\pest tests/Unit/ManifestTest.php`. Expected: FAIL (no manifest).
- [ ] **Step 3:** Write the files.
  - `composer.json` follows Sharely's (require `php ^8.4`, `teme/contracts ^1.21`, dev `pestphp/pest`), with psr-4 `KraftySprouts\\ListingCards\\` → `src/`.
  - Manifest `capabilities`: `["content.read","pages.insert","jobs","http"]`, `hosts`: `["api.wordpress.org"]`. Card `label` "Store listing", `description` "A card for an app, plugin or theme from its store page.", `icon` `app-window`, `keywords` `["app","plugin","theme","store","listing"]`.
  - In `ListingCard`, put this comment above the class: `// A library search (a "choice" field) belongs beside "link" once temecms/teme#1139 lets article cards offer choices.`
- [ ] **Step 4:** `vendor\bin\pest`. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: start the Listing Cards package with its article card`.

### Task 2: Sources parse links (no network)

**Files:**
- Create: `src/Sources/{Source,Parsed,Fetched,Gone,FetchFailed,Sources,WordPressPlugin,WordPressTheme}.php`
- Test: `tests/Unit/ParseTest.php`

**Interfaces:**
- Produces:
  - `interface Source { key(): string; label(): string; buttonLabel(): string; parse(string $link): ?string; storeUrl(string $id, string $country): string; fetch(string $id, string $country): Fetched; usesCountry(): bool; }`
  - `final readonly class Parsed { __construct(public string $source, public string $externalId, public string $country) }` (`country` is `''` when the source doesn't use one).
  - `final class Sources { __construct(Source ...$sources); parse(string $link, string $siteCountry): ?Parsed; get(string $key): Source; all(): list<Source> }`
  - `final readonly class Fetched` with the spec's fields, all nullable except `name`: `name, developer, iconUrl, rating (?float), ratingCount (?int), price, category, version, updatedAt (?string, Y-m-d), installs, summary, screenshots (list<string>)`, plus `toArray(): array` and `static fromArray(array): self`.
  - `final class Gone extends \RuntimeException`, `final class FetchFailed extends \RuntimeException`.

- [ ] **Step 1: Write the failing tests** (Pest datasets):
  - These all parse to `('wordpress-plugin','akismet','')`: `https://wordpress.org/plugins/akismet/`, `https://wordpress.org/plugins/akismet`, `http://WordPress.org/plugins/akismet/#reviews`, `https://wordpress.org/plugins/akismet/?utm_source=x`, `https://www.wordpress.org/plugins/akismet/advanced/`.
  - `https://wordpress.org/themes/astra/` parses to `('wordpress-theme','astra','')`.
  - These parse to `null`: `https://wordpress.org/plugins/`, `https://wordpress.org/plugins/search/seo/`, `https://wordpress.org/plugins/tags/seo/`, `https://example.com/plugins/akismet/`, `not a link`, `''`.
  - Slugs are lower-cased and must match `^[a-z0-9-]{1,200}$`.
  - `storeUrl('akismet','')` = `https://wordpress.org/plugins/akismet/`. The theme's is `https://wordpress.org/themes/astra/`.
  - `buttonLabel()` is `View on WordPress.org` for both.
- [ ] **Step 2:** `vendor\bin\pest tests/Unit/ParseTest.php`. Expected: FAIL (class not found).
- [ ] **Step 3:** Implement the classes. `fetch()` throws `FetchFailed('not built')` until Task 3. `Sources::parse` tries each source in order and fills `country` from `$siteCountry` only when `usesCountry()`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: parse wordpress.org plugin and theme links`.

### Task 3: wordpress.org fetch

**Files:**
- Create: `src/Sources/WordPressOrg.php` (shared: request + mapping helpers), `tests/Support/FakeHttp.php` (implements `OutboundHttp`; `answer(string $urlPrefix, int $status, string $body)`, `sent(): list<string>`), fixtures `tests/Fixtures/wp-plugin-akismet.json`, `wp-theme-astra.json`, `wp-plugin-sparse.json`
- Modify: `WordPressPlugin.php`, `WordPressTheme.php` (constructor takes `OutboundHttp`)
- Test: `tests/Unit/WordPressFetchTest.php`

**Interfaces:**
- Consumes: `Fetched`, `Gone`, `FetchFailed` (Task 2).
- Request URLs:
  - Plugins: `https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]={slug}&request[fields][icons]=1&request[fields][short_description]=1&request[fields][active_installs]=1&request[fields][screenshots]=1&request[fields][sections]=0`
  - Themes: `https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]={slug}&request[fields][screenshot_url]=1&request[fields][rating]=1&request[fields][num_ratings]=1&request[fields][sections]=1`
  - Both with a 10-second timeout.

- [ ] **Step 1: Write the failing tests:**
  - `it('maps a plugin')`, from the akismet fixture:
    - `name` is HTML-decoded.
    - `developer` is the plain text of `author`, with tags stripped.
    - `iconUrl` is `icons['2x'] ?? icons['1x'] ?? icons['svg'] ?? icons['default'] ?? null`.
    - `rating` is `round(rating / 20, 1)` (the API rates 0–100).
    - `ratingCount` is `num_ratings`.
    - `price` is `'Free'`.
    - `installs` is `number_format(active_installs).'+'`.
    - `version` and `updatedAt` are the date part of `last_updated`.
    - `summary` is `short_description`, stripped and decoded, at most 300 characters.
    - `screenshots` is up to 5 `src` values.
  - `it('maps a theme')`, from the astra fixture: `iconUrl` is `screenshot_url` (with `https:` prefixed when it starts with `//`), and `developer` is `author.display_name`.
  - `it('leaves missing fields null')`, from the sparse fixture (no icons, `rating` 0, `num_ratings` 0, no screenshots): `iconUrl` null, `rating` null, `ratingCount` null, `screenshots` `[]`. A rating with 0 ratings counts as no rating.
  - `it('strips markup from store text')`: a fixture with `name` `&lt;b&gt;Bold&lt;/b&gt; <script>x</script>` and HTML in `short_description` gives plain text with no `<`.
  - `it('treats not found as gone')`: a 404 with `{"error":"Plugin not found."}`, or a 200 with an `error` key, throws `Gone`.
  - `it('treats a server error as a failure')`: 500 throws `FetchFailed`. So does `RequestFailed` from the door.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Save the fixtures from the live API once, by hand, with `curl` in a scratch folder. Strip them to the fields used, and commit them.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: fetch wordpress.org plugins and themes`.

### Task 4: Card markup (pure)

**Files:**
- Create: `src/Store/Listing.php`, `src/Store/FindsListing.php`, `src/Card/CardMarkup.php`, `src/Config.php`, `tests/Support/MemoryListings.php`, `dist/listing.css`
- Modify: `src/Card/ListingCard.php` (constructor `(FindsListing $listings, Sources $sources, Config $config)`; `render()` parses `values['link']` and delegates to `CardMarkup`)
- Test: `tests/Unit/CardMarkupTest.php`

**Interfaces:**
- Produces:
  - `final readonly class Listing { id: string, source: string, externalId: string, country: string, data: ?Fetched, status: string ('pending'|'ok'|'failed'|'gone'), error: ?string, fetchedAt: ?string, checkedAt: ?string }`
  - `interface FindsListing { find(Parsed $parsed): ?Listing }`
  - `final class Config { __construct(SettingsReader $settings); country(): string (default 'us'); language(): string (default 'en'); newTab(): bool (default true) }`, reading group `plugin.listing-cards`.

- [ ] **Step 1: Write the failing tests** (render through `ListingCard` with `MemoryListings`):
  - An unparseable link renders `''`.
  - No row, or status `pending`, renders exactly one `<a class="lc-fallback" href="https://wordpress.org/plugins/akismet/" rel="nofollow noopener" target="_blank">View akismet on WordPress.org</a>` (with `name` in place of the ID when data exists). There's no `target` when `newTab` is false.
  - Status `ok`, compact:
    - The root is `<article class="lc-card lc-compact lc-wordpress-plugin">`.
    - It contains the icon `<img … width="64" height="64" loading="lazy" alt="">`, the name in `<h3 class="lc-name">`, and the developer.
    - The rating shows as `<span class="lc-rating" aria-label="Rated 4.5 out of 5 from 1,234 ratings">`.
    - It shows the price or installs, and `<a class="lc-button" href=… rel="nofollow noopener">View on WordPress.org</a>`.
    - It contains no summary and no screenshots.
  - The `button` value replaces the label, escaped.
  - `full` adds `<p class="lc-summary">` and at most 3 `<img class="lc-shot">`.
  - Status `failed` with data draws like `ok`.
  - Status `gone` draws the card with `<span class="lc-gone">No longer available on WordPress.org</span>` and no `lc-button`.
  - Missing parts are left out: no `<img>` without `iconUrl`, and no `lc-rating` without `rating`.
  - Escaping: name `<script>alert(1)</script>` appears only as `&lt;script&gt;`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement `CardMarkup::render(?Listing $listing, Parsed $parsed, array $values, Source $source, Config $config): string`. Every value goes through `htmlspecialchars(…, ENT_QUOTES)`. Write `dist/listing.css`:
  - Class names: `.lc-card`, `.lc-compact`, `.lc-full`, `.lc-icon`, `.lc-name`, `.lc-meta`, `.lc-rating`, `.lc-button`, `.lc-summary`, `.lc-shots`, `.lc-gone`, `.lc-fallback`.
  - Colours from `var(--color-accent, #2563eb)`, `var(--color-border, #e5e7eb)` and `var(--color-text-muted, #6b7280)`.
  - The card is a 2-column grid, which stacks below 480px.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Add `"styles": [{"output":"card:listing","file":"dist/listing.css"}]`, `"csp": {"img": ["ps.w.org","s.w.org","ts.w.org"]}` (spec §5.3) and `"settings"` to the manifest:
  - `country`: select, default `us`. Options: the 2-letter codes `us, gb, ca, au, ng, in, de, fr, es, it, nl, br, mx, jp`, with country names as labels. More can be added later.
  - `language`: text, default `en`, maxLength 5.
  - `new_tab`: boolean, default true.
  
  Extend ManifestTest with these. Run it. Commit: `feat: draw the listing card and its stylesheet`.

### Task 5: Tables and stores (kit tests; needs Task 0)

**Files:**
- Create: `database/migrations/2026_12_11_000000_create_listing_cards_tables.php`, `src/Store/Db.php`, `src/Store/Listings.php`, `src/Store/Uses.php`
- Modify: `teme-plugin.json` (`"owns": {"tables": ["listing_cards_listings","listing_cards_uses"]}`)
- Test: `tests/Kit/StoreTest.php`

**Interfaces:**
- Produces:
  - `Listings implements FindsListing`:
    - `find(Parsed): ?Listing`
    - `byId(string $id): ?Listing`
    - `findOrCreate(Parsed): array{0: Listing, 1: bool $created}`
    - `recordFetched(string $id, Fetched $data): void` sets `ok`, `data`, `fetched_at` and `checked_at`, and clears `error`.
    - `recordFailed(string $id, string $error): void` sets `failed` (or keeps `pending` when `data` is null), `error` and `checked_at`, and keeps `data`.
    - `recordGone(string $id): void`
    - `stale(int $limit, \DateTimeImmutable $before): list<Listing>` is ordered by `checked_at` nulls first.
    - `page(TableQuery $q): RowPage` (cells per Task 8)
    - `delete(string $id): void`
  - `Uses`:
    - `replaceFor(string $itemId, list<string> $listingIds): void` deduplicates.
    - `removeFor(string $itemId): void`
    - `itemsFor(string $listingId): list<string>`
    - `countFor(string $listingId): int`
  - Migration:
    - `listing_cards_listings`: `id` char(26) PK, `source` text, `external_id` text, `country` varchar(2) default `''`, `data` jsonb null, `status` text default `'pending'`, `error` text null, `fetched_at`, `checked_at` and `created_at` timestamptz null. Unique (`source`,`external_id`,`country`), and an index on `checked_at`.
    - `listing_cards_uses`: `listing_id` char(26) FK → listings `on delete cascade`, `item_id` text. PK (`listing_id`,`item_id`), and an index on `item_id`.
  - `Db::newId(): string` is a lower-case ULID (`Str::ulid()`).

- [ ] **Step 1: Write the failing kit tests** (in Sharely's style, `uses(TemeTestCase::class)`, `$this->plugin(__DIR__.'/../..')->enable()`):
  - Enabling creates both tables.
  - `findOrCreate` twice gives the same id, with `created` true then false.
  - Each of the record calls moves the status as specified. `recordFailed` keeps earlier `data`.
  - `stale` orders never-checked first.
  - `replaceFor('item1',['a','a','b'])` gives 2 rows, and `replaceFor('item1',['b'])` leaves 1.
  - Deleting a listing removes its uses.
- [ ] **Step 2:** In teme-dev: `php artisan test C:\Users\kings\Herd\balafama\workshop\plugins\listing-cards\tests\Kit\StoreTest.php`. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: keep listings and where they are used`.

### Task 6: Publishing adds an article's links to the library

**Files:**
- Create: `src/Body/CardLinks.php`, `src/Jobs/SyncItem.php`, `src/Jobs/ForgetItem.php`
- Modify: `src/ListingCards.php` (implements `PluginHasJobs`; `register()` subscribes), `teme-plugin.json` (`hooks`, `jobs`)
- Test: `tests/Unit/CardLinksTest.php`, `tests/Kit/SyncTest.php`

**Interfaces:**
- Consumes: `Listings`, `Uses` (Task 5), `Sources` (Task 2), `ItemBodyReader`, `Jobs`.
- Produces:
  - `CardLinks::in(array $document): list<string>` walks every node recursively. It collects `attrs.values.link` (trimmed, non-empty strings) where `type === 'plugin-card'` and `attrs.card === 'listing-cards:listing'`, in document order.
  - Jobs `sync-item` (payload `{item: string}`, tries 3, backoff [60, 600]) and `forget-item` (payload `{item: string}`, tries 3).
  - Hooks:
    - `ContentPublished` queues `sync-item` for `$event->item->id`, with `QueueOptions(uniqueKey: 'sync-'.$id)`.
    - `ContentUnpublished` and `ContentTrashed` queue `forget-item` for `$event->item->id`.
    - `ContentDeleted` queues `forget-item` for `$event->id`.
  - `SyncItem`:
    1. Read `body($item)`. On `ReadRefused`, run the forget step and finish.
    2. Turn `CardLinks::in(document)` into `Sources::parse` results, skipping unparseable ones.
    3. `findOrCreate` each. For each created one, queue `fetch-listing` (Task 7) with payload `{listing: id}`.
    4. `Uses::replaceFor(item, ids)`.

- [ ] **Step 1: Write the failing tests:**
  - Unit: `CardLinks` finds links nested inside a list item and inside a quote, ignores other plugins' cards and core nodes, and finds two cards with the same link twice (dedup is the store's job).
  - Kit:
    - Publish an article with two listing cards (akismet, and astra the theme) plus a junk link. Run `sync-item`. Expect two listings `pending`, two `fetch-listing` runs queued, and 2 uses.
    - Republish without the astra card: 1 use.
    - Publish a second article with akismet: still one akismet row, and 2 items in `itemsFor`.
    - Trash the article: its uses are gone.
- [ ] **Step 2:** Run unit, then kit. Expected: FAIL.
- [ ] **Step 3:** Implement. Build the test article's body as a `plugin-card` node, `{"type":"plugin-card","attrs":{"id":"…","card":"listing-cards:listing","values":{"link":"…"}}}`, through the kit's publish helper. If the kit can't place a plugin card in a body, file that as a Teme gap (testing kit) and note it in FINDINGS.md.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: add an article's store links to the library when it is published`.

### Task 7: Fetching and the daily refresh

**Files:**
- Create: `src/Jobs/FetchListing.php`, `src/Jobs/RefreshListings.php`
- Modify: `src/ListingCards.php` (jobs map, `CardsChanged` door), `teme-plugin.json` (jobs plus `"schedules": [{"job":"refresh-listings","every":"day"}]`)
- Test: `tests/Kit/FetchTest.php`

**Interfaces:**
- Consumes: `Listings`, `Uses`, `Sources`, `CardsChanged`, `Jobs`.
- Produces:
  - `fetch-listing` (payload `{listing: string}`, tries 3, backoff [300, 3600]):
    - On success, `recordFetched`.
    - On `Gone`, `recordGone`.
    - On `FetchFailed`, `recordFailed` and rethrow, so Teme retries. On the last attempt (`attempt() === 3`), record it and don't rethrow.
    - After any status change, `CardsChanged::notify(Uses::itemsFor(id))` when that list isn't empty.
  - `refresh-listings` (long, tries 1): `stale(200, now − 24h)`. Queue `fetch-listing` for each, with `QueueOptions(delaySeconds: $i)` (one a second), and `progress()` as it goes.

- [ ] **Step 1: Write the failing kit tests** (with `$this->outbound()->answer('api.wordpress.org', …)`):
  - A 200 gives `ok` with data, and the item using it is purged. Assert with the kit's purge record, or by checking that `CardsChanged` was called (use the kit's spy if it exists; otherwise assert the page re-renders new data).
  - A 404 gives `gone`.
  - A 500 on the last attempt gives `failed`, and earlier data is kept.
  - `refresh-listings` queues only listings checked over 24 h ago, at most 200.
  - Two listings get delays 0 and 1.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: fetch listings and refresh them daily`.

### Task 8: Listings admin area

**Files:**
- Create: `src/Admin/ListingsArea.php`
- Modify: `src/ListingCards.php` (implements `HasPluginArea`), `teme-plugin.json`
- Test: `tests/Kit/AreaTest.php`

**Interfaces:**
- Consumes: `Listings`, `Uses`, `Sources`, `Config`, `Jobs`.
- Manifest:
  - `contributes.permissions`: `[{"id":"manage","label":"Manage store listings","description":"See, add, refresh and delete the store listings cards draw from.","roles":["editor"]}]`
  - `contributes.actions`:
    - `{"id":"refresh","label":"Refresh now","row":true,"job":"fetch-listing"}`
    - `{"id":"refresh-all","label":"Refresh all listings","description":"Fetches every listing not checked in the last day.","job":"refresh-listings"}`
  - `contributes.area`: `label` "Store listings", `menu` `content`, `icon` `app-window`, `permission` `manage`, one page `listings` with:
    - an `actions` block `["refresh-all"]`
    - a `table` block, record `listings`, with columns `name` (link), `source` (text), `rating` (number, sortable), `status` (badge), `error` (text), `fetched` (text, sortable), `used` (number, sortable); `search: true`, `perPage: 50`, `rowActions: ["refresh","delete"]`
  - Record `listings` (`label` "Listing", `plural` "Listings", `titleField` `link`): one section with `link`, a `url` field ("Store link", required, maxLength 500).
- Row action job payload (from `RunPluginAction`): `{action: "refresh", record: "<listing id>"}`. `FetchListing` reads `payload['listing'] ?? payload['record']`.
- `ListingsArea`:
  - `rows()` pages via `Listings::page()`. Cells:
    - `name`: `Cell::link(name ?? externalId, storeUrl)`
    - `source`: `Cell::text(source label)`
    - `rating`: `Cell::number(rating)`, or text `—`
    - `status`: `Cell::badge` (ok→`success`, pending→`neutral`, failed→`warning`, gone→`danger`)
    - `error`: `Cell::text(error ?? '')`
    - `fetched`: Y-m-d H:i in `$context->timezone`, or `Never`
    - `used`: `Cell::number(countFor)`
    - `unavailable`: `['delete']` when used > 0
  - `values()` gives `{link: storeUrl}`.
  - `save(null, …)`:
    - Parse the link. If no source matches, throw the area's validation refusal with "This isn't a store link Listing Cards knows. Paste a wordpress.org plugin or theme address." (find the refusal type the area contract expects in `admin-area.md` "Budgets and refusals"; if there is none, file a gap).
    - Otherwise `findOrCreate`, queue `fetch-listing` when created, and answer `Saved(id, changed: created)`.
  - `save(id, …)` with a different link is refused ("Add the new link as its own listing.").
  - `act('listings','delete',ids)` deletes only unused listings.
  - `row()` implements `HasRowById`.

- [ ] **Step 1: Write the failing kit tests:**
  - An administrator sees the area, and an author doesn't.
  - Adding `https://wordpress.org/plugins/akismet/` creates a pending row and queues a fetch.
  - Adding the same link again creates no second row.
  - Adding `https://example.com` is refused with the sentence above.
  - Delete is unavailable on a used listing and works on an unused one.
  - The `refresh` row action queues `fetch-listing` for that id.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: manage store listings in the admin`.

### Task 9: Slice 1 release check on balafama

- [ ] **Step 1:** Run the full unit suite (`vendor\bin\pest`) and the kit suite in teme-dev. Both PASS.
- [ ] **Step 2:** Ask the person to add `workshop/plugins/listing-cards` to `TEME_PLUGIN_PATHS` in balafama's `.env`, and to enable the plugin in **Plugins** (it will ask them to agree to its capabilities).
- [ ] **Step 3:** On http://balafama.test:
  - Make a test post with a Store listing card for akismet (compact) and astra (full), then publish it.
  - Check the queue worker ran `sync-item` and `fetch-listing` (**Tools › Jobs**).
  - Check the post shows both cards with icons and ratings, the Listings area shows both rows, and the browser console shows no CSP errors.
  - If an icon is still blocked by CSP, the declared `csp.img` hosts aren't reaching the page policy: check the enable screen listed them, then file it on temecms/teme and record it in FINDINGS.md.
  - Take a screenshot of the card for the person.
- [ ] **Step 4:** `CHANGELOG.md` `## 0.1.0`: wordpress.org plugins and themes. Set the manifest `version` to `0.1.0`, and commit `chore(release): 0.1.0`. Tagging and pushing wait for the GitHub repository and the person's go-ahead.

---

## Slice 2 (outline): App Store, 0.2.0

- `src/Sources/AppStore.php`:
  - `parse` handles `apps.apple.com/{cc}/app/{name}/id{digits}` and `apps.apple.com/app/id{digits}`, with an optional `?mt=8`, and gives the digits. `usesCountry()` is true.
  - `fetch` is `https://itunes.apple.com/lookup?id={id}&country={cc}`. When `resultCount` is 0, that's `Gone`.
  - Mapping: `trackName`, `sellerName` (or `artistName`), `artworkUrl512` (or `artworkUrl100`), `averageUserRating` (1 decimal), `userRatingCount`, `formattedPrice` (`Free` when `price` is 0), `primaryGenreName`, `version`, `currentVersionReleaseDate` (date), `description` (first 300 characters, plain), `screenshotUrls` (up to 5).
  - `buttonLabel` is "View on App Store", and `storeUrl` is `https://apps.apple.com/{cc}/app/id{id}`.
- Manifest: host `itunes.apple.com`, csp img `*.mzstatic.com` (if refused as too wide, list `is1-ssl.mzstatic.com` to `is5-ssl.mzstatic.com`).
- Tests: parse dataset (with and without country, the iPad suffix ignored); lookup fixture mapping; a country passed through; `resultCount: 0` means Gone.

## Slice 3 (outline): Google Play, 0.3.0

- `src/Sources/GooglePlay.php`:
  - `parse` handles `play.google.com/store/apps/details?id={package}` (with `&hl=`/`&gl=` ignored) and gives the package. The package must match `^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z0-9_]+)+$`.
  - `fetch` is `https://play.google.com/store/apps/details?id={pkg}&hl={language}&gl={cc}`, 10-second timeout, a 404 means `Gone`.
  - Parse the page in one class, `GooglePlayPage`. Read `og:title`, `og:image`, the `itemprop`/JSON-LD `SoftwareApplication` block (`aggregateRating.ratingValue`, `ratingCount`, `offers.price`, `author.name`, `applicationCategory`) first. Use the `AF_initDataCallback` payloads only for installs and screenshots.
  - A page with none of name, icon and rating throws `FetchFailed('Google Play page changed')`, so old data is kept (anti-goal: a broken source never breaks the page).
- Manifest: host `play.google.com`, csp img `play-lh.googleusercontent.com`.
- Tests: two recorded page fixtures (a free app and a paid one) and one mangled page (failed, data kept). Record the fixtures at build time, in a scratch folder, and strip them to under 200 KB.
