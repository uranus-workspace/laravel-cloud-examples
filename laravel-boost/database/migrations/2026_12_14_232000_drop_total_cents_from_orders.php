<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 3 of 3 (contract): the release still running no longer mentions
 * total_cents, so the column can go, and every row now has amount_cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('total_cents');
            $table->unsignedInteger('amount_cents')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('total_cents')->nullable();
            $table->unsignedInteger('amount_cents')->nullable()->change();
        });
    }
};
