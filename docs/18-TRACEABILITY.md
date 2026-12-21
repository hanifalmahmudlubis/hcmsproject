# 18 — Matriks Keterlacakan Requirement → Test

Dibuat dari hasil pemeriksaan `tests/` (nama test diverifikasi otomatis terhadap isi file; bukan tebakan). Legenda: ✅ diuji · 🟨 sebagian · ❌ belum diuji padahal fitur ada · ⏸ belum dibangun menurut docs/17.
Kolom bukti: `path relatif tests/Feature atau tests/Unit`: potongan nama test. File `Acceptance/*` ditambahkan oleh pemeriksaan ini untuk menutup celah.

## Ringkasan

| Status | Jumlah |
|---|---|
| ✅ diuji | 133 |
| 🟨 sebagian | 12 |
| ❌ belum | 0 |
| ⏸ belum dibangun | 5 |
| **Total** | **150** |

| Bagian | ✅ | 🟨 | ❌ | ⏸ |
|---|---|---|---|---|
| 1. Functional requirements (docs/02) | 89 | 8 | 0 | 5 |
| 2. Aturan approval (docs/04) | 13 | 1 | 0 | 0 |
| 3. Test wajib payroll (docs/05 §7) | 7 | 0 | 0 | 0 |
| 4. Alur E2E kritis (docs/12 §3) | 5 | 0 | 0 | 0 |
| 5. Test case kritis (docs/12 §4) | 10 | 2 | 0 | 0 |
| 6. Organisasi & BOD (docs/03) | 9 | 1 | 0 | 0 |

