# Rule: Architecture

- Modul domain di `app/Domain/<Modul>/{Models,Actions,Services,Policies,Events,Enums,Exceptions}`.
- Controller di `app/Http/Controllers/{Web,Api/V1}` — tipis: FormRequest → Action/Service → Resource/view. Maks ±15 baris per method.
- Satu Action = satu use case (`SubmitLeaveRequest::handle(Employee $e, array $data): LeaveRequest`). Dipanggil dari Web, API, Livewire, dan Job.
- Antar modul: panggil Service publik modul lain atau dengarkan Event. Jangan query tabel internal modul lain langsung (kecuali Employee/Organization yang bersifat shared kernel).
- Resolver atasan HANYA lewat `Domain/Organization/Services/SupervisorResolver`. Jangan menulis ulang logika hierarki.
- Approval HANYA lewat `Domain/Approval/ApprovalService`. Modul pengajuan mengimplementasikan `Approvable`.
- Konfigurasi perusahaan lewat `CompanySettings` service / `config('hcms.*')`, bukan konstanta.
- Jangan membuat Repository pattern di atas Eloquent kecuali ada alasan nyata (YAGNI).
- Jangan membuat interface untuk class yang hanya punya satu implementasi, kecuali kontrak lintas modul (`Approvable`, `PayrollComponentCalculator`).
