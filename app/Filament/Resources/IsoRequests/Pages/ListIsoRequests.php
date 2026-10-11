<?php

namespace App\Filament\Resources\IsoRequests\Pages;

use App\Filament\Resources\IsoRequests\IsoRequestResource;
use App\Filament\Support\ListSubmissions;

class ListIsoRequests extends ListSubmissions
{
    protected static string $resource = IsoRequestResource::class;
}
