<?php

declare(strict_types=1);

namespace App\Http\Requests\BusinessTrip;

use App\Domain\BusinessTrip\Actions\SaveBusinessTrip;
use Illuminate\Foundation\Http\FormRequest;

/** Isi dinas (simpan & ubah). Peserta = public_id karyawan lain; uang harian dihitung server, bukan input. */
class BusinessTripRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $money = ['nullable', 'integer', 'min:0', 'max:1000000000000'];

        return [
            'destination' => ['required', 'string', 'max:255'],
            'is_overseas' => ['required', 'boolean'],
            'purpose' => ['required', 'string', 'max:2000'],
            'depart_date' => ['required', 'date_format:Y-m-d'],
            'return_date' => ['required', 'date_format:Y-m-d'],
            'participants' => ['nullable', 'array', 'max:'.(SaveBusinessTrip::MAX_PARTICIPANTS - 1)],
            'participants.*' => ['uuid'],
            'costs' => ['nullable', 'array'],
            'costs.TRANSPORT' => $money,
            'costs.ACCOMMODATION' => $money,
            'costs.OTHER' => $money,
            'advance_amount' => $money,
        ];
    }
}
