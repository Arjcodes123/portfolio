<?php

namespace App\Foundation;

use Illuminate\Foundation\Application as BaseApplication;

/**
 * The server copy ships without composer.json (so the host does not run
 * Composer on deploy), so the app namespace is set here instead of being
 * read from that file.
 */
class Application extends BaseApplication
{
    protected $namespace = 'App\\';
}
