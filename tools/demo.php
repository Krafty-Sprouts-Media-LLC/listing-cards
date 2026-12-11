<?php

/**
 * Writes the card demo page: every state of the Store listing card, drawn by
 * the plugin's own markup and stylesheet, in several theme presets.
 *
 * Usage: php tools/demo.php [output path]
 * Default output: ../../Demo/listing-cards.html (the workshop's Demo folder).
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

if (! function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        foreach ($replace as $name => $value) {
            $key = str_replace(':'.$name, (string) $value, $key);
        }

        return $key;
    }
}

use KraftySprouts\ListingCards\Card\CardMarkup;
use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Source;
use KraftySprouts\ListingCards\Store\Listing;
use Teme\Contracts\Settings\SettingsReader;

/** A source that only names itself and builds addresses: the demo never fetches. */
final class DemoSource implements Source
{
    public function __construct(private string $key, private string $label, private string $button, private string $url) {}

    public function key(): string { return $this->key; }
    public function label(): string { return $this->label; }
    public function buttonLabel(): string { return $this->button; }
    public function usesCountry(): bool { return $this->key !== 'wordpress-plugin' && $this->key !== 'wordpress-theme'; }
    public function parse(string $link): ?string { return null; }
    public function storeUrl(string $id, string $country): string { return sprintf($this->url, $id, $country); }
    public function fetch(string $id, string $country): Fetched { throw new LogicException('The demo never fetches.'); }
}

final class DemoSettings implements SettingsReader
{
    public function group(string $group): array { return []; }
    public function get(string $group, string $key): mixed { return null; }
    public function string(string $group, string $key): string { return ''; }
    public function int(string $group, string $key): int { return 0; }
    public function bool(string $group, string $key): bool { return false; }
    public function stringList(string $group, string $key): array { return []; }
}

/** A flat, generated placeholder picture, so the demo needs no image it doesn't own. */
function placeholder(string $label, string $from, string $to, int $width = 256, int $height = 256): string
{
    $svg = sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="%3$s"/><stop offset="1" stop-color="%4$s"/></linearGradient></defs><rect width="100%%" height="100%%" fill="url(#g)"/><text x="50%%" y="54%%" font-family="system-ui,sans-serif" font-size="%5$d" font-weight="600" fill="#fff" text-anchor="middle">%6$s</text></svg>',
        $width, $height, $from, $to, (int) round(min($width, $height) * 0.32), htmlspecialchars($label)
    );

    return 'data:image/svg+xml;base64,'.base64_encode($svg);
}

$wpPlugin = new DemoSource('wordpress-plugin', 'WordPress.org', 'View on WordPress.org', 'https://wordpress.org/plugins/%s/');
$wpTheme = new DemoSource('wordpress-theme', 'WordPress.org', 'View on WordPress.org', 'https://wordpress.org/themes/%s/');
$appStore = new DemoSource('app-store', 'App Store', 'View on App Store', 'https://apps.apple.com/%2$s/app/id%1$s');
$googlePlay = new DemoSource('google-play', 'Google Play', 'Get it on Google Play', 'https://play.google.com/store/apps/details?id=%s');
$config = new Config(new DemoSettings());

$listing = static fn (string $source, string $id, string $status, ?Fetched $data, string $country = ''): Listing => new Listing('demo-'.$id, $source, $id, $country, $data, $status, null, null, null);

$akismet = new Fetched(
    name: 'Akismet Anti-spam: Spam Protection', developer: 'Automattic',
    iconUrl: 'https://ps.w.org/akismet/assets/icon-256x256.png?rev=2818463',
    rating: 4.7, ratingCount: 1187, price: 'Free', installs: '5,000,000+',
    summary: 'The best anti-spam protection to block spam comments and spam in a contact form. The most trusted antispam solution for WordPress and WooCommerce.',
);
$astra = new Fetched(
    name: 'Astra', developer: 'Brainstorm Force',
    iconUrl: 'https://ts.w.org/wp-content/themes/astra/screenshot.jpg?ver=4.14.4',
    rating: 4.9, ratingCount: 6566, price: 'Free',
    summary: 'The Astra WordPress theme is lightning-fast and highly customizable. It has over 1 million downloads and is ideal for professional web designers, solopreneurs, small businesses, eCommerce and membership sites.',
);
$shots = [
    placeholder('Editor', '#4f46e5', '#7c3aed', 640, 400),
    placeholder('Reports', '#0f766e', '#14b8a6', 640, 400),
    placeholder('Settings', '#b45309', '#f59e0b', 640, 400),
    placeholder('Extra', '#be123c', '#f43f5e', 640, 400),
];
$withShots = new Fetched(
    name: 'Trailmark Forms', developer: 'Trailmark Studio', iconUrl: placeholder('TF', '#4f46e5', '#7c3aed'),
    rating: 4.4, ratingCount: 312, price: 'Free', installs: '40,000+',
    summary: 'Drag-and-drop forms with conditional fields, spam checks and payments. (Sample data, to show the full style with screenshots.)',
    screenshots: $shots,
);
$sparse = new Fetched(name: 'Tiny Helper', developer: null, iconUrl: null, rating: null, ratingCount: null, price: 'Free');
$trailApp = new Fetched(
    name: 'Trailhead: Hike & GPS Maps', developer: 'Trailhead Labs', iconUrl: placeholder('TH', '#166534', '#22c55e'),
    rating: 4.8, ratingCount: 21904, price: '$4.99', category: 'Navigation',
    summary: 'Offline topo maps, turn-by-turn trail guidance and a safety share for every hike. (Sample data.)',
    screenshots: array_slice($shots, 0, 3),
);
$playApp = new Fetched(
    name: 'Boot Care Coach', developer: 'Outdoor Gear Co.', iconUrl: placeholder('BC', '#9a3412', '#f97316'),
    rating: 4.2, ratingCount: 1530, price: 'Free', installs: '100,000+', category: 'Lifestyle',
    summary: 'Reminders and step-by-step guides for cleaning and waterproofing hiking boots. (Sample data.)',
);

