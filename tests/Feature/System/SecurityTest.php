<?php

use App\Domain\Approval\Models\ApprovalRequest;
use App\Domain\Employee\Models\Employee;
use App\Domain\Leave\Models\LeaveRequest;
use App\Domain\Overtime\Models\OvertimeRequest;
use App\Domain\Permission\Models\PermissionRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/** File PHP yang diganti nama menjadi gambar/CSV (TC-SEC-03). */
function disguisedPhp(string $name, string $clientMime): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'sec');
    file_put_contents($path, "<?php system(\$_GET['c']); ?>\n");

    return new UploadedFile($path, $name, $clientMime, null, true);
}

// TC-SEC-03 — MIME dicek dari isi file, bukan ekstensi/Content-Type klien.
it('rejects a .php renamed to .jpg on upload endpoints', function (string $role, string $uri, string $field, string $name, string $mime) {
    Storage::fake('local');
    $user = userWithRole(...array_filter([$role]));
    Employee::factory()->withUser($user)->create();
    Sanctum::actingAs($user);

    $this->post($uri, [$field => disguisedPhp($name, $mime)], ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonValidationErrors([$field], 'error.details');

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    'attendance photo' => ['', '/api/v1/attendance/check-in', 'photo', 'selfie.jpg', 'image/jpeg'],
    'leave attachment' => ['', '/api/v1/leave-requests', 'attachment', 'surat.jpg', 'image/jpeg'],
    'employee import' => ['hr_admin', '/api/v1/employees/import', 'file', 'karyawan.csv', 'text/csv'],
]);

// Scramble: dokumentasi OpenAPI hanya untuk system.configure di luar env local.
it('restricts API docs to system.configure', function () {
    $this->get('/docs/api')->assertForbidden();
    $this->actingAs(userWithRole('hr_admin'))->get('/docs/api')->assertForbidden();
    $this->actingAs(userWithRole('super_admin'))->get('/docs/api')->assertOk();
});

it('rate limits API login (429 in the standard format)', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', ['email' => 'x@demo.test', 'password' => 'salah'])->assertStatus(422);
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'x@demo.test', 'password' => 'salah'])
        ->assertStatus(429)->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
});

it('protects the authenticated API group with throttle:api', function () {
    $route = app('router')->getRoutes()->getByName('api.v1.audit-logs.index');

    expect($route->gatherMiddleware())->toContain('throttle:api');
});

// IDOR lintas modul P0: karyawan A tidak boleh melihat/membatalkan resource milik karyawan B → 404.
it('returns 404 to employee A for resources of employee B', function (Closure $make, string $method, string $uri) {
    $a = userWithRole();
    Employee::factory()->withUser($a)->create();
    $b = Employee::factory()->withUser(userWithRole())->create();
    Sanctum::actingAs($a);

    $this->json($method, str_replace('{id}', $make($b), $uri))->assertNotFound();
})->with([
    'employee show' => [fn (Employee $b) => $b->public_id, 'get', '/api/v1/employees/{id}'],
    'attendance of B' => [fn (Employee $b) => $b->public_id, 'get', '/api/v1/attendance?employee_id={id}'],
    'leave show' => [fn (Employee $b) => LeaveRequest::factory()->create(['employee_id' => $b->id])->public_id, 'get', '/api/v1/leave-requests/{id}'],
    'leave cancel' => [fn (Employee $b) => LeaveRequest::factory()->create(['employee_id' => $b->id])->public_id, 'post', '/api/v1/leave-requests/{id}/cancel'],
    'permission show' => [fn (Employee $b) => PermissionRequest::factory()->create(['employee_id' => $b->id])->public_id, 'get', '/api/v1/permission-requests/{id}'],
    'permission cancel' => [fn (Employee $b) => PermissionRequest::factory()->create(['employee_id' => $b->id])->public_id, 'post', '/api/v1/permission-requests/{id}/cancel'],
    'overtime show' => [fn (Employee $b) => OvertimeRequest::factory()->create(['employee_id' => $b->id])->public_id, 'get', '/api/v1/overtime-requests/{id}'],
    'overtime cancel' => [fn (Employee $b) => OvertimeRequest::factory()->create(['employee_id' => $b->id])->public_id, 'post', '/api/v1/overtime-requests/{id}/cancel'],
    'approval show' => [fn (Employee $b) => ApprovalRequest::factory()->create(['requester_id' => $b->id])->public_id, 'get', '/api/v1/approvals/{id}'],
    'approval cancel' => [fn (Employee $b) => ApprovalRequest::factory()->create(['requester_id' => $b->id])->public_id, 'post', '/api/v1/approvals/{id}/cancel'],
]);
