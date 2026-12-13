<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();          // served at /blog/{slug}
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();       // HTML from the rich editor
            $t->string('cover_image')->nullable(); // path on the uploads disk
            $t->string('cover_alt')->nullable();
            $t->string('status')->default('draft')->index(); // draft | published
            $t->timestamp('published_at')->nullable()->index();
            $t->string('meta_title')->nullable();
            $t->string('meta_description', 320)->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
