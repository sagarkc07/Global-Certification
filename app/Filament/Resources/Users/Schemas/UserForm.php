<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('username')
                    ->required()
                    ->maxLength(50)
                    ->regex(User::USERNAME_PATTERN)
                    ->validationMessages(['regex' => __('Use only letters, numbers, dots, dashes and underscores.')])
                    ->unique(ignoreRecord: true)
                    ->autocomplete('off')
                    ->helperText(__('Used to sign in. Staff can also sign in with their email.')),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->options(UserRole::class)
                    ->default(UserRole::Customer)
                    ->required()
                    ->disabled(fn (?User $record): bool => $record !== null && Gate::denies('changeRole', $record))
                    ->helperText(fn (?User $record) => $record !== null && Gate::denies('changeRole', $record)
                        ? __('You cannot change your own role.')
                        : null),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::defaults())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit'
                        ? __('Leave blank to keep the current password.')
                        : null),
            ]);
    }
}
