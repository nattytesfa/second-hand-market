<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('requested_item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('offered_item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('message')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['receiver_id', 'status']);
            $table->index(['requester_id', 'status']);
            $table->index(['requested_item_id', 'status']);
            $table->index(['offered_item_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_offers');
    }
};
