<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Support;

use App\Domain\Announcement\Models\Announcement;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;

/**
 * Target pengumuman (FR-ANN-02): audience null = semua; selain itu {units: [kode unit], bod_levels: [0..4]}.
 * Cocok bila unit jabatan utama (atau induknya) ada di units ATAU bod_level jabatan utama ada di bod_levels.
 */
class AnnouncementAudience
{
    /** @var array{units: list<string>, bod: int|null} */
    private array $context;

    public function __construct(?Employee $employee, SupervisorResolver $resolver)
    {
        $units = [];
        $position = $employee ? $resolver->primaryPosition($employee) : null;
        for ($unit = $position?->orgUnit; $unit && ! in_array($unit->code, $units, true); $unit = $unit->parent) {
            $units[] = $unit->code;
        }
        $this->context = ['units' => $units, 'bod' => $position?->bod_level?->value];
    }

    public function matches(Announcement $announcement): bool
    {
        $audience = $announcement->audience;
        if (! $audience) {
            return true;
        }

        return array_intersect($audience['units'] ?? [], $this->context['units']) !== []
            || ($this->context['bod'] !== null && in_array($this->context['bod'], $audience['bod_levels'] ?? [], true));
    }
}
