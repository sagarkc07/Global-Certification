<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendPasswordReset')
                ->label(__('Send password reset email'))
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(fn (User $record): string => __('A link to choose a new password will be emailed to :email. It expires after :minutes minutes.', [
                    'email' => $record->email,
                    'minutes' => config('auth.passwords.users.expire'),
                ]))
                ->action(fn (User $record) => $this->sendPasswordReset($record)),
            DeleteAction::make(),
        ];
    }

    private function sendPasswordReset(User $record): void
    {
        try {
            $status = Password::broker()->sendResetLink(['email' => $record->email]);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        $status === Password::RESET_LINK_SENT
            ? Notification::make()->success()->title(__('Reset link sent to :email', ['email' => $record->email]))->send()
            : Notification::make()->warning()->title(__((string) $status))->send();
    }

    /**
     * `role` is not mass assignable, so it must be set explicitly and only when allowed.
     *
     * @param  User  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $role = $data['role'] ?? null;
        unset($data['role']);

        $record->fill($data);

        if ($role !== null && Gate::allows('changeRole', $record)) {
            $record->forceFill([
                'role' => $role instanceof UserRole ? $role : UserRole::from((string) $role),
            ]);
        }

        $record->save();

        return $record;
    }
}
