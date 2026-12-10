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
                    ]),
                
                Forms\Components\Section::make('Pengaturan Pembulatan Kas (Cash Rounding)')
                    ->schema([
                        Forms\Components\Select::make('rounding_type')
                            ->label('Arah Pembulatan')
                            ->options([
                                'none' => 'Tanpa Pembulatan',
                                'up' => 'Selalu ke Atas (Contoh: 88.200 -> 88.500)',
                                'down' => 'Selalu ke Bawah (Contoh: 88.800 -> 88.500)',
                            ])
                            ->default('none')
                            ->required(),
                        Forms\Components\Select::make('rounding_denomination')
                            ->label('Pecahan Pembulatan (Rp)')
                            ->options([
                                100 => 'Rp 100',
                                200 => 'Rp 200',
                                500 => 'Rp 500',
                                1000 => 'Rp 1.000',
                            ])
                            ->default(100)
                            ->required()
                            ->helperText('Pilih nominal terkecil uang yang tersedia.'),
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