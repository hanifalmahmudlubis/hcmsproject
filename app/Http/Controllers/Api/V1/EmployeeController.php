<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Employee\Actions\AddSalary;
use App\Domain\Employee\Actions\AssignPosition;
use App\Domain\Employee\Actions\ListEmployees;
use App\Domain\Employee\Actions\SaveEmployee;
use App\Domain\Employee\Models\Employee;
use App\Domain\Organization\Services\SupervisorResolver;
use App\Http\Controllers\Concerns\FindsVisibleEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\AssignmentRequest;
use App\Http\Requests\Employee\EmployeeRequest;
use App\Http\Requests\Employee\FamilyMemberRequest;
use App\Http\Requests\Employee\ListEmployeesRequest;
use App\Http\Requests\Employee\SalaryRequest;
use App\Http\Resources\Employee\AssignmentResource;
use App\Http\Resources\Employee\EmployeeResource;
use App\Http\Resources\Employee\FamilyMemberResource;
use App\Http\Resources\Employee\SalaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Employee API — docs/08 §3. Semua lookup lewat Employee::visibleTo (404 di luar scope) + EmployeePolicy. */
class EmployeeController extends Controller
{
    use FindsVisibleEmployee;

    public function index(ListEmployeesRequest $request, ListEmployees $list): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Employee::class);

        return EmployeeResource::collection($list->handle($request->user(), $request->filters(), (int) $request->input('per_page', 20)));
    }

    public function store(EmployeeRequest $request, SaveEmployee $save): JsonResponse
    {
        Gate::authorize('create', Employee::class);
        $employee = $save->handle($request->validated(), $request->user());

        return (new EmployeeResource($employee->load(ListEmployees::currentAssignment())))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $employee): EmployeeResource
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('view', $model);

        return new EmployeeResource($model->load(ListEmployees::currentAssignment()));
    }

    public function update(EmployeeRequest $request, string $employee, SaveEmployee $save): EmployeeResource
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);

        return new EmployeeResource($save->handle($request->validated(), $request->user(), $model)->load(ListEmployees::currentAssignment()));
    }

    public function familyIndex(Request $request, string $employee): AnonymousResourceCollection
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('viewFamily', $model);

        return FamilyMemberResource::collection($model->familyMembers()->orderBy('relation')->orderBy('birth_date')->get());
    }

    public function familyStore(FamilyMemberRequest $request, string $employee): JsonResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);

        return (new FamilyMemberResource($model->familyMembers()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function familyUpdate(FamilyMemberRequest $request, string $employee, string $familyMember): FamilyMemberResource
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('update', $model);
        $member = $model->familyMembers()->where('public_id', Str::isUuid($familyMember) ? $familyMember : null)->firstOrFail();
        $member->update($request->validated());

        return new FamilyMemberResource($member);
    }

    /** Riwayat jabatan/mutasi (FR-EMP-06), terbaru dulu. */
    public function assignmentIndex(Request $request, string $employee): AnonymousResourceCollection
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('view', $model);

        return AssignmentResource::collection($model->assignments()->with('position.orgUnit')->orderByDesc('effective_from')->get());
    }

    public function assignmentStore(AssignmentRequest $request, string $employee, AssignPosition $assign): JsonResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('mutate', $model);

        return (new AssignmentResource($assign->handle($model, $request->validated(), $request->user())))->response()->setStatusCode(201);
    }

    /** Riwayat gaji pokok — hanya HR pengelola (EmployeePolicy::viewSalary). */
    public function salaryIndex(Request $request, string $employee): AnonymousResourceCollection
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('viewSalary', $model);

        return SalaryResource::collection($model->salaries()->orderByDesc('effective_from')->get());
    }

    public function salaryStore(SalaryRequest $request, string $employee, AddSalary $add): JsonResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('viewSalary', $model);

        return (new SalaryResource($add->handle($model, $request->validated(), $request->user())))->response()->setStatusCode(201);
    }

    public function supervisor(Request $request, string $employee, SupervisorResolver $resolver): JsonResponse
    {
        $model = $this->findVisibleEmployee($request->user(), $employee);
        Gate::authorize('view', $model);
        $supervisor = $resolver->atasanLangsung($model)?->load(ListEmployees::currentAssignment());

        return response()->json(['data' => $supervisor ? (new EmployeeResource($supervisor))->resolve($request) : null]);
    }
}
