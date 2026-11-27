<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SettingResource\Pages;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;
    protected static ?string $navigationLabel = 'Pengaturan Toko';
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    // Sembunyikan tombol Create & Delete
    public static function canCreate(): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Fitur Tambahan')
                    ->schema([
                        Forms\Components\Toggle::make('enable_sales_order')
                            ->label('Aktifkan Sales Order (Pesanan)'),
                        Forms\Components\Toggle::make('enable_purchase_order')
                            ->label('Aktifkan Purchase Order (Pembelian ke Supplier)'),
                    ])
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }
}