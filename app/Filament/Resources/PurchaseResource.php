<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseResource\Pages;
use App\Models\Purchase;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class PurchaseResource extends Resource
{
    protected static ?string $model = Purchase::class;
    protected static ?string $navigationLabel = 'Pembelian (Stok Masuk)';
    protected static ?string $modelLabel = 'Pembelian';
    protected static ?string $pluralModelLabel = 'Pembelian';
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    public static function shouldRegisterNavigation(): bool
    {
        return true; 
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pembelian')
                    ->schema([
                        Forms\Components\TextInput::make('purchase_no')
                            ->label('No. Faktur Pembelian')
                            ->default('PB-' . date('YmdHis'))
                            ->required(),
                        Forms\Components\DatePicker::make('purchase_date')
                            ->label('Tanggal Pembelian')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->label('Cabang')
                            ->relationship('branch', 'name')
                            ->required(),
                        Forms\Components\Select::make('purchase_order_id')
                            ->label('Tarik dari PO (Opsional)')
                            ->relationship(
                                name: 'purchaseOrder', 
                                titleAttribute: 'po_no', 
                                modifyQueryUsing: fn ($query) => $query->whereIn('status', ['draft', 'ordered'])
                            )
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, $state) {
                                if ($state) {
                                    $po = PurchaseOrder::with('items')->find($state);
                                    if ($po) {
                                        $set('supplier_name', $po->supplier_name);
                                        $items = [];
                                        $grandTotal = 0;
                                        
                                        foreach ($po->items as $item) {
                                            $received = (float) ($item->qty_received ?? 0);
                                            $ordered = (float) $item->qty;
                                            $outstandingQty = $ordered - $received;
                                            
                                            if ($outstandingQty > 0) {
                                                $lineTotal = $outstandingQty * $item->unit_cost;
                                                
                                                $items[] = [
                                                    'product_id' => $item->product_id,
                                                    'qty' => $outstandingQty,
                                                    'unit_cost' => $item->unit_cost,
                                                    'total_cost' => $lineTotal,
                                                ];
                                                
                                                $grandTotal += $lineTotal;
                                            }
                                        }
                                        
                                        $set('items', $items);
                                        $set('total_amount', $grandTotal);
                                    }
                                }
                            }),
                        Forms\Components\TextInput::make('supplier_name')
                            ->label('Nama Supplier')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Barang Masuk')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Produk')
                                    ->relationship('product', 'name', modifyQueryUsing: fn ($query) => $query->where('type', 'barang'))
                                    ->searchable()
                                    ->required(),
                                Forms\Components\TextInput::make('qty')
                                    ->label('Qty Masuk')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0.01) // MENCEGAH QTY MINUS/NOL
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('total_cost', (float)$get('qty') * (float)$get('unit_cost'));
                                    }),
                                Forms\Components\TextInput::make('unit_cost')
                                    ->label('Harga Beli')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->minValue(0) // MENCEGAH HARGA MINUS
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('total_cost', (float)$get('qty') * (float)$get('unit_cost'));
                                    }),
                                Forms\Components\TextInput::make('total_cost')
                                    ->label('Total')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly(),
                            ])->columns(4)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $total = 0;
                                foreach ($get('items') ?? [] as $item) {
                                    $total += (float)($item['qty'] ?? 0) * (float)($item['unit_cost'] ?? 0);
                                }
                                $set('total_amount', $total);
                            })
                    ]),

                Forms\Components\TextInput::make('total_amount')
                    ->label('Total Pembelian')
                    ->numeric()
                    ->prefix('Rp')
                    ->readOnly()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('purchase_no')->label('No. Faktur')->searchable(),
                Tables\Columns\TextColumn::make('purchase_date')->label('Tanggal')->date()->sortable(),
                Tables\Columns\TextColumn::make('supplier_name')->label('Supplier'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('IDR', locale: 'id'),
            ])
            ->filters([
                Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('purchase_date', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('purchase_date', '<=', $date));
                    }),
            ])
            ->defaultSort('purchase_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchases::route('/'),
            'create' => Pages\CreatePurchase::route('/create'),
            'edit' => Pages\EditPurchase::route('/{record}/edit'),
        ];
    }
}