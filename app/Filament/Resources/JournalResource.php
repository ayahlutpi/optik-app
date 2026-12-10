<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JournalResource\Pages;
use App\Models\Journal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class JournalResource extends Resource
{
    protected static ?string $model = Journal::class;

    protected static ?string $navigationLabel = 'Jurnal Umum';
    protected static ?string $modelLabel = 'Jurnal';
    protected static ?string $pluralModelLabel = 'Jurnal Umum';
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    // --- LOGIKA PENGUNCIAN JURNAL OTOMATIS ---
    public static function canEdit($record): bool
    {
        return $record->source_type === 'manual';
    }

    public static function canDelete($record): bool 
    { 
        return false; 
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Jurnal')
                    ->schema([
                        Forms\Components\TextInput::make('journal_no')
                            ->label('No. Jurnal')
                            ->default('JU-' . date('YmdHis'))
                            ->readOnly()
                            ->required(),
                        Forms\Components\DatePicker::make('journal_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->label('Cabang')
                            ->relationship('branch', 'name')
                            ->required(),
                        Forms\Components\Select::make('journal_type')
                            ->label('Jenis Jurnal')
                            ->options([
                                'umum' => 'Jurnal Umum',
                                'penyesuaian' => 'Jurnal Penyesuaian',
                                'penutup' => 'Jurnal Penutup',
                                'koreksi' => 'Jurnal Koreksi',
                                'otomatis' => 'Jurnal Otomatis (Sistem)',
                            ])
                            ->default('umum')
                            ->required(),
                        Forms\Components\TextInput::make('description')
                            ->label('Keterangan / Memo')
                            ->required()
                            ->columnSpan(2),
                    ])->columns(2),

                Forms\Components\Section::make('Detail Akun (Debit & Kredit)')
                    ->schema([
                        Forms\Components\Repeater::make('details')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('account_id')
                                    ->label('Kode / Nama Akun')
                                    ->relationship('account', 'name')
                                    ->searchable(['code', 'name'])
                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} - {$record->name}")
                                    ->preload()
                                    ->required(),
                                Forms\Components\TextInput::make('debit')
                                    ->label('Debit')
                                    ->numeric()
                                    ->default(0)
                                    ->required()
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('credit')
                                    ->label('Kredit')
                                    ->numeric()
                                    ->default(0)
                                    ->required()
                                    ->live(onBlur: true),
                                Forms\Components\TextInput::make('memo')
                                    ->label('Keterangan Baris'),
                            ])->columns(4)
                            ->live()
                    ]),

                Forms\Components\Placeholder::make('total_info')
                    ->label('Cek Keseimbangan')
                    ->content(function (Get $get) {
                        $details = $get('details') ?? [];
                        $totalDebit = 0;
                        $totalCredit = 0;
                        
                        foreach ($details as $item) {
                            $totalDebit += (float) ($item['debit'] ?? 0);
                            $totalCredit += (float) ($item['credit'] ?? 0);
                        }
                        
                        $selisih = $totalDebit - $totalCredit;
                        $status = $selisih == 0 && $totalDebit > 0 
                            ? '<span style="color:green; font-weight:bold;">BALANCE (Seimbang)</span>' 
                            : '<span style="color:red; font-weight:bold;">TIDAK BALANCE (Selisih: ' . number_format($selisih, 0, ',', '.') . ')</span>';

                        return new HtmlString("
                            <div style='font-size: 1.1rem;'>
                                Total Debit: <b>Rp " . number_format($totalDebit, 0, ',', '.') . "</b> | 
                                Total Kredit: <b>Rp " . number_format($totalCredit, 0, ',', '.') . "</b> <br><br>
                                Status: {$status}
                            </div>
                        ");
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // SEARCHABLE DI NO JURNAL
                Tables\Columns\TextColumn::make('journal_no')->label('No. Jurnal')->searchable(),
                Tables\Columns\TextColumn::make('journal_date')->label('Tanggal')->date()->sortable(),
                Tables\Columns\TextColumn::make('journal_type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'penyesuaian' => 'warning',
                        'penutup' => 'danger',
                        'koreksi' => 'info',
                        'otomatis' => 'success',
                        default => 'gray',
                    }),
                // SEARCHABLE DITAMBAHKAN DI KETERANGAN
                Tables\Columns\TextColumn::make('description')->label('Keterangan')->limit(30)->searchable(),
                Tables\Columns\TextColumn::make('total_debit')->label('Total Debit')->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('total_credit')->label('Total Kredit')->money('IDR', locale: 'id'),
            ])
            ->filters([
                Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('journal_date', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('journal_date', '<=', $date));
                    }),
                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->placeholder('Semua Cabang'),
                Tables\Filters\SelectFilter::make('journal_type')
                    ->label('Filter Jenis Jurnal')
                    ->options([
                        'umum' => 'Jurnal Umum',
                        'penyesuaian' => 'Jurnal Penyesuaian',
                        'penutup' => 'Jurnal Penutup',
                        'koreksi' => 'Jurnal Koreksi',
                        'otomatis' => 'Jurnal Otomatis (Sistem)',
                    ]),
            ])
            ->defaultSort('journal_date', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(), 
                Tables\Actions\EditAction::make(), 
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJournals::route('/'),
            'create' => Pages\CreateJournal::route('/create'),
            'view' => Pages\ViewJournal::route('/{record}'), 
            'edit' => Pages\EditJournal::route('/{record}/edit'),
        ];
    }
}