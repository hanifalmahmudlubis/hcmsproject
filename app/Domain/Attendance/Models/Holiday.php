<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Models;

use App\Domain\Attendance\Enums\HolidayType;
use Database\Factories\Attendance\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(HolidayFactory::class)]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasFactory;

    protected $fillable = ['date', 'name', 'type'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'type' => HolidayType::class];
    }
}
