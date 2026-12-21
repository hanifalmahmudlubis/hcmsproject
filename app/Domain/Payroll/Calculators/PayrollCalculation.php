<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Calculators;

/**
 * State satu kalkulasi karyawan: input snapshot (dari PayrollInputLoader, sudah tanpa DB) → baris komponen.
 * Semua uang int rupiah. `meta` = angka antara (dasar BPJS, bruto pajak, flag) yang ikut disimpan di snapshot.
 *
 * @phpstan-type Line array{amount: int, quantity: ?string, note: ?string}
 */
final class PayrollCalculation
{
    /** @var array<string, Line> */
    public array $lines = [];

    /** @var array<string, mixed> */
    public array $meta = [];

    /** @param array<string, mixed> $input */
    public function __construct(public readonly array $input) {}

    public function add(string $code, int $amount, int|string|null $quantity = null, ?string $note = null): void
    {
        $line = $this->lines[$code] ?? ['amount' => 0, 'quantity' => null, 'note' => null];
        $line['amount'] += $amount;
        $line['quantity'] = $quantity === null ? $line['quantity'] : (string) $quantity;
        $line['note'] = $note ?? $line['note'];
        $this->lines[$code] = $line;
    }

    public function amount(string $code): int
    {
        return $this->lines[$code]['amount'] ?? 0;
    }

    /** @return array<string, mixed> */
    public function setting(string $key): array
    {
        return $this->input['settings'][$key] ?? [];
    }

    /** Upah tetap bulanan (tidak diprorata): dasar lembur, BPJS & potongan alpha. TODO(verify): definisi "upah" per regulasi. */
    public function fixedWage(): int
    {
        return (int) $this->input['basic_salary'] + PositionAllowance::fullAmount($this);
    }

    /** @return list<string> */
    public function codesOfKind(string $kind): array
    {
        return array_keys(array_filter($this->input['components'], fn ($c) => $c['kind'] === $kind));
    }
}
