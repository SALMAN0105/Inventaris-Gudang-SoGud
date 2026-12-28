<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_quantity_histories', function (Blueprint $table) {
            $table->id();
            $table->string('entry_type', 10);
            $table->unsignedBigInteger('entry_id');
            $table->unsignedInteger('old_quantity');
            $table->unsignedInteger('new_quantity');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->index(['entry_type', 'entry_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_quantity_histories');
    }
};
