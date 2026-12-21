# Graph Report - hcmsproject  (2026-12-21)

## Corpus Check
- Large corpus: 797 files · ~141,970 words. Semantic extraction will be expensive (many Claude tokens). Consider running on a subfolder.

## Summary
- 4450 nodes · 10746 edges · 336 communities (157 shown, 179 thin omitted)
- Extraction: 92% EXTRACTED · 8% INFERRED · 0% AMBIGUOUS · INFERRED: 864 edges (avg confidence: 0.85)
- Token cost: 171,257 input · 0 output

## Community Hubs (Navigation)
- Approval + Attendance
- Attendancemastercontroller + Twofactorcontroller
- Payroll + Attendance
- Payroll + Attendancemastercontroller
- System + Organization
- Seeder & Factory + Fondasi
- Payroll + Fondasi
- Approval + Attendance
- Payroll + Employee
- Training + Leave
- Organization + Orgunitcontroller
- Employee + Employeecontroller
- Payroll + Seeder & Factory
- Recruitment + Jobapplicationcontroller
- Fondasi + Approval
- Fondasi + Training
- Fondasi + Payroll
- Payroll + System
- Document + Permission
- Organization + Seeder & Factory
- Payroll + Performance
- Businesstrip
- Approval + Fondasi
- Employee
- Payroll + Seeder & Factory
- Auth + Employee
- Approvalcontroller + Approval
- Leave + Leavecontroller
- Fondasi
- Payroll
- System + Permission
- Employee
- Overtime + Attendance
- Jobapplicationcontroller + Certificationcontroller
- Migrasi + Fondasi
- Performance
- Payroll + Payrollcomponentcontroller
- Approval + Permission
- Employee + Attendance
- Leave + Fondasi
- Approval + Seeder & Factory
- Businesstrip + Recruitment
- Employee + Fondasi
- Performance + Performancereviewcontroller
- Dokumen
- Announcement + Announcementcontroller
- Approval + Approvalflowcontroller
- Approval + Approvaldelegationcontroller
- Businesstripcontroller + Businesstrip
- Payroll + Payrollruncontroller
- System + Useraccesscontroller
- Attendancecorrectioncontroller + Permission
- Businesstrip + Fondasi
- Leave + Seeder & Factory
- Leave + Fondasi
- Performance + Seeder & Factory
- Approval + Fondasi
- Announcementcontroller + Announcement
- Attendance
- Payroll
- Migrasi + Fondasi
- Fondasi
- System + Integrationtokencontroller
- Approval + Fondasi
- Approval + Seeder & Factory
- Attendance + Attendancemastercontroller
- Performance + Performanceperiodcontroller
- Jobrequisitioncontroller + Recruitment
- Fondasi + Seeder & Factory
- Dokumen + ADR
- Organization + Fondasi
- Approval
- Approval + Businesstrip
- Attendance
- Documentcontroller + Document
- Dokumen
- Recruitment + Fondasi
- Announcement + Fondasi
- System + Auth
- Payroll + Employee
- Dokumen
- Attendance + Overtime
- Payroll + Payrollruncontroller
- Fondasi + Seeder & Factory
- Attendance
- Payrolladjustmentcontroller + Payroll
- Fondasi + System
- Migrasi + Fondasi
- Payroll
- Employee + Employeeimportcontroller
- Recruitment + Seeder & Factory
- System + Auditlogcontroller
- Trainingcontroller + Training
- Dokumen + Panduan Pengguna
- Attendance
- Training
- Dokumen + ADR
- Dokumen + ADR
- Organization + Approval
- Document
- Payrollruncontroller + Payroll
- Payroll + Fondasi
- Performance + Performancecontroller
- Attendancecontroller + Attendance
- Dokumen
- Publicjobcontroller + Recruitment
- Training
- Approval + Seeder & Factory
- Attendance + Attendancecontroller
- Payrollruncontroller + Payroll
- Performance
- Recruitment
- Training + Trainingcontroller
- Recruitment + Jobpostingcontroller
- Trainingcontroller + Training
- Dokumen
- Attendance
- Attendance
- Employee
- Payroll + Seeder & Factory
- Permission + Training
- Recruitment + Jobpostingcontroller
- Dokumen
- Organization + Approval
- Recruitment
- Training
- Performancecontroller
- Businesstrip
- Document
- Employee
- Recruitment
- Fondasi
- Fondasi
- Dokumen + ADR
- Approval + Approvaldelegationcontroller
- Attendance
- Leave
- Permission
- Attendancecontroller
- Businesstripreportcontroller
- Fondasi
- Fondasi
- Dokumen
- Businesstrip
- Businesstrip + Seeder & Factory
- Payroll + Seeder & Factory
- Payroll + Fondasi
- Performance
- Recruitment + Fondasi
- System + Fondasi
- Migrasi
- Migrasi
- Migrasi
- Dokumen + Panduan Pengguna
- Foundation
- Attendance
- Businesstrip + Businesstripcontroller
- Recruitment
- Recruitment
- Training + Trainingcontroller
- Training
- Fondasi
- Dokumen + ADR
- Leave
- Organization + Employee
- Organization
- Fondasi
- Foundation + Fondasi
- Seeder & Factory + Fondasi
- Migrasi
- Migrasi
- Migrasi
- Migrasi
- Migrasi
- Migrasi
- Migrasi
- Migrasi
- Dokumen
- Dokumen
- System
- Attendance
- Payroll
- Performance
- Fondasi
- Migrasi
- Migrasi
- Fondasi + Attendance
- Businesstrip
- Payroll
- Payroll
- Payroll
- Trainingcontroller + Training
- Migrasi
- Migrasi
- Business Trips
- Organization
- Dokumen
- Dokumen
- Fondasi
- Fondasi
- Attendance
- Business Trips
- Employees
- Employees
- Leave
- Leave
- Organization
- Organization
- Organization
- Overtime
- Permission
- Dokumen
- Dokumen
- Approval
- Employees
- Approvals
- Approvals
- Approvals
- Approvals
- Attendance
- Attendance
- Attendance
- Business Trips
- Business Trips
- Employees
- Employees
- Employees
- Employees
- Employees
- Employees
- Leave
- Leave
- Organization
- Organization
- Organization
- Organization
- Organization
- Payroll
- Payroll
- Payroll
- Payroll
- Payroll
- Permission
- Recruitment
- Team
- Training
- Training
- Fondasi
- Fondasi
- Fondasi

