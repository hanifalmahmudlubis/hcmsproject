<?php

declare(strict_types=1);

namespace App\Domain\Training\Models;

use App\Domain\Document\Models\Document;
use App\Domain\Employee\Models\Employee;
use App\Domain\Training\Enums\ParticipantStatus;
use Database\Factories\Training\TrainingParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(TrainingParticipantFactory::class)]
class TrainingParticipant extends Model
{
    /** @use HasFactory<TrainingParticipantFactory> */
    use HasFactory;

    protected $fillable = ['training_id', 'employee_id', 'status', 'score', 'certificate_document_id'];

    protected function casts(): array
    {
        return [
            'status' => ParticipantStatus::class,
            'score' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Training, $this> */
    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Document, $this> */
    public function certificateDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'certificate_document_id');
    }
}
