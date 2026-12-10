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
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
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
                        Forms\Components\DatePicker::make('completion_date')->label('Estimasi Tanggal Selesai'),
                        Forms\Components\Select::make('branch_id')->label('Cabang')->relationship('branch', 'name')->required(),
                        Forms\Components\Select::make('customer_id')->label('Pelanggan')->relationship('customer', 'name')->searchable()->required(),
                        Forms\Components\TextInput::make('doctor_name')->label('Nama Dokter / Refraksionis'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'diproses' => 'Diproses (Lab)',
                                'siap_diambil' => 'Siap Diambil',
                                'selesai' => 'Selesai',
                                'batal' => 'Batal',
                            ])->default('draft')->required(),
                        Forms\Components\Textarea::make('notes')->label('Catatan Lab / Khusus')->columnSpanFull(),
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
                                    ->minValue(0.01)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_price'));
                                    }),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('line_total', (float)$get('qty') * (float)$get('unit_price'));
                                    }),
                                Forms\Components\TextInput::make('line_total')
                                    ->label('Total Harga')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly(),

                                Forms\Components\Fieldset::make('Ukuran Lensa (Resep)')
                                    ->schema([
                                        Forms\Components\Grid::make(2)->schema([
                                            Forms\Components\Group::make([
                                                Forms\Components\Placeholder::make('os_title')->hiddenLabel()->content(new HtmlString('<div class="font-bold text-blue-600 text-lg mb-2">MATA KIRI (OS)</div>')),
                                                Forms\Components\Grid::make(3)->schema([
                                                    Forms\Components\TextInput::make('os_sph')->label('Sph')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('os_cyl')->label('Cyl')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('os_axis')->label('Axis')->numeric(),
                                                    Forms\Components\TextInput::make('os_add')->label('Add')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('os_pd')->label('PD')->numeric()->step('0.5'),
                                                ])
                                            ]),
                                            Forms\Components\Group::make([
                                                Forms\Components\Placeholder::make('od_title')->hiddenLabel()->content(new HtmlString('<div class="font-bold text-blue-600 text-lg mb-2">MATA KANAN (OD)</div>')),
                                                Forms\Components\Grid::make(3)->schema([
                                                    Forms\Components\TextInput::make('od_sph')->label('Sph')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('od_cyl')->label('Cyl')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('od_axis')->label('Axis')->numeric(),
                                                    Forms\Components\TextInput::make('od_add')->label('Add')->numeric()->step('0.25'),
                                                    Forms\Components\TextInput::make('od_pd')->label('PD')->numeric()->step('0.5'),
                                                ])
                                            ]),
                                        ])
                                    ])
                                    ->visible(function (Get $get) {
                                        $productId = $get('product_id');
                                        if (!$productId) return false;
                                        $product = Product::find($productId);
                                        return $product && $product->requires_prescription;
                                    })
                                    ->columnSpanFull(),
                            ])->columns(4)
                            ->live()
                    ]),

                Forms\Components\Section::make('Pembayaran & Total')
                    ->schema([
                        Forms\Components\TextInput::make('discount_amount')->label('Diskon (Rp)')->numeric()->default(0)->minValue(0)->live(onBlur: true),
                        Forms\Components\TextInput::make('tax_percent')->label('Pajak (%)')->numeric()->default(11)->minValue(0)->live(onBlur: true),
                        Forms\Components\TextInput::make('shipping_cost')->label('Biaya Kirim (Rp)')->numeric()->default(0)->minValue(0)->live(onBlur: true),
                        Forms\Components\TextInput::make('down_payment')->label('Uang Muka / DP (Rp)')->numeric()->default(0)->minValue(0)->live(onBlur: true)->helperText('Masukkan nominal jika pasien membayar DP.'),
                        
                        // BAGIAN BARCODE DISPLAY SUDAH DIHAPUS DARI SINI

                        Forms\Components\Placeholder::make('grand_total_display')
                            ->label('Grand Total')
                            ->content(function (Get $get) {
                                $items = $get('items') ?? [];
                                $subtotal = 0;
                                foreach ($items as $item) {
                                    if(is_array($item)) {
                                        $subtotal += (float)($item['qty'] ?? 0) * (float)($item['unit_price'] ?? 0);
                                    }
                                }
                                $discount = (float)($get('discount_amount') ?? 0);
                                $taxPercent = (float)($get('tax_percent') ?? 0);
                                $shipping = (float)($get('shipping_cost') ?? 0);
                                $taxAmount = ($subtotal - $discount) * ($taxPercent / 100);
                                $grandTotal = $subtotal - $discount + $taxAmount + $shipping;
                                
                                return new HtmlString('<span style="font-size: 1.25rem; font-weight: bold; color: #d97706;">Rp ' . number_format($grandTotal, 0, ',', '.') . '</span>');
                            }),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('so_no')->label('No. Pesanan')->searchable(),
                Tables\Columns\TextColumn::make('so_date')->label('Tanggal')->date()->sortable(),
                Tables\Columns\TextColumn::make('customer.name')->label('Pelanggan'),
                Tables\Columns\TextColumn::make('completion_date')->label('Tgl Selesai')->date(),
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
            ->filters([
                Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('so_date', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('so_date', '<=', $date));
                    }),
                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->placeholder('Semua Cabang'),
            ])
            ->defaultSort('so_date', 'desc')
            ->actions([
                Tables\Actions\Action::make('print_so')
                    ->label('Cetak SO')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (SalesOrder $record): string => route('sales_orders.print', $record))
                    ->openUrlInNewTab(),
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