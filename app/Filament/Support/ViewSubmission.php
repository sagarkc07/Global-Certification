<?php

namespace App\Filament\Support;

use App\Models\Contracts\Submission;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

abstract class ViewSubmission extends ViewRecord
{
    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof Submission ? $record->senderName() : parent::getTitle();
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return $record instanceof Submission ? $record->reference() : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Submissions::replyAction(),
            Submissions::updateStatusAction(),
            DeleteAction::make(),
        ];
    }
}
