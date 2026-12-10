<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationLabel = 'Data Produk';
    protected static ?string $modelLabel = 'Produk';
    protected static ?string $pluralModelLabel = 'Data Produk';
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar')
                    ->schema([
                        Forms\Components\TextInput::make('sku')
                            ->label('Kode SKU')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('barcode')
                            ->label('Barcode')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Produk')
                            ->required()
                            ->maxLength(150),
                        Forms\Components\Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('type')
                            ->label('Tipe Produk')
                            ->options([
                                'barang' => 'Barang',
                                'jasa' => 'Jasa',
                            ])
                            ->required(),
                        Forms\Components\Select::make('base_unit_id')
                            ->label('Satuan Dasar')
                            ->relationship('unit', 'name')
                            ->required(),
                        
                        // TOMBOL GESER DENGAN WARNA KONTRAS TINGGI
                        Forms\Components\Toggle::make('requires_prescription')
                            ->label('Butuh Input Resep Lensa?')
                            ->helperText('Nyalakan (Hijau) jika produk ini memerlukan ukuran mata (Sph/Cyl/Axis).')
                            ->onColor('success') // Hijau saat aktif
                            ->offColor('danger') // Merah saat mati
                            ->default(false),
                    ])->columns(2),

                Forms\Components\Section::make('Harga & Stok')
                    ->schema([
                        Forms\Components\TextInput::make('sell_price')
                            ->label('Harga Jual')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),
                        Forms\Components\TextInput::make('default_cogs')
                            ->label('Harga Pokok (HPP)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                        Forms\Components\TextInput::make('tax_percent')
                            ->label('Pajak (%)')
                            ->numeric()
                            ->default(11),
                        Forms\Components\TextInput::make('min_stock')
                            ->label('Minimal Stok')
                            ->numeric()
                            ->default(0),
                        
                        // STATUS AKTIF JUGA KITA BERI WARNA YANG SAMA
                        Forms\Components\Toggle::make('is_active')
                            ->label('Status Produk')
                            ->helperText('Nyalakan (Hijau) jika produk siap dijual.')
                            ->onColor('success')
                            ->offColor('danger')
                            ->default(true),
                            
                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('Kode SKU')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe'),
                Tables\Columns\TextColumn::make('sell_price')
                    ->label('Harga Jual')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_prescription')
                    ->label('Butuh Resep')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}