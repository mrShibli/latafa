<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

/**
 * @property User $record
 */
class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (): bool => StaffResource::isSelf($this->record) || $this->record->isLastSuperAdmin()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $message = StaffResource::protectionMessage($this->record, (string) ($data['role'] ?? $this->record->role), (bool) ($data['is_active'] ?? $this->record->is_active));

        if ($message) {
            throw ValidationException::withMessages(['data.role' => $message]);
        }

        return $data;
    }
}