## 1. Functional requirements (docs/02)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| FR-EMP-01 | CRUD karyawan, nonaktif (INACTIVE/TERMINATED + end_date), tanpa hard delete | ✅ | `Employee/EmployeeApiTest`: deactivates without deleting<br>`Employee/EmployeeApiTest`: creates an employee with encrypted NIK<br>`Employee/EmployeeWebTest`: edits and deactivates<br>`Auth/TwoFactorTest`: karyawan TERMINATED/INACTIVE |  |
| FR-EMP-02 | Data inti: NIK karyawan unik, NIK KTP terenkripsi, identitas | ✅ | `Employee/EmployeeApiTest`: creates an employee with encrypted NIK<br>`Employee/EmployeeApiTest`: validates employee creation<br>`Employee/EmployeeApiTest`: shows detail to self (masked) |  |
| FR-EMP-03 | Data kepegawaian: status, tgl masuk, jabatan, unit, grade, lokasi, atasan (turunan jabatan + override) | ✅ | `Employee/AssignmentTest`: promotes an employee<br>`Employee/EmployeeApiTest`: resolves the supervisor<br>`Organization/SupervisorResolverTest`: honours supervisor override first |  |
| FR-EMP-04 | Data payroll: gaji pokok, rekening, NPWP, PTKP, BPJS (terenkripsi/masking) | ✅ | `Employee/SalaryTest`: adds salary history<br>`Employee/SalaryTest`: hides salary from managers<br>`System/HardeningTest`: stops HR from editing their own salary |  |
| FR-EMP-05 | Data keluarga (pasangan & anak) | ✅ | `Employee/FamilyTest`: lets HR add and update family members<br>`Employee/FamilyTest`: validates family input<br>`Employee/FamilyTest`: blocks family writes by the employee |  |
| FR-EMP-06 | Riwayat jabatan/mutasi dengan effective date (AC: payroll Februari pakai jabatan lama) | ✅ | `Employee/AssignmentTest`: promotes an employee<br>`Employee/AssignmentTest`: rejects an effective date not after<br>`Acceptance/EmployeeAcceptanceTest`: AC FR-EMP-06 | AC ditambah di Acceptance (payroll Feb vs Mar). |
| FR-EMP-07 | Karyawan ajukan perubahan data pribadi → divalidasi HR | ⏸ | — | Belum dibangun (docs/17 catatan Tahap 2). |
| FR-EMP-08 | Import massal CSV dengan validasi per baris & laporan error | ✅ | `Employee/ImportTest`: saves nothing and reports every row error<br>`Employee/ImportTest`: rejects duplicates inside the file<br>`Employee/ImportTest`: imports employees with a primary DEFINITIF | CSV saja; xlsx di luar lingkup (docs/17). |
| FR-EMP-09 | Pencarian & filter dengan paginasi | ✅ | `Employee/EmployeeApiTest`: filters list by search, unit, level and status<br>`Employee/EmployeeApiTest`: lists employees within scope with pagination<br>`Employee/EmployeeApiTest`: rejects invalid list filters |  |
| FR-ORG-01 | CRUD unit organisasi tree, nama level konfigurable | ✅ | `Organization/OrgUnitTest`: creates a child unit<br>`Organization/OrgUnitTest`: rejects a parent that would create a cycle<br>`Organization/OrgUnitTest`: deactivates a unit via effective_to |  |
| FR-ORG-02 | CRUD jabatan: unit, level BOD, parent position | ✅ | `Organization/PositionTest`: applies overtime and structural defaults<br>`Organization/PositionTest`: rejects a parent position that would create a cycle<br>`Organization/PositionTest`: validates position input |  |
| FR-ORG-03 | Jabatan struktural maks 1 definitif; Plt/Pjs dengan tanggal berlaku | ✅ | `Employee/AssignmentTest`: rejects a DEFINITIF holder on an already filled<br>`Employee/AssignmentTest`: allows a PLT on a filled structural position<br>`Organization/SupervisorResolverTest`: prefers the definitive holder over a PLT |  |
| FR-ORG-04 | Org chart per unit | ✅ | `Organization/OrgChartTest`: shows the chart of the root unit<br>`Organization/OrgChartTest`: shows the chart of a chosen unit<br>`Organization/OrgChartTest`: forbids the chart without org.view |  |
| FR-ORG-05 | Service atasanLangsung & atasanPadaLevel | ✅ | `Organization/SupervisorResolverTest`: returns the holder of the parent position<br>`Organization/SupervisorResolverTest`: finds the holder at a given BOD level |  |
| FR-ORG-06 | Perubahan struktur ber-effective date; pengajuan berjalan tetap ke approver lama kecuali di-reassign HR | 🟨 | `Acceptance/OrganizationAcceptanceTest`: FR-ORG-06<br>`Organization/SupervisorResolverTest`: ignores inactive holders and respects effective dates | Fitur reassign oleh HR belum ada (tidak tercatat di docs/17). |
| FR-ATT-01 | Check-in/out web dengan waktu server | ✅ | `Attendance/AttendanceApiTest`: checks in (201) with server time<br>`Attendance/AttendanceApiTest`: checks out (200)<br>`Attendance/AttendanceWebTest`: checks in via the web form<br>`Acceptance/AttendanceAcceptanceTest`: E2E #1 |  |
| FR-ATT-02 | GPS + geofence (AC: 120 m akurasi ≤ 50 m → INSIDE_AREA) | ✅ | `Attendance/AttendanceCoreTest`: TC-ATT-01 / AC FR-ATT-02<br>`Attendance/AttendanceCoreTest`: computes haversine distance<br>`Attendance/AttendanceCoreTest`: flags poor GPS accuracy |  |
| FR-ATT-03 | Di luar geofence: OUTSIDE_AREA + alasan wajib; mode blok/izinkan | ✅ | `Attendance/AttendanceCoreTest`: TC-ATT-03: outside the geofence needs a reason<br>`Attendance/AttendanceApiTest`: returns 422 REASON_REQUIRED<br>`Attendance/AttendanceCoreTest`: blocks outside the geofence when configured |  |
| FR-ATT-04 | Selfie wajib (konfigurable), disimpan privat | ✅ | `Attendance/AttendanceCoreTest`: requires a photo when configured<br>`Attendance/AttendanceApiTest`: rejects photos over 5 MB<br>`Attendance/AttendanceWebTest`: streams the photo only to the owner | Disk privat lokal; adapter Supabase S3 belum dipasang (docs/17). |
| FR-ATT-05 | Jadwal kerja/shift (jam, toleransi, hari kerja) | ✅ | `Attendance/AttendanceMasterTest`: creates and updates work schedules incl. a night shift<br>`Attendance/AttendanceCoreTest`: marks late arrivals and early departures<br>`Attendance/AttendanceCoreTest`: handles a night shift crossing midnight |  |
| FR-ATT-06 | Status harian otomatis (HADIR/TELAT/PULANG_CEPAT/ALPHA/CUTI/IZIN/SAKIT/DINAS/LIBUR) | ✅ | `Attendance/AttendanceCoreTest`: derives daily status from leave, holidays and absence<br>`Attendance/AttendanceCoreTest`: marks late arrivals and early departures<br>`Permission/PermissionCoreTest`: marks a day without check-in as IZIN<br>`BusinessTrip/BusinessTripTest`: ≤ 10 jt: atasan → finance, then marks every participant DINAS<br>`Leave/LeaveCoreTest`: E2E #2 |  |
| FR-ATT-07 | Kalender libur nasional & cuti bersama | ✅ | `Attendance/AttendanceMasterTest`: creates, updates and deletes holidays<br>`Attendance/AttendanceCoreTest`: counts workdays using schedule and holidays |  |
| FR-ATT-08 | Koreksi absen → approval atasan | ✅ | `Attendance/AttendanceCorrectionTest`: runs the full flow<br>`Attendance/AttendanceCorrectionTest`: mirrors rejection<br>`Attendance/AttendanceCorrectionTest`: returns 409 for a duplicate pending correction |  |
| FR-ATT-09 | Rekap bulanan per karyawan/unit; export Excel | 🟨 | `Attendance/AttendanceWebTest`: exports the summary as CSV<br>`Attendance/AttendanceApiTest`: summarises counts per status<br>`Acceptance/AttendanceAcceptanceTest`: E2E #1 | Export berupa CSV, bukan .xlsx (docs/17 Tahap 4). Rekap per unit belum ada filter khusus (scope atasan saja). |
| FR-ATT-10 | Cegah double check-in (idempotent) | ✅ | `Attendance/AttendanceCoreTest`: TC-ATT-02: a second check-in<br>`Attendance/AttendanceApiTest`: returns 409 ALREADY_CHECKED_IN<br>`Attendance/AttendanceWebTest`: reports a second check-in as an error | Header Idempotency-Key belum diterapkan (docs/17). |
| FR-ATT-11 | (P2) Face recognition | ⏸ | — | P2, belum dibangun. |
| FR-ATT-12 | Job harian menandai ALPHA | ✅ | `Attendance/AttendanceCoreTest`: marks yesterday via the scheduled command<br>`Attendance/AttendanceCoreTest`: derives daily status |  |
| FR-LV-01 | Jenis cuti konfigurable | ✅ | `Leave/LeaveWebTest`: manages leave types (HR)<br>`Leave/LeaveApiTest`: lists active leave types<br>`Leave/SkeletonTest`: seeds leave types idempotently |  |
| FR-LV-02 | Per jenis: kuota, potong saldo, lampiran, berbayar, maks hari per pengajuan | ✅ | `Acceptance/LeaveAcceptanceTest`: FR-LV-02: max days per request<br>`Acceptance/LeaveAcceptanceTest`: a type that does not deduct balance<br>`Acceptance/LeaveAcceptanceTest`: attachment is required only above<br>`Leave/LeaveCoreTest`: allows backdated sick leave | Ditambah di Acceptance. |
| FR-LV-03 | Saldo tahunan (12 hari setelah 12 bln), carry-over & expired | ✅ | `Leave/LeaveCoreTest`: gives annual entitlement only from the date<br>`Leave/LeaveCoreTest`: rolls over capped carry-over<br>`Leave/LeaveCoreTest`: leave:rollover command |  |
| FR-LV-04 | Hitung hari = hari kerja (exclude libur & akhir pekan) | ✅ | `Leave/LeaveCoreTest`: TC-LV-01<br>`Leave/LeaveCoreTest`: rejects overlap, past dates (except SICK), cross-year and weekend-only |  |
| FR-LV-05 | Validasi overlap, saldo, tanggal lampau (kecuali sakit) | ✅ | `Leave/LeaveCoreTest`: rejects overlap, past dates<br>`Leave/LeaveApiTest`: returns 409 for overlapping leave<br>`Leave/LeaveCoreTest`: TC-LV-02<br>`BusinessTrip/BusinessTripTest`: rejects overlap with leave or another trip |  |
| FR-LV-06 | Alur default Employee → Atasan → HR | ✅ | `Leave/LeaveCoreTest`: E2E #2<br>`Approval/SkeletonTest`: seeds default flows idempotently<br>`Acceptance/ApprovalAcceptanceTest`: seeds the default flows |  |
| FR-LV-07 | Batal saat PENDING; setelah APPROVED butuh approval | ✅ | `Leave/LeaveCoreTest`: cancel while PENDING releases the reserve<br>`Acceptance/LeaveAcceptanceTest`: FR-LV-07<br>`Leave/LeaveApiTest`: cancels: owner only |  |
| FR-LV-08 | Saldo dipotong saat final APPROVED; reserve saat PENDING (AC: 10 → 7 → 10) | ✅ | `Leave/LeaveCoreTest`: E2E #3 + FR-LV-08<br>`Acceptance/LeaveAcceptanceTest`: AC FR-LV-08<br>`Leave/LeaveApiTest`: creates a leave request (201) and reserves the balance |  |
| FR-LV-09 | Notifikasi in-app + email ke approver berikutnya & pemohon | 🟨 | `Acceptance/LeaveAcceptanceTest`: FR-LV-09<br>`Approval/ApprovalServiceTest`: shows pending items in the right inboxes and notifies approvers in-app<br>`Approval/ApprovalWebTest`: lists and marks notifications as read | Email belum dibuat, hanya in-app (docs/17). |
| FR-LV-10 | Kalender cuti tim untuk atasan | ✅ | `Leave/LeaveWebTest`: shows the team calendar for the month within scope |  |
| FR-PRM-01 | Jenis izin (keluar kantor, pribadi, dinas dalam kota) | ✅ | `Permission/PermissionRequestTest`: creates a permission request (201)<br>`Permission/PermissionRequestTest`: runs the web flow |  |
| FR-PRM-02 | Field izin: tanggal, jam, alasan, tujuan, lampiran | ✅ | `Permission/PermissionRequestTest`: validates permission input (422)<br>`Permission/PermissionCoreTest`: rejects overlapping times on the same day |  |
| FR-PRM-03 | Approval atasan langsung (HR hanya monitoring) | ✅ | `Acceptance/ApprovalAcceptanceTest`: seeds the default flows<br>`Permission/PermissionRequestTest`: shows to owner and atasan |  |
| FR-PRM-04 | Izin pribadi > batas memotong tunjangan/kehadiran | ⏸ | — | Ditunda ke payroll, belum ada (docs/17 Tahap 5). |
| FR-PRM-05 | Izin disetujui menyesuaikan status absen | ✅ | `Permission/PermissionCoreTest`: FR-PRM-05<br>`Permission/PermissionCoreTest`: marks a day without check-in as IZIN |  |
| FR-OT-01 | Pengajuan lembur (rencana) | ✅ | `Overtime/OvertimeRequestTest`: creates an overtime request (201)<br>`Overtime/OvertimeRequestTest`: validates overtime input (422) |  |
| FR-OT-02 | Approval atasan; > N jam atau hari libur 2 level | ✅ | `Overtime/OvertimeCoreTest`: needs BOD-2 as second level<br>`Acceptance/ApprovalAcceptanceTest`: seeds the default flows |  |
| FR-OT-03 | Jam aktual = irisan rencana ∩ absen, tidak melebihi rencana | ✅ | `Overtime/OvertimeCoreTest`: E2E #4<br>`Overtime/OvertimeCoreTest`: counts only the overlap<br>`Overtime/OvertimeCoreTest`: computes actual on approval |  |
| FR-OT-04 | Batas 4 jam/hari & 18 jam/minggu | ✅ | `Overtime/OvertimeCoreTest`: enforces daily and weekly limits | Selalu blok (tidak ada mode peringatan) — docs/17. |
| FR-OT-05 | Kelayakan lembur per level | ✅ | `Overtime/OvertimeCoreTest`: rejects overlap, past dates and non-eligible positions<br>`Organization/PositionTest`: applies overtime and structural defaults<br>`Unit/Payroll/PayrollCalculatorTest`: pays no overtime to non-eligible positions |  |
| FR-OT-06 | Nominal lembur dihitung di payroll run | ✅ | `Payroll/PayrollRunTest`: feeds alpha days and approved overtime<br>`Unit/Payroll/PayrollCalculatorTest`: pays 3h workday overtime<br>`Acceptance/OvertimeAcceptanceTest`: E2E #4 (full) |  |
| FR-BT-01 | Pengajuan dinas: tujuan, tanggal, peserta > 1 | ✅ | `BusinessTrip/BusinessTripTest`: validates participants, advance and dates<br>`BusinessTrip/BusinessTripTest`: rejects more than 20 participants<br>`BusinessTrip/BusinessTripTest`: creates and updates drafts from the web form |  |
| FR-BT-02 | Anggaran: uang harian per level & zona | ✅ | `BusinessTrip/BusinessTripTest`: computes per diem from zone rate<br>`BusinessTrip/BusinessTripTest`: uses the overseas rate |  |
| FR-BT-03 | Approval berjenjang by nominal / luar negeri | ✅ | `BusinessTrip/BusinessTripTest`: 30 jt: atasan → BOD-2 → finance<br>`BusinessTrip/BusinessTripTest`: 60 jt luar negeri<br>`BusinessTrip/BusinessTripTest`: skips BOD-1 for 30 jt overseas | Ambang docs/02 vs docs/04 §8 berbeda; seeder ikut docs/04 (docs/17). |
| FR-BT-04 | Uang muka & realisasi dengan bukti; selisih | ✅ | `BusinessTrip/BusinessTripTest`: settles a positive difference<br>`BusinessTrip/BusinessTripTest`: settles a negative difference<br>`BusinessTrip/BusinessTripTest`: rejects a php file renamed to .jpg<br>`BusinessTrip/BusinessTripTest`: serves receipts only to those who can view |  |
| FR-BT-05 | Status absen hari dinas otomatis DINAS | ✅ | `BusinessTrip/BusinessTripTest`: ≤ 10 jt: atasan → finance, then marks every participant DINAS<br>`BusinessTrip/BusinessTripTest`: cancelling an approved trip goes through approval and frees the DINAS days |  |
| FR-BT-06 | Laporan dinas per unit & periode | ✅ | `BusinessTrip/BusinessTripTest`: exports CSV with neutralized formulas and no drafts<br>`BusinessTrip/BusinessTripTest`: is restricted by permission and scoped by visibleTo |  |
| FR-PAY-01 | Master komponen gaji | ✅ | `Payroll/PayrollApiTest`: manages components<br>`Payroll/PayrollWebTest`: saves components, settings, adjustments and loans |  |
| FR-PAY-02 | Komponen default (gaji pokok, tunjangan, lembur, BPJS, PPh 21, potongan) | ✅ | `Payroll/SkeletonTest`: seeds payroll components idempotently<br>`Payroll/PayrollRunTest`: calculates the base case from real data |  |
| FR-PAY-03 | Periode bulanan dengan cut-off absen konfigurable | ✅ | `Payroll/PayrollRunTest`: creates a period with the configured cut-off window<br>`Payroll/PayrollRunTest`: feeds alpha days and approved overtime |  |
| FR-PAY-04 | State machine DRAFT→CALCULATED→REVIEWED→LOCKED→PUBLISHED; hitung ulang hanya sebelum LOCKED | ✅ | `Payroll/PayrollApiTest`: runs the full cycle<br>`Payroll/PayrollRunTest`: enforces the state machine<br>`Payroll/PayrollPublishTest`: publishes only LOCKED runs (409) |  |
| FR-PAY-05 | Proration masuk/keluar di tengah periode | ✅ | `Payroll/PayrollRunTest`: prorates a mid-month joiner<br>`Unit/Payroll/PayrollCalculatorTest`: prorates BASIC for a mid-month joiner<br>`Acceptance/EmployeeAcceptanceTest`: FR-PAY-05 | Sisi keluar ditambah di Acceptance. |
| FR-PAY-06 | Slip PDF; karyawan hanya slip miliknya setelah PUBLISHED | ✅ | `Payroll/PayrollPublishTest`: E2E #5<br>`Payroll/PayrollPublishTest`: hides payslips of runs that are not yet published<br>`Payroll/SkeletonTest`: lets an employee see only their own published payslip |  |
| FR-PAY-07 | Snapshot input + hasil per baris | ✅ | `Payroll/PayrollRunTest`: calculates the base case from real data and stores lines + snapshot |  |
| FR-PAY-08 | Koreksi setelah LOCKED = adjustment periode berikutnya | ✅ | `Payroll/PayrollRunTest`: applies adjustments targeted at the period<br>`Payroll/PayrollApiTest`: creates adjustments and refuses a period whose regular run is locked |  |
| FR-PAY-09 | Export rekap, CSV transfer bank, laporan BPJS & PPh 21 | ✅ | `Payroll/PayrollPublishTest`: exports xlsx (CSV BOM ;) and bank_csv<br>`Payroll/PayrollPublishTest`: downloads BPJS and PPh 21 reports<br>`Payroll/PayrollPublishTest`: neutralizes spreadsheet formulas | "Excel" = CSV BOM; laporan BPJS/PPh 21 hanya web (docs/17 Tahap 8). |
| FR-PAY-10 | THR sebagai run terpisah | ✅ | `Payroll/PayrollThrTest`: allows one THR run beside the regular run<br>`Payroll/PayrollThrTest`: calculates THR per tenure<br>`Unit/Payroll/PayrollCalculatorTest`: pays THR proportionally under 12 months |  |
| FR-APV-01 | Flow per jenis pengajuan tanpa ubah kode | ✅ | `Approval/FlowSettingsTest`: shows and replaces flow steps via api<br>`Approval/FlowSettingsTest`: lists and edits flows on the web<br>`Acceptance/ApprovalAcceptanceTest`: seeds the default flows |  |
| FR-APV-02 | Tipe step: atasan langsung, BOD-n, role, user | ✅ | `Approval/ApprovalServiceTest`: runs the full chain<br>`Approval/FlowSettingsTest`: stores USER approvers by id<br>`Approval/ApprovalServiceTest`: TC-APV-03<br>`Auth/TwoFactorTest`: approver_type ROLE menolak employee |  |
| FR-APV-03 | Kondisi step (nominal/hari/jenis/level), operator & gabungan | ✅ | `Approval/ApprovalServiceTest`: activates conditional steps<br>`Approval/ApprovalServiceTest`: supports any/all conditions<br>`Acceptance/ApprovalAcceptanceTest`: evaluates every condition operator<br>`Approval/FlowSettingsTest`: validates steps and condition JSON |  |
| FR-APV-04 | Aksi APPROVE/REJECT(catatan)/RETURN/CANCEL | ✅ | `Approval/ApprovalApiTest`: requires a note to reject or return<br>`Approval/ApprovalServiceTest`: returns for revision and restarts<br>`Approval/ApprovalServiceTest`: cancels a pending request directly<br>`Approval/ApprovalServiceTest`: routes cancellation of an approved request |  |
| FR-APV-05 | Delegasi approver dalam rentang tanggal | ✅ | `Approval/DelegationTest`: creates and lists delegations via api<br>`Approval/ApprovalServiceTest`: lets an active delegatee act<br>`Approval/ApprovalServiceTest`: ignores expired delegations<br>`Approval/DelegationTest`: rejects overlapping delegations |  |
| FR-APV-06 | Eskalasi otomatis setelah SLA | ✅ | `Approval/EscalationTest`: does nothing before SLA, reminds once after SLA, escalates once after 2x SLA<br>`Approval/EscalationTest`: skips non-working hours<br>`Approval/EscalationTest`: leaves request in place when approver has no superior |  |
| FR-APV-07 | Pemohon ≠ approver; atasan = diri sendiri → lompat | ✅ | `Approval/ApprovalServiceTest`: TC-APV-04<br>`Approval/ApprovalServiceTest`: never lets the requester act on a role step<br>`Approval/ApprovalServiceTest`: skips the superior step for the top |  |
| FR-APV-08 | Riwayat approval lengkap & immutable | ✅ | `Approval/ApprovalServiceTest`: keeps approval actions append-only<br>`Approval/SkeletonTest`: keeps approval actions append-only<br>`Acceptance/ApprovalAcceptanceTest`: records the whole decision trail |  |
| FR-KPI-01 | Periode penilaian | ✅ | `Performance/PerformanceTest`: manages periods |  |
| FR-KPI-02 | KPI: bobot total 100%, target, polaritas | ✅ | `Performance/PerformanceTest`: rejects weights that do not sum to 100<br>`Performance/PerformanceTest`: scores items and totals with integers only |  |
| FR-KPI-03 | Tahap target → self → atasan → kalibrasi → final | ✅ | `Performance/PerformanceTest`: runs the full cycle<br>`Performance/PerformanceTest`: returns 409 on wrong state | Catatan kalibrasi & notifikasi belum ada (docs/17 Tahap 10). |
| FR-KPI-04 | Skor → kategori → faktor tunjangan kinerja | ✅ | `Acceptance/PerformanceAcceptanceTest`: FR-KPI-04<br>`Performance/PerformancePayrollTest`: feeds a FINAL ISTIMEWA review into payroll |  |
| FR-KPI-05 | Riwayat penilaian per karyawan | ✅ | `Acceptance/PerformanceAcceptanceTest`: FR-KPI-05<br>`Performance/PerformanceTest`: enforces ownership and scope (IDOR) |  |
| FR-REC-01 | Permintaan tenaga kerja → approval | ✅ | `Recruitment/RecruitmentTest`: submits a requisition (MPP)<br>`Recruitment/RecruitmentTest`: validates requisitions and rejects units outside |  |
| FR-REC-02 | Lowongan publik & internal | 🟨 | `Recruitment/RecruitmentTest`: creates postings only from APPROVED requisitions<br>`Recruitment/RecruitmentTest`: lists only open public postings | Halaman lowongan internal untuk karyawan belum ada (docs/17 Tahap 12). |
| FR-REC-03 | Lamaran: kandidat, CV, tahapan | ✅ | `Recruitment/RecruitmentTest`: accepts a public application<br>`Recruitment/RecruitmentTest`: rejects bots and bad uploads<br>`Recruitment/RecruitmentTest`: moves an application through stages |  |
| FR-REC-04 | Konversi kandidat → employee + checklist onboarding | ✅ | `Recruitment/RecruitmentTest`: hires an OFFERING application |  |
| FR-REC-05 | Anonimisasi kandidat ditolak setelah retensi | ✅ | `Recruitment/RecruitmentTest`: anonymizes candidates past retention |  |
| FR-TRN-01 | Katalog pelatihan | ✅ | `Training/TrainingTest`: lets hr_training manage the catalog |  |
| FR-TRN-02 | Pendaftaran → approval atasan; kuota | ✅ | `Training/TrainingTest`: registers an employee, routes approval<br>`Training/TrainingTest`: frees the seat when a registration is rejected |  |
| FR-TRN-03 | Kehadiran & hasil; sertifikat | ✅ | `Training/TrainingTest`: records attendance/score only for approved participants<br>`Training/TrainingTest`: stores a certificate privately |  |
| FR-TRN-04 | Sertifikasi kedaluwarsa + reminder | ✅ | `Training/TrainingTest`: reminds owners and hr_training of certifications expiring |  |
| FR-TRN-05 | Matriks kompetensi per jabatan vs karyawan (gap) | ⏸ | — | Belum dibangun, tidak ada skema (docs/17 Tahap 12). |
| FR-DOC-01 | Upload dokumen per karyawan dengan kategori & masa berlaku | ✅ | `Document/DocumentTest`: lets HR upload a PDF |  |
| FR-DOC-02 | File privat; akses via signed URL pendek | ✅ | `Document/DocumentTest`: downloads via a 5-minute signed URL |  |
| FR-DOC-03 | Hak akses: pemilik, HR, atasan (kategori tertentu) | ✅ | `Document/DocumentTest`: owner reads own documents<br>`Document/DocumentTest`: lets the atasan read only the allowed categories |  |
| FR-DOC-04 | Reminder dokumen kedaluwarsa | ✅ | `Document/DocumentTest`: reminds H-30 and H-7 |  |
| FR-DOC-05 | Validasi tipe (MIME isi) & ukuran, nama random | ✅ | `Document/DocumentTest`: rejects a php file renamed to .jpg<br>`Document/DocumentTest`: lets HR upload a PDF with a random private filename |  |
| FR-ANN-01 | Pengumuman: judul, isi tersanitasi, lampiran, periode tayang | 🟨 | `Announcement/AnnouncementTest`: sanitizes XSS vectors<br>`Announcement/AnnouncementTest`: lets HR create with sanitized body | Lampiran belum ada (tidak ada kolom, docs/17 Tahap 11). |
| FR-ANN-02 | Target: semua, unit, level | ✅ | `Announcement/AnnouncementTest`: targets by unit (incl. child units) and BOD level |  |
| FR-ANN-03 | Pin, prioritas, tanda sudah dibaca | 🟨 | `Announcement/AnnouncementTest`: shows only active announcements, pinned first<br>`Announcement/AnnouncementTest`: marks read idempotently | Prioritas belum ada (docs/17 Tahap 11). |
| FR-API-01 | Fitur karyawan & approval tersedia via /api/v1 | ✅ | `Employee/EmployeeApiTest`: lists employees within scope<br>`Approval/ApprovalApiTest`: lists the inbox of the current approver<br>`Approval/ApprovalApiTest`: approves through the chain |  |
| FR-API-02 | Sanctum token user & token integrasi ber-abilities | ✅ | `Foundation/ApiAuthTest`: issues a bearer token with expiry<br>`System/IntegrationTokenTest`: creates an integration token once<br>`System/IntegrationAbilityTest`: lets an employees.read token read employees |  |
| FR-API-03 | Rate limit per token | ✅ | `System/SecurityTest`: protects the authenticated API group with throttle:api<br>`System/SecurityTest`: rate limits API login |  |
| FR-API-04 | Dokumentasi OpenAPI otomatis (Scramble) | 🟨 | `System/SecurityTest`: restricts API docs to system.configure | Hanya akses /docs/api yang diuji; isi spesifikasi tidak. |
| FR-API-05 | (P2) Webhook keluar | ⏸ | — | P2, belum dibangun. |
| FR-AUD-01 | Audit log: aktor, aksi, entitas, before/after, IP, waktu | ✅ | `Acceptance/AuditAcceptanceTest`: FR-AUD-01: a sensitive change<br>`System/AuditLogTest`: lists audit logs with masked sensitive properties<br>`Employee/EmployeeApiTest`: updates an employee and logs sensitive field changes without values | BUG ditemukan: IP tidak tercatat → diperbaiki (AppServiceProvider) + regression test. |
| FR-NTF-01 | Notifikasi in-app + email (queue) untuk approval & payroll | 🟨 | `Approval/ApprovalServiceTest`: shows pending items in the right inboxes and notifies approvers in-app<br>`Approval/ApprovalWebTest`: lists and marks notifications as read<br>`Acceptance/LeaveAcceptanceTest`: FR-LV-09 | Email belum ada (docs/17); notifikasi payroll tidak diuji. |

