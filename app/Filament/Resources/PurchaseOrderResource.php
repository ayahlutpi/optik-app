<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseOrderResource\Pages;
use App\Models\PurchaseOrder;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;
    protected static ?string $navigationLabel = 'Purchase Order (PO)';
    protected static ?string $modelLabel = 'PO';
    protected static ?string $pluralModelLabel = 'Purchase Order';
    protected static ?string $navigationIcon = 'heroicon-o-document-plus';

    public static function shouldRegisterNavigation(): bool
    {
        $setting = \App\Models\Setting::first();
        return $setting ? $setting->enable_purchase_order : true;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi PO')
                    ->schema([
                        Forms\Components\TextInput::make('po_no')->label('No. PO')->default('PO-' . date('YmdHis'))->readOnly(),
                        Forms\Components\DatePicker::make('po_date')->label('Tanggal PO')->default(now())->required(),
                        Forms\Components\Select::make('branch_id')->label('Cabang Tujuan')->relationship('branch', 'name')->required(),
                        Forms\Components\TextInput::make('supplier_name')->label('Nama Supplier')->required(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'ordered' => 'Dipesan ke Supplier',
                                'received' => 'Barang Diterima',
                                'cancelled' => 'Batal',
                            ])->default('draft')->required(),
                        Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Barang yang Dipesan')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Produk')
                                    ->relationship('product', 'name', modifyQueryUsing: fn ($query) => $query->where('type', 'barang'))
                                    ->searchable()
                                    ->required()
                                    ->live(),
                                Forms\Components\TextInput::make('qty')
                                    ->label('Qty')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(0.01) // MENCEGAH QTY MINUS/NOL
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_cost'));
                                    }),
                                Forms\Components\TextInput::make('unit_cost')
                                    ->label('Harga Beli')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->minValue(0) // MENCEGAH HARGA MINUS
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_cost'));
                                    }),
                                Forms\Components\TextInput::make('line_total')
                                    ->label('Total')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly(),
                            ])->columns(4)
                    ]),

                Forms\Components\Placeholder::make('total_amount_display')
                    ->label('Grand Total PO')
                    ->content(function (Get $get) {
                        $items = $get('items') ?? [];
                        $total = 0;
                        foreach ($items as $item) {
                            if(is_array($item)) {
                                $qty = (float) ($item['qty'] ?? 0);
                                $price = (float) ($item['unit_cost'] ?? 0);
                                $total += ($qty * $price);
                            }
                        }
                        return new HtmlString('<div style="font-size: 1.5rem; font-weight: bold; color: #d97706;">Rp ' . number_format($total, 0, ',', '.') . '</div>');
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('po_no')->label('No. PO')->searchable(),
                Tables\Columns\TextColumn::make('po_date')->label('Tanggal')->date()->sortable(),
                Tables\Columns\TextColumn::make('supplier_name')->label('Supplier'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'ordered' => 'info',
                        'received' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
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
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('po_date', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('po_date', '<=', $date));
                    }),
            ])
            ->defaultSort('po_date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseOrders::route('/'),
            'create' => Pages\CreatePurchaseOrder::route('/create'),
            'edit' => Pages\EditPurchaseOrder::route('/{record}/edit'),
        ];
    }
}