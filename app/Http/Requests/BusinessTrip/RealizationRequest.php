<?php

declare(strict_types=1);

namespace App\Http\Requests\BusinessTrip;

use App\Domain\BusinessTrip\Enums\BusinessTripCostCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Realisasi per kategori biaya; bukti pdf/jpg/png maks 5 MB (tipe dicek dari isi file, bukan nama). */
class RealizationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [];
        foreach (BusinessTripCostCategory::cases() as $cat) {
            $rules["costs.{$cat->value}.actual_amount"] = ['required', 'integer', 'min:0', 'max:1000000000000'];
            $rules["costs.{$cat->value}.receipt"] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:5120'];
        }

        return $rules;
    }

    /** @return array<string, array{amount: int, receipt: ?UploadedFile}> */
    public function actuals(): array
    {
        return collect(BusinessTripCostCategory::cases())->mapWithKeys(fn ($cat) => [$cat->value => [
            'amount' => (int) $this->input("costs.{$cat->value}.actual_amount"),
            'receipt' => $this->file("costs.{$cat->value}.receipt"),
        ]])->all();
    }
}
