<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            // Ethiopian Birr: up to 999,999,999.99 with two decimal places.
            $table->decimal('price', 12, 2);
            $table->boolean('is_negotiable')->default(false);
            $table->string('condition');
            $table->string('reason_for_selling')->nullable();
            $table->unsignedSmallInteger('purchase_year')->nullable();
            $table->json('attributes')->nullable();
            $table->string('status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('featured_until')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('condition');
            $table->index('is_featured');
            $table->index(['status', 'category_id']);
            $table->index(['status', 'area_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
