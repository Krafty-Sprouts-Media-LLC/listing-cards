# Findings

> **2026-12-26:** Teme has fixed all of the issues below except #1117 (turning a pasted link into a card). Listing Cards 0.2.1 already uses #1152 (`"edit": "inline"`). Still to take up here: fetching on save with `CardsSaved` (#1116), a library search in the card (#1139), and kit tests that publish a real card (#1141).

Gaps and bugs in Teme found while building Listing Cards (`krafty-sprouts/listing-cards`).

## Plugin cards: tell the plugin when its cards are saved

- **Issue:** https://github.com/temecms/teme/issues/1116 (enhancement, when/later)
- **What we hit:** a listing card's data (name, icon, rating, price) has to be fetched before the page is drawn, because `render()` gets 100 ms. Nothing tells a plugin that one of its cards was placed or changed.
- **Until it's fixed:** cards in articles are found by listening for `ContentSaved`, reading the body with `ItemBodyReader` and walking the document (needs `content.read`). Cards in a theme's region have no notification; they are fetched only by the scheduled refresh, once some other route knows about them.

## Plugin cards: a choice field gets no options in an article

- **Issue:** https://github.com/temecms/teme/issues/1139 (bug, when/soon)
- **What we hit:** core asks `OffersCardChoices::choices()` only for cards in a theme region (`PluginCardChoices::for()` returns null for anything else), so a `choice` field can't be filled in for a card placed in an article.
- **Until it's fixed:** see the design decision on the card's link field.

## Saved drafts can't be read

- **Noted on:** https://github.com/temecms/teme/issues/1116 (comment)
- **What we hit:** `ContentSaved` fires for drafts, but `ItemBodyReader` reads only the published revision.
- **Until it's fixed:** the article's listings are picked up on `ContentPublished`; a draft's preview shows the plain store link.

## Plugin cards: turn a pasted link into a plugin's card

- **Issue:** https://github.com/temecms/teme/issues/1117 (enhancement, when/later)
- **What we hit:** pasting an App Store, Google Play or wordpress.org link can't turn into a listing card.
- **Until it's fixed:** the editor adds the card from the block menu ("From plugins") and pastes the link into its field.

## Testing kit: no way to publish an article with a plugin card

- **Issue:** https://github.com/temecms/teme/issues/1141 (enhancement, when/later)
- **What we hit:** the kit's `publish()` takes paragraphs only, so a kit test can't place a Store listing card in an article.
- **Until it's fixed:** `tests/Kit/SyncTest.php` drives `SyncItem` with a stand-in `ItemBodyReader` (`tests/Support/FakeBodies.php`), and proves the publish hook through a draft that already had a recorded use. The card's markup is tested in unit tests.

## Editor: the card's form appears twice, and its select field

- **Issues:** https://github.com/temecms/teme/issues/1150 (the card's fields shown both in the article and in the right-hand panel, under wording about "a theme's regions") and https://github.com/temecms/teme/issues/1151 (the Style select shows empty instead of Compact; a choice made in the panel didn't stick once).
- **Asked for:** https://github.com/temecms/teme/issues/1152, letting a card declare whether its fields are edited inside the article or in the panel. Listing Cards would declare `inline`.
- **Until they're fixed:** fill the card in from its own form in the article. An empty Style draws as compact, so readers see the default either way.

## Editor: the insert menu's plugin card entry

- **Issues:** https://github.com/temecms/teme/issues/1148 (the stray "· from Listing Cards" line, and the card's description never shown) and https://github.com/temecms/teme/issues/1149 (the card's `app-window` icon drawn as a square).
- **Until they're fixed:** nothing to change in the plugin; its manifest already declares the description and a valid Lucide icon.

## A theme's general rules beat a card's own styles

- **Issue:** https://github.com/temecms/teme/issues/1826 (bug, when/later)
- **What we hit:** Teme puts every theme rule above every plugin rule, so a theme's `a { color: inherit }` drew the button's words in the button's own colour, and its heading margin pushed the name down.
- **Until it's fixed:** the button's text colour and the name's margin are `!important` in `dist/listing.css`.
