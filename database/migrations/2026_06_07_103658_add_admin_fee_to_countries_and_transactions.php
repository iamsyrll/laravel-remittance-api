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
    Schema::table('m_countries', function (Blueprint $table) {
        $table->decimal('admin_fee', 15, 2)->default(0)->after('required_fields');
    });

    Schema::table('t_transactions', function (Blueprint $table) {
        $table->decimal('admin_fee', 15, 2)->default(0)->after('discount_applied');
    });
}

    public function down(): void
    {
        Schema::table('m_countries', function (Blueprint $table) {
            $table->dropColumn('admin_fee');
        });

        Schema::table('t_transactions', function (Blueprint $table) {
            $table->dropColumn('admin_fee');
        });
    }
};