$card = static function (Source $source, string $id, ?Listing $row, array $values, string $country = '') use ($config): string {
    return CardMarkup::render($row, new Parsed($source->key(), $id, $country), $values, $source, $config);
};

$sections = [
    ['Compact', 'The default. Icon, name, developer, rating, price or installs, and the store button.', [
        $card($wpPlugin, 'akismet', $listing('wordpress-plugin', 'akismet', Listing::OK, $akismet), ['style' => 'compact']),
    ], '0.1.0'],
    ['Full', 'Adds the store summary and up to three screenshots.', [
        $card($wpPlugin, 'trailmark-forms', $listing('wordpress-plugin', 'trailmark-forms', Listing::OK, $withShots), ['style' => 'full']),
        $card($wpTheme, 'astra', $listing('wordpress-theme', 'astra', Listing::OK, $astra), ['style' => 'full']),
    ], '0.1.0'],
    ['Your own button label', 'The editor may replace the store’s wording.', [
        $card($wpPlugin, 'akismet', $listing('wordpress-plugin', 'akismet', Listing::OK, $akismet), ['button' => 'Get Akismet free']),
    ], '0.1.0'],
    ['Removed from the store', 'The last details stay, and the button gives way to a notice.', [
        $card($wpPlugin, 'akismet', $listing('wordpress-plugin', 'akismet', Listing::GONE, $akismet), []),
    ], '0.1.0'],
    ['Little data', 'Whatever the store didn’t give is left out: no empty icon, no “0.0 ★ (0)”.', [
        $card($wpPlugin, 'tiny-helper', $listing('wordpress-plugin', 'tiny-helper', Listing::OK, $sparse), []),
    ], '0.1.0'],
    ['Before the first fetch', 'A draft’s preview, or the moments after publishing: a plain link to the store.', [
        $card($wpPlugin, 'akismet', null, []),
    ], '0.1.0'],
    ['App Store', 'Read from Apple’s lookup in the site’s store country. Sample data.', [
        $card($appStore, '1234567890', $listing('app-store', '1234567890', Listing::OK, $trailApp, 'us'), [], 'us'),
        $card($appStore, '1234567890', $listing('app-store', '1234567890', Listing::OK, $trailApp, 'us'), ['style' => 'full'], 'us'),
    ], '0.2.0'],
    ['Google Play', 'Coming in 0.3.0. Sample data.', [
        $card($googlePlay, 'com.example.bootcare', $listing('google-play', 'com.example.bootcare', Listing::OK, $playApp, 'us'), [], 'us'),
    ], '0.3.0'],
];

$css = (string) file_get_contents(__DIR__.'/../dist/listing.css');
$out = $argv[1] ?? __DIR__.'/../../../Demo/listing-cards.html';

