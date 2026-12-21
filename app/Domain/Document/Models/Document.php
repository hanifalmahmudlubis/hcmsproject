<?php

declare(strict_types=1);

namespace App\Domain\Document\Models;

use App\Domain\Document\Enums\DocumentCategory;
use App\Domain\Employee\Models\Employee;
use App\Models\Concerns\HasPublicId;
use App\Models\User;
use Database\Factories\Document\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(DocumentFactory::class)]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = ['employee_id', 'category', 'title', 'number', 'issued_at', 'expires_at', 'path', 'mime', 'size', 'uploaded_by'];

    protected $hidden = ['id'];

    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'issued_at' => 'immutable_date',
            'expires_at' => 'immutable_date',
            'size' => 'integer',
        ];
    }

    /**
     * Dokumen yang boleh dibaca user (FR-DOC-03): HR semua; pemilik miliknya; atasan (document.view)
     * hanya kategori di hcms.documents.supervisor_categories milik bawahan dalam Employee::visibleTo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeReadableBy(Builder $query, User $user): void
    {
        if ($user->can('document.manage')) {
            return;
        }
        $query->where(function (Builder $q) use ($user) {
            $q->where('documents.employee_id', $user->employee?->id ?? 0);
            if ($user->can('document.view')) {
                $q->orWhere(fn (Builder $t) => $t->whereIn('documents.category', config('hcms.documents.supervisor_categories'))
                    ->whereIn('documents.employee_id', Employee::query()->visibleTo($user)->select('employees.id')));
            }
        });
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
