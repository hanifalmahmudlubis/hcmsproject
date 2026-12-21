<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

/**
 * Pencarian audit log (spatie activitylog) + masking properti sensitif sebelum ditampilkan (docs/09 §8).
 */
class AuditLogQuery
{
    /** Selalu dimasking. Identitas menyisakan 4 digit terakhir (docs/09 §8: ****1234). */
    private const IDENTITY_KEYS = '/nik|npwp|bank_account|rekening|account_number|account_no/i';

    private const SECRET_KEYS = '/password|token|secret/i';

    /** Nominal gaji/uang: hanya terlihat oleh pemegang payroll.view (separation of duties, docs/09 §3). */
    private const MONEY_KEYS = '/salary|gaji|amount|principal|installment|net|gross|thp|allowance|deduction|bpjs|pph/i';

    /**
     * @param  array{event?: ?string, causer?: ?string, subject_type?: ?string, date_from?: ?string, date_to?: ?string, per_page?: ?int}  $f
     * @return LengthAwarePaginator<int, Activity>
     */
    public function search(array $f): LengthAwarePaginator
    {
        $tz = config('hcms.display_timezone');

        return Activity::query()
            ->with('causer')
            ->when($f['event'] ?? null, fn ($q, $e) => $q->where(fn ($q) => $q->where('event', $e)->orWhere('description', $e)))
            ->when($f['causer'] ?? null, fn ($q, $publicId) => $q->where('causer_type', (new User)->getMorphClass())
                ->whereIn('causer_id', User::query()->select('id')->where('public_id', $publicId)))
            ->when($f['subject_type'] ?? null, fn ($q, $type) => $q->where('subject_type', 'like', '%\\'.$type))
            ->when($f['date_from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($f['date_to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()))
            ->latest('id')
            ->paginate((int) ($f['per_page'] ?? 25))
            ->withQueryString();
    }

    /**
     * Identitas → ****1234; rahasia & nominal → ****. Rekursif untuk old/attributes/before/after.
     *
     * @param  array<array-key, mixed>  $props
     * @return array<array-key, mixed>
     */
    public static function mask(array $props, bool $canSeeMoney): array
    {
        foreach ($props as $key => $value) {
            $key = (string) $key;
            if ($value === null) {
                continue;
            }
            if (preg_match(self::IDENTITY_KEYS, $key)) {
                $props[$key] = is_scalar($value) ? '****'.mb_substr((string) $value, -4) : '****';
            } elseif (preg_match(self::SECRET_KEYS, $key) || (! $canSeeMoney && preg_match(self::MONEY_KEYS, $key))) {
                $props[$key] = '****';
            } elseif (is_array($value)) {
                $props[$key] = self::mask($value, $canSeeMoney);
            }
        }

        return $props;
    }
}
