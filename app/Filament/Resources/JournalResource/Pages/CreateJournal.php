<?php

namespace App\Filament\Resources\JournalResource\Pages;

use App\Filament\Resources\JournalResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateJournal extends CreateRecord
{
    protected static string $resource = JournalResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 1. Tandai bahwa ini dibuat manual oleh user
        $data['source_type'] = 'manual'; 
        
        // 2. Pastikan jenis jurnal terisi. Jika user tidak memilih, default ke 'umum'
        $data['journal_type'] = $data['journal_type'] ?? 'umum';
        
        // 3. Catat siapa yang membuat
        $data['created_by'] = auth()->id();
        
        return $data;
    }

    protected function beforeCreate(): void
    {
        $details = $this->data['details'] ?? [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($details as $item) {
            $totalDebit += (float) ($item['debit'] ?? 0);
            $totalCredit += (float) ($item['credit'] ?? 0);
        }

        // Cegah simpan jika tidak balance
        if ($totalDebit != $totalCredit || $totalDebit == 0) {
            Notification::make()
                ->title('Gagal Menyimpan')
                ->body('Total Debit dan Kredit harus seimbang dan tidak boleh nol.')
                ->danger()
                ->send();

            $this->halt(); // Hentikan proses simpan
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}