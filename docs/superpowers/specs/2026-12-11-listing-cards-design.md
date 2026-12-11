# Listing Cards — design

**Package:** `krafty-sprouts/listing-cards` · **Namespace:** `KraftySprouts\ListingCards\` · **Plugin code:** `listing-cards`
**Status:** draft for approval (revised after the builder check) · 2026-12-11

## 1. Intent

Listing Cards puts a card for an app or a WordPress plugin or theme into an article. The card shows the essentials from the store listing (icon, name, developer, rating, price) and a button to the store page.

It is for **reviews and list articles** ("best apps for…", "plugins for…"). A reader should be able to see what the thing is and how it rates, then click through to the store. The cards replace two WordPress plugins, WP AppBox and WP Plugin Info Card, merged into one because both do the same job: take a catalog ID, fetch the data, cache it and draw a card.

## 2. Goals, non-goals, anti-goals

**Goals (this release)**
- Three sources: **wordpress.org** (plugins and themes), the **Apple App Store** and **Google Play**.
- An editor adds a card in an article and pastes a store link into it. Publishing the article fetches the data.
- A library of listings in the plugin's own admin area, where editors see every listing, its status and where it's used, and refresh it.
- Data refreshes daily in the background. Page draws never wait on a store.
- Adding a source later (Steam, Chrome Web Store, GitHub, Microsoft Store…) means adding one source class, with nothing else changing.

**Non-goals (later, or never)**
- Any source beyond the three above.
- Cards in a theme's regions (sidebars, footers). The cards are for reviews and articles only.
- Grids built from a query ("every plugin by this author"), installed-plugin lists, wordpress.org profile badges and the dashboard widget, all from WP Plugin Info Card.
- QR codes, affiliate IDs (Apple closed its affiliate program for apps in 2018; Google Play and wordpress.org have none), and hand-entered "custom" listings.
- Copying store images into the media library.

**Anti-goals (a failure even if it works)**
- A public page that calls a store while it's drawn.
- Store data written into the article's document. The document stores only which listing the card shows.
- An editor waiting on a network call while typing or saving.
- A broken source that breaks the page. When Google Play changes its pages, its cards keep their last good data.

## 3. Constraints from Teme

- A plugin card's `render()` has **100 ms**, and every plugin card on a page has 250 ms together. Pages are cached whole for every visitor, so the card draws only from data stored earlier.
- Cards are declared under `contributes.cards`, with `places: ["articles"]`. That needs `pages.insert`, and article placement needs Teme 1.21.0 or later.
- A card's `choice` field gets no options in an article, because core asks `choices()` only for cards in a theme region (bug [temecms/teme#1139](https://github.com/temecms/teme/issues/1139)). So the card uses a plain text field for the link.
- `ItemBodyReader` reads only the **published** revision, never a draft (noted on #1116). The plugin learns an article's listings when it is published.
- Outbound requests go through `OutboundHttp`, to the hosts declared under `hosts` only.
- The plugin's own tables are written with Laravel's query builder, kept in one class.
- Nothing tells a plugin when its cards are saved (gap [temecms/teme#1116](https://github.com/temecms/teme/issues/1116)). The plugin listens for `ContentPublished` and walks the published body.
- A pasted link can't turn straight into a card (gap [temecms/teme#1117](https://github.com/temecms/teme/issues/1117)).
- Contracts only (`Teme\Contracts\…`), and no Composer libraries.

## 4. Approaches considered

| | Approach | Trade-off |
|---|---|---|
| A | Fetch when an article is saved, with no library | Simplest, but no place to see, refresh or reuse listings |
| B | A library only: add a listing in the admin first, then pick it in the card | Always two steps, and picking in an article is blocked by #1139 |
| **C** | **The library is the source of truth, and a card takes a pasted store link, which publishing adds to the library** | **Chosen.** One step for editors, and one place to manage every listing. |

C was first designed with one `choice` field that took either a pasted link or a library search. Core gives that field no options in an article (#1139), so the card takes a plain link field instead. The library search can be added to the card once #1139 is fixed (see ROADMAP.md).

## 5. Design

### 5.1 Sources

One interface, `Source`, with one class per catalog:

| Source key | Class | Fetches from | Example link |
|---|---|---|---|
| `wordpress-plugin` | `WordPressPlugin` | `api.wordpress.org/plugins/info/1.2/` (official JSON) | `wordpress.org/plugins/{slug}/` |
| `wordpress-theme` | `WordPressTheme` | `api.wordpress.org/themes/info/1.2/` (official JSON) | `wordpress.org/themes/{slug}/` |
| `app-store` | `AppStore` | `itunes.apple.com/lookup?id=…&country=…` (official JSON) | `apps.apple.com/{cc}/app/{name}/id{digits}` |
| `google-play` | `GooglePlay` | `play.google.com/store/apps/details?id=…&hl=…&gl=…` (page, parsed) | `play.google.com/store/apps/details?id={package}` |

```php
interface Source
{
    public function key(): string;                    // 'app-store'
    public function label(): string;                  // 'App Store'
    public function parse(string $link): ?string;     // link → external ID, no network; null when it isn't this source's
    public function storeUrl(string $id, string $country): string; // built from the ID alone
    public function fetch(string $id, string $country): Fetched;   // network; throws Gone or FetchFailed
}
```

`parse()` and `storeUrl()` never touch the network, so the card's `render()` and the admin's Add field can use them. `fetch()` runs only in jobs.

`Fetched` is one shape for every source. A field a source doesn't have stays null:

```
name, developer, iconUrl, rating (0–5, one decimal), ratingCount, price (display string, "Free" when free),
category, version, updatedAt, installs (display string, e.g. "1M+"), summary (≤ 300 chars, plain text), screenshots (≤ 5 URLs)
```

Sources are collected in one `Sources` registry. Adding a source means one class plus one line in the registry, plus its hosts in the manifest.

### 5.2 Storage

**`listing_cards_listings`**: one row per listing.

| Column | Type | Notes |
|---|---|---|
| `id` | ulid | primary key, and what a card stores |
| `source` | text | source key |
| `external_id` | text | slug, numeric ID or package name |
| `country` | text | 2-letter, `''` for wordpress.org |
| `data` | jsonb | the last good `Fetched`, or null before the first fetch |
| `status` | text | `pending`, `ok`, `failed` (last try failed, but older data kept), `gone` (removed from the store) |
| `error` | text null | the last failure, shown in the admin |
| `fetched_at`, `checked_at`, `created_at` | timestamps | `fetched_at` is the last success, `checked_at` the last try |

Unique on `(source, external_id, country)`.

**`listing_cards_uses`**: which articles show which listing, as `(listing_id, item_id)`, unique together. It's rebuilt for an item each time it is published, and used for "Used in N articles" in the admin and for purging the right pages.

### 5.3 The card

One card, `listing`, declared with `places: ["articles"]` and icon `app-window`. Its fields:

| Key | Type | Notes |
|---|---|---|
| `link` | text, required, ≤ 500 | "Store link": an App Store, Google Play or wordpress.org address |
| `style` | select: `compact` (default), `full` | `full` adds the summary and up to 3 screenshots |
| `button` | text, ≤ 30 | button label. Empty means the source's default ("View on App Store", "Get it on Google Play", "View on WordPress.org") |

The card class carries one comment at the `link` field: a library search (`choice` field) belongs here once temecms/teme#1139 is fixed. There's no placeholder code.

**Publishing an article** (`ContentPublished` → queued job `sync-item`):
1. Read the published body through `ItemBodyReader` and find this plugin's `listing` cards.
2. Parse each `link` with the sources. Find or create its listing (status `pending`), and queue `fetch-listing` for a new one.
3. Rebuild `listing_cards_uses` for the item.

`ContentUnpublished`, `ContentTrashed` and `ContentDeleted` remove the item's `listing_cards_uses` rows, so "Used in" counts only live articles.

The card never needs a row to draw: `render()` parses `link` itself and looks up `(source, external_id, country)`.

**What `render()` draws:**
- `ok` or `failed` with data: the card, from `data`.
- `pending`, or a value with no row yet: a plain link to `storeUrl()` with the text "View {name or ID} on {source}", so a fresh article is never blank.
- `gone`: the card from the last data, with "No longer available on {source}" in place of the button.
- A link no source recognises: nothing. (The editor shows the field as filled in. A check that warns the editor is left to a later version.)

The markup is plain, semantic and escaped: `<article class="lc-card lc-{style} lc-{source}">`. Inside are the icon `<img>` (with width, height and `loading="lazy"`), name, developer, the rating as stars plus a number plus `aria-label`, price or installs, and `<a class="lc-button" href rel="nofollow noopener" target="_blank">`. The stylesheet `dist/listing.css` is declared under `contributes.styles` as `card:listing`. It uses theme custom properties with fallbacks, so it fits any theme.

**Images are hotlinked** from the stores' image hosts. Those hosts are declared under `contributes.csp` → `img`: `ps.w.org`, `s.w.org`, `ts.w.org`, `*.mzstatic.com`, `play-lh.googleusercontent.com`. (My call: see §7.)

### 5.4 Jobs and schedules

| Job key | When | What |
|---|---|---|
| `sync-item` | queued by `ContentPublished` | §5.3 above |
| `fetch-listing` | queued per listing (new, Refresh now) | fetch one listing. On success: `data`, `status=ok`, `fetched_at`. On `Gone`: `status=gone`. On another failure: `status=failed`, keep `data`, record `error`. Then `CardsChanged::notify()` with the item IDs in `listing_cards_uses` for that listing |
| `refresh-listings` | schedule, `every: "day"` | queue `fetch-listing` for listings whose `checked_at` is over 24 h old, oldest first, at most 200 a run |

`fetch-listing`: `tries: 3`, `backoff: [300, 3600]`. Requests to one host are spaced at least 1 second apart (`QueueOptions` delay), to stay polite with Google Play.

Purging is always by item IDs, never a bare call, so only the articles that show a changed listing are purged.

### 5.5 Admin area: Listings

A plugin area, **Listings**, opened by the plugin's permission `manage` (`plugin.listing-cards.manage`). Its cells are text, number, badge or link only:
- **Table:** name (a link to the store page), source, rating, status (a badge), last error (text), last fetched, used in N articles.
- **Add:** one field, "Store link". It's parsed by the sources, refused with a clear message when no source recognises it, deduplicated, and then a fetch is queued.
- **Row actions:** Refresh now, and Delete (refused while `listing_cards_uses` has rows; the message lists the articles).
- **Area action:** Refresh all, which queues `refresh-listings` at once. Bulk custom actions don't exist in plugin areas.

### 5.6 Settings

| Key | Type | Default | Notes |
|---|---|---|---|
| `country` | select of ISO countries | `us` | the store country for the App Store and Google Play: price, availability, the language of the name |
| `language` | text | `en` | Google Play's `hl` |
| `new_tab` | boolean | true | the button opens in a new tab |

### 5.7 Manifest outline

- `capabilities`: `content.read`, `pages.insert`, `jobs`, `http`
- `hosts`: `api.wordpress.org`, `itunes.apple.com`, `play.google.com`
- `hooks`: `ContentPublished`, `ContentUnpublished`, `ContentTrashed`, `ContentDeleted`
- `owns.tables`: `listing_cards_listings`, `listing_cards_uses`
- `contributes`: `cards` (one), `styles` (one), `settings`, `csp.img`, the admin area and its permission
- `requires.teme`: the highest **Since** among the contracts used, and no lower than 1.21.0

## 6. Build order: three slices, each one working on balafama

1. **wordpress.org, end to end:** `Source` and the registry, both wordpress.org sources, the tables, the card with `render()` and its stylesheet, `sync-item`, `fetch-listing`, `refresh-listings`, the Listings admin and settings. The most stable API goes first, so the frame is proven on easy data.
2. **App Store:** one source class plus the country setting in use. Its hosts and CSP are added.
3. **Google Play:** one source class, a parser with recorded page fixtures in its tests, and failure handling exercised (`failed` keeps the old data).

Each slice is its own version, with a `CHANGELOG.md` heading.

## 7. Calls I made (check these)

- **Hotlinked images, not copied.** Copying hundreds of icons into the media library clutters it, and `MediaWriter` is meant for media editors pick. The cost is that a reader's browser contacts Apple's, Google's or wordpress.org's image servers. If that matters (GDPR), a later version can serve cached icons through a public route.
- **Two styles, compact and full.** WP AppBox's "screenshots only" is dropped.
- **The article stores the store link the editor pasted**, never a listing ID or store data. The plugin needs no `content.write`.
- **Data arrives at publish.** A draft's preview shows the plain store link (§3).
- **A daily refresh** is fresh enough for ratings and prices in reviews.
- **One store country per site**, not per card.
- **Gone listings still show the card** with "No longer available", since a review that mentions the app still makes sense with it.

## 8. Left to the builder

- How a plugin card is stored in the Tiptap document (node type and attribute names), so `sync-item` finds its cards. Read it from Teme's code or the body of a saved test article.
- Google Play's page structure (where the data sits in the page) at build time, captured as fixtures.
- Test setup: follow a sibling plugin such as Sharely. Never run tests inside balafama.
