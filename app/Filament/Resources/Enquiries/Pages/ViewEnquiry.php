<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Support\ViewSubmission;

class ViewEnquiry extends ViewSubmission
{
    protected static string $resource = EnquiryResource::class;
}