## 2. Aturan approval (docs/04)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| A04-§2.a | Approver di-resolve saat step aktif & disimpan di current_approver_id (inbox cepat) | ✅ | `Approval/ApprovalServiceTest`: runs the full chain<br>`Approval/ApprovalApiTest`: lists the inbox of the current approver<br>`Acceptance/OrganizationAcceptanceTest`: FR-ORG-06 |  |
| A04-§2.b | Operator kondisi > >= < <= == in; any/all maks 5 tingkat | ✅ | `Acceptance/ApprovalAcceptanceTest`: evaluates every condition operator<br>`Approval/FlowSettingsTest`: validates steps and condition JSON |  |
| A04-§3 | State machine DRAFT/PENDING/APPROVED/REJECTED/RETURNED/CANCEL_PENDING/CANCELLED | ✅ | `Approval/ApprovalServiceTest`: returns for revision and restarts<br>`Approval/ApprovalServiceTest`: routes cancellation of an approved request<br>`Approval/ApprovalApiTest`: lets the requester resubmit a returned request and cancel it |  |
| A04-§4 | Alur cuti default (atasan → BOD-2 bila days>5 → HR) dan reject mengembalikan saldo | ✅ | `Leave/LeaveCoreTest`: E2E #2<br>`Leave/LeaveCoreTest`: E2E #3 + FR-LV-08<br>`Acceptance/ApprovalAcceptanceTest`: seeds the default flows |  |
| A04-§5 | Kontrak Approvable: hook onApproved/onRejected/onCancelled; act() dalam 1 transaksi FOR UPDATE | ✅ | `Approval/ApprovalServiceTest`: runs the full chain and calls onApproved once<br>`Approval/ApprovalServiceTest`: routes cancellation of an approved request<br>`Approval/ApprovalServiceTest`: TC-APV-02 |  |
| A04-§6.1 | Hanya current approver / delegasi / role yang boleh bertindak (Policy) | ✅ | `Approval/ApprovalServiceTest`: TC-APV-01<br>`Approval/ApprovalApiTest`: returns 403 to participants who may view but not act |  |
| A04-§6.2 | Pemohon ≠ approver; approver ter-resolve = pemohon → lompat | ✅ | `Approval/ApprovalServiceTest`: TC-APV-04<br>`Approval/ApprovalServiceTest`: never lets the requester act on a role step |  |
| A04-§6.3 | Approver sama di 2 step berurutan: auto-approve atau tetap minta aksi (konfigurable) | 🟨 | `Acceptance/ApprovalAcceptanceTest`: docs/04 §6.3 | Hanya perilaku "tetap minta aksi" yang ada; opsi auto-approve belum dibangun. |
| A04-§6.4 | Reject & return wajib catatan | ✅ | `Approval/ApprovalServiceTest`: requires a note to reject or return<br>`Approval/ApprovalApiTest`: requires a note to reject or return (422)<br>`Approval/ApprovalWebTest`: requires a note to reject |  |
| A04-§6.5 | approval_actions append-only | ✅ | `Approval/ApprovalServiceTest`: keeps approval actions append-only<br>`Acceptance/ApprovalAcceptanceTest`: records the whole decision trail |  |
| A04-§6.6 | Aksi idempotent: approve 2× di step sama → 409 | ✅ | `Approval/ApprovalApiTest`: returns 409 on double submit of the same step<br>`Approval/ApprovalApiTest`: returns 409 when the step in the body is stale |  |
| A04-§7.a | Delegasi aktif: approver = delegatee, on_behalf_of | ✅ | `Approval/ApprovalServiceTest`: lets an active delegatee act and records on_behalf_of<br>`Approval/ApprovalApiTest`: lets an active delegatee see and act on behalf of the approver |  |
| A04-§7.b | Eskalasi per SLA: reminder 1×, pindah atasan 2×, ESCALATED, bisa dimatikan | ✅ | `Approval/EscalationTest`: does nothing before SLA, reminds once after SLA, escalates once after 2x SLA<br>`Approval/EscalationTest`: reminds role holders on ROLE step without escalating<br>`Approval/EscalationTest`: leaves request in place when approver has no superior, and respects escalation_enabled |  |
| A04-§8 | Flow default per jenis (PERMISSION, OVERTIME, ATT_CORRECTION, BUSINESS_TRIP, TRAINING, MPP) | ✅ | `Acceptance/ApprovalAcceptanceTest`: seeds the default flows exactly as docs/04<br>`Overtime/OvertimeCoreTest`: needs BOD-2 as second level<br>`BusinessTrip/BusinessTripTest`: 60 jt luar negeri |  |

