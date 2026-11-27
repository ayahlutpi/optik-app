<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static ?string $navigationLabel = 'Bagan Akun (COA)';
    protected static ?string $modelLabel = 'Akun';
    protected static ?string $pluralModelLabel = 'Bagan Akun';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Kode Akun')
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('name')
                    ->label('Nama Akun')
                    ->required(),
                Forms\Components\Select::make('type')
                    ->label('Tipe Akun')
                    ->options([
                        'aset' => 'Aset',
                        'liabilitas' => 'Liabilitas',
                        'ekuitas' => 'Ekuitas',
                        'pendapatan' => 'Pendapatan',
                        'beban' => 'Beban',
                    ])
                    ->required(),
                Forms\Components\Select::make('normal_balance')
                    ->label('Saldo Normal')
                    ->options([
                        'debit' => 'Debit',
                        'kredit' => 'Kredit',
                    ])
                    ->required(),
                Forms\Components\Select::make('parent_id')
                    ->label('Akun Induk (Opsional)')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Toggle::make('is_header')
                    ->label('Akun Induk (Header)?')
                    ->helperText('Aktifkan jika akun ini hanya untuk pengelompokan.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true),
            ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Akun')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge(),
                Tables\Columns\TextColumn::make('normal_balance')
                    ->label('Saldo Normal'),
            ])
            ->defaultSort('code', 'asc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'edit' => Pages\EditAccount::route('/{record}/edit'),
        ];
    }
}