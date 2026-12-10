<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use App\Models\Journal;
use App\Models\JournalDetail;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

class FinancialReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Laporan Keuangan';
    protected static ?string $title = 'Laporan Keuangan';

    protected static string $view = 'filament.pages.financial-report';

    public ?array $data = [];
    
    // Variabel untuk menampung hasil hitungan
    public $revenues = [];
    public $expenses = [];
    public $totalRevenue = 0;
    public $totalExpense = 0;
    public $netIncome = 0;

    public $cashIn = [];
    public $cashOut = [];
    public $totalCashIn = 0;
    public $totalCashOut = 0;

    public function mount(): void
    {
        // Default filter: Awal bulan ini sampai hari ini
        $this->form->fill([
            'date_from' => now()->startOfMonth()->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]);
        
        $this->calculate();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('date_from')->label('Dari Tanggal')->required()->live(),
                DatePicker::make('date_to')->label('Sampai Tanggal')->required()->live(),
                Select::make('branch_id')
                    ->label('Cabang (Kosongkan untuk Semua)')
                    ->relationship('branch', 'name') // dummy, we just need the options
                    ->options(\App\Models\Branch::pluck('name', 'id'))
                    ->placeholder('Semua Cabang')
                    ->live(),
            ])
            ->statePath('data')
            ->columns(3);
    }

    // Fungsi ini terpanggil otomatis saat filter diubah
    public function updatedData()
    {
        $this->calculate();
    }

    private function calculate()
    {
        $from = $this->data['date_from'] ?? now()->startOfMonth()->format('Y-m-d');
        $to = $this->data['date_to'] ?? now()->format('Y-m-d');
        $branchId = $this->data['branch_id'] ?? null;

        // Query Dasar Jurnal
        $query = JournalDetail::join('journals', 'journal_details.journal_id', '=', 'journals.id')
            ->join('accounts', 'journal_details.account_id', '=', 'accounts.id')
            ->whereBetween('journals.journal_date', [$from, $to]);

        if ($branchId) {
            $query->where('journals.branch_id', $branchId);
        }

        // 1. HITUNG LABA RUGI
        $revData = (clone $query)->where('accounts.type', 'pendapatan')
            ->select('accounts.name', DB::raw('SUM(journal_details.credit) - SUM(journal_details.debit) as amount'))
            ->groupBy('accounts.id', 'accounts.name')
            ->get();
        $this->revenues = $revData->toArray();
        $this->totalRevenue = $revData->sum('amount');

        $expData = (clone $query)->where('accounts.type', 'beban')
            ->select('accounts.name', DB::raw('SUM(journal_details.debit) - SUM(journal_details.credit) as amount'))
            ->groupBy('accounts.id', 'accounts.name')
            ->get();
        $this->expenses = $expData->toArray();
        $this->totalExpense = $expData->sum('amount');

        $this->netIncome = $this->totalRevenue - $this->totalExpense;

        // 2. HITUNG ARUS KAS (Mengambil akun Aset yang kodenya berawalan '11')
        $cashData = (clone $query)->where('accounts.type', 'aset')
            ->where('accounts.code', 'LIKE', '11%')
            ->get();

        $this->cashIn = [];
        $this->cashOut = [];
        $this->totalCashIn = 0;
        $this->totalCashOut = 0;

        foreach ($cashData as $row) {
            $amount = $row->debit - $row->credit;
            if ($amount > 0) {
                $this->cashIn[] = ['description' => $row->description . ' (' . $row->journal_no . ')', 'amount' => $amount];
                $this->totalCashIn += $amount;
            } elseif ($amount < 0) {
                $this->cashOut[] = ['description' => $row->description . ' (' . $row->journal_no . ')', 'amount' => abs($amount)];
                $this->totalCashOut += abs($amount);
            }
        }
    }
}