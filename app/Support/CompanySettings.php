<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas perusahaan (white-label). Tabel company_settings menimpa config('hcms.company').
 */
class CompanySettings
{
    private const CACHE_KEY = 'hcms.company_settings';

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? config("hcms.company.$key", $default);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('company_settings')) {
                return [];
            }

            return DB::table('company_settings')->pluck('value', 'key')
                ->map(fn (string $json) => json_decode($json, true))
                ->all();
        });
    }

    public function set(string $key, mixed $value): void
    {
        DB::table('company_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => json_encode($value), 'updated_at' => now()],
        );
        Cache::forget(self::CACHE_KEY);
    }
}
