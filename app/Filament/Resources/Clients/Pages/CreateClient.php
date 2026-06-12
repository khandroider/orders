<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Enums\ClientRole;
use App\Filament\Resources\Clients\ClientResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateClient extends CreateRecord
{
    protected static string $resource = ClientResource::class;

    protected ClientRole|string|null $pendingRole = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingRole = $data['role'] ?? ClientRole::Regular;
        unset($data['role']);

        $password = $data['password'] ?? Str::random(32);
        unset($data['password']);

        // Every client gets a login account.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($password),
        ]);

        $data['user_id'] = $user->getKey();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->setRole($this->pendingRole);
    }
}
