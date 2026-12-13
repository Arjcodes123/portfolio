<?php

namespace App\Console\Commands;

use App\Support\GeoCountry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('analytics:update-geo')]
#[Description('Download the free DB-IP country database used for visitor countries')]
class UpdateGeoDatabase extends Command
{
    public function handle(): int
    {
        $month = GeoCountry::update();

        if ($month === null) {
            $this->error('Could not download the country database. The current one is kept.');

            return self::FAILURE;
        }

        $this->info('Country database updated from '.$month.'.');

        return self::SUCCESS;
    }
}
