<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Written by `orders:simulate`, outside the orders table so a broken schema cannot hide its own errors. */
    public function up(): void
    {
        Schema::create('traffic_samples', function (Blueprint $table) {
            $table->id();
            $table->string('release', 40);
            $table->unsignedInteger('ok')->default(0);
            $table->unsignedInteger('errors')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('period_start', 3);
            $table->timestamp('period_end', 3);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_samples');
    }
};
