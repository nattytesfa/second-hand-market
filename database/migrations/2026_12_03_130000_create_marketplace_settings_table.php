<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single settings row keeps marketplace configuration editable by
     * administrators without duplicating any of the existing item columns.
     */
    public function up(): void
    {
        Schema::create('marketplace_settings', function (Blueprint $table): void {
            $table->id();
            $table->decimal('featured_listing_price', 12, 2)->default(0);
            $table->unsignedSmallInteger('featured_listing_duration_days')->default(7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_settings');
    }
};
