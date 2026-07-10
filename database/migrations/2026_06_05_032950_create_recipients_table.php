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
        Schema::create('m_recipients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('country_code', 3);
            $table->string('name');
            $table->string('bank_account');
            $table->json('extra_details')->nullable(); // ← field tambahan per negara
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('m_users')->onDelete('cascade');
            $table->foreign('country_code')->references('code')->on('m_countries')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_recipients');
    }
};
