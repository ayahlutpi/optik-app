<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JournalResource\Pages;
use App\Models\Journal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class JournalResource extends Resource
{
    protected static ?string $model = Journal::class;

    protected static ?string $navigationLabel = 'Jurnal Umum';
    protected static ?string $modelLabel = 'Jurnal';
    protected static ?string $pluralModelLabel = 'Jurnal Umum';
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    // Menonaktifkan fitur tambah, edit, dan hapus (Read-Only)
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('journal_no')->label('No. Jurnal')->searchable(),
                Tables\Columns\TextColumn::make('journal_date')->label('Tanggal')->date(),
                Tables\Columns\TextColumn::make('description')->label('Keterangan'),
                Tables\Columns\TextColumn::make('total_debit')->label('Total Debit')->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('total_credit')->label('Total Kredit')->money('IDR', locale: 'id'),
            ])
            ->defaultSort('journal_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJournals::route('/'),
        ];
    }
}