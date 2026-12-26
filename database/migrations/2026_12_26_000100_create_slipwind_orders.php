<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slipwind_orders', function (Blueprint $t) {
            $t->id();
            $t->string('token', 40)->unique();              // the buyer's private link
            $t->string('email');
            $t->string('screenshot');                       // file name in storage/app/private/slipwind/shots
            $t->string('screenshot_hash', 40)->index();
            $t->string('status')->default('waiting')->index(); // waiting | approved | rejected
            $t->string('txn_id')->nullable()->unique();     // typed by the admin, one payment unlocks once
            $t->string('code', 200)->nullable()->unique();  // unlock code the game checks
            $t->string('note', 300)->nullable();            // why it was turned down
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slipwind_orders');
    }
};
