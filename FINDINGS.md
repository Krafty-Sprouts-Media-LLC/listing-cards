# Findings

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

## Editor: a card's select field (seen on balafama, Teme 1.23.0; not yet filed)

- **What we saw:** the Style field (a `select` with `default: compact`) shows empty in the editor rather than its default. Choosing Full in the right-hand panel didn't stick after the panel closed; choosing it in the card's own form did.
- **Until it's checked:** the card treats an empty style as compact, so readers see the default either way. File on temecms/teme once reproduced on a clean post.

## Editor: the insert menu's plugin card entry

- **Issues:** https://github.com/temecms/teme/issues/1148 (the stray "· from Listing Cards" line, and the card's description never shown) and https://github.com/temecms/teme/issues/1149 (the card's `app-window` icon drawn as a square).
- **Until they're fixed:** nothing to change in the plugin; its manifest already declares the description and a valid Lucide icon.
