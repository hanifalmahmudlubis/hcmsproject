<?php

declare(strict_types=1);

namespace App\Http\Requests\Recruitment;

use App\Domain\Recruitment\Enums\RequisitionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobPostingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $create = $this->isMethod('POST');
        $req = $create ? 'required' : 'sometimes';
        $min = $create || $this->filled('open_date') ? 'open_date' : $this->route('jobPosting')->open_date->toDateString();

        return [
            'requisition_id' => $create ? ['required', 'uuid', Rule::exists('job_requisitions', 'public_id')->where('status', RequisitionStatus::APPROVED->value)] : ['prohibited'],
            'title' => [$req, 'string', 'max:200'],
            'description' => [$req, 'string', 'max:20000'],
            'is_public' => ['sometimes', 'boolean'],
            'open_date' => [$req, 'date_format:Y-m-d'],
            'close_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$min],
        ];
    }
}
