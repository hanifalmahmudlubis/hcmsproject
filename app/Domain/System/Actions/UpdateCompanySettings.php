<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Models\User;
use App\Support\CompanySettings;
use Illuminate\Support\Facades\DB;

/** Simpan identitas perusahaan ke tabel company_settings (menimpa default config hcms.company). */
class UpdateCompanySettings
{
    public function __construct(private readonly CompanySettings $settings) {}

    /** @param  array<string, mixed>  $data */
    public function handle(array $data, User $actor): void
    {
        DB::transaction(function () use ($data, $actor) {
            $before = [];
            foreach ($data as $key => $value) {
                $before[$key] = $this->settings->get($key);
                $this->settings->set($key, $value);
            }

            $changed = array_keys(array_filter($data, fn ($v, $k) => $before[$k] !== $v, ARRAY_FILTER_USE_BOTH));
            if ($changed) {
                activity('system')->causedBy($actor)->event('company.updated')
                    ->withProperties(['old' => array_intersect_key($before, array_flip($changed)), 'attributes' => array_intersect_key($data, array_flip($changed))])
                    ->log('company.updated');
            }
        });
    }
}
