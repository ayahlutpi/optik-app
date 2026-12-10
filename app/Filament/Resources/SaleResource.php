<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Models\Sale;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Setting;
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
use Carbon\Carbon;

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
                                                'od_sph' => $item->od_sph,
                                                'od_cyl' => $item->od_cyl,
                                                'od_axis' => $item->od_axis,
                                                'od_add' => $item->od_add,
                                                'od_pd' => $item->od_pd,
                                                'os_sph' => $item->os_sph,
                                                'os_cyl' => $item->os_cyl,
                                                'os_axis' => $item->os_axis,
                                                'os_add' => $item->os_add,
                                                'os_pd' => $item->os_pd,
                                            ];
                                        }
                                        $set('items', $items);
                                        $set('discount_amount', $so->discount_amount);
                                        $set('tax_percent', $so->tax_percent);
                                        $set('shipping_cost', $so->shipping_cost);
                                        $set('down_payment', $so->down_payment);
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
                            ->searchable(),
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
                    ]),

                Forms\Components\Section::make('Total & Pembayaran')
                    ->schema([
                        Forms\Components\Placeholder::make('subtotal_display')
                            ->label('Subtotal')
                            ->content(function (Get $get) {
                                $items = $get('items') ?? [];
                                $subtotal = 0;
                                if(is_array($items)) {
                                    foreach ($items as $item) {
                                        if(is_array($item)) {
                                            $subtotal += (float)($item['qty'] ?? 0) * (float)($item['unit_price'] ?? 0);
                                        }
                                    }
                                }
                                return new HtmlString('<span style="font-size: 1.1rem; font-weight: bold;">Rp ' . number_format($subtotal, 0, ',', '.') . '</span>');
                            }),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('Diskon (Rp)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('tax_percent')
                            ->label('Pajak (%)')
                            ->numeric()
                            ->default(11)
                            ->minValue(0)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('shipping_cost')
                            ->label('Biaya Kirim (Rp)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->live(onBlur: true),
                        Forms\Components\TextInput::make('down_payment')
                            ->label('DP dari SO (Rp)')
                            ->numeric()
                            ->readOnly()
                            ->default(0),
                            
                        Forms\Components\Placeholder::make('tax_amount_display')
                            ->label('Nilai Pajak (Rp)')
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
                                $taxAmount = ($subtotal - $discount) * ($taxPercent / 100);
                                return new HtmlString('<span style="font-size: 1.1rem;">Rp ' . number_format($taxAmount, 0, ',', '.') . '</span>');
                            }),
                        
                        Forms\Components\Placeholder::make('rounding_display')
                            ->label('Pembulatan Kas')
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

                                $payments = $get('payments') ?? [];
                                $hasCash = false;
                                foreach ($payments as $pay) {
                                    if (($pay['payment_method'] ?? '') === 'cash') {
                                        $hasCash = true;
                                        break;
                                    }
                                }

                                $setting = Setting::first();
                                if ($hasCash && $setting && $setting->rounding_type !== 'none') {
                                    $denom = $setting->rounding_denomination;
                                    $rounded = $grandTotal;
                                    
                                    if ($setting->rounding_type === 'up') {
                                        $rounded = ceil($grandTotal / $denom) * $denom;
                                    } else {
                                        $rounded = floor($grandTotal / $denom) * $denom;
                                    }
                                    
                                    $roundingDiff = $rounded - $grandTotal;
                                    $sign = $roundingDiff > 0 ? '+' : '';
                                    return new HtmlString('<span style="font-size: 1.1rem; color: blue;">' . $sign . 'Rp ' . number_format($roundingDiff, 0, ',', '.') . '</span>');
                                }
                                return new HtmlString('<span style="font-size: 1rem; color: gray;">Rp 0</span>');
                            }),

                        Forms\Components\Placeholder::make('grand_total_display')
                            ->label('Grand Total (Total Nilai)')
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

                                $payments = $get('payments') ?? [];
                                $hasCash = false;
                                foreach ($payments as $pay) {
                                    if (($pay['payment_method'] ?? '') === 'cash') {
                                        $hasCash = true;
                                        break;
                                    }
                                }

                                $setting = Setting::first();
                                if ($hasCash && $setting && $setting->rounding_type !== 'none') {
                                    $denom = $setting->rounding_denomination;
                                    if ($setting->rounding_type === 'up') {
                                        $grandTotal = ceil($grandTotal / $denom) * $denom;
                                    } else {
                                        $grandTotal = floor($grandTotal / $denom) * $denom;
                                    }
                                }
                                return new HtmlString('<span style="font-size: 1.25rem; font-weight: bold; color: #6b7280;">Rp ' . number_format($grandTotal, 0, ',', '.') . '</span>');
                            }),
                        
                        Forms\Components\Placeholder::make('sisa_tagihan_display')
                            ->label('Sisa Tagihan (Yang Harus Dibayar)')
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

                                $payments = $get('payments') ?? [];
                                $hasCash = false;
                                foreach ($payments as $pay) {
                                    if (($pay['payment_method'] ?? '') === 'cash') {
                                        $hasCash = true;
                                        break;
                                    }
                                }

                                $setting = Setting::first();
                                if ($hasCash && $setting && $setting->rounding_type !== 'none') {
                                    $denom = $setting->rounding_denomination;
                                    if ($setting->rounding_type === 'up') {
                                        $grandTotal = ceil($grandTotal / $denom) * $denom;
                                    } else {
                                        $grandTotal = floor($grandTotal / $denom) * $denom;
                                    }
                                }

                                $downPayment = (float)($get('down_payment') ?? 0);
                                $sisaTagihan = $grandTotal - $downPayment;

                                return new HtmlString('<span style="font-size: 1.5rem; font-weight: bold; color: #d97706;">Rp ' . number_format($sisaTagihan > 0 ? $sisaTagihan : 0, 0, ',', '.') . '</span>');
                            }),

                        Forms\Components\Placeholder::make('total_paid_display')
                            ->label('Jumlah Dibayar')
                            ->content(function (Get $get) {
                                $payments = $get('payments') ?? [];
                                $totalPaid = 0;
                                foreach ($payments as $pay) {
                                    if(is_array($pay)) {
                                        $totalPaid += (float)($pay['amount'] ?? 0);
                                    }
                                }
                                return new HtmlString('<span style="font-size: 1.1rem; font-weight: bold;">Rp ' . number_format($totalPaid, 0, ',', '.') . '</span>');
                            }),

                        Forms\Components\Placeholder::make('change_amount_display')
                            ->label('Kembalian')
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

                                $payments = $get('payments') ?? [];
                                $totalPaid = 0;
                                $hasCash = false;
                                foreach ($payments as $pay) {
                                    if(is_array($pay)) {
                                        $totalPaid += (float)($pay['amount'] ?? 0);
                                        if (($pay['payment_method'] ?? '') === 'cash') $hasCash = true;
                                    }
                                }

                                $setting = Setting::first();
                                if ($hasCash && $setting && $setting->rounding_type !== 'none') {
                                    $denom = $setting->rounding_denomination;
                                    if ($setting->rounding_type === 'up') {
                                        $grandTotal = ceil($grandTotal / $denom) * $denom;
                                    } else {
                                        $grandTotal = floor($grandTotal / $denom) * $denom;
                                    }
                                }

                                $downPayment = (float)($get('down_payment') ?? 0);
                                $sisaTagihan = $grandTotal - $downPayment;
                                
                                $change = $totalPaid - $sisaTagihan;
                                return new HtmlString('<span style="font-size: 1.1rem; font-weight: bold; color: green;">Rp ' . number_format($change > 0 ? $change : 0, 0, ',', '.') . '</span>');
                            }),
                    ])->columns(2),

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
                                    ])->required()->live(),
                                Forms\Components\TextInput::make('amount')
                                    ->label('Nominal')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->minValue(0)
                                    ->live(onBlur: true),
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
            ->filters([
                Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('sale_date', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('sale_date', '<=', $date));
                    }),
                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->placeholder('Semua Cabang'),
            ])
            ->defaultSort('sale_date', 'desc')
            ->actions([
                // TOMBOL TERIMA PEMBAYARAN (CICILAN)
                Tables\Actions\Action::make('receive_payment')
                    ->label('Terima Pembayaran')
                    ->icon('heroicon-o-banknotes')
                    ->color('warning')
                    ->visible(fn (Sale $record) => $record->payment_status !== 'paid') 
                    ->form(fn (Sale $record) => [
                        Forms\Components\Placeholder::make('sisa_tagihan_info')
                            ->label('Sisa Tagihan (Kurang Bayar)')
                            ->content(function () use ($record) {
                                $sisa = $record->grand_total - ($record->down_payment ?? 0) - $record->paid_amount;
                                return new \Illuminate\Support\HtmlString('<span style="font-size: 1.5rem; font-weight: bold; color: #ef4444;">Rp ' . number_format(max(0, $sisa), 0, ',', '.') . '</span>');
                            }),
                        Forms\Components\DatePicker::make('payment_date')
                            ->label('Tanggal Bayar')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->options([
                                'cash' => 'Tunai (Cash)',
                                'transfer' => 'Transfer Bank',
                                'debit' => 'Kartu Debit',
                            ])->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Nominal Pembayaran')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->minValue(0.01),
                        Forms\Components\TextInput::make('reference_no')
                            ->label('No. Referensi (Opsional)'),
                    ])
                    ->action(function (array $data, Sale $record) {
                        $payment = $record->payments()->create([
                            'payment_method' => $data['payment_method'],
                            'amount' => $data['amount'],
                            'reference_no' => $data['reference_no'],
                        ]);
                        
                        $record->recalculateTotals();
                        
                        \Filament\Notifications\Notification::make()
                            ->title('Pembayaran Berhasil')
                            ->body('Kwitansi sedang dicetak...')
                            ->success()
                            ->send();

                        redirect()->to(route('payments.print', $payment));
                    }),

                // TOMBOL CETAK ULANG KWITANSI
                Tables\Actions\Action::make('reprint_receipt')
                    ->label('Cetak Kwitansi')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn (Sale $record) => $record->payments()->count() > 0) // Hanya muncul jika ada pembayaran
                    ->form(fn (Sale $record) => [
                        Forms\Components\Select::make('payment_id')
                            ->label('Pilih Kwitansi yang Ingin Dicetak')
                            ->options($record->payments->mapWithKeys(function ($payment) {
                                return [$payment->id => 'Kwitansi #' . str_pad($payment->id, 5, '0', STR_PAD_LEFT) . ' - Rp ' . number_format($payment->amount, 0, ',', '.') . ' (' . Carbon::parse($payment->created_at)->format('d/m/Y') . ')'];
                            }))
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        redirect()->to(route('payments.print', $data['payment_id']));
                    }),

                Tables\Actions\Action::make('print')
                    ->label('Print Invoice')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (Sale $record): string => route('sales.print', $record))
                    ->openUrlInNewTab(),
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