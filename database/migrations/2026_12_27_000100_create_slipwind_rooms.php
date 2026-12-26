<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slipwind_rooms', function (Blueprint $t) {
            $t->id();
            $t->string('code', 5)->unique();                // what the host reads out to friends
            $t->string('key_hash', 64);                     // only the host's game knows the key
            $t->string('state', 8)->default('open');        // open | full | racing
            $t->unsignedTinyInteger('places')->default(3);  // how many more friends the host has room for
            $t->timestamp('seen_at')->index();              // last time the host's game called
            $t->timestamp('created_at')->index();
        });

        // One friend asking to be let in: the connection offer, then the host's answer. Both hold network addresses,
        // so the offer goes once it is answered, and the rest within minutes or with the room.
        Schema::create('slipwind_room_joins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('slipwind_room_id')->constrained()->cascadeOnDelete();
            $t->string('key_hash', 64)->unique();
            $t->text('offer')->nullable();
            $t->text('answer')->nullable();
            $t->timestamp('seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slipwind_room_joins');
        Schema::dropIfExists('slipwind_rooms');
    }
};