ob_start();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Every state of the Listing Cards Store listing card, drawn by the plugin's own markup and stylesheet.">
  <title>Listing Cards · Teme</title>
  <style>
    @font-face { font-family: "IBM Plex Sans Variable"; src: url("./ibm-plex-sans-latin.woff2") format("woff2"); font-weight: 100 700; font-display: swap; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "IBM Plex Sans Variable", ui-sans-serif, system-ui, sans-serif; background: #f6f6f4; color: #1b1b18; -webkit-font-smoothing: antialiased; }
    .top { border-bottom: 1px solid rgb(0 0 0 / .1); background: #fff; }
    .top-in { max-width: 64rem; margin: 0 auto; padding: 1.5rem; display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: flex-end; justify-content: space-between; }
    .eyebrow { margin: 0; font-size: .75rem; font-weight: 500; letter-spacing: .06em; text-transform: uppercase; color: rgb(0 0 0 / .5); }
    h1 { margin: .25rem 0 0; font-size: 1.5rem; font-weight: 600; }
    .lede { margin: .375rem 0 0; max-width: 42rem; font-size: .875rem; color: rgb(0 0 0 / .62); }
    code { background: rgb(0 0 0 / .06); padding: 0 .25rem; border-radius: 4px; font-size: .8125rem; }
    .controls { display: flex; flex-wrap: wrap; gap: 1rem; font-size: .875rem; }
    .controls label { display: flex; flex-direction: column; gap: .25rem; }
    .controls span { font-size: .75rem; color: rgb(0 0 0 / .5); }
    select { font: inherit; padding: .5rem .75rem; border: 1px solid rgb(0 0 0 / .15); border-radius: 8px; background: #fff; }
    .preview { padding: 2.5rem 0; }
    .frame { padding: 0 1.25rem; }
    .state { margin-bottom: 3rem; }
    .state-head { display: flex; align-items: baseline; gap: .5rem; margin-bottom: .125rem; }
    .state-head h2 { margin: 0; font-size: 1.125rem; font-weight: 600; font-family: var(--teme-font-heading); }
    .tag { padding: .125rem .5rem; border-radius: 999px; font-size: .75rem; background: color-mix(in oklab, var(--teme-accent) 14%, transparent); }
    .note { margin: 0; font-size: .875rem; color: var(--teme-muted); }
    /* The article preview: a stand-in for a theme, setting the --teme-* tokens a real theme sets. */
    .preview { background: var(--teme-base); color: var(--teme-contrast); font: 400 1.0625rem/1.65 var(--teme-font-body); transition: background .2s, color .2s; }
    .preview .lc-name { font-family: var(--teme-font-heading); }
    .preview[data-theme="default"] { --teme-base: #fbfaf7; --teme-contrast: #1d1b16; --teme-accent: #2f5bd3; --teme-on-accent: #fff; --teme-font-body: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; --teme-font-heading: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
    .preview[data-theme="warm"] { --teme-base: #fbf8f3; --teme-contrast: #23201b; --teme-accent: #b3261e; --teme-on-accent: #fff; --teme-font-body: Charter, "Bitstream Charter", Georgia, serif; --teme-font-heading: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
    .preview[data-theme="forest"] { --teme-base: #f4f7f2; --teme-contrast: #17231a; --teme-accent: #2d6a3e; --teme-on-accent: #fff; --teme-font-body: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; --teme-font-heading: Georgia, serif; }
    .preview[data-theme="dark"] { --teme-base: #15171b; --teme-contrast: #e9e7e1; --teme-accent: #8fb3ff; --teme-on-accent: #0d1424; --teme-font-body: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; --teme-font-heading: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
    .preview { --teme-rule: color-mix(in oklab, var(--teme-contrast) 14%, var(--teme-base)); --teme-muted: color-mix(in oklab, var(--teme-contrast) 62%, var(--teme-base)); }
    .frame { margin-inline: auto; transition: max-width .25s ease; }
    .frame[data-width="article"] { max-width: 42rem; }
    .frame[data-width="phone"] { max-width: 23.4375rem; }
    /* The plugin's stylesheet, as shipped in dist/listing.css. */
<?= $css ?>
  </style>
</head>
<body>
  <header class="top">
    <div class="top-in">
      <div>
        <p class="eyebrow">Teme plugin · krafty-sprouts/listing-cards</p>
        <h1>Listing Cards: the Store listing card</h1>
        <p class="lede">Every state the card can be in, drawn by the plugin’s own PHP and its shipped stylesheet. Switch the theme and width to see how it follows the site. Generated by <code>tools/demo.php</code>.</p>
      </div>
      <div class="controls" role="group" aria-label="Preview controls">
        <label><span>Theme</span>
          <select id="theme">
            <option value="default">Clean light (blue accent)</option>
            <option value="warm">Warm magazine (red accent, serif body)</option>
            <option value="forest">Outdoors (green accent)</option>
            <option value="dark">Dark</option>
          </select>
        </label>
        <label><span>Width</span>
          <select id="width">
            <option value="article">Article column</option>
            <option value="phone">Phone (375px)</option>
          </select>
        </label>
      </div>
    </div>
  </header>

  <main class="preview" data-theme="default">
    <div class="frame" data-width="article">
<?php foreach ($sections as [$title, $note, $cards, $version]): ?>
      <section class="state">
        <div class="state-head">
          <h2><?= htmlspecialchars($title) ?></h2>
          <span class="tag"><?= in_array($version, ['0.1.0', '0.2.0'], true) ? 'In '.$version : 'Preview · '.$version ?></span>
        </div>
        <p class="note"><?= htmlspecialchars($note) ?></p>
<?php foreach ($cards as $html): ?>
        <div class="card-plugin card-plugin-listing-cards-listing" data-plugin-card="listing-cards:listing"><?= $html ?></div>
<?php endforeach; ?>
      </section>
<?php endforeach; ?>
    </div>
  </main>

  <script>
    const preview = document.querySelector('.preview');
    const frame = document.querySelector('.frame');
    document.getElementById('theme').addEventListener('change', (event) => { preview.dataset.theme = event.target.value; });
    document.getElementById('width').addEventListener('change', (event) => { frame.dataset.width = event.target.value; });
    document.querySelectorAll('.preview a').forEach((link) => link.addEventListener('click', (event) => event.preventDefault()));
  </script>
</body>
</html>
<?php
file_put_contents($out, (string) ob_get_clean());
fwrite(STDOUT, 'Wrote '.realpath($out).PHP_EOL);
