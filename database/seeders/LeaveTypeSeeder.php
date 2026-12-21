<?php

namespace Database\Seeders;

use App\Domain\Leave\Models\LeaveType;
use Illuminate\Database\Seeder;

/**
 * Jenis cuti default (FR-LV-01/02). Konfigurable oleh HR; seed ulang tidak menimpa perubahan HR (firstOrCreate).
 * Angka hukum yang belum dipastikan dibiarkan null dan ditandai TODO(verify).
 */
class LeaveTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            // 12 hari setelah 12 bulan kerja (FR-LV-03). TODO(verify): rujukan pasal UU Ketenagakerjaan pasca UU Cipta Kerja.
            ['code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'annual_quota' => 12, 'deducts_balance' => true, 'is_paid' => true],
            // Lampiran wajib bila > 2 hari (docs/10 §4.2). TODO(verify): batas hari sesuai kebijakan perusahaan.
            ['code' => 'SICK', 'name' => 'Sakit', 'requires_attachment_after_days' => 2, 'is_paid' => true],
            // TODO(verify): syarat masa kerja & lama cuti besar (PP 35/2021 / PKB).
            ['code' => 'LONG_SERVICE', 'name' => 'Cuti Besar', 'is_paid' => true],
            // TODO(verify): durasi cuti melahirkan (UU 13/2003 ps. 82, UU 4/2024 KIA) & satuan hari kalender vs kerja.
            ['code' => 'MATERNITY', 'name' => 'Cuti Melahirkan', 'is_paid' => true],
            // TODO(verify): lama cuti menikah (UU 13/2003 ps. 93).
            ['code' => 'MARRIAGE', 'name' => 'Cuti Menikah', 'is_paid' => true],
            // TODO(verify): lama per hubungan keluarga (UU 13/2003 ps. 93).
            ['code' => 'BEREAVEMENT', 'name' => 'Cuti Duka', 'is_paid' => true],
            // TODO(verify): lama & frekuensi cuti ibadah (mis. haji).
            ['code' => 'RELIGIOUS', 'name' => 'Cuti Ibadah', 'is_paid' => true],
            ['code' => 'UNPAID', 'name' => 'Izin Tanpa Upah', 'is_paid' => false],
        ];

        foreach ($types as $type) {
            LeaveType::withTrashed()->firstOrCreate(['code' => $type['code']], $type);
        }
    }
}
