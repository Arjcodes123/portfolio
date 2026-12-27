<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10)->default('enquiry')->index();   // enquiry | updates | feedback
            $t->string('name', 120)->nullable();
            $t->string('email', 190)->nullable()->index();
            $t->string('phone', 40)->nullable();
            $t->string('service', 40)->nullable();
            $t->text('message')->nullable();
            $t->string('page', 190)->nullable();                   // where the form was
            $t->string('source', 80)->nullable();                  // campaign tag, else the site they came from
            $t->string('medium', 80)->nullable();
            $t->string('campaign', 80)->nullable();
            $t->string('country', 2)->nullable();
            $t->string('device', 10)->nullable();
            $t->string('status', 10)->default('new')->index();     // new | contacted | proposal | won | lost
            $t->unsignedInteger('value')->nullable();              // rupees, once known
            $t->text('note')->nullable();
            $t->timestamp('consent_at')->nullable();               // said yes to emails about news
            $t->timestamps();
        });

        Schema::table('analytics_events', function (Blueprint $t) {
            $t->string('source', 80)->nullable();
            $t->string('medium', 80)->nullable();
            $t->string('campaign', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
        Schema::table('analytics_events', fn (Blueprint $t) => $t->dropColumn(['source', 'medium', 'campaign']));
    }
};
