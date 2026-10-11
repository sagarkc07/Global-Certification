<?php

namespace App\Filament\Support;

use App\Enums\SubmissionStatus;
use App\Models\Contracts\Submission;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Table columns, filters, actions and panels shared by the four request inboxes.
 */
final class Submissions
{
    public static function referenceColumn(): TextColumn
    {
        return TextColumn::make('id')
            ->label('Ref.')
            ->formatStateUsing(fn (Model $record): string => $record instanceof Submission ? $record->reference() : '')
            ->fontFamily('mono')
            ->size('sm')
            ->color('gray')
            ->sortable()
            ->visibleFrom('md');
    }

    /**
     * Hidden on phones, where the inbox tabs already show which status a request has.
     */
    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')->badge()->sortable()->visibleFrom('md');
    }

    public static function receivedColumn(): TextColumn
    {
        return TextColumn::make('created_at')
            ->label('Received')
            ->since()
            ->dateTimeTooltip('j M Y, g:i A')
            ->sortable();
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')->options(SubmissionStatus::class)->multiple();
    }

    public static function receivedFilter(): Filter
    {
        return Filter::make('received')
            ->schema([
                DatePicker::make('from')->label('Received from')->native(false),
                DatePicker::make('until')->label('Received until')->native(false),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date)))
            ->indicateUsing(fn (array $data): array => array_values(array_filter([
                ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
            ])));
    }

    public static function updateStatusAction(): Action
    {
        return Action::make('updateStatus')
            ->label('Update status')
            ->icon(Heroicon::OutlinedArrowPath)
            ->modalHeading(fn (Model $record): string => 'Update '.($record instanceof Submission ? $record->reference() : 'status'))
            ->modalWidth('lg')
            ->fillForm(fn (Model $record): array => [
                'status' => $record->getAttribute('status'),
                'internal_notes' => $record->getAttribute('internal_notes'),
            ])
            ->schema([
                Select::make('status')->options(SubmissionStatus::class)->required()->native(false),
                Textarea::make('internal_notes')
                    ->label('Internal notes')
                    ->helperText('Only staff see these notes.')
                    ->rows(4)
                    ->maxLength(5000),
            ])
            ->action(function (Model $record, array $data): void {
                $record->forceFill([
                    'status' => $data['status'],
                    'internal_notes' => $data['internal_notes'] ?? null,
                ])->save();
            })
            ->successNotificationTitle('Status updated')
            ->authorize('update');
    }

    public static function replyAction(): Action
    {
        return Action::make('reply')
            ->label('Reply by email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->url(fn (Model $record): string => 'mailto:'.$record->getAttribute('email').'?subject='.rawurlencode(
                'Re: '.config('app.name').' '.($record instanceof Submission ? $record->reference() : ''),
            ));
    }

    /**
     * @return array<int, TextEntry>
     */
    public static function contactEntries(string $nameField = 'name', ?string $companyField = 'company'): array
    {
        return array_values(array_filter([
            TextEntry::make($nameField)->label('Name'),
            $companyField !== null ? TextEntry::make($companyField)->label('Company')->placeholder('—') : null,
            TextEntry::make('email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->url(fn (?string $state): ?string => $state ? 'mailto:'.$state : null)
                ->copyable(),
            TextEntry::make('phone')
                ->icon(Heroicon::OutlinedPhone)
                ->url(fn (?string $state): ?string => $state ? 'tel:'.preg_replace('/[^0-9+]/', '', $state) : null)
                ->copyable()
                ->placeholder('—'),
        ]));
    }

    /**
     * Status, dates and staff notes, shown beside every request.
     */
    public static function trackingSection(): Section
    {
        return Section::make('Tracking')
            ->schema([
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Received')->dateTime('j M Y, g:i A'),
                TextEntry::make('updated_at')->label('Last updated')->since(),
                TextEntry::make('internal_notes')->label('Internal notes')->placeholder('No notes yet')->prose(),
            ]);
    }
}
