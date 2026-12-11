# Changelog

## 0.2.0 — 2026-12-11

- **App Store** listings: paste an `apps.apple.com` (or `itunes.apple.com`) app link into a Store listing card or the Store listings page. The plugin reads the app from Apple's lookup in the site's store country (Settings › Store country), with its price, category, rating and screenshots.
- The card lays itself out by the width of its column, not only the screen's, so it fits sidebars and narrow themes. Buttons show an outward arrow and a focus ring; the "no longer available" notice is a badge.
- `tools/demo.php` draws every card state into the workshop's demo page.

## 0.1.0 — 2026-12-11

- The **Store listing** card for articles: paste a wordpress.org plugin or theme link and the card shows its icon, name, developer, rating, price or installs, and a button to the store. Compact and full styles; a listing removed from the store says so instead of offering the button.
- Publishing an article adds its links to the listing library and fetches them in the background; restoring it from the trash does too. Listings refresh daily.
- **Store listings** in the admin: every listing, its status, last fetch and where it's used, with Add, Refresh now, Refresh all and Delete.
- The card takes the theme's own accent, rule and muted colours.
