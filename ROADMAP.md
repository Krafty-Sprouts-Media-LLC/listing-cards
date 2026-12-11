# Roadmap

## Next

- **0.3.0: Google Play.** One source class reading the app's page, with recorded page fixtures; a broken page keeps the last good data.
- **Card redesign.** Study the old plugins' layouts and match or beat them before 1.0: WP Plugin Info Card's templates (`card`, `large`, `flex`, `wordpress`, `ratings` for plugins and themes) and WP AppBox's `simple`, `compact`, `screenshots` and `screenshots-only`. Keep the card's markup classes (`lc-*`) so themes that style them keep working. Rebuild the demo page (`tools/demo.php` → `workshop/Demo/listing-cards.html`) once the new look is agreed. The demo is on hold until then.
- **Take over imported WordPress shortcodes and blocks.** Declare `contributes.importedBlocks` and implement `ConvertsImportedBlocks` (Teme's import socket, `docs/guides/developers/plugins/import.md`), so articles moved from WordPress become Store listing cards, during the import or with Convert all:
  - `[appbox <store> <id> <style>]` (WP AppBox): `appstore` → `https://apps.apple.com/app/id<id>`, `googleplay` → `https://play.google.com/store/apps/details?id=<id>` (from 0.3.0), `wordpress` → `https://wordpress.org/plugins/<id>/`; `compact`/`simple` → compact, `screenshots` → full. Other stores return `null` and stay waiting until their source exists.
  - `[wp-pic slug="…" type="plugin|theme"]` and the block `wp-plugin-info-card/wp-plugin-info-card` (WP Plugin Info Card) → the wordpress.org plugin or theme link; `large` and `flex` layouts → full.
  - Not converted yet: `wp-pic-query`, `wp-pic-site-plugins`, `wp-pic-badges`, `wp-pic-plugin-screenshots`, `github-info-card` and their blocks.
- **Library search inside the card.** Add a `choice` field to the `listing` card so editors can pick a listing from the library or paste a link in one field. Waits for temecms/teme#1139 (core gives a card's `choice` field no options in an article).
- **Fetch on save, not only on publish.** Waits for temecms/teme#1116 (tell a plugin when its cards are saved), so a draft's preview shows the full card.

## Decisions

- **Plain CSS, no Tailwind.** The card's stylesheet stays hand-written CSS in `dist/listing.css`, read as is: no build step, and no class that can clash with a theme's own Tailwind. It reads Teme's `--teme-*` tokens for colour. (2026-12-11)

## Later sources

Steam, Chrome Web Store, Firefox Add-ons, Microsoft Store, GitHub: one source class each.
