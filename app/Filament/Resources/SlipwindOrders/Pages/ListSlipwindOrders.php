<?php

namespace App\Filament\Resources\SlipwindOrders\Pages;

use App\Filament\Resources\SlipwindOrders\SlipwindOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListSlipwindOrders extends ListRecords
{
    protected static string $resource = SlipwindOrderResource::class;

    public function getSubheading(): ?string
    {
        return 'Approving a payment opens the full game for that email address and tells the buyer.';
    }
}
