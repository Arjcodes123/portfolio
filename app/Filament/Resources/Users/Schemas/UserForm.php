<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->required(),
                TextInput::make('username')
                    ->helperText('Can be used instead of the email address to log in.')
                    ->alphaDash()
                    ->maxLength(60)
                    ->unique(ignoreRecord: true),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                Select::make('role')
                    ->options(UserRole::class)
                    ->placeholder('No admin access')
                    ->helperText('Admin: everything. Editor: blog posts only.')
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) === true)
                    ->dehydrated(fn (?User $record): bool => $record?->is(auth()->user()) !== true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->minLength(12)
                    ->required(fn (?User $record): bool => $record === null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (?User $record): string => $record ? 'Leave empty to keep the current password.' : 'At least 12 characters.'),
            ])->columns(2),
        ])->columns(1);
    }
}
