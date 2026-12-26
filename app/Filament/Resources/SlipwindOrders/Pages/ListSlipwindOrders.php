<?php

namespace App\Filament\Resources\SlipwindOrders\Pages;

use App\Filament\Resources\SlipwindOrders\SlipwindOrderResource;
use App\Support\SlipwindShop;
use Filament\Resources\Pages\ListRecords;

class ListSlipwindOrders extends ListRecords
{
    protected static string $resource = SlipwindOrderResource::class;

    public function getSubheading(): ?string
    {
        return count(SlipwindShop::freeCodes()).' unlock codes left';
    }
}
