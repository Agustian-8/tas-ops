<?php

namespace Database\Seeders;

use App\Models\Perusahaan;
use Illuminate\Database\Seeder;

class PerusahaanSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['kode' => 'PKJ', 'nama' => 'PT Pakita Jaya', 'aktif' => true],
            ['kode' => 'CJA', 'nama' => 'PT Coca Jaya Agung', 'aktif' => true],
            ['kode' => 'DJA', 'nama' => 'PT Denvio Jaya Abadi', 'aktif' => true],
        ];

        foreach ($items as $item) {
            Perusahaan::firstOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'aktif' => $item['aktif']]
            );
        }
    }
}
