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
        Schema::create('t_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('recipient_id');
            $table->unsignedBigInteger('user_voucher_id')->nullable();
            $table->string('midtrans_order_id')->nullable();
            $table->string('payment_url')->nullable();
            $table->decimal('amount_idr', 15, 2);
            $table->decimal('amount_foreign', 15, 2);
            $table->decimal('exchange_rate', 15, 4);
            $table->string('currency_code', 10);
            $table->decimal('discount_applied', 15, 2)->default(0);
            $table->enum('status', [
                'PENDING_PAYMENT',
                'PAID',
                'PROCESSING',
                'COMPLETED',
                'FAILED',
                'ADMIN_REVIEW',
            ])->default('PENDING_PAYMENT');
            $table->integer('points_earned')->default(0);
            $table->json('midtrans_logs')->nullable();
            $table->json('transfer_logs')->nullable();
            $table->timestamp('expired_date')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('m_users')->onDelete('cascade');
            $table->foreign('recipient_id')->references('id')->on('m_recipients')->onDelete('cascade');
            $table->foreign('user_voucher_id')->references('id')->on('t_user_vouchers')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_transactions');
    }
};
