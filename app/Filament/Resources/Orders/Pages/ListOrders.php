<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\ListSubmissions;

class ListOrders extends ListSubmissions
{
    protected static string $resource = OrderResource::class;
}
