<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\System\Actions\UpdateUserAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\System\UserAccessRequest;
use App\Models\User;
use App\Support\Exceptions\DomainError;
use App\Support\Rbac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan > User & Role. Otorisasi: can:system.configure di route. User layanan (integration) dikelola di Token API. */
class UserAccessController extends Controller
{
    public function __construct(private readonly UpdateUserAccess $access) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('settings.users.index', [
            'search' => $search,
            'users' => $this->humans()->with(['roles', 'employee'])
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%")))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function edit(string $user): View
    {
        return view('settings.users.edit', [
            'user' => $this->find($user)->load(['roles', 'employee']),
            'roles' => array_diff(array_keys(Rbac::roles()), ['employee', 'integration']),
        ]);
    }

    public function updateRoles(UserAccessRequest $request, string $user): RedirectResponse
    {
        $target = $this->find($user);

        try {
            $this->access->syncRoles($target, $request->validated('roles') ?? [], $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['roles' => $e->getMessage()]);
        }

        return to_route('settings.users.edit', $target)->with('status', __('Role :name diperbarui.', ['name' => $target->name]));
    }

    public function updateStatus(Request $request, string $user): RedirectResponse
    {
        $target = $this->find($user);
        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        try {
            $this->access->setActive($target, (bool) $active, $request->user());
        } catch (DomainError $e) {
            return back()->withErrors(['is_active' => $e->getMessage()]);
        }

        return to_route('settings.users.edit', $target)->with('status', $active ? __('User diaktifkan.') : __('User dinonaktifkan; sesi & token API dicabut.'));
    }

    /** @return Builder<User> */
    private function humans()
    {
        return User::query()->whereDoesntHave('roles', fn ($q) => $q->where('name', 'integration'));
    }

    private function find(string $publicId): User
    {
        return $this->humans()->where('public_id', $publicId)->firstOrFail();
    }
}
