<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Composite indexes for the public catalogue: visibility plus the three
     * supported sort orders, and the featured window lookup.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'items_status_created_at_index');
            $table->index(['status', 'price'], 'items_status_price_index');
            $table->index(['is_featured', 'featured_until'], 'items_featured_window_index');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropIndex('items_status_created_at_index');
            $table->dropIndex('items_status_price_index');
            $table->dropIndex('items_featured_window_index');
        });
    }
};
