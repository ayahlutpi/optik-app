<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SalesOrderResource\Pages;
use App\Models\SalesOrder;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class SalesOrderResource extends Resource
{
    protected static ?string $model = SalesOrder::class;
    protected static ?string $navigationLabel = 'Sales Order (Pesanan)';
    protected static ?string $modelLabel = 'Pesanan';
    protected static ?string $pluralModelLabel = 'Pesanan';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function shouldRegisterNavigation(): bool
    {
        $setting = \App\Models\Setting::first();
        return $setting ? $setting->enable_sales_order : true;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pesanan')
                    ->schema([
                        Forms\Components\TextInput::make('so_no')->label('No. Pesanan')->default('SO-' . date('YmdHis'))->readOnly(),
                        Forms\Components\DatePicker::make('so_date')->label('Tanggal Pesanan')->default(now())->required(),
                        Forms\Components\Select::make('branch_id')->label('Cabang')->relationship('branch', 'name')->required(),
                        Forms\Components\Select::make('customer_id')->label('Pelanggan')->relationship('customer', 'name')->searchable()->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'diproses' => 'Diproses (Lab)',
                                'siap_diambil' => 'Siap Diambil',
                                'selesai' => 'Selesai',
                                'batal' => 'Batal',
                            ])->default('draft')->required(),
                        Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Barang Pesanan')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Produk')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                        $product = Product::find($state);
                                        if ($product) {
                                            $set('unit_price', $product->sell_price);
                                            $qty = (float)($get('qty') ?: 1);
                                            $set('line_total', $qty * $product->sell_price);
                                        }
                                    }),
                                Forms\Components\TextInput::make('qty')
                                    ->label('Qty')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_price'));
                                    }),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_price'));
                                    }),
                                Forms\Components\TextInput::make('line_total')
                                    ->label('Total')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly(),
                            ])->columns(4)
                    ]),

                // MENGGUNAKAN PLACEHOLDER UNTUK TAMPILAN TOTAL
                Forms\Components\Placeholder::make('grand_total_display')
                    ->label('Grand Total')
                    ->content(function (Get $get) {
                        $items = $get('items') ?? [];
                        $total = 0;
                        foreach ($items as $item) {
                            $qty = (float) ($item['qty'] ?? 0);
                            $price = (float) ($item['unit_price'] ?? 0);
                            $total += ($qty * $price);
                        }
                        return new HtmlString('<div style="font-size: 1.5rem; font-weight: bold; color: #d97706;">Rp ' . number_format($total, 0, ',', '.') . '</div>');
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('so_no')->label('No. Pesanan')->searchable(),
                Tables\Columns\TextColumn::make('so_date')->label('Tanggal')->date(),
                Tables\Columns\TextColumn::make('customer.name')->label('Pelanggan'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'diproses' => 'warning',
                        'siap_diambil' => 'info',
                        'selesai' => 'success',
                        'batal' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('grand_total')->label('Total')->money('IDR', locale: 'id'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesOrders::route('/'),
            'create' => Pages\CreateSalesOrder::route('/create'),
            'edit' => Pages\EditSalesOrder::route('/{record}/edit'),
        ];
    }
}