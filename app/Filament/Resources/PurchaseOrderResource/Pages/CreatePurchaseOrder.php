<?php

namespace App\Filament\Resources\PurchaseOrderResource\Pages;

use App\Filament\Resources\PurchaseOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        
        // Hitung Total di belakang layar
        $total = 0;
        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $key => $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $price = (float) ($item['unit_cost'] ?? 0);
                $lineTotal = $qty * $price;
                
                $data['items'][$key]['line_total'] = $lineTotal;
                $total += $lineTotal;
            }
        }
        $data['total_amount'] = $total;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}