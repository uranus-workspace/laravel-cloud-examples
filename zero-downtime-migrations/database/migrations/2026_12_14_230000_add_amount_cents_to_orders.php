<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 of 3 (expand): add the new column next to the old one. Both are
 * nullable, so the release still running, which only knows total_cents,
 * keeps inserting rows, and the next release can stop writing total_cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('amount_cents')->nullable();
            $table->unsignedInteger('total_cents')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('amount_cents');
        });
    }
};
