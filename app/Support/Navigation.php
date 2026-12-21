<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Menyaring menu config('hcms.menu') untuk user: item tampil jika route terdaftar
 * dan user memenuhi 'can'/'any'. Ini hanya kenyamanan UI — otorisasi tetap di route/Policy.
 */
class Navigation
{
    /**
     * @return list<array<string, mixed>>
     */
    public function forUser(User $user, string $key = 'menu'): array
    {
        $items = [];

        foreach (config("hcms.$key", []) as $item) {
            if (! $this->allowed($user, $item)) {
                continue;
            }

            if (isset($item['children'])) {
                $item['children'] = array_values(array_filter(
                    $item['children'],
                    fn (array $child) => $this->allowed($user, $child) && Route::has($child['route']),
                ));
                if ($item['children'] === []) {
                    continue;
                }
            } elseif (! Route::has($item['route'])) {
                continue;
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function allowed(User $user, array $item): bool
    {
        if (isset($item['can']) && ! $user->can($item['can'])) {
            return false;
        }

        return ! isset($item['any']) || $user->canAny($item['any']);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function isActive(array $item): bool
    {
        if (isset($item['route']) && request()->routeIs($item['route'], $item['route'].'.*')) {
            return true;
        }

        foreach ($item['children'] ?? [] as $child) {
            if (self::isActive($child)) {
                return true;
            }
        }

        return false;
    }
}
