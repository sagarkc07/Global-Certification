<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Support\ViewSubmission;

class ViewContactMessage extends ViewSubmission
{
    protected static string $resource = ContactMessageResource::class;
}
