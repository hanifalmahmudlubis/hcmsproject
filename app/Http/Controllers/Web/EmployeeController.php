<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Employee\Actions\AddSalary;
use App\Domain\Employee\Actions\AssignPosition;
use App\Domain\Employee\Actions\ListEmployees;
use App\Domain\Employee\Actions\SaveEmployee;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Models\OrgUnit;
use App\Domain\Organization\Models\Position;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Http\Controllers\Concerns\FindsVisibleEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\AssignmentRequest;
use App\Http\Requests\Employee\EmployeeRequest;
use App\Http\Requests\Employee\FamilyMemberRequest;
use App\Http\Requests\Employee\ListEmployeesRequest;
use App\Http\Requests\Employee\SalaryRequest;
use App\Support\Exceptions\DomainError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Halaman karyawan (docs/10). Lookup lewat Employee::visibleTo (404 di luar scope) + EmployeePolicy. */
class EmployeeController extends Controller
{
    use FindsVisibleEmployee;

    public function index(ListEmployeesRequest $request, ListEmployees $list): View
    {
        Gate::authorize('viewAny', Employee::class);

        return view('employees.index', [
            'employees' => $list->handle($request->user(), $request->filters()),
            'filters' => $request->filters(),
            'orgUnits' => OrgUnit::query()->orderBy('name')->get(['code', 'name']),
        ]);
    }

    public function team(Request $request, ListEmployees $list): View
    {
        return view('team.index', ['employees' => $list->handle($request->user(), excludeSelf: true)]);
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return view('employees.create', ['employee' => new Employee]);
    }

    public function store(EmployeeRequest $request, SaveEmployee $save): RedirectResponse
    {
        Gate::authorize('create', Employee::class);
        $employee = $save->handle($request->validated(), $request->user());

        return to_route('employees.show', $employee)->with('status', __('Karyawan berhasil ditambahkan.'));
    }

    public function show(Request $request, string $employee, SupervisorResolver $resolver): View
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('view', $model);
        $model->load(['assignments' => fn ($q) => $q->orderByDesc('effective_from')->with('position.orgUnit')]);
        $canManage = $request->user()->can('update', $model);

        return view('employees.show', [
            'employee' => $model,
            'current' => $model->assignments->first(fn ($a) => $a->is_primary && $a->effective_from->toDateString() <= ListEmployees::today()
                && ($a->effective_to === null || $a->effective_to->toDateString() >= ListEmployees::today())),
            'supervisor' => $resolver->atasanLangsung($model),
            'canManage' => $canManage,
            'canMutate' => $request->user()->can('mutate', $model),
            'canViewFamily' => $request->user()->can('viewFamily', $model),
            'salaries' => $request->user()->can('viewSalary', $model) ? $model->salaries()->orderByDesc('effective_from')->get() : null,
            // shortcut: semua jabatan dimuat ke <select>; ganti pencarian bila jabatan > beberapa ratus.
            'positions' => $request->user()->can('mutate', $model) ? Position::query()->orderBy('name')->get(['code', 'name']) : collect(),
        ]);
    }

    public function edit(Request $request, string $employee): View
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);

        return view('employees.edit', ['employee' => $model]);
    }

    public function update(EmployeeRequest $request, string $employee, SaveEmployee $save): RedirectResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);
        $save->handle($request->validated(), $request->user(), $model);

        return to_route('employees.show', $model)->with('status', __('Data karyawan berhasil diperbarui.'));
    }

    public function family(Request $request, string $employee): View
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('viewFamily', $model);

        return view('employees.family', [
            'employee' => $model,
            'members' => $model->familyMembers()->orderBy('relation')->orderBy('birth_date')->get(),
            'canManage' => $request->user()->can('update', $model),
        ]);
    }

    public function familyStore(FamilyMemberRequest $request, string $employee): RedirectResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);
        $model->familyMembers()->create($request->validated());

        return to_route('employees.family', $model)->with('status', __('Anggota keluarga ditambahkan.'));
    }

    public function familyUpdate(FamilyMemberRequest $request, string $employee, string $familyMember): RedirectResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);
        $model->familyMembers()->where('public_id', Str::isUuid($familyMember) ? $familyMember : null)->firstOrFail()
            ->update($request->validated());

        return to_route('employees.family', $model)->with('status', __('Anggota keluarga diperbarui.'));
    }

    public function assignmentStore(AssignmentRequest $request, string $employee, AssignPosition $assign): RedirectResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('mutate', $model);

        try {
            $assign->handle($model, $request->validated(), $request->user());
        } catch (DomainError $e) {
            return back()->withInput()->withErrors(['position' => $e->getMessage()]);
        }

        return to_route('employees.show', $model)->with('status', __('Penugasan jabatan disimpan.'));
    }

    public function salaryStore(SalaryRequest $request, string $employee, AddSalary $add): RedirectResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('viewSalary', $model);
        $add->handle($model, $request->validated(), $request->user());

        return to_route('employees.show', $model)->with('status', __('Riwayat gaji ditambahkan.'));
    }
}