## 3. Test wajib payroll (docs/05 §7)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| TC-PAY-01 | Karyawan masuk tgl 15 → BASIC terproration | ✅ | `Unit/Payroll/PayrollCalculatorTest`: prorates BASIC for a mid-month joiner<br>`Payroll/PayrollRunTest`: prorates a mid-month joiner |  |
| TC-PAY-02 | 4 anak, maks 3 → T_ANAK = 3 × tarif | ✅ | `Unit/Payroll/PayrollCalculatorTest`: caps T_ANAK at max children |  |
| TC-PAY-03 | Juli: T_DIK terbayar; run ulang setelah lock tidak dobel | ✅ | `Unit/Payroll/PayrollCalculatorTest`: pays T_DIK only in July<br>`Payroll/PayrollRunTest`: locks: decrements loans, records T_DIK<br>`Payroll/SkeletonTest`: guards the education allowance to once per year at the database |  |
| TC-PAY-04 | Lembur 3 jam hari kerja = 1,5h + 2h + 2h upah per jam | ✅ | `Unit/Payroll/PayrollCalculatorTest`: pays 3h workday overtime<br>`Acceptance/OvertimeAcceptanceTest`: E2E #4 (full) |  |
| TC-PAY-05 | Gaji > batas BPJS Kes → iuran pakai batas atas | ✅ | `Unit/Payroll/PayrollCalculatorTest`: uses the BPJS wage caps above the limit |  |
| TC-PAY-06 | Desember: PPh 21 = tahunan − Σ Jan–Nov (negatif ditangani) | ✅ | `Unit/Payroll/PayrollCalculatorTest`: computes December PPh 21<br>`Unit/Payroll/PayrollCalculatorTest`: flags overpaid December tax<br>`Payroll/PayrollRunTest`: computes December tax from locked Jan–Nov runs |  |
| TC-PAY-07 | Payroll LOCKED lalu recalculate → 409 | ✅ | `Payroll/PayrollRunTest`: locks: decrements loans, records T_DIK, and refuses recalculation (409)<br>`Payroll/PayrollApiTest`: runs the full cycle |  |

