<?php

namespace Database\Factories\Document;

use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'category' => 'OTHER',
            'title' => fake('id_ID')->sentence(3),
            'path' => 'documents/'.Str::uuid().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 5_000_000),
        ];
    }
}
