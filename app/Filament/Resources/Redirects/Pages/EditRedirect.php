<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['from_path'] = Redirect::normalizePath((string) ($data['from_path'] ?? ''));
        $data['to_path'] = trim((string) ($data['to_path'] ?? ''));
        $data['status_code'] = (int) ($data['status_code'] ?? 301);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        Redirect::assertValidRule($data['from_path'], $data['to_path'], $this->record->getKey());

        return $data;
    }
}
