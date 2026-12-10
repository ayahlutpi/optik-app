<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MedicalRecordResource\Pages;
use App\Models\MedicalRecord;
use App\Models\Customer;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MedicalRecordResource extends Resource
{
    protected static ?string $model = MedicalRecord::class;

    protected static ?string $navigationLabel = 'Rekam Medis';
    protected static ?string $modelLabel = 'Rekam Medis';
    protected static ?string $pluralModelLabel = 'Rekam Medis';
    protected static ?string $navigationIcon = 'heroicon-o-eye';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Kunjungan')
                    ->schema([
                        Forms\Components\TextInput::make('record_no')
                            ->label('No. Rekam Medis')
                            ->default('RM-' . date('YmdHis'))
                            ->readOnly(),
                        Forms\Components\DateTimePicker::make('visit_date')
                            ->label('Tanggal Pemeriksaan')
                            ->default(now())
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->label('Cabang')
                            ->relationship('branch', 'name')
                            ->required(),
                        Forms\Components\Select::make('customer_id')
                            ->label('Nama Pasien')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('doctor_id')
                            ->label('Dokter / Refraksionis')
                            ->options(User::whereIn('role', ['dokter', 'admin', 'owner'])->pluck('name', 'id'))
                            ->required(),
                        Forms\Components\Textarea::make('chief_complaint')
                            ->label('Keluhan Utama')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Hasil Pemeriksaan - Mata Kanan (OD)')
                    ->schema([
                        Forms\Components\TextInput::make('od_sphere')->label('Sph')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('od_cylinder')->label('Cyl')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('od_axis')->label('Axis')->numeric(),
                        Forms\Components\TextInput::make('od_add')->label('Add')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('od_pd')->label('PD')->numeric()->step('0.5'),
                        Forms\Components\TextInput::make('visual_acuity_od')->label('Visus (Contoh: 20/20)'),
                    ])->columns(3),

                Forms\Components\Section::make('Hasil Pemeriksaan - Mata Kiri (OS)')
                    ->schema([
                        Forms\Components\TextInput::make('os_sphere')->label('Sph')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('os_cylinder')->label('Cyl')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('os_axis')->label('Axis')->numeric(),
                        Forms\Components\TextInput::make('os_add')->label('Add')->numeric()->step('0.25'),
                        Forms\Components\TextInput::make('os_pd')->label('PD')->numeric()->step('0.5'),
                        Forms\Components\TextInput::make('visual_acuity_os')->label('Visus (Contoh: 20/20)'),
                    ])->columns(3),

                Forms\Components\Section::make('Diagnosa & Resep')
                    ->schema([
                        Forms\Components\Textarea::make('diagnosis')
                            ->label('Diagnosa')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('prescription')
                            ->label('Resep Lensa / Tindakan')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Tambahan')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('record_no')->label('No. RM')->searchable(),
                Tables\Columns\TextColumn::make('visit_date')->label('Tanggal')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('customer.name')->label('Pasien')->searchable(),
                Tables\Columns\TextColumn::make('doctor.name')->label('Dokter'),
                Tables\Columns\TextColumn::make('diagnosis')->label('Diagnosa')->limit(30),
            ])
            ->defaultSort('visit_date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMedicalRecords::route('/'),
            'create' => Pages\CreateMedicalRecord::route('/create'),
            'edit' => Pages\EditMedicalRecord::route('/{record}/edit'),
        ];
    }
}