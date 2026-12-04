<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // Prepare only. Never convert an existing test destination or activate production.
        DB::table('destinations')->insertOrIgnore([
            'name' => 'Jupiter Daily Signal',
            'mode' => 'production',
            'scope' => 'public',
            'chat_id' => (string) config('market.production_chat_id'),
            'enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void {
        // Retain destination identities referenced by historical publication/audit records.
        DB::table('destinations')->where('mode', 'production')->update(['enabled' => false]);
    }
};
