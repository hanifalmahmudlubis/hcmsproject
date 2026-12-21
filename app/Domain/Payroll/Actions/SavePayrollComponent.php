<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Actions;

use App\Domain\Payroll\Models\PayrollComponent;
use App\Models\User;
use Illuminate\Support\Arr;

/** Tambah/ubah komponen payroll. calculator_class tidak pernah dari input user. */
class SavePayrollComponent
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $actor, ?PayrollComponent $component = null): PayrollComponent
    {
        // null (field kosong) → default kolom DB / nilai lama.
        $data = array_filter(Arr::only($data, ['code', 'name', 'kind', 'is_taxable', 'sort_order', 'is_active']), fn ($v) => $v !== null);
        $component ??= new PayrollComponent;
        $event = $component->exists ? 'payroll.component_updated' : 'payroll.component_created';
        $component->fill($data)->save();

        activity()->performedOn($component)->causedBy($actor)->event($event)
            ->withProperties(['attributes' => $data, 'changed' => array_keys($component->getChanges())])->log($event);

        return $component->refresh(); // ambil default kolom DB (is_active, sort_order)
    }
}
