<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('signals', function (Blueprint $table) {
            $table->decimal('risk_percent', 5, 2)->nullable();
            $table->decimal('reward_percent', 5, 2)->nullable();
        });
        // Existing snapshots remain plain text, with no formatting entities.
        Schema::table('publications', fn(Blueprint $table) => $table->json('entities')->nullable());
    }

    public function down(): void {
        Schema::table('publications', fn(Blueprint $table) => $table->dropColumn('entities'));
        Schema::table('signals', fn(Blueprint $table) => $table->dropColumn(['risk_percent', 'reward_percent']));
    }
};
