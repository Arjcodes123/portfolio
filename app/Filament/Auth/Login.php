<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

/**
 * Filament's login, but the first field takes the username (ARJcookie) or the email address.
 */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Username or email')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->maxLength(255);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = trim((string) $data['email']);

        if (! str_contains($login, '@')) {
            $login = User::query()->whereRaw('lower(username) = ?', [mb_strtolower($login)])->value('email') ?? $login;
        }

        return [
            'email' => $login,
            'password' => $data['password'],
        ];
    }
}
