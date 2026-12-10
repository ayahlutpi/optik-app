<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use App\Models\Account;
use App\Models\JournalDetail;
use Illuminate\Support\Facades\DB;

class GeneralLedger extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-magnifying-glass';
    protected static ?string $navigationLabel = 'Buku Besar';
    protected static ?string $title = 'Buku Besar (General Ledger)';

    protected static string $view = 'filament.pages.general-ledger';

    public ?array $data = [];
    
    public $transactions = [];
    public $openingBalance = 0;
    public $closingBalance = 0;
    public $selectedAccount = null;

    public function mount(): void
    {
        $this->form->fill([
            'date_from' => now()->startOfMonth()->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('account_id')
                    ->label('Pilih Akun')
                    ->options(Account::where('is_header', false)->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live(),
                DatePicker::make('date_from')
                    ->label('Dari Tanggal')
                    ->required()
                    ->live(),
                DatePicker::make('date_to')
                    ->label('Sampai Tanggal')
                    ->required()
                    ->live(),
                Select::make('branch_id')
                    ->label('Cabang (Kosongkan untuk Semua)')
                    ->options(\App\Models\Branch::pluck('name', 'id'))
                    ->placeholder('Semua Cabang')
                    ->live(),
            ])
            ->statePath('data')
            ->columns(4);
    }

    public function updatedData()
    {
        $this->calculate();
    }

    private function calculate()
    {
        $accountId = $this->data['account_id'] ?? null;
        $from = $this->data['date_from'] ?? now()->startOfMonth()->format('Y-m-d');
        $to = $this->data['date_to'] ?? now()->format('Y-m-d');
        $branchId = $this->data['branch_id'] ?? null;

        if (!$accountId) {
            $this->transactions = [];
            return;
        }

        $this->selectedAccount = Account::find($accountId);

        // 1. HITUNG SALDO AWAL (Sebelum tanggal 'from')
        $openingQuery = JournalDetail::join('journals', 'journal_details.journal_id', '=', 'journals.id')
            ->where('journal_details.account_id', $accountId)
            ->where('journals.journal_date', '<', $from);
            
        if ($branchId) {
            $openingQuery->where('journals.branch_id', $branchId);
        }

        // Jika akun bertipe Debit (Aset/Beban) = Debit - Kredit. Jika Kredit = Kredit - Debit.
        $openingData = $openingQuery->select(
            DB::raw('SUM(debit) as total_debit'), 
            DB::raw('SUM(credit) as total_credit')
        )->first();

        $totalDebitAwal = (float) ($openingData->total_debit ?? 0);
        $totalKreditAwal = (float) ($openingData->total_credit ?? 0);

        if (in_array($this->selectedAccount->normal_balance, ['debit', 'kredit'])) {
            // Standar akuntansi: Saldo Normal
            if ($this->selectedAccount->normal_balance === 'debit') {
                $this->openingBalance = $totalDebitAwal - $totalKreditAwal;
            } else {
                $this->openingBalance = $totalKreditAwal - $totalDebitAwal;
            }
        }

        // 2. AMBIL TRANSAKSI DALAM PERIODE
        $query = JournalDetail::join('journals', 'journal_details.journal_id', '=', 'journals.id')
            ->where('journal_details.account_id', $accountId)
            ->whereBetween('journals.journal_date', [$from, $to])
            ->select(
                'journals.journal_date',
                'journals.journal_no',
                'journals.description',
                'journal_details.debit',
                'journal_details.credit',
                'journal_details.memo'
            )
            ->orderBy('journals.journal_date', 'asc')
            ->orderBy('journals.id', 'asc');

        if ($branchId) {
            $query->where('journals.branch_id', $branchId);
        }

        $details = $query->get();

        // 3. HITUNG SALDO BERJALAN
        $runningBalance = $this->openingBalance;
        $this->transactions = [];

        foreach ($details as $row) {
            if ($this->selectedAccount->normal_balance === 'debit') {
                $runningBalance += ($row->debit - $row->credit);
            } else {
                $runningBalance += ($row->credit - $row->debit);
            }

            $this->transactions[] = [
                'date' => $row->journal_date,
                'journal_no' => $row->journal_no,
                'description' => $row->description . ($row->memo ? ' - ' . $row->memo : ''),
                'debit' => $row->debit,
                'credit' => $row->credit,
                'balance' => $runningBalance,
            ];
        }

        $this->closingBalance = $runningBalance;
    }
}