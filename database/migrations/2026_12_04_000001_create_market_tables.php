<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) { $t->string('role')->default('editor'); });
        Schema::create('articles', function (Blueprint $t) {
            $t->id(); $t->string('category'); $t->string('title_km'); $t->string('title_en');
            $t->text('body_km'); $t->text('body_en'); $t->string('source_url', 1000)->nullable();
            $t->boolean('published')->default(false); $t->boolean('sample')->default(true); $t->timestamps();
        });
        Schema::create('prices', function (Blueprint $t) {
            $t->id(); $t->string('instrument'); $t->decimal('value', 16, 4); $t->string('unit');
            $t->string('source'); $t->string('source_url', 1000); $t->dateTime('observed_at');
            $t->string('kind'); $t->boolean('sample')->default(true); $t->boolean('published')->default(false); $t->timestamps();
        });
        Schema::create('signals', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('direction');
            $t->decimal('entry_low',16,4); $t->decimal('entry_high',16,4)->nullable(); $t->decimal('stop_loss',16,4);
            $t->json('targets'); $t->text('analysis'); $t->dateTime('signal_at'); $t->string('status')->default('draft');
            $t->string('original_url',1000)->nullable(); $t->boolean('sample')->default(true); $t->timestamps();
        });
        Schema::create('outcomes', function (Blueprint $t) {
            $t->id(); $t->foreignId('signal_id')->constrained(); $t->foreignId('user_id')->constrained();
            $t->string('triggered'); $t->string('result'); $t->text('evidence'); $t->boolean('chronology_confirmed')->default(false);
            $t->dateTime('occurred_at'); $t->timestamps();
        });
        Schema::create('corrections', function (Blueprint $t) {
            $t->id(); $t->foreignId('signal_id')->constrained(); $t->foreignId('user_id')->constrained(); $t->text('text'); $t->timestamps();
        });
        Schema::create('closed_trades', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('reference'); $t->string('account_type');
            $t->string('currency',3); $t->decimal('gross',18,4); $t->decimal('commission',18,4); $t->decimal('fees',18,4);
            $t->decimal('swap',18,4); $t->dateTime('closed_at'); $t->text('notes'); $t->boolean('sample')->default(true); $t->timestamps();
            $t->unique(['reference','account_type']);
        });
        Schema::create('destinations', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('mode'); $t->string('scope'); $t->string('chat_id')->unique();
            $t->boolean('enabled')->default(false); $t->timestamps();
        });
        Schema::create('publications', function (Blueprint $t) {
            $t->id(); $t->string('source_type'); $t->unsignedBigInteger('source_id'); $t->foreignId('destination_id')->constrained();
            $t->text('content'); $t->string('digest',64)->unique(); $t->string('status')->default('preview');
            $t->foreignId('created_by')->constrained('users'); $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->foreignId('sent_by')->nullable()->constrained('users'); $t->dateTime('approved_at')->nullable();
            $t->dateTime('sent_at')->nullable(); $t->dateTime('scheduled_at')->nullable();
            $t->string('message_id')->nullable(); $t->unsignedInteger('attempts')->default(0); $t->string('error_code')->nullable();
            $t->text('review_note')->nullable(); $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) { $t->id(); $t->string('key')->unique(); $t->boolean('enabled')->default(false); $t->text('approval_note')->nullable(); $t->timestamps(); });
        Schema::create('audit_events', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->nullable()->constrained(); $t->string('action'); $t->string('subject'); $t->text('detail')->nullable(); $t->timestamps(); });
    }
    public function down(): void {
        foreach (['audit_events','settings','publications','destinations','closed_trades','corrections','outcomes','signals','prices','articles'] as $table) Schema::dropIfExists($table);
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('role'));
    }
};
