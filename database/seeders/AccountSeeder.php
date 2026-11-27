<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['code' => '1000', 'name' => 'ASET', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => true, 'parent_id' => null],
            ['code' => '1100', 'name' => 'Aset Lancar', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => true, 'parent_id' => 1],
            ['code' => '1101', 'name' => 'Kas Pusat', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1102', 'name' => 'Kas Cabang Mall A', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1103', 'name' => 'Kas Cabang Mall B', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1110', 'name' => 'Bank BCA - Pusat', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1120', 'name' => 'Piutang Usaha', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1121', 'name' => 'Piutang BPJS', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1130', 'name' => 'Persediaan Frame', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1131', 'name' => 'Persediaan Lensa', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1132', 'name' => 'Persediaan Aksesoris', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            ['code' => '1150', 'name' => 'PPN Masukan', 'type' => 'aset', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 2],
            
            ['code' => '2000', 'name' => 'LIABILITAS', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => true, 'parent_id' => null],
            ['code' => '2100', 'name' => 'Utang Usaha', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 13],
            ['code' => '2110', 'name' => 'Uang Muka Pelanggan', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 13],
            ['code' => '2120', 'name' => 'Utang PPN Keluaran', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 13],
            ['code' => '2130', 'name' => 'Utang PPh 21', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 13],
            ['code' => '2150', 'name' => 'Utang Bonus Sales', 'type' => 'liabilitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 13],

            ['code' => '3000', 'name' => 'EKUITAS', 'type' => 'ekuitas', 'normal_balance' => 'kredit', 'is_header' => true, 'parent_id' => null],
            ['code' => '3100', 'name' => 'Modal Pemilik', 'type' => 'ekuitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 19],
            ['code' => '3200', 'name' => 'Laba Ditahan', 'type' => 'ekuitas', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 19],
            ['code' => '3300', 'name' => 'Prive', 'type' => 'ekuitas', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 19],

            ['code' => '4000', 'name' => 'PENDAPATAN', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => true, 'parent_id' => null],
            ['code' => '4100', 'name' => 'Penjualan Barang', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => true, 'parent_id' => 23],
            ['code' => '4101', 'name' => 'Penjualan Frame', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 24],
            ['code' => '4102', 'name' => 'Penjualan Lensa', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 24],
            ['code' => '4200', 'name' => 'Penjualan Jasa', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => true, 'parent_id' => 23],
            ['code' => '4201', 'name' => 'Jasa Periksa Mata', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 27],
            ['code' => '4202', 'name' => 'Jasa Pemasangan Lensa', 'type' => 'pendapatan', 'normal_balance' => 'kredit', 'is_header' => false, 'parent_id' => 27],

            ['code' => '5000', 'name' => 'BEBAN', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => true, 'parent_id' => null],
            ['code' => '5100', 'name' => 'Harga Pokok Penjualan', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => true, 'parent_id' => 30],
            ['code' => '5101', 'name' => 'HPP Frame', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 31],
            ['code' => '5102', 'name' => 'HPP Lensa', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 31],
            ['code' => '5200', 'name' => 'Beban Operasional', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => true, 'parent_id' => 30],
            ['code' => '5201', 'name' => 'Gaji Karyawan', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 34],
            ['code' => '5203', 'name' => 'Sewa Tempat', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 34],
            ['code' => '5210', 'name' => 'Beban Bonus Sales', 'type' => 'beban', 'normal_balance' => 'debit', 'is_header' => false, 'parent_id' => 34],
        ];

        DB::table('accounts')->insert($accounts);
    }
}