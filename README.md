# Listing Cards

Cards in your articles for apps, plugins and themes, with the facts readers look for and a button to the store. Made for reviews and "best of" lists.

Paste a store link. Listing Cards fetches the name, icon, developer, rating and price in the background, and refreshes them every day.

**This is an early version.** Before you use it, know that:

- it reads the **App Store** and **wordpress.org** (plugins and themes). Google Play isn't in yet ([#4](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/4));
- a card holds **one** store link, so an app on both iPhone and Android needs two cards ([#1](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/1));
- the card's design is going to change ([#2](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/2)).

![Three cards in an article](art/cards.jpg)

## Features

- **A card from a link.** No IDs to look up and no details to copy by hand.
- **Two styles.** Compact shows the essentials. Full adds the store's summary, and up to three screenshots when the store has them.
- **Your theme's look.** The card takes its colours and fonts from your theme, and stacks in a narrow column or on a phone.
- **Pages never wait for a store.** Details are fetched by background jobs. When a store is down, the card keeps showing the last details it had.
- **Honest when an app is gone.** If the store drops it, the card says "No longer available" instead of showing the button.
- **One list of everything.** The plugin's own page in the admin shows each listing's rating, status, last fetch and how many articles use it.

## What it reads

| Store | Links it knows | What it shows |
|---|---|---|
| App Store | `apps.apple.com/…/id123456789`, and older `itunes.apple.com` links | Name, icon, developer, rating, price, category, summary, screenshots |
| wordpress.org plugins | `wordpress.org/plugins/name/` | Name, icon, developer, rating, installs, summary, screenshots |
| wordpress.org themes | `wordpress.org/themes/name/` | Name, picture, developer, rating, summary |

Links work with or without `https://`, and so do wordpress.org's language sites, such as `de.wordpress.org`.

## Install

You need the plugin kit (`teme/contracts`) 1.29 or later, which comes with Teme 2.6 and later.

1. Open **Plugins › Add plugin**, find **Listing Cards** in the **Directory** tab, and install it.
2. Enable it under **Plugins** and agree to what it asks for.

It asks to:

- **read your content**, to find the cards in your articles;
- **add content to your pages**, to draw the cards;
- **run background jobs**, to fetch and refresh listings;
- **reach `api.wordpress.org` and `itunes.apple.com`**, where the details come from.

## Usage

**Add a card.** In the editor, type `/store` and choose **Store listing**. Paste the store link, and choose **Full** if you want the summary and screenshots. The button's words can be yours: leave them empty for the store's own, such as "View on App Store".

![Filling in a card in the editor](art/editor.jpg)

**Publish.** The details are fetched when the article is published. Until then, and in a preview, the card is a plain link to the store.

**See every listing.** Open **Listing Cards** in the admin. You can add a listing there before you need it, refresh one or all of them, and delete one that no article uses. Editors and administrators can open this page.

![The list of every listing](art/listings.jpg)

## Settings

Under **Listing Cards › Settings**:

| Setting | What it does | At first |
|---|---|---|
| Store country | The App Store country that prices, names and availability come from: 14 to choose from | United States |
| Open store links in a new tab | Whether the button opens a new tab | On |

## Privacy

- **What it keeps:** the public details of each listing, and which published articles show it, in two tables of its own. Nothing about your readers.
- **What it sends:** the ID of each app, plugin or theme, to the store it belongs to, from your server.
- **What your readers' browsers load:** icons and screenshots come straight from Apple's and wordpress.org's image servers, so those servers see the reader's address, as they do for any picture hosted elsewhere.
- **Removing it:** disable the plugin, then choose **Remove data** on its row in **Plugins** to delete both tables.

## What's next

[Google Play](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/4), [several stores in one card](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/1), [a new design](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/2), and [turning WP AppBox and WP Plugin Info Card content into cards](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues/3) when a site moves from WordPress.

## Support

Questions and faults: [the plugin's issues](https://github.com/Krafty-Sprouts-Media-LLC/listing-cards/issues). What changed in each version is in the [changelog](CHANGELOG.md).

## Licence

GPL-2.0-or-later: see [LICENSE](LICENSE). What it does was modelled on the WordPress plugins WP AppBox and WP Plugin Info Card; none of their code is used.

Not made by Apple or WordPress, and not affiliated with them. App Store is a trademark of Apple Inc.
