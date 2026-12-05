<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Support\InboxActions;
use App\Models\ContactMessage;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * @property ContactMessage $record
 */
class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->record->markOpened();
    }

    public function getTitle(): string
    {
        return 'Message from '.$this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            InboxActions::replyByEmail(),
            InboxActions::replyByWhatsapp(),
            InboxActions::emailStaff(),
            InboxActions::close(),
            InboxActions::reopen(),
            ActionGroup::make([
                InboxActions::addNote(),
                InboxActions::assign(),
                InboxActions::copyPhone(),
                DeleteAction::make(),
            ])
                ->label('More')
                ->icon('heroicon-m-ellipsis-vertical')
                ->button()
                ->color('gray'),
        ];
    }
}
