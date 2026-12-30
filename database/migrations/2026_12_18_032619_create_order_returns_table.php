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
        Schema::create('order_returns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUlid('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at');
            $table->json('criteria');
            $table->text('inspection_notes')->nullable();
            $table->decimal('refund_amount', 10, 2);
            $table->string('refund_status')->default('processing');
            $table->string('stripe_refund_id')->nullable()->unique();
            $table->string('stripe_idempotency_key')->unique();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['order_id', 'refund_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_returns');
    }
};
