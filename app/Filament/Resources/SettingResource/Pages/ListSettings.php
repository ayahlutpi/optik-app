<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use Filament\Resources\Pages\ListRecords;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingResource::class;

    public function mount(): void
    {
        // Otomatis arahkan ke halaman Edit data pertama
        $setting = \App\Models\Setting::first();
        if ($setting) {
            $this->redirect(SettingResource::getUrl('edit', ['record' => $setting->id]));
        }
    }
}