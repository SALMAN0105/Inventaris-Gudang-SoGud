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
        if (Schema::hasTable('bahan_masuk') && !Schema::hasColumn('bahan_masuk', 'sisa_peralihan')) {
            Schema::table('bahan_masuk', function (Blueprint $table) {
                $table->integer('sisa_peralihan')->default(0)->after('keterangan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bahan_masuk') && Schema::hasColumn('bahan_masuk', 'sisa_peralihan')) {
            Schema::table('bahan_masuk', function (Blueprint $table) {
                $table->dropColumn('sisa_peralihan');
            });
        }
    }
};
