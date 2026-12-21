<?php

declare(strict_types=1);

namespace App\Domain\Approval\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi JSON kondisi step — grammar yang sama dengan ApprovalService::conditionMet():
 * {"field","op","value"} dengan op > >= < <= == in, atau {"any":[...]} / {"all":[...]} bersarang.
 */
class ValidCondition implements ValidationRule
{
    public const OPERATORS = ['>', '>=', '<', '<=', '==', 'in'];

    private const MAX_DEPTH = 5;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== null && ($error = self::check($value, 1)) !== null) {
            $fail($error);
        }
    }

    public static function check(mixed $node, int $depth = 1): ?string
    {
        if (! is_array($node) || $node === [] || array_is_list($node)) {
            return __('Kondisi harus berupa objek JSON.');
        }
        if ($depth > self::MAX_DEPTH) {
            return __('Kondisi terlalu dalam (maks :max tingkat).', ['max' => self::MAX_DEPTH]);
        }

        $group = array_intersect(array_keys($node), ['any', 'all']);
        if ($group) {
            $key = reset($group);
            if (count($node) !== 1 || ! is_array($node[$key]) || $node[$key] === [] || ! array_is_list($node[$key])) {
                return __('":key" harus satu-satunya kunci dan berisi daftar kondisi.', ['key' => $key]);
            }
            foreach ($node[$key] as $child) {
                if (($error = self::check($child, $depth + 1)) !== null) {
                    return $error;
                }
            }

            return null;
        }

        if (array_diff(array_keys($node), ['field', 'op', 'value']) || ! array_key_exists('value', $node)) {
            return __('Kondisi harus memiliki kunci field, op, dan value.');
        }
        if (! is_string($node['field'] ?? null) || ! preg_match('/^[a-z_][a-z0-9_]{0,49}$/', $node['field'])) {
            return __('Nama field kondisi tidak valid.');
        }
        if (! in_array($node['op'] ?? null, self::OPERATORS, true)) {
            return __('Operator kondisi harus salah satu dari: :ops.', ['ops' => implode(' ', self::OPERATORS)]);
        }

        $value = $node['value'];
        $scalar = fn ($v) => is_int($v) || is_float($v) || is_string($v) || is_bool($v);
        $ok = $node['op'] === 'in'
            ? is_array($value) && $value !== [] && array_is_list($value) && collect($value)->every($scalar)
            : $scalar($value);

        return $ok ? null : __('Nilai kondisi tidak sesuai operator.');
    }
}
