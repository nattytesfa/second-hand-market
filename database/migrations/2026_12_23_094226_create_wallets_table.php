<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One internal ledger wallet per user. Balance is available (released)
     * funds only; escrow holds are tracked separately on order_escrows.
     */
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('currency', 3)->default('ETB');
            $table->decimal('balance', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
