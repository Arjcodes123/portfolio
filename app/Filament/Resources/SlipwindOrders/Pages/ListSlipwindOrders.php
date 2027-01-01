<?php

namespace App\Filament\Resources\SlipwindOrders\Pages;

use App\Filament\Resources\SlipwindOrders\SlipwindOrderResource;
use App\Support\Games;
use App\Support\SlipwindShop;
use Filament\Resources\Pages\ListRecords;

class ListSlipwindOrders extends ListRecords
{
    protected static string $resource = SlipwindOrderResource::class;

    public function getSubheading(): ?string
    {
        return 'Unlock codes left: '.collect(Games::ALL)->map(fn (array $g, string $slug): string => $g['name'].' '.count(SlipwindShop::freeCodes($slug)))->implode(', ');
    }
}
