<?php

namespace App\Filament\Resources\PurchaseResource\Pages;

use App\Filament\Resources\PurchaseResource;
use Filament\Resources\Pages\EditRecord;

class EditPurchase extends EditRecord
{
    protected static string $resource = PurchaseResource::class;

    // Paksa hitung ulang total setiap kali disimpan
    protected function afterSave(): void
    {
        $purchase = $this->record;
        $total = $purchase->items()->sum('total_cost');
        $purchase->update(['total_amount' => $total]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}