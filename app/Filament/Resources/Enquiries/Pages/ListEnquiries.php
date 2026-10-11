<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Support\ListSubmissions;

class ListEnquiries extends ListSubmissions
{
    protected static string $resource = EnquiryResource::class;
}
