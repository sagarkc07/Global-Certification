<?php

namespace App\Filament\Resources\FestivalGreetings\Pages;

use App\Filament\Resources\FestivalGreetings\FestivalGreetingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFestivalGreeting extends EditRecord
{
    protected static string $resource = FestivalGreetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            FestivalGreetingResource::previewAction()->color('primary'),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FestivalGreetingResource::normalize($data);
    }
}
