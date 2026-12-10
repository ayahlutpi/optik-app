<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    @if($selectedAccount)
    <div class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 bg-gray-50 dark:bg-gray-900 border-b dark:border-gray-700 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-800 dark:text-white">
                Buku Besar: {{ $selectedAccount->code }} - {{ $selectedAccount->name }}
            </h2>
            <span class="text-sm text-gray-600 dark:text-gray-400">
                Saldo Normal: <b>{{ ucfirst($selectedAccount->normal_balance) }}</b>
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">No. Jurnal</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 text-right">Debit (Rp)</th>
                        <th class="px-4 py-3 text-right">Kredit (Rp)</th>
                        <th class="px-4 py-3 text-right">Saldo (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <!-- SALDO AWAL -->
                    <tr class="bg-blue-50 dark:bg-gray-800 font-semibold">
                        <td colspan="5" class="px-4 py-3 text-blue-800 dark:text-blue-400">Saldo Awal Periode</td>
                        <td class="px-4 py-3 text-right text-blue-800 dark:text-blue-400">{{ number_format($openingBalance, 0, ',', '.') }}</td>
                    </tr>

                    @forelse($transactions as $trx)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-2">{{ \Carbon\Carbon::parse($trx['date'])->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">{{ $trx['journal_no'] }}</td>
                        <td class="px-4 py-2">{{ $trx['description'] }}</td>
                        <td class="px-4 py-2 text-right">{{ $trx['debit'] > 0 ? number_format($trx['debit'], 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-2 text-right">{{ $trx['credit'] > 0 ? number_format($trx['credit'], 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-2 text-right font-medium">{{ number_format($trx['balance'], 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-4 text-center text-gray-500">Tidak ada transaksi di periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-700 font-bold">
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-right">Saldo Akhir Periode</td>
                        <td class="px-4 py-3 text-right">{{ number_format($closingBalance, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @else
    <div class="mt-6 p-10 text-center bg-white dark:bg-gray-800 rounded-xl shadow border border-gray-200 dark:border-gray-700">
        <p class="text-gray-500 dark:text-gray-400">Silakan pilih akun terlebih dahulu untuk melihat Buku Besar.</p>
    </div>
    @endif
</x-filament-panels::page>