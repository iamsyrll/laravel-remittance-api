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
        Schema::create('m_countries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 3)->unique();
            $table->string('name');
            $table->json('required_fields'); //: field dinamis per negara
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_countries');
    }
};
