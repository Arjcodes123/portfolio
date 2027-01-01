<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Pages lost the .html in their address. Earlier visits get the new address too, so that reports do not split in two. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('analytics_events')->where('path', 'like', '/%.html')->where('path', 'not like', '/%/%')
            ->select('path')->distinct()->pluck('path')
            ->each(fn (string $path) => DB::table('analytics_events')->where('path', $path)->update(['path' => substr($path, 0, -5)]));
    }

    public function down(): void
    {
        // The old addresses redirect to the new ones, so there is nothing to put back.
    }
};
