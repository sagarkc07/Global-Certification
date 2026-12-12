<?php

namespace App\Filament\Resources\FestivalGreetings\Pages;

use App\Filament\Resources\FestivalGreetings\FestivalGreetingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFestivalGreeting extends CreateRecord
{
    protected static string $resource = FestivalGreetingResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FestivalGreetingResource::normalize($data);
    }
}
