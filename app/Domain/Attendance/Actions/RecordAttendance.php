<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Actions;

use App\Domain\Attendance\Enums\AttendanceSource;
use App\Domain\Attendance\Enums\LocationStatus;
use App\Domain\Attendance\Models\Attendance;
use App\Domain\Attendance\Models\WorkLocation;
use App\Domain\Attendance\Services\DailyStatusCalculator;
use App\Domain\Employee\Models\Employee;
use App\Support\Exceptions\DomainError;
use App\Support\Geo;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Check-in / check-out (FR-ATT-01..04, 10). Waktu = jam server (UTC); tanggal absen menurut timezone
 * lokasi kerja. Check-out menutup check-in terbuka terakhir (≤ max_shift_hours) → shift malam lintas tanggal.
 */
class RecordAttendance
{
    public function __construct(private readonly DailyStatusCalculator $status) {}

    /** @param array{latitude: float, longitude: float, accuracy: float, note?: ?string, photo?: ?UploadedFile} $input */
    public function checkIn(Employee $employee, array $input, AttendanceSource $source = AttendanceSource::WEB): Attendance
    {
        $now = CarbonImmutable::now();
        [$location, $distance, $locationStatus] = $this->locate($employee, $input);
        $date = $now->setTimezone($location?->timezone ?? config('hcms.display_timezone'))->toDateString();

        try {
            return DB::transaction(function () use ($employee, $input, $source, $now, $date, $location, $distance, $locationStatus) {
                $attendance = Attendance::query()->where('employee_id', $employee->id)->where('date', $date)->lockForUpdate()->first()
                    ?? new Attendance(['employee_id' => $employee->id, 'date' => $date]);

                if ($attendance->check_in_at) {
                    throw $this->alreadyCheckedIn();
                }

                $attendance->fill([
                    'work_location_id' => $location?->id,
                    'check_in_at' => $now,
                    'check_in_lat' => $input['latitude'], 'check_in_lng' => $input['longitude'],
                    'check_in_accuracy' => $input['accuracy'], 'check_in_distance_m' => $distance,
                    'location_status' => $locationStatus,
                    'check_in_photo_path' => $this->storePhoto($employee, $date, 'in', $input['photo'] ?? null),
                    'notes' => $this->appendNote($attendance->notes, $input['note'] ?? null),
                    'source' => $source,
                ])->save();

                return $this->status->recompute($employee, $date, $attendance);
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyCheckedIn(); // dua request bersamaan: yang kalah balapan
        }
    }

    /** @param array{latitude: float, longitude: float, accuracy: float, note?: ?string, photo?: ?UploadedFile} $input */
    public function checkOut(Employee $employee, array $input): Attendance
    {
        $now = CarbonImmutable::now();
        [, $distance, $locationStatus] = $this->locate($employee, $input);

        return DB::transaction(function () use ($employee, $input, $now, $distance, $locationStatus) {
            $attendance = Attendance::query()->where('employee_id', $employee->id)
                ->whereNotNull('check_in_at')->whereNull('check_out_at')
                ->where('check_in_at', '>=', $now->subHours((int) config('hcms.attendance.max_shift_hours')))
                ->orderByDesc('check_in_at')->lockForUpdate()->first()
                ?? throw DomainError::conflict('NOT_CHECKED_IN', __('Belum ada check-in yang bisa ditutup.'));

            $attendance->fill([
                'check_out_at' => $now,
                'check_out_lat' => $input['latitude'], 'check_out_lng' => $input['longitude'],
                'check_out_accuracy' => $input['accuracy'], 'check_out_distance_m' => $distance,
                // status lokasi harian = yang terburuk dari check-in & check-out
                'location_status' => $this->worst($attendance->location_status, $locationStatus),
                'check_out_photo_path' => $this->storePhoto($employee, $attendance->date->toDateString(), 'out', $input['photo'] ?? null),
                'notes' => $this->appendNote($attendance->notes, $input['note'] ?? null),
            ])->save();

            return $this->status->recompute($employee, $attendance->date->toDateString(), $attendance);
        });
    }

    /** @return array{0: ?WorkLocation, 1: ?int, 2: LocationStatus} */
    private function locate(Employee $employee, array $input): array
    {
        if (config('hcms.attendance.photo_required') && empty($input['photo'])) {
            throw new DomainError('PHOTO_REQUIRED', __('Foto selfie wajib dilampirkan.'), 422, ['photo' => [__('Foto selfie wajib dilampirkan.')]]);
        }

        // Lokasi karyawan bila di-assign; jika tidak, lokasi aktif terdekat (FR-ATT-02: bisa > 1 lokasi).
        $candidates = $employee->work_location_id
            ? WorkLocation::query()->whereKey($employee->work_location_id)->get()
            : WorkLocation::query()->where('is_active', true)->get();

        $nearest = $candidates->map(fn (WorkLocation $l) => [$l, Geo::distanceMeters(
            (float) $input['latitude'], (float) $input['longitude'], (float) $l->latitude, (float) $l->longitude,
        )])->sortBy(1)->first();

        [$location, $distance] = $nearest ?? [null, null];
        $status = match (true) {
            (float) $input['accuracy'] > config('hcms.attendance.max_accuracy_m') => LocationStatus::LOW_ACCURACY,
            $location !== null && $distance <= $location->radius_m => LocationStatus::INSIDE_AREA,
            default => LocationStatus::OUTSIDE_AREA,
        };

        if ($status !== LocationStatus::INSIDE_AREA) {
            if ($status === LocationStatus::OUTSIDE_AREA && config('hcms.attendance.block_outside_area')) {
                throw new DomainError('OUTSIDE_GEOFENCE', __('Anda berada di luar area kerja.'), 422, ['distance_m' => $distance]);
            }
            if (trim((string) ($input['note'] ?? '')) === '') {
                throw new DomainError('REASON_REQUIRED', __('Alasan wajib diisi saat absen di luar area atau GPS kurang akurat.'), 422,
                    ['note' => [__('Alasan wajib diisi.')], 'location_status' => $status->value, 'distance_m' => $distance]);
            }
        }

        return [$location, $distance, $status];
    }

    private function storePhoto(Employee $employee, string $date, string $kind, ?UploadedFile $photo): ?string
    {
        // Disk private (rules/attendance.md); diakses hanya lewat route ber-otorisasi.
        return $photo?->storeAs("attendance/{$employee->public_id}", "{$date}-{$kind}-".bin2hex(random_bytes(4)).'.'.($photo->extension() ?: 'jpg'),
            ['disk' => config('hcms.attendance.photo_disk')]);
    }

    private function appendNote(?string $existing, ?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? $existing : trim(($existing ? $existing."\n" : '').$note);
    }

    private function worst(?LocationStatus $a, LocationStatus $b): LocationStatus
    {
        $rank = [LocationStatus::INSIDE_AREA->value => 0, LocationStatus::LOW_ACCURACY->value => 1, LocationStatus::OUTSIDE_AREA->value => 2];

        return $a && $rank[$a->value] >= $rank[$b->value] ? $a : $b;
    }

    private function alreadyCheckedIn(): DomainError
    {
        return DomainError::conflict('ALREADY_CHECKED_IN', __('Anda sudah check-in hari ini.'));
    }
}