## 4. Alur E2E kritis (docs/12 §3)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| E2E-1 | Login → check-in geofence → check-out → rekap HADIR | ✅ | `Acceptance/AttendanceAcceptanceTest`: E2E #1 | Ditambah di Acceptance. |
| E2E-2 | Cuti 3 hari → atasan → HR → saldo −3, absensi CUTI | ✅ | `Leave/LeaveCoreTest`: E2E #2 |  |
| E2E-3 | Atasan reject dengan catatan → saldo kembali, notifikasi | ✅ | `Leave/LeaveCoreTest`: E2E #3 + FR-LV-08 |  |
| E2E-4 | Lembur disetujui + check-out lebih lambat → payroll hitung jam benar | ✅ | `Overtime/OvertimeCoreTest`: E2E #4<br>`Acceptance/OvertimeAcceptanceTest`: E2E #4 (full) | Rantai sampai payroll ditambah di Acceptance. |
| E2E-5 | Payroll calculate → review → lock → publish → karyawan unduh slip; lain tidak bisa | ✅ | `Payroll/PayrollPublishTest`: E2E #5 |  |

## 5. Test case kritis (docs/12 §4)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| TC-ATT-01 | Check-in 2× → 409 ALREADY_CHECKED_IN | ✅ | `Attendance/AttendanceApiTest`: returns 409 ALREADY_CHECKED_IN<br>`Attendance/AttendanceCoreTest`: TC-ATT-02: a second check-in | Label TC di kode (TC-ATT-01..03) tidak sama dengan penomoran docs/12. |
| TC-ATT-02 | 500 m dari kantor, mode blok → 422 OUTSIDE_GEOFENCE | ✅ | `Attendance/AttendanceCoreTest`: blocks outside the geofence when configured |  |
| TC-ATT-03 | Waktu device dimanipulasi → tersimpan waktu server | ✅ | `Attendance/AttendanceApiTest`: checks in (201) with server time | Test mengirim check_in_at 2020 dan memastikan diabaikan. |
| TC-LV-01 | Cuti melewati libur nasional → libur tidak dihitung | ✅ | `Leave/LeaveCoreTest`: TC-LV-01 |  |
| TC-LV-02 | Dua pengajuan bersamaan menghabiskan saldo → satu gagal | 🟨 | `Leave/LeaveCoreTest`: TC-LV-02 | Disimulasikan berurutan (lockForUpdate di kode); balapan paralel sungguhan tidak diuji. |
| TC-APV-01 | Non-approver memanggil approve → 403 | ✅ | `Approval/ApprovalServiceTest`: TC-APV-01<br>`Approval/ApprovalApiTest`: returns 403 to participants who may view but not act |  |
| TC-APV-02 | Dua HR approve bersamaan → satu sukses, satu 409 | 🟨 | `Approval/ApprovalServiceTest`: TC-APV-02 | Berurutan (approve kedua di step yang sama = 409); paralel sungguhan tidak diuji. |
| TC-APV-03 | Jabatan atasan kosong → naik level | ✅ | `Approval/ApprovalServiceTest`: TC-APV-03<br>`Organization/SupervisorResolverTest`: climbs past an empty position |  |
| TC-APV-04 | Pemohon = approver (Plt) → step dilewati ke atas | ✅ | `Approval/ApprovalServiceTest`: TC-APV-04<br>`Organization/SupervisorResolverTest`: skips itself when the employee is PLT |  |
| TC-SEC-01 | Employee A GET /payslips/{id-B} → 404 | ✅ | `System/SecurityTest`: returns 404 to employee A for resources of employee B<br>`Payroll/PayrollPublishTest`: E2E #5 |  |
| TC-SEC-02 | Semua tabel public RLS enabled | ✅ | `Foundation/DatabaseSecurityTest`: enables row level security on every public table |  |
| TC-SEC-03 | Upload .php diganti .jpg → ditolak (MIME isi) | ✅ | `System/SecurityTest`: rejects a .php renamed to .jpg on upload endpoints<br>`Document/DocumentTest`: rejects a php file renamed to .jpg<br>`BusinessTrip/BusinessTripTest`: rejects a php file renamed to .jpg |  |

