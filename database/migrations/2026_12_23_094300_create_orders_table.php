<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A purchase order for a single listing. Buyer pays via Chapa; funds are
     * held in escrow until the buyer confirms receipt (admin can resolve disputes).
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('ETB');
            $table->string('status', 30)->default('pending_payment');
            // pending_payment, paid_held, completed, cancelled, refunded, disputed, release_pending_admin
            $table->string('payment_provider', 30)->nullable(); // chapa
            $table->string('payment_reference')->nullable()->unique(); // tx_ref
            $table->string('provider_checkout_url', 2048)->nullable();
            $table->string('provider_transaction_id')->nullable(); // chapa reference/id
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('buyer_confirmed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
            $table->index(['item_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
