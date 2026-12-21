<?php

namespace Database\Factories\Training;

use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Models\Certification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Certification> */
class CertificationFactory extends Factory
{
    protected $model = Certification::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'name' => 'Sertifikasi '.fake('id_ID')->word(),
            'issuer' => 'Lembaga Contoh',
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addYears(2)->toDateString(),
        ];
    }
}
