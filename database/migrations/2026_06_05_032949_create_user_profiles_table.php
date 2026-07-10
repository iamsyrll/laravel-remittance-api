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
        Schema::create('m_user_profiles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->date('birth_date');
            $table->string('nationality');
            $table->string('phone_number');
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('identity_number');
            $table->text('address');
            $table->string('identity_card');
            $table->string('selfie');
            $table->enum('status', ['PENDING', 'VERIFIED', 'REJECTED'])->default('PENDING');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('m_users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_user_profiles');
    }
};
