<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $t) {
            $t->id();
            $t->timestamp('occurred_at')->index();
            $t->string('name', 32);
            $t->string('path', 190)->index();
            $t->string('product', 80)->nullable();
            $t->string('placement', 40)->nullable();
            $t->string('detail', 80)->nullable();
            $t->string('referrer_host', 120)->nullable();
            $t->string('device', 10);
            $t->string('visitor', 16);
            $t->index(['name', 'occurred_at']);
            $t->index(['product', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
