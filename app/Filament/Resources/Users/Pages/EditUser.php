<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn (): bool => $this->record->is(auth()->user()))];
    }

    /**
     * `role` is not mass-assignable on purpose; set it explicitly here (admins only reach this page).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (array_key_exists('role', $data)) {
            $record->forceFill(['role' => $data['role']]);
        }

        $record->fill($data)->save();

        return $record;
    }
}
