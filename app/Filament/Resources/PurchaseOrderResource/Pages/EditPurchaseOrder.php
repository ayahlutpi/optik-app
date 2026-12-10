<?php

namespace App\Filament\Resources\PurchaseOrderResource\Pages;

use App\Filament\Resources\PurchaseOrderResource;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    // Paksa hitung ulang total setiap kali disimpan
    protected function afterSave(): void
    {
        $po = $this->record;
        $total = $po->items()->sum('line_total');
        $po->update(['total_amount' => $total]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}