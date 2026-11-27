<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use Filament\Resources\Pages\ListRecords;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingResource::class;

    // Fungsi ini akan otomatis me-redirect (mengalihkan) Anda ke form edit
    public function mount(): void
    {
        $setting = \App\Models\Setting::first();
        $this->redirect(SettingResource::getUrl('edit', ['record' => $setting->id]));
    }
}