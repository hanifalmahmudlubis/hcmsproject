<?php

declare(strict_types=1);

namespace App\Domain\BusinessTrip\Actions;

use App\Domain\BusinessTrip\Enums\BusinessTripStatus as St;
use App\Domain\BusinessTrip\Models\BusinessTrip;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Realisasi biaya (FR-BT-04): dinas APPROVED yang sudah selesai → actual per kategori + bukti → COMPLETED.
 * Selisih (realized − advance) dihitung di resource: positif = perusahaan membayar, negatif = karyawan mengembalikan.
 */
class RealizeBusinessTrip
{
    /** @param array<string, array{amount: int, receipt?: ?UploadedFile}> $actuals kunci = kategori biaya */
    public function handle(BusinessTrip $trip, User $actor, array $actuals): BusinessTrip
    {
        $disk = Storage::disk(config('hcms.attendance.photo_disk'));
        $stored = [];

        try {
            return DB::transaction(function () use ($trip, $actor, $actuals, &$stored) {
                $trip = BusinessTrip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
                if ($trip->status !== St::APPROVED) {
                    throw DomainError::conflict('BUSINESS_TRIP_NOT_REALIZABLE', __('Realisasi hanya untuk dinas yang sudah disetujui dan belum direalisasi.'));
                }
                if ($trip->return_date->greaterThan(CarbonImmutable::today(config('hcms.display_timezone')))) {
                    throw new DomainError('BUSINESS_TRIP_NOT_FINISHED', __('Realisasi baru dapat diisi setelah tanggal pulang.'), 422);
                }

                $total = 0;
                foreach ($trip->costs as $cost) {
                    $row = $actuals[$cost->category->value] ?? ['amount' => 0];
                    $path = ($row['receipt'] ?? null)?->store('business-trip-receipts', config('hcms.attendance.photo_disk'));
                    $path && $stored[] = $path;
                    $cost->update(['actual_amount' => (int) $row['amount'], 'receipt_path' => $path ?: $cost->receipt_path]);
                    $total += (int) $row['amount'];
                }
                $trip->update(['realized_amount' => $total, 'status' => St::COMPLETED]);
                activity('business_trip')->performedOn($trip)->causedBy($actor)->event('realized')
                    ->withProperties(['realized_amount' => $total, 'advance_amount' => $trip->advance_amount])->log('REALIZED');

                return $trip;
            });
        } catch (Throwable $e) {
            $disk->delete($stored); // jangan tinggalkan bukti yatim saat transaksi gagal
            throw $e;
        }
    }
}