## God Nodes (most connected - your core abstractions)
1. `User` - 403 edges
2. `Employee` - 232 edges
3. `Controller` - 156 edges
4. `userWithRole()` - 146 edges
5. `DomainError` - 132 edges
6. `ApprovalService` - 80 edges
7. `Position` - 75 edges
8. `BusinessTrip` - 64 edges
9. `PayrollRun` - 63 edges
10. `ApprovalRequest` - 57 edges

## Surprising Connections (you probably didn't know these)
- `Supabase hardening (RLS deny-all, private buckets)` --semantically_similar_to--> `EnableRowLevelSecurity listener (auto RLS)`  [INFERRED] [semantically similar]
  docs/09-SECURITY-RBAC.md → .agents/rules/database.md
- `{closure#2}()` --references--> `DailyStatusCalculator`  [EXTRACTED]
  routes/console.php → app/Domain/Attendance/Services/DailyStatusCalculator.php
- `{closure#2}()` --references--> `Employee`  [EXTRACTED]
  tests/Feature/Organization/SupervisorResolverTest.php → app/Domain/Employee/Models/Employee.php
- `{closure#2}()` --references--> `Employee`  [EXTRACTED]
  tests/Feature/Payroll/PayrollRunTest.php → app/Domain/Employee/Models/Employee.php
- `{closure#2}()` --references--> `Employee`  [EXTRACTED]
  tests/Feature/Payroll/PayrollThrTest.php → app/Domain/Employee/Models/Employee.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Data protection controls (RLS, encryption, policy scope, private storage)** — _agents_rules_security_policy_scope, _agents_rules_security_private_upload_signed_url, _agents_rules_security_uu_pdp, docs_adr_0002_auth_laravel_adr [INFERRED 0.75]
- **White-label configuration** — docs_06_architecture_white_label, docs_07_database_design_company_settings, docs_16_design_system_white_label_color_tokens, docs_06_architecture_adr_0004 [INFERRED 0.85]
- **Approval engine: service, Approvable contract, state machine, approver types** — docs_04_approval_workflow_approvalservice, docs_04_approval_workflow_approvable, docs_04_approval_workflow_state_machine, docs_04_approval_workflow_approver_types [EXTRACTED 0.95]
- **Layered data protection: RLS, row scope, token scope, encryption** — _agents_rules_database_enablerowlevelsecurity, docs_09_security_rbac_data_scope, docs_09_security_rbac_token_scope, _agents_rules_database_sensitive_data_encryption, docs_09_security_rbac_supabase_hardening [INFERRED 0.85]
- **Payroll calculation pipeline: BPJS, overtime, PPh 21, THR within run lifecycle** — docs_05_payroll_calculation_run_lifecycle, docs_05_payroll_calculation_bpjs, docs_05_payroll_calculation_overtime_pay, docs_05_payroll_calculation_pph21_ter, docs_05_payroll_calculation_thr [EXTRACTED 0.90]

## Communities (336 total, 179 thin omitted)

