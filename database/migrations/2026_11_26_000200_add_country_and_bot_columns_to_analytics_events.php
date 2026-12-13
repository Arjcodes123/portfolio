<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analytics_events', function (Blueprint $t) {
            $t->string('country', 2)->nullable()->index();
            $t->string('returning_id', 16)->nullable()->index();
            $t->boolean('suspect')->default(false);
            $t->string('suspect_reason', 24)->nullable();
            $t->index('visitor');
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $t) {
            $t->dropIndex(['visitor']);
            $t->dropColumn(['country', 'returning_id', 'suspect', 'suspect_reason']);
        });
    }
};
