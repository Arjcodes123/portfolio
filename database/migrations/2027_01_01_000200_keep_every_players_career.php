<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Players sign in with their email address and a six-digit code. There are no passwords.
        Schema::create('players', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->timestamp('seen_at')->nullable();
            $t->timestamps();
        });
        Schema::create('player_codes', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('hash', 64);
            $t->unsignedTinyInteger('tries')->default(0);
            $t->timestamp('expires_at');
        });
        Schema::create('player_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('player_id')->constrained()->cascadeOnDelete();
            $t->string('hash', 64)->unique();
            $t->timestamps();
        });

        // One career for each player and game. "rev" counts its versions; "forced" is the last one that every device must
        // take over even if its own copy has more in it (a restore by the admin, or the player starting over).
        Schema::create('careers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('player_id')->constrained()->cascadeOnDelete();
            $t->string('game', 40);
            $t->longText('save');
            $t->unsignedBigInteger('progress')->default(0);
            $t->unsignedInteger('rev')->default(1);
            $t->unsignedInteger('forced')->default(0);
            $t->unsignedBigInteger('writer')->default(0);      // the device that sent it, and its own clock then
            $t->unsignedBigInteger('sent')->default(0);
            $t->timestamps();
            $t->unique(['player_id', 'game']);
        });
        Schema::create('career_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('career_id')->constrained()->cascadeOnDelete();
            $t->longText('save');
            $t->unsignedBigInteger('progress')->default(0);
            $t->string('why', 20);
            $t->timestamps();
        });

        Schema::table('slipwind_orders', function (Blueprint $t) {
            $t->unsignedBigInteger('player_id')->nullable()->index();
            $t->timestamp('mailed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('slipwind_orders', function (Blueprint $t) {
            $t->dropIndex(['player_id']);
            $t->dropColumn(['player_id', 'mailed_at']);
        });
        foreach (['career_versions', 'careers', 'player_devices', 'player_codes', 'players'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
