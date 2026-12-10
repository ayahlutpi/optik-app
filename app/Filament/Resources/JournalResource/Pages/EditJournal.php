<?php

namespace App\Filament\Resources\JournalResource\Pages;

use App\Filament\Resources\JournalResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditJournal extends EditRecord
{
    protected static string $resource = JournalResource::class;

    // Satpam: Blokir akses edit jika bukan jurnal manual
    protected function authorizeAccess(): void
    {
        abort_unless(static::getResource()::canEdit($this->getRecord()), 403);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}