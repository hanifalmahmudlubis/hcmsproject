<?php

declare(strict_types=1);

namespace App\Domain\Employee\Models;

use App\Domain\Employee\Enums\EducationLevel;
use App\Domain\Employee\Enums\FamilyRelation;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Employee\FamilyMemberFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(FamilyMemberFactory::class)]
class FamilyMember extends Model
{
    /** @use HasFactory<FamilyMemberFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'relation', 'name', 'birth_date', 'is_dependent', 'education_level', 'is_married', 'is_working'];

    protected $hidden = ['id', 'employee_id'];

    protected function casts(): array
    {
        return [
            'relation' => FamilyRelation::class,
            'education_level' => EducationLevel::class,
            'birth_date' => 'immutable_date',
            'is_dependent' => 'boolean',
            'is_married' => 'boolean',
            'is_working' => 'boolean',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
