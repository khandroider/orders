<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Enums\ClientRole;
use App\Filament\Resources\Clients\ClientResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditClient extends EditRecord
{
    protected static string $resource = ClientResource::class;

    protected ClientRole|string|null $pendingRole = null;

    protected ?string $pendingPassword = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role'] = $this->record->role?->value;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingRole = $data['role'] ?? null;
        unset($data['role']);

        $this->pendingPassword = $data['password'] ?? null;
        unset($data['password']);

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->pendingRole !== null) {
            $this->record->setRole($this->pendingRole);
        }

        // Keep the login account in sync with the client profile.
        $this->record->user?->update(array_filter([
            'name' => $this->record->name,
            'email' => $this->record->email,
            'password' => filled($this->pendingPassword) ? Hash::make($this->pendingPassword) : null,
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
