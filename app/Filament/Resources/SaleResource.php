<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Models\Sale;
use App\Models\Product;
use App\Models\SalesOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;
    protected static ?string $navigationLabel = 'Kasir (Penjualan)';
    protected static ?string $modelLabel = 'Penjualan';
    protected static ?string $pluralModelLabel = 'Penjualan';
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Transaksi')
                    ->schema([
                        Forms\Components\Select::make('sales_order_id')
                            ->label('Tarik dari Sales Order (Opsional)')
                            ->relationship(
                                name: 'salesOrder', 
                                titleAttribute: 'so_no', 
                                modifyQueryUsing: fn ($query) => $query->whereIn('status', ['draft', 'diproses', 'siap_diambil'])
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                if ($state) {
                                    $so = SalesOrder::with('items')->find($state);
                                    if ($so) {
                                        $set('customer_id', $so->customer_id);
                                        $set('branch_id', $so->branch_id);
                                        $items = [];
                                        foreach ($so->items as $item) {
                                            $items[] = [
                                                'product_id' => $item->product_id,
                                                'qty' => $item->qty,
                                                'unit_price' => $item->unit_price,
                                                'line_total' => $item->line_total,
                                            ];
                                        }
                                        $set('items', $items);
                                        $set('subtotal', $so->grand_total);
                                        $set('grand_total', $so->grand_total);
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('invoice_no')
                            ->label('No. Invoice')
                            ->default('INV-' . date('YmdHis'))
                            ->required(),
                        Forms\Components\DateTimePicker::make('sale_date')
                            ->label('Tanggal Transaksi')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->label('Cabang')
                            ->relationship('branch', 'name')
                            ->required(),
                        Forms\Components\Select::make('customer_id')
                            ->label('Pelanggan (Opsional)')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload(),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Barang / Jasa')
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
                                    ->label('Total Harga')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly(),
                            ])->columns(4)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $total = 0;
                                foreach ($get('items') ?? [] as $item) {
                                    $total += (float)($item['qty'] ?? 0) * (float)($item['unit_price'] ?? 0);
                                }
                                $set('subtotal', $total);
                                $set('grand_total', $total);
                            })
                    ]),

                Forms\Components\Section::make('Total & Pembayaran')
                    ->schema([
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->readOnly()
                            ->default(0),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Diskon (Rp)')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('tax_amount')
                            ->label('Pajak (Rp)')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('grand_total')
                            ->label('Grand Total')
                            ->numeric()
                            ->readOnly()
                            ->default(0),
                        Forms\Components\TextInput::make('paid_amount')
                            ->label('Jumlah Dibayar')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $paid = (float)$get('paid_amount');
                                $grandTotal = (float)$get('grand_total');
                                $change = $paid - $grandTotal;
                                $set('change_amount', $change > 0 ? $change : 0);
                            }),
                        Forms\Components\TextInput::make('change_amount')
                            ->label('Kembalian')
                            ->numeric()
                            ->readOnly()
                            ->default(0),
                    ])->columns(3),

                Forms\Components\Section::make('Metode Pembayaran')
                    ->schema([
                        Forms\Components\Repeater::make('payments')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('payment_method')
                                    ->label('Metode')
                                    ->options([
                                        'cash' => 'Tunai (Cash)',
                                        'debit' => 'Kartu Debit',
                                        'credit' => 'Kartu Kredit',
                                        'transfer' => 'Transfer Bank',
                                        'bpjs' => 'BPJS',
                                    ])->required(),
                                Forms\Components\TextInput::make('amount')
                                    ->label('Nominal')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required(),
                                Forms\Components\TextInput::make('reference_no')
                                    ->label('No. Referensi (Opsional)'),
                            ])->columns(3)
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_no')->label('No. Invoice')->searchable(),
                Tables\Columns\TextColumn::make('sale_date')->label('Tanggal')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('customer.name')->label('Pelanggan')->default('Umum'),
                Tables\Columns\TextColumn::make('grand_total')->label('Total')->money('IDR', locale: 'id')->sortable(),
                Tables\Columns\TextColumn::make('payment_status')->label('Status')->badge(),
            ])
            ->defaultSort('sale_date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSales::route('/'),
            'create' => Pages\CreateSale::route('/create'),
            'edit' => Pages\EditSale::route('/{record}/edit'),
        ];
    }
}