### Community 0 - "Approval + Attendance"
Cohesion: 0.02
Nodes (95): {closure#1}(), DomainError, {closure#10}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+87 more)

### Community 1 - "Attendancemastercontroller + Twofactorcontroller"
Cohesion: 0.03
Nodes (18): AttendanceMasterController, AuthController, BusinessTripController, CareersController, CompanySettingsController, DashboardController, EmployeeController, LeaveTypeController (+10 more)

### Community 2 - "Payroll + Attendance"
Cohesion: 0.04
Nodes (22): NotImplementedController, ApprovalActionResource, ApprovalSummaryResource, DelegationResource, AttendanceCorrectionResource, AttendanceSummaryResource, HolidayResource, DocumentResource (+14 more)

### Community 3 - "Payroll + Attendancemastercontroller"
Cohesion: 0.05
Nodes (23): CreateEmployeeLoan, CreatePayrollSetting, AttendanceCorrectionController, AttendanceMasterController, AuditLogController, AuthController, CertificationController, EmployeeImportController (+15 more)

### Community 4 - "System + Organization"
Cohesion: 0.03
Nodes (67): {closure#1}(), {closure#3}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}(), {closure#4}(), {closure#6}() (+59 more)

### Community 5 - "Seeder & Factory + Fondasi"
Cohesion: 0.03
Nodes (32): AnnouncementFactory, AnnouncementReadFactory, ApprovalDelegationFactory, ApprovalFlowFactory, AttendanceFactory, HolidayFactory, WorkLocationFactory, WorkScheduleFactory (+24 more)

### Community 6 - "Payroll + Fondasi"
Cohesion: 0.06
Nodes (21): AbsenceDeduction, Adjustments, BasicSalary, Bpjs, ChildAllowance, ComponentCalculator, EducationAllowance, IncomeTax (+13 more)

### Community 7 - "Approval + Attendance"
Cohesion: 0.04
Nodes (17): Approvable, ApprovalRequestType, ATTENDANCE_CORRECTION, BUSINESS_TRIP, LEAVE, MPP, OVERTIME, PERMISSION (+9 more)

### Community 8 - "Payroll + Employee"
Cohesion: 0.10
Nodes (3): FamilyMember, TaxProgressiveRate, HasPublicId

### Community 9 - "Training + Leave"
Cohesion: 0.05
Nodes (10): AttendanceCorrectionPolicy, LeaveBalancePolicy, LeaveTypePolicy, OrgUnitPolicy, OvertimeRequestPolicy, PayrollRunPolicy, PermissionRequestPolicy, CertificationPolicy (+2 more)

### Community 10 - "Organization + Orgunitcontroller"
Cohesion: 0.06
Nodes (12): SaveOrgUnit, SavePosition, OrgStructure, OrgUnitController, PositionController, OrgUnitController, PositionController, OrgUnitRequest (+4 more)

### Community 11 - "Employee + Employeecontroller"
Cohesion: 0.08
Nodes (15): AddSalary, AssignPosition, ListEmployees, SaveEmployee, EmployeeController, FindsVisibleEmployee, {closure#2}(), AssignmentRequest (+7 more)

### Community 12 - "Payroll + Seeder & Factory"
Cohesion: 0.05
Nodes (8): AnnouncementRead, AnnualAllowancePayment, EmployeeLoan, PayrollAdjustment, PayrollItem, PayrollItemLine, AnnualAllowancePaymentFactory, PayrollItemLineFactory

### Community 13 - "Recruitment + Jobapplicationcontroller"
Cohesion: 0.06
Nodes (20): {closure#1}(), HireApplication, {closure#1}(), MoveApplicationStage, ApplicationStage, INTERVIEW, MEDICAL, OFFERING (+12 more)

### Community 14 - "Fondasi + Approval"
Cohesion: 0.06
Nodes (12): ValidCondition, CheckTokenAbilities, EnsureActiveUser, EnsureTwoFactorEnrolled, RequireTokenAbility, SecurityHeaders, {closure#1}(), {closure#4}() (+4 more)

### Community 15 - "Fondasi + Training"
Cohesion: 0.05
Nodes (12): RemindExpiringDocuments, DocumentExpiring, PayslipPublished, AnonymizeCandidates, Certification, CertificationExpiring, {closure#10}(), {closure#2}() (+4 more)

### Community 16 - "Fondasi + Payroll"
Cohesion: 0.06
Nodes (13): GeneratePayslipPdf, {closure#1}(), UpdateCompanySettings, {closure#1}(), AppServiceProvider, {closure#1}(), {closure#2}(), {closure#4}() (+5 more)

### Community 17 - "Payroll + System"
Cohesion: 0.05
Nodes (29): PayrollItemPolicy, PayrollComponentSeeder, PayrollSettingSeeder, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}() (+21 more)

### Community 18 - "Document + Permission"
Cohesion: 0.04
Nodes (20): {closure#1}(), {closure#1}(), {closure#1}(), attendanceTeam(), {closure#1}(), {closure#10}(), {closure#12}(), {closure#5}() (+12 more)

### Community 19 - "Organization + Seeder & Factory"
Cohesion: 0.07
Nodes (17): EmployeeSalary, OrgUnit, Position, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+9 more)

### Community 20 - "Payroll + Performance"
Cohesion: 0.06
Nodes (7): LoginRequest, LeaveTypeRequest, PayrollAdjustmentRequest, PayrollPeriodRequest, AddReviewRequest, HireRequest, CompanySettingsRequest

### Community 21 - "Businesstrip"
Cohesion: 0.05
Nodes (17): {closure#1}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#2}(), {closure#21}() (+9 more)

### Community 22 - "Approval + Fondasi"
Cohesion: 0.06
Nodes (23): ApprovalStatus, APPROVED, CANCEL_PENDING, CANCELLED, PENDING, REJECTED, RETURNED, {closure#1}() (+15 more)

### Community 23 - "Employee"
Cohesion: 0.07
Nodes (24): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#2}(), {closure#3}() (+16 more)

### Community 24 - "Payroll + Seeder & Factory"
Cohesion: 0.05
Nodes (8): OvertimeDayType, REST_DAY, WORKDAY, OvertimeRule, PayrollSetting, PtkpAmount, TaxTerRate, OvertimeRuleFactory

### Community 25 - "Auth + Employee"
Cohesion: 0.09
Nodes (22): {closure#1}(), EmployeeStatus, ACTIVE, INACTIVE, TERMINATED, Totp, {closure#10}(), {closure#12}() (+14 more)

### Community 26 - "Approvalcontroller + Approval"
Cohesion: 0.12
Nodes (14): ApprovalActionType, APPROVE, CANCEL, ESCALATED, REJECT, RESUBMIT, RETURN, SUBMIT (+6 more)

### Community 27 - "Leave + Leavecontroller"
Cohesion: 0.11
Nodes (9): {closure#4}(), SubmitLeaveRequest, LeaveRequest, LeaveController, HandlesLeaveRequests, {closure#2}(), LeaveController, LeaveRequestRequest (+1 more)

### Community 28 - "Fondasi"
Cohesion: 0.06
Nodes (37): runs-on, steps, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME (+29 more)

### Community 29 - "Payroll"
Cohesion: 0.06
Nodes (22): {closure#1}(), PayrollRunType, OFFCYCLE, REGULAR, THR, {closure#1}(), {closure#10}(), {closure#12}() (+14 more)

### Community 31 - "System + Permission"
Cohesion: 0.09
Nodes (18): {closure#1}(), Employee, PermissionRequest, PermissionRequestFactory, {closure#3}(), {closure#1}(), {closure#10}(), {closure#11}() (+10 more)

### Community 32 - "Employee"
Cohesion: 0.06
Nodes (17): {closure#1}(), {closure#6}(), {closure#7}(), EmployeeAssignment, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}() (+9 more)

### Community 33 - "Overtime + Attendance"
Cohesion: 0.08
Nodes (14): WorkdayCalendar, {closure#1}(), {closure#2}(), SubmitOvertimeRequest, OvertimeRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED (+6 more)

### Community 34 - "Jobapplicationcontroller + Certificationcontroller"
Cohesion: 0.08
Nodes (4): JobApplicationController, BusinessTripReportController, CertificationController, EmployeeImportController

### Community 35 - "Migrasi + Fondasi"
Cohesion: 0.12
Nodes (24): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+16 more)

### Community 36 - "Performance"
Cohesion: 0.09
Nodes (14): KpiPolarity, HIGHER_BETTER, LOWER_BETTER, PerformanceCategory, BAIK, CUKUP, ISTIMEWA, KURANG (+6 more)

### Community 37 - "Payroll + Payrollcomponentcontroller"
Cohesion: 0.14
Nodes (10): SavePayrollComponent, PayrollComponentKind, DEDUCTION, EARNING, EMPLOYER, PayrollComponent, PayrollComponentController, PayrollComponentController (+2 more)

### Community 38 - "Approval + Permission"
Cohesion: 0.07
Nodes (17): ApprovalFlowSeeder, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#1}() (+9 more)

### Community 39 - "Employee + Attendance"
Cohesion: 0.12
Nodes (22): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#2}(), {closure#1}() (+14 more)

### Community 40 - "Leave + Fondasi"
Cohesion: 0.13
Nodes (8): {closure#2}(), LeaveBalance, LeaveType, LeaveBalanceService, {closure#3}(), LeaveBalanceResource, {closure#6}(), {closure#2}()

### Community 41 - "Approval + Seeder & Factory"
Cohesion: 0.11
Nodes (5): ApprovalRequest, ApprovalRequestPolicy, ApprovalRequestFactory, {closure#1}(), {closure#2}()

### Community 42 - "Businesstrip + Recruitment"
Cohesion: 0.11
Nodes (11): {closure#1}(), {closure#1}(), {closure#4}(), {closure#5}(), {closure#1}(), BusinessTripGuard, {closure#1}(), {closure#1}() (+3 more)

### Community 43 - "Employee + Fondasi"
Cohesion: 0.08
Nodes (19): {closure#1}(), EmploymentType, CONTRACT, INTERN, OUTSOURCE, PERMANENT, Gender, FEMALE (+11 more)

### Community 44 - "Performance + Performancereviewcontroller"
Cohesion: 0.20
Nodes (6): PerformanceReview, PerformanceService, PerformanceReviewController, FinalizeReviewRequest, KpiAssessRequest, PerformanceReviewResource

### Community 45 - "Dokumen"
Cohesion: 0.10
Nodes (23): 07 Database Design, annual_allowance_payments (T_DIK guard), approval_actions (append-only), approval_requests table, attendances table UNIQUE(employee_id,date), employee_assignments (DEFINITIF/PLT/PJS), employees table, Core ERD (+15 more)

### Community 46 - "Announcement + Announcementcontroller"
Cohesion: 0.12
Nodes (6): {closure#1}(), VisibleAnnouncements, Announcement, AnnouncementPolicy, AnnouncementAudience, {closure#1}()

### Community 47 - "Approval + Approvalflowcontroller"
Cohesion: 0.14
Nodes (6): ApprovalQueries, SaveApprovalFlow, ApprovalFlowController, ApprovalFlowController, ApprovalFlowRequest, ApprovalFlowResource

### Community 48 - "Approval + Approvaldelegationcontroller"
Cohesion: 0.13
Nodes (5): SaveDelegation, ApprovalDelegation, ApprovalDelegationPolicy, ApprovalDelegationController, DelegationRequest

### Community 49 - "Businesstripcontroller + Businesstrip"
Cohesion: 0.14
Nodes (5): SaveBusinessTrip, SubmitBusinessTrip, BusinessTripController, BusinessTripRequest, BusinessTripResource

### Community 50 - "Payroll + Payrollruncontroller"
Cohesion: 0.14
Nodes (5): {closure#1}(), ExportPayrollRun, ListPayrollItems, SummarizePayrollRun, PayrollRun

### Community 51 - "System + Useraccesscontroller"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#2}(), UpdateUserAccess, UserAccessController, UserAccessRequest, Rbac

### Community 52 - "Attendancecorrectioncontroller + Permission"
Cohesion: 0.12
Nodes (5): SubmitAttendanceCorrection, SubmitPermissionRequest, AttendanceCorrectionController, AttendanceCorrectionRequest, PermissionRequestRequest

### Community 53 - "Businesstrip + Fondasi"
Cohesion: 0.13
Nodes (4): BusinessTrip, BusinessTripPolicy, {closure#26}(), {closure#6}()

### Community 54 - "Leave + Seeder & Factory"
Cohesion: 0.08
Nodes (12): LeaveTypeSeeder, {closure#11}(), {closure#14}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#9}(), {closure#1}() (+4 more)

### Community 55 - "Leave + Fondasi"
Cohesion: 0.11
Nodes (5): {closure#1}(), {closure#1}(), {closure#11}(), {closure#5}(), {closure#6}()

### Community 56 - "Performance + Seeder & Factory"
Cohesion: 0.13
Nodes (12): KpiItem, {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 57 - "Approval + Fondasi"
Cohesion: 0.17
Nodes (9): {closure#1}(), {closure#10}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}() (+1 more)

### Community 58 - "Announcementcontroller + Announcement"
Cohesion: 0.13
Nodes (5): SaveAnnouncement, AnnouncementController, AnnouncementController, AnnouncementRequest, AnnouncementResource

### Community 59 - "Attendance"
Cohesion: 0.15
Nodes (8): {closure#1}(), {closure#2}(), RecordAttendance, LocationStatus, INSIDE_AREA, LOW_ACCURACY, OUTSIDE_AREA, DailyStatusCalculator

### Community 60 - "Payroll"
Cohesion: 0.18
Nodes (21): PayrollCalculator, calc(), child(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+13 more)

### Community 61 - "Migrasi + Fondasi"
Cohesion: 0.09
Nodes (8): CreateActivityLogTable, AddEventColumnToActivityLogTable, {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 62 - "Fondasi"
Cohesion: 0.12
Nodes (19): devDependencies, axios@^1.11.0, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^7.0.7, private (+11 more)

### Community 63 - "System + Integrationtokencontroller"
Cohesion: 0.16
Nodes (4): IntegrationTokens, IntegrationTokenController, IntegrationTokenController, IntegrationTokenRequest

### Community 64 - "Approval + Fondasi"
Cohesion: 0.14
Nodes (5): {closure#3}(), {closure#4}(), EscalateApprovals, ApprovalNotification, {closure#11}()

### Community 65 - "Approval + Seeder & Factory"
Cohesion: 0.11
Nodes (9): ApproverType, DIRECT_SUPERIOR, ROLE, SUPERIOR_AT_LEVEL, USER, ApprovalFlowStep, ApprovalFlowStepPolicy, {closure#1}() (+1 more)

### Community 66 - "Attendance + Attendancemastercontroller"
Cohesion: 0.15
Nodes (4): WorkSchedule, WorkSchedulePolicy, WorkScheduleRequest, WorkScheduleResource

### Community 67 - "Performance + Performanceperiodcontroller"
Cohesion: 0.17
Nodes (4): PerformancePeriod, PerformancePeriodController, PerformancePeriodRequest, PerformancePeriodResource

### Community 68 - "Jobrequisitioncontroller + Recruitment"
Cohesion: 0.17
Nodes (4): SubmitJobRequisition, JobRequisitionController, JobRequisitionController, JobRequisitionRequest

### Community 69 - "Fondasi + Seeder & Factory"
Cohesion: 0.12
Nodes (4): DatabaseSeeder, DemoUserSeeder, RolePermissionSeeder, TestCase

### Community 70 - "Dokumen + ADR"
Cohesion: 0.13
Nodes (17): approval_actions append-only, Rule: Approval, Default flows via seeder/config, not if-else, Requester cannot approve own request; escalate level, Action = one use case, called from Web/API/Livewire/Job, CompanySettings service / config(hcms.*), Rule: Architecture, Domain modules app/Domain/<Modul> (+9 more)

### Community 72 - "Approval"
Cohesion: 0.12
Nodes (4): {closure#5}(), {closure#1}(), ApprovalFlow, ApprovalFlowPolicy

### Community 73 - "Approval + Businesstrip"
Cohesion: 0.19
Nodes (4): ApprovalService, CancelBusinessTrip, {closure#1}(), CancelRequest

### Community 74 - "Attendance"
Cohesion: 0.10
Nodes (13): CorrectionStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED, RETURNED (+5 more)

### Community 75 - "Documentcontroller + Document"
Cohesion: 0.16
Nodes (5): DeleteDocument, UploadDocument, DocumentController, DocumentController, StoreDocumentRequest

### Community 76 - "Dokumen"
Cohesion: 0.12
Nodes (18): ADR-0004 Single-tenant per deployment, White-label (config/hcms.php + company_settings), company_settings table, 10 UI/UX Sitemap & Wireframe, Accessibility requirements, Dashboard per role, Notifications (in-app + email), Sitemap (+10 more)

### Community 77 - "Recruitment + Fondasi"
Cohesion: 0.10
Nodes (8): {closure#12}(), {closure#13}(), {closure#17}(), {closure#18}(), {closure#20}(), {closure#21}(), {closure#7}(), {closure#9}()

### Community 78 - "Announcement + Fondasi"
Cohesion: 0.13
Nodes (6): HtmlSanitizer, {closure#1}(), {closure#10}(), {closure#3}(), {closure#7}(), {closure#9}()

### Community 80 - "Payroll + Employee"
Cohesion: 0.16
Nodes (4): PayrollPeriod, PayrollPeriodPolicy, PayrollInputLoader, {closure#6}()

### Community 81 - "Dokumen"
Cohesion: 0.14
Nodes (14): Rule: Database (PostgreSQL/Supabase), AGENTS.md (AI agent instructions), Stack: Laravel 12, Livewire, Sanctum, Supabase Postgres, Approval Workflow Engine, Approver types (DIRECT_SUPERIOR, SUPERIOR_AT_LEVEL, ROLE, USER), Approval delegation, REST API Specification v1, API error format & HTTP codes (404 hides existence) (+6 more)

### Community 83 - "Payroll + Payrollruncontroller"
Cohesion: 0.14
Nodes (6): PayrollRunController, {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), PayrollRunResource

### Community 85 - "Attendance"
Cohesion: 0.14
Nodes (5): Holiday, AttendancePolicy, HolidayPolicy, {closure#1}(), {closure#2}()

### Community 88 - "Migrasi + Fondasi"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 89 - "Payroll"
Cohesion: 0.12
Nodes (8): {closure#1}(), {closure#10}(), {closure#13}(), {closure#16}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 90 - "Employee + Employeeimportcontroller"
Cohesion: 0.21
Nodes (4): {closure#2}(), ImportEmployees, {closure#1}(), ImportEmployeesRequest

### Community 91 - "Recruitment + Seeder & Factory"
Cohesion: 0.12
Nodes (3): JobRequisition, JobPostingFactory, {closure#2}()

### Community 92 - "System + Auditlogcontroller"
Cohesion: 0.17
Nodes (4): AuditLogQuery, AuditLogController, AuditLogFilterRequest, {closure#8}()

### Community 94 - "Dokumen + Panduan Pengguna"
Cohesion: 0.20
Nodes (16): SLA escalation (approvals:escalate), Integration tokens (service account abilities), Security, RBAC & Data Privacy, Row-level data scope (EmployeeScope::visibleTo, IDOR tests), Default roles, Supabase hardening (RLS deny-all, private buckets), Default-deny token.scope middleware, 2FA TOTP (+8 more)

### Community 95 - "Attendance"
Cohesion: 0.12
Nodes (3): {closure#12}(), {closure#16}(), {closure#4}()

### Community 96 - "Training"
Cohesion: 0.12
Nodes (8): {closure#11}(), {closure#14}(), {closure#15}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#9}()

### Community 97 - "Dokumen + ADR"
Cohesion: 0.16
Nodes (14): SupervisorResolver, Assumptions A1-A8, 01 PRD, Product goals G1-G6, Modules M1-M16 with priorities P0/P1/P2, Non-functional requirements (perf, PDP, WCAG 2.2 AA, UTC), Non-goals v1 (no native mobile, no bank integration, no multi-tenant, no face recognition), Personas & roles (Employee, Manager, BOD, HR Admin, Payroll Officer, Super Admin) (+6 more)

### Community 98 - "Dokumen + ADR"
Cohesion: 0.13
Nodes (14): attendances UNIQUE(employee_id,date); ALREADY_CHECKED_IN 409, Rule: Attendance, Geofence haversine (Support/Geo), Server time (UTC) for attendance, ignore device time, WorkdayCalendar, Design system x-ui.* components, Rule: Frontend (Blade+Livewire+Tailwind), Loading / empty / error states (+6 more)

### Community 100 - "Document"
Cohesion: 0.16
Nodes (3): Document, DocumentPolicy, {closure#1}()

### Community 102 - "Payroll + Fondasi"
Cohesion: 0.24
Nodes (6): {closure#10}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#7}(), {closure#8}()

### Community 103 - "Performance + Performancecontroller"
Cohesion: 0.13
Nodes (11): PerformancePeriodStatus, CLOSED, DRAFT, OPEN, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 104 - "Attendancecontroller + Attendance"
Cohesion: 0.22
Nodes (4): AttendanceController, AttendanceController, RecordAttendanceRequest, AttendanceResource

### Community 105 - "Dokumen"
Cohesion: 0.13
Nodes (11): 11 Roadmap & Sprint Plan, ADR-0005 Face recognition decision, Phase 1 MVP (P0, sprints S0-S8), Phase 2 P1 (S9-S13), Phase 3 P2, 14 Coding Conventions & Definition of Done, Definition of Done, DomainException with string code (+3 more)

### Community 106 - "Publicjobcontroller + Recruitment"
Cohesion: 0.24
Nodes (4): ApplyToPosting, {closure#1}(), PublicJobController, ApplyRequest

### Community 110 - "Payrollruncontroller + Payroll"
Cohesion: 0.19
Nodes (4): QueuePayrollCalculation, {closure#2}(), {closure#3}(), PayrollRunRequest

### Community 111 - "Performance"
Cohesion: 0.15
Nodes (6): PerformanceReviewStatus, CALIBRATION, FINAL, MANAGER_ASSESSMENT, SELF_ASSESSMENT, TARGET_SETTING

### Community 112 - "Recruitment"
Cohesion: 0.19
Nodes (4): {closure#1}(), Candidate, CandidatePolicy, {closure#1}()

### Community 113 - "Training + Trainingcontroller"
Cohesion: 0.28
Nodes (3): StoreCertification, CertificationRequest, CertificationResource

### Community 114 - "Recruitment + Jobpostingcontroller"
Cohesion: 0.19
Nodes (3): JobPostingController, JobPostingRequest, JobPostingResource

### Community 115 - "Trainingcontroller + Training"
Cohesion: 0.21
Nodes (3): TrainingController, TrainingRequest, TrainingResource

### Community 116 - "Dokumen"
Cohesion: 0.24
Nodes (11): 06 System Architecture, ADR-0001 Single logic layer, ADR-0002 Laravel auth instead of Supabase Auth, AttendanceService, Check-in request flow, Supabase Session/Transaction Pooler config, REST API /api/v1 (Sanctum), Supabase Postgres (+3 more)

### Community 117 - "Attendance"
Cohesion: 0.15
Nodes (4): {closure#11}(), {closure#12}(), {closure#5}(), {closure#7}()

### Community 118 - "Attendance"
Cohesion: 0.17
Nodes (10): AttendanceStatus, ALPHA, CUTI, DINAS, HADIR, IZIN, LIBUR, PULANG_CEPAT (+2 more)

### Community 119 - "Employee"
Cohesion: 0.17
Nodes (9): EducationLevel, DIPLOMA, S1, SD, SMA, SMP, FamilyRelation, CHILD (+1 more)

### Community 120 - "Payroll + Seeder & Factory"
Cohesion: 0.17
Nodes (7): PayrollRunStatus, CALCULATED, DRAFT, LOCKED, PUBLISHED, REVIEWED, PayrollRunFactory

### Community 121 - "Permission + Training"
Cohesion: 0.15
Nodes (7): PermissionType, OFFICIAL, PERSONAL, TEMPORARY_LEAVE, TrainingType, EXTERNAL, INTERNAL

### Community 122 - "Recruitment + Jobpostingcontroller"
Cohesion: 0.21
Nodes (4): JobPosting, JobPostingController, {closure#4}(), {closure#5}()

### Community 123 - "Dokumen"
Cohesion: 0.17
Nodes (10): 12 Testing & QA Strategy, 5 critical E2E flows, Load test targets, TC-APV-01..04 approval tests, TC-ATT-01..03 attendance tests, TC-LV-01..02 leave tests, TC-SEC-01..03 security tests, Test pyramid (Pest, Playwright, k6) (+2 more)

### Community 124 - "Organization + Approval"
Cohesion: 0.20
Nodes (7): BodLevel, BOD, BOD_1, BOD_2, BOD_3, BOD_4, {closure#1}()

### Community 126 - "Training"
Cohesion: 0.18
Nodes (9): ParticipantStatus, APPROVED, ATTENDED, CANCEL_PENDING, CANCELLED, COMPLETED, PENDING, REJECTED (+1 more)

### Community 128 - "Businesstrip"
Cohesion: 0.20
Nodes (9): BusinessTripStatus, APPROVED, CANCEL_PENDING, CANCELLED, COMPLETED, DRAFT, PENDING, REJECTED (+1 more)

### Community 129 - "Document"
Cohesion: 0.20
Nodes (7): DocumentCategory, CERTIFICATE, CONTRACT, DIPLOMA, KTP, OTHER, SK

### Community 131 - "Recruitment"
Cohesion: 0.20
Nodes (9): RequisitionStatus, APPROVED, CANCEL_PENDING, CANCELLED, CLOSED, DRAFT, PENDING, REJECTED (+1 more)

### Community 132 - "Fondasi"
Cohesion: 0.20
Nodes (10): require, barryvdh/laravel-dompdf, dedoc/scramble, laravel/framework, laravel/sanctum, laravel/tinker, livewire/livewire, php (+2 more)

### Community 133 - "Fondasi"
Cohesion: 0.20
Nodes (10): require-dev, fakerphp/faker, laravel/pail, laravel/pint, laravel/sail, mockery/mockery, nunomaduro/collision, pestphp/pest (+2 more)

### Community 134 - "Dokumen + ADR"
Cohesion: 0.31
Nodes (10): M3 Attendance (GPS geofence, selfie), Deployment & DevOps, CI/CD pipeline (GitHub Actions), ADR-0008 Face recognition evaluation (stay deferred), ADR-0009 White-label release decision, ADR index, ADR-0004 Single-tenant per deployment, ADR-0005 Face recognition deferred (+2 more)

### Community 137 - "Leave"
Cohesion: 0.22
Nodes (8): LeaveRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED, RETURNED

### Community 138 - "Permission"
Cohesion: 0.22
Nodes (8): PermissionRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED, RETURNED

### Community 139 - "Attendancecontroller"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}()

### Community 140 - "Businesstripreportcontroller"
Cohesion: 0.22
Nodes (5): {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "Fondasi"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 142 - "Fondasi"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 143 - "Dokumen"
Cohesion: 0.31
Nodes (9): Functional Requirements (M1-M16), M9 Approval Engine requirements, M7 Business Trip, M1 Employee Management, M4 Leave Management, M6 Overtime, M8 Payroll, M10 Performance (KPI) (+1 more)

### Community 144 - "Businesstrip"
Cohesion: 0.25
Nodes (5): BusinessTripCostCategory, ACCOMMODATION, OTHER, PER_DIEM, TRANSPORT

### Community 145 - "Businesstrip + Seeder & Factory"
Cohesion: 0.25
Nodes (3): BusinessTripCost, BusinessTripCostFactory, {closure#1}()

### Community 146 - "Payroll + Seeder & Factory"
Cohesion: 0.25
Nodes (5): TaxTerCategory, A, B, C, TaxTerRateFactory

### Community 151 - "Migrasi"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 152 - "Migrasi"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 153 - "Migrasi"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 154 - "Dokumen + Panduan Pengguna"
Cohesion: 0.36
Nodes (7): Payroll Calculation Spec, BPJS contributions, PPh 21 TER + December annual true-up, Payroll run lifecycle (DRAFT-CALCULATED-REVIEWED-LOCKED-PUBLISHED), THR off-cycle run, Performance test results, Guide: Payroll

### Community 156 - "Attendance"
Cohesion: 0.29
Nodes (4): HolidayType, COLLECTIVE_LEAVE, COMPANY, NATIONAL

### Community 162 - "Fondasi"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 163 - "Dokumen + ADR"
Cohesion: 0.33
Nodes (5): REST /api/v1 (Sanctum, throttle), Rule: API v1, Single error format {error:{code,message,details}}, Idempotency-Key header for transactional POST, public_id UUID (no integer id exposure)

### Community 165 - "Organization + Employee"
Cohesion: 0.33
Nodes (4): AssignmentType, DEFINITIF, PJS, PLT

### Community 169 - "Foundation + Fondasi"
Cohesion: 0.40
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 171 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 172 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 173 - "Migrasi"
Cohesion: 0.33
Nodes (3): AddBatchUuidColumnToActivityLogTable, {closure#1}(), {closure#2}()

### Community 174 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 175 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 176 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 177 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 178 - "Migrasi"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 179 - "Dokumen"
Cohesion: 0.33
Nodes (4): Approvable contract, ApprovalService, app/Domain modular folder structure, Payroll Calculators (BasicSalary, Bpjs, Pph21Ter...)

### Community 180 - "Dokumen"
Cohesion: 0.33
Nodes (5): Background jobs & scheduler, CalculatePayrollRun job, EscalateApprovals job, GeneratePayslipPdf job, MarkDailyAbsence job

### Community 181 - "System"
Cohesion: 0.53
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), integrationWith()

### Community 182 - "Attendance"
Cohesion: 0.40
Nodes (4): AttendanceSource, API, MACHINE, WEB

### Community 185 - "Fondasi"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 197 - "Business Trips"
Cohesion: 0.50
Nodes (3): approvals.partials.cancel-form, approvals.partials.history, business-trips.partials.status

### Community 198 - "Organization"
Cohesion: 0.50
Nodes (3): organization.partials.holders, organization.partials.select, organization.positions.form

### Community 199 - "Dokumen"
Cohesion: 0.67
Nodes (3): Rule: Implementation Stages, Feature status in config/hcms.php features, Stage 1 skeleton: 501 NOT_IMPLEMENTED stubs, no fake data

### Community 202 - "Dokumen"
Cohesion: 0.67
Nodes (3): CLAUDE.md Claude Code addendum, Model & effort recommendation at end of reply, Plan mode for >3 files, migrations, payroll, approval engine

### Community 203 - "Fondasi"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 204 - "Fondasi"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **322 isolated node(s):** `SUBMIT`, `APPROVE`, `REJECT`, `RETURN`, `RESUBMIT` (+317 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1393 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **179 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `Training + Leave` to `Approval + Attendance`, `Attendancemastercontroller + Twofactorcontroller`, `Payroll + Attendance`, `Payroll + Attendancemastercontroller`, `System + Organization`, `Seeder & Factory + Fondasi`, `Payroll + Employee`, `Organization + Orgunitcontroller`, `Employee + Employeecontroller`, `Payroll + Seeder & Factory`, `Recruitment + Jobapplicationcontroller`, `Fondasi + Training`, `Fondasi + Payroll`, `Payroll + System`, `Organization + Seeder & Factory`, `Payroll + Performance`, `Auth + Employee`, `Approvalcontroller + Approval`, `Leave + Leavecontroller`, `Payroll`, `System + Permission`, `Employee`, `Overtime + Attendance`, `Jobapplicationcontroller + Certificationcontroller`, `Payroll + Payrollcomponentcontroller`, `Employee + Attendance`, `Leave + Fondasi`, `Approval + Seeder & Factory`, `Businesstrip + Recruitment`, `Employee + Fondasi`, `Performance + Performancereviewcontroller`, `Announcement + Announcementcontroller`, `Approval + Approvalflowcontroller`, `Approval + Approvaldelegationcontroller`, `Businesstripcontroller + Businesstrip`, `Payroll + Payrollruncontroller`, `System + Useraccesscontroller`, `Attendancecorrectioncontroller + Permission`, `Businesstrip + Fondasi`, `Leave + Fondasi`, `Performance + Seeder & Factory`, `Approval + Fondasi`, `Announcementcontroller + Announcement`, `System + Integrationtokencontroller`, `Approval + Fondasi`, `Approval + Seeder & Factory`, `Attendance + Attendancemastercontroller`, `Performance + Performanceperiodcontroller`, `Jobrequisitioncontroller + Recruitment`, `Fondasi + Seeder & Factory`, `Organization + Fondasi`, `Approval`, `Approval + Businesstrip`, `Documentcontroller + Document`, `System + Auth`, `Payroll + Employee`, `Payroll + Payrollruncontroller`, `Fondasi + Seeder & Factory`, `Attendance`, `Payrolladjustmentcontroller + Payroll`, `Fondasi + System`, `Employee + Employeeimportcontroller`, `Document`, `Payrollruncontroller + Payroll`, `Payroll + Fondasi`, `Approval + Seeder & Factory`, `Attendance + Attendancecontroller`, `Payrollruncontroller + Payroll`, `Recruitment`, `Training + Trainingcontroller`, `Organization + Approval`, `Recruitment`, `Training`, `Employee`, `Approval + Approvaldelegationcontroller`, `Attendance`, `Payroll + Fondasi`, `Performance`, `System + Fondasi`, `Foundation`, `Businesstrip + Businesstripcontroller`, `Recruitment`, `Recruitment`, `Training + Trainingcontroller`, `Training`, `Leave`, `Organization`, `Fondasi`, `Seeder & Factory + Fondasi`, `System`, `Payroll`, `Performance`, `Businesstrip`, `Payroll`, `Payroll`, `Payroll`, `Payroll + Fondasi`?**
  _High betweenness centrality (0.181) - this node is a cross-community bridge._
- **What connects `SUBMIT`, `APPROVE`, `REJECT` to the rest of the system?**
  _322 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Approval + Attendance` be split into smaller, more focused modules?**
  _Cohesion score 0.024572969733293377 - nodes in this community are weakly interconnected._
- **Why does `Employee` connect `System + Permission` to `Approval + Attendance`, `Attendancemastercontroller + Twofactorcontroller`, `Payroll + Attendance`, `Payroll + Attendancemastercontroller`, `System + Organization`, `Seeder & Factory + Fondasi`, `Approval + Attendance`, `Payroll + Employee`, `Training + Leave`, `Employee + Employeecontroller`, `Payroll + Seeder & Factory`, `Recruitment + Jobapplicationcontroller`, `Fondasi + Training`, `Payroll + System`, `Organization + Seeder & Factory`, `Businesstrip`, `Employee`, `Payroll + Seeder & Factory`, `Auth + Employee`, `Leave + Leavecontroller`, `Payroll`, `Employee`, `Overtime + Attendance`, `Employee + Attendance`, `Leave + Fondasi`, `Approval + Seeder & Factory`, `Businesstrip + Recruitment`, `Employee + Fondasi`, `Performance + Performancereviewcontroller`, `Announcement + Announcementcontroller`, `Businesstripcontroller + Businesstrip`, `Attendancecorrectioncontroller + Permission`, `Businesstrip + Fondasi`, `Leave + Fondasi`, `Performance + Seeder & Factory`, `Approval + Fondasi`, `Attendance`, `Documentcontroller + Document`, `Recruitment + Fondasi`, `Payroll + Employee`, `Attendance + Overtime`, `Fondasi + Seeder & Factory`, `Payrolladjustmentcontroller + Payroll`, `Fondasi + System`, `Payroll`, `Recruitment + Seeder & Factory`, `Training`, `Organization + Approval`, `Payroll + Fondasi`, `Performance + Performancecontroller`, `Training`, `Attendance + Attendancecontroller`, `Training + Trainingcontroller`, `Training`, `Employee`, `Businesstripreportcontroller`, `Businesstrip + Seeder & Factory`, `Performance`, `Training + Trainingcontroller`, `Leave`, `Seeder & Factory + Fondasi`, `System`?**
  _High betweenness centrality (0.120) - this node is a cross-community bridge._
- **Should `Attendancemastercontroller + Twofactorcontroller` be split into smaller, more focused modules?**
  _Cohesion score 0.034266133637921185 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Payroll + Attendancemastercontroller` to `Attendancemastercontroller + Twofactorcontroller`, `Payroll + Attendance`, `Organization + Orgunitcontroller`, `Employee + Employeecontroller`, `Recruitment + Jobapplicationcontroller`, `Approvalcontroller + Approval`, `Leave + Leavecontroller`, `Jobapplicationcontroller + Certificationcontroller`, `Payroll + Payrollcomponentcontroller`, `Performance + Performancereviewcontroller`, `Approval + Approvalflowcontroller`, `Approval + Approvaldelegationcontroller`, `Businesstripcontroller + Businesstrip`, `System + Useraccesscontroller`, `Attendancecorrectioncontroller + Permission`, `Announcementcontroller + Announcement`, `System + Integrationtokencontroller`, `Performance + Performanceperiodcontroller`, `Jobrequisitioncontroller + Recruitment`, `Documentcontroller + Document`, `Payroll + Payrollruncontroller`, `Payrolladjustmentcontroller + Payroll`, `System + Auditlogcontroller`, `Trainingcontroller + Training`, `Payrollruncontroller + Payroll`, `Performance + Performancecontroller`, `Attendancecontroller + Attendance`, `Publicjobcontroller + Recruitment`, `Payrollruncontroller + Payroll`, `Training + Trainingcontroller`, `Recruitment + Jobpostingcontroller`, `Trainingcontroller + Training`, `Recruitment + Jobpostingcontroller`, `Performancecontroller`, `Approval + Approvaldelegationcontroller`, `Attendancecontroller`, `Businesstripreportcontroller`, `Trainingcontroller + Training`?**
  _High betweenness centrality (0.057) - this node is a cross-community bridge._
- **Should `Payroll + Attendance` be split into smaller, more focused modules?**
  _Cohesion score 0.03663366336633663 - nodes in this community are weakly interconnected._