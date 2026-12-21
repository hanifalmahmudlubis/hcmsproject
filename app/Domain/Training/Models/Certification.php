<?php

declare(strict_types=1);

namespace App\Domain\Training\Models;

use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use Database\Factories\Training\CertificationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(CertificationFactory::class)]
class Certification extends Model
{
    /** @use HasFactory<CertificationFactory> */
    use HasFactory, HasPublicId;

    protected $fillable = ['employee_id', 'name', 'issuer', 'number', 'issued_at', 'expires_at', 'document_id'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'immutable_date',
            'expires_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
