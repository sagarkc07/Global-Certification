<?php

namespace App\Filament\Resources\FestivalGreetings\Pages;

use App\Filament\Resources\FestivalGreetings\FestivalGreetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFestivalGreetings extends ListRecords
{
    protected static string $resource = FestivalGreetingResource::class;

    public function getSubheading(): string
    {
        return 'A full-screen greeting with confetti and fireworks, shown once per visit while a festival is on.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
