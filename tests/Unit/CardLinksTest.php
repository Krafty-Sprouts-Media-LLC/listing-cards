<?php

/**
 * Tests for finding the Store listing cards' links in a published document.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\Body\CardLinks;

function listingCardNode(string $link, string $card = 'listing-cards:listing'): array
{
    return ['type' => 'plugin-card', 'attrs' => ['id' => 'n'.crc32($link.$card), 'card' => $card, 'values' => ['link' => $link, 'style' => 'compact']]];
}

it('finds the links of this plugin’s cards in document order, wherever they sit', function (): void {
    $document = ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Intro']]],
        listingCardNode('https://wordpress.org/plugins/akismet/'),
        ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [listingCardNode('https://wordpress.org/themes/astra/')]]]],
        ['type' => 'blockquote', 'content' => [listingCardNode(' https://wordpress.org/plugins/jetpack/ ')]],
        listingCardNode('https://wordpress.org/plugins/akismet/'),
    ]];

    expect(CardLinks::in($document))->toBe([
        'https://wordpress.org/plugins/akismet/',
        'https://wordpress.org/themes/astra/',
        'https://wordpress.org/plugins/jetpack/',
        'https://wordpress.org/plugins/akismet/',
    ]);
});

it('ignores other plugins’ cards, core nodes and cards with no link', function (): void {
    $document = ['type' => 'doc', 'content' => [
        listingCardNode('https://wordpress.org/plugins/akismet/', 'ads:ad-slot'),
        ['type' => 'image', 'attrs' => ['src' => 'x', 'link' => 'https://wordpress.org/plugins/akismet/']],
        ['type' => 'plugin-card', 'attrs' => ['card' => 'listing-cards:listing', 'values' => ['link' => '']]],
        ['type' => 'plugin-card', 'attrs' => ['card' => 'listing-cards:listing', 'values' => ['link' => ['not text']]]],
        ['type' => 'plugin-card', 'attrs' => ['card' => 'listing-cards:listing']],
    ]];

    expect(CardLinks::in($document))->toBe([]);
});
