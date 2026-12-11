<?php

/**
 * Creates the listing library and the table of where listings are used.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_cards_listings', function (Blueprint $table): void {
            $table->char('id', 26)->primary();
            $table->text('source');
            $table->text('external_id');
            $table->string('country', 2)->default('');
            $table->jsonb('data')->nullable();
            $table->text('status')->default('pending');
            $table->text('error')->nullable();
            $table->timestampTz('fetched_at')->nullable();
            $table->timestampTz('checked_at')->nullable();
            $table->timestampTz('created_at')->nullable();
            $table->unique(['source', 'external_id', 'country']);
            $table->index('checked_at');
        });

        Schema::create('listing_cards_uses', function (Blueprint $table): void {
            $table->char('listing_id', 26);
            $table->text('item_id');
            $table->primary(['listing_id', 'item_id']);
            $table->index('item_id');
            $table->foreign('listing_id')->references('id')->on('listing_cards_listings')->cascadeOnDelete();
        });
    }
};
