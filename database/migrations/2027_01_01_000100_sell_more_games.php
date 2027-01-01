<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The orders table began with Slipwind and keeps its name. It now holds the payments for every game.
        Schema::table('slipwind_orders', function (Blueprint $t) {
            $t->string('game', 40)->default('slipwind')->index();
        });

        // One row for each device of a buyer, so that two devices can never overwrite each other. The game adds them up.
        Schema::create('game_saves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('slipwind_orders')->cascadeOnDelete();
            $t->string('device', 24);
            $t->longText('save');
            $t->timestamps();
            $t->unique(['order_id', 'device']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_saves');
        Schema::table('slipwind_orders', function (Blueprint $t) {
            $t->dropIndex(['game']);
            $t->dropColumn('game');
        });
    }
};
