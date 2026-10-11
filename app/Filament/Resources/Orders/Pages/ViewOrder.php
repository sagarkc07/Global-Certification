<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\ViewSubmission;

class ViewOrder extends ViewSubmission
{
    protected static string $resource = OrderResource::class;
}