## 6. Organisasi & BOD (docs/03)

| ID | Ringkasan | Status | Bukti (file: test) | Catatan |
|---|---|---|---|---|
| D03-§1 | Level BOD 0–4 / non-struktural; default struktural & lembur dari level | ✅ | `Organization/PositionTest`: applies overtime and structural defaults<br>`Organization/PositionTest`: keeps an explicit overtime_eligible value |  |
| D03-§3.a | atasanLangsung: parent position, jabatan kosong → naik | ✅ | `Organization/SupervisorResolverTest`: returns the holder of the parent position<br>`Organization/SupervisorResolverTest`: climbs past an empty position<br>`Organization/SupervisorResolverTest`: returns null at the top of the hierarchy |  |
| D03-§3.b | Pemegang: DEFINITIF dulu, lalu PLT/PJS; atasan = diri sendiri dilewati | ✅ | `Organization/SupervisorResolverTest`: prefers the definitive holder over a PLT<br>`Organization/SupervisorResolverTest`: uses a PLT holder when there is no definitive holder<br>`Organization/SupervisorResolverTest`: skips itself when the employee is PLT |  |
| D03-§3.c | atasanPadaLevel(n): naik sampai bod_level = n, kosong → naik lagi | ✅ | `Organization/SupervisorResolverTest`: finds the holder at a given BOD level, climbing when empty |  |
| D03-§3.d | Karyawan 2 jabatan → jabatan utama (is_primary) | ✅ | `Organization/SupervisorResolverTest`: uses the primary position for employees with two positions |  |
| D03-§3.e | Override atasan (supervisor_override_id) berlaku dulu | ✅ | `Organization/SupervisorResolverTest`: honours supervisor override first |  |
| D03-§3.f | Mutasi saat pengajuan PENDING: approver tidak berubah otomatis | ✅ | `Acceptance/OrganizationAcceptanceTest`: FR-ORG-06 | Reassign oleh HR belum dibangun (lihat FR-ORG-06). |
| D03-§3.g | Pemohon puncak (Dirut/BOD): step atasan dilewati | 🟨 | `Approval/ApprovalServiceTest`: skips the superior step for the top<br>`Acceptance/OrganizationAcceptanceTest`: SUPERIOR_AT_LEVEL climbs | Approval khusus Dirut (Komisaris/auto-approve konfigurable) tidak punya konfigurasi sendiri. |
| D03-§3.h | Tidak loop pada pohon jabatan siklik; holder nonaktif/tanggal efektif diabaikan | ✅ | `Organization/SupervisorResolverTest`: does not loop forever on a cyclic position tree<br>`Organization/SupervisorResolverTest`: ignores inactive holders and respects effective dates |  |
| D03-§5 | Pemakaian level di modul lain (lembur, dinas, tukin/T_JAB, pengumuman, scope data) | ✅ | `Overtime/OvertimeCoreTest`: rejects overlap, past dates and non-eligible positions<br>`BusinessTrip/BusinessTripTest`: computes per diem from zone rate<br>`Announcement/AnnouncementTest`: targets by unit (incl. child units) and BOD level<br>`Employee/VisibleToScopeTest`: lets a manager see themself and all subordinates recursively |  |

