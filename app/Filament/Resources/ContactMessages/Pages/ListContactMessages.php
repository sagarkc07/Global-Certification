<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Support\ListSubmissions;

class ListContactMessages extends ListSubmissions
{
    protected static string $resource = ContactMessageResource::class;
}
