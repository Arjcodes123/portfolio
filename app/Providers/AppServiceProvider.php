<?php

namespace App\Providers;

use App\Mail\HostingerMailTransport;
use App\Mail\PhpMailTransport;
use App\Support\GeoCountry;
use App\Support\Installer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Password reset and other admin mail goes out through the server's own mail(), from arj@arjcodes.com.
        Mail::extend('phpmail', fn () => HostingerMailTransport::make(new PhpMailTransport((string) config('mail.from.address'))));

        // No SSH on this host: the first web request after a deploy runs new migrations and makes sure the
        // admin account exists. Tests set up their own database.
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            Installer::runIfNeeded();
            GeoCountry::updateInBackgroundIfDue();
        }
    }
}
