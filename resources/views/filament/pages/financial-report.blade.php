<x-filament-panels::page>
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
        <!-- LAPORAN LABA RUGI -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold mb-4 text-gray-800 dark:text-white">Laporan Laba Rugi</h2>
            
            <h3 class="font-semibold text-green-600 mb-2">Pendapatan</h3>
            <table class="w-full text-sm mb-4">
                @foreach($revenues as $rev)
                <tr class="border-b dark:border-gray-700">
                    <td class="py-1">{{ $rev['name'] }}</td>
                    <td class="py-1 text-right">Rp {{ number_format($rev['amount'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="font-bold bg-gray-50 dark:bg-gray-900">
                    <td class="py-2">Total Pendapatan</td>
                    <td class="py-2 text-right">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                </tr>
            </table>

            <h3 class="font-semibold text-red-600 mb-2">Beban</h3>
            <table class="w-full text-sm mb-4">
                @foreach($expenses as $exp)
                <tr class="border-b dark:border-gray-700">
                    <td class="py-1">{{ $exp['name'] }}</td>
                    <td class="py-1 text-right">Rp {{ number_format($exp['amount'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="font-bold bg-gray-50 dark:bg-gray-900">
                    <td class="py-2">Total Beban</td>
                    <td class="py-2 text-right">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                </tr>
            </table>

            <div class="mt-4 p-3 rounded-lg {{ $netIncome >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                <h3 class="font-bold text-lg">Laba / Rugi Bersih</h3>
                <p class="text-2xl font-black">Rp {{ number_format($netIncome, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- LAPORAN ARUS KAS -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow p-6 border border-gray-200 dark:border-gray-700">
            <h2 class="text-xl font-bold mb-4 text-gray-800 dark:text-white">Laporan Arus Kas</h2>
            
            <h3 class="font-semibold text-blue-600 mb-2">Kas Masuk (Penerimaan)</h3>
            <table class="w-full text-sm mb-4">
                @foreach($cashIn as $in)
                <tr class="border-b dark:border-gray-700">
                    <td class="py-1">{{ $in['description'] }}</td>
                    <td class="py-1 text-right">Rp {{ number_format($in['amount'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="font-bold bg-gray-50 dark:bg-gray-900">
                    <td class="py-2">Total Kas Masuk</td>
                    <td class="py-2 text-right">Rp {{ number_format($totalCashIn, 0, ',', '.') }}</td>
                </tr>
            </table>

            <h3 class="font-semibold text-orange-600 mb-2">Kas Keluar (Pengeluaran)</h3>
            <table class="w-full text-sm mb-4">
                @foreach($cashOut as $out)
                <tr class="border-b dark:border-gray-700">
                    <td class="py-1">{{ $out['description'] }}</td>
                    <td class="py-1 text-right">Rp {{ number_format($out['amount'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
                <tr class="font-bold bg-gray-50 dark:bg-gray-900">
                    <td class="py-2">Total Kas Keluar</td>
                    <td class="py-2 text-right">Rp {{ number_format($totalCashOut, 0, ',', '.') }}</td>
                </tr>
            </table>

            <div class="mt-4 p-3 rounded-lg {{ ($totalCashIn - $totalCashOut) >= 0 ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">
                <h3 class="font-bold text-lg">Arus Kas Bersih</h3>
                <p class="text-2xl font-black">Rp {{ number_format($totalCashIn - $totalCashOut, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
</x-filament-panels::page>