<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Resources\Pages\CreateRecord;

class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['from_path'] = Redirect::normalizePath((string) ($data['from_path'] ?? ''));
        $data['to_path'] = trim((string) ($data['to_path'] ?? ''));
        $data['status_code'] = (int) ($data['status_code'] ?? 301);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        Redirect::assertValidRule($data['from_path'], $data['to_path']);

        return $data;
    }

    public function mount(): void
    {
        parent::mount();

        $from = request()->query('from_path');
        if (is_string($from) && $from !== '') {
            $this->form->fill([
                'from_path' => Redirect::normalizePath($from),
                'status_code' => 301,
                'is_active' => true,
            ]);
        }
    }
}
