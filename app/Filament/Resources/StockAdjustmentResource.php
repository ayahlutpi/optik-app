<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockAdjustmentResource\Pages;
use App\Models\StockAdjustment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StockAdjustmentResource extends Resource
{
    protected static ?string $model = StockAdjustment::class;
    protected static ?string $navigationLabel = 'Penyesuaian Stok';
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Penyesuaian')
                    ->schema([
                        Forms\Components\TextInput::make('adjustment_no')
                            ->label('No. Penyesuaian')
                            ->readOnly()
                            ->placeholder('Dibuat otomatis oleh sistem'),
                        Forms\Components\DatePicker::make('adjustment_date')->default(now())->required(),
                        Forms\Components\Select::make('branch_id')->relationship('branch', 'name')->required(),
                        Forms\Components\Select::make('type')
                            ->options([
                                'damaged' => 'Barang Rusak',
                                'lost' => 'Barang Hilang',
                                'found' => 'Barang Ditemukan',
                                'personal_use' => 'Pemakaian Pribadi Pemilik',
                                'return' => 'Batal Pakai / Dikembalikan',
                            ])->required(),
                        Forms\Components\Textarea::make('notes')->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Barang')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->required(),
                                Forms\Components\TextInput::make('qty')
                                    ->numeric()
                                    ->required()
                                    ->default(1),
                            ])->columns(2)
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('adjustment_no')->label('No. Penyesuaian'),
                Tables\Columns\TextColumn::make('adjustment_date')->label('Tanggal')->date(),
                Tables\Columns\TextColumn::make('type')->label('Tipe')->badge(),
                Tables\Columns\TextColumn::make('branch.name')->label('Cabang'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockAdjustments::route('/'),
            'create' => Pages\CreateStockAdjustment::route('/create'),
        ];
    }
}