## Sisa yang belum / sebagian

- ⏸ **FR-EMP-07** — Karyawan ajukan perubahan data pribadi → divalidasi HR. Belum dibangun (docs/17 catatan Tahap 2).
- 🟨 **FR-ORG-06** — Perubahan struktur ber-effective date; pengajuan berjalan tetap ke approver lama kecuali di-reassign HR. Fitur reassign oleh HR belum ada (tidak tercatat di docs/17).
- 🟨 **FR-ATT-09** — Rekap bulanan per karyawan/unit; export Excel. Export berupa CSV, bukan .xlsx (docs/17 Tahap 4). Rekap per unit belum ada filter khusus (scope atasan saja).
- ⏸ **FR-ATT-11** — (P2) Face recognition. P2, belum dibangun.
- 🟨 **FR-LV-09** — Notifikasi in-app + email ke approver berikutnya & pemohon. Email belum dibuat, hanya in-app (docs/17).
- ⏸ **FR-PRM-04** — Izin pribadi > batas memotong tunjangan/kehadiran. Ditunda ke payroll, belum ada (docs/17 Tahap 5).
- 🟨 **FR-REC-02** — Lowongan publik & internal. Halaman lowongan internal untuk karyawan belum ada (docs/17 Tahap 12).
- ⏸ **FR-TRN-05** — Matriks kompetensi per jabatan vs karyawan (gap). Belum dibangun, tidak ada skema (docs/17 Tahap 12).
- 🟨 **FR-ANN-01** — Pengumuman: judul, isi tersanitasi, lampiran, periode tayang. Lampiran belum ada (tidak ada kolom, docs/17 Tahap 11).
- 🟨 **FR-ANN-03** — Pin, prioritas, tanda sudah dibaca. Prioritas belum ada (docs/17 Tahap 11).
- 🟨 **FR-API-04** — Dokumentasi OpenAPI otomatis (Scramble). Hanya akses /docs/api yang diuji; isi spesifikasi tidak.
- ⏸ **FR-API-05** — (P2) Webhook keluar. P2, belum dibangun.
- 🟨 **FR-NTF-01** — Notifikasi in-app + email (queue) untuk approval & payroll. Email belum ada (docs/17); notifikasi payroll tidak diuji.
- 🟨 **A04-§6.3** — Approver sama di 2 step berurutan: auto-approve atau tetap minta aksi (konfigurable). Hanya perilaku "tetap minta aksi" yang ada; opsi auto-approve belum dibangun.
- 🟨 **TC-LV-02** — Dua pengajuan bersamaan menghabiskan saldo → satu gagal. Disimulasikan berurutan (lockForUpdate di kode); balapan paralel sungguhan tidak diuji.
- 🟨 **TC-APV-02** — Dua HR approve bersamaan → satu sukses, satu 409. Berurutan (approve kedua di step yang sama = 409); paralel sungguhan tidak diuji.
- 🟨 **D03-§3.g** — Pemohon puncak (Dirut/BOD): step atasan dilewati. Approval khusus Dirut (Komisaris/auto-approve konfigurable) tidak punya konfigurasi sendiri.
