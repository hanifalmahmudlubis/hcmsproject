# Graph Report - hcmsproject  (2026-12-21)

## Corpus Check
- 291 files · ~0 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1900 nodes · 4485 edges · 124 communities (74 shown, 50 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 212 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 34
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 44
- Community 45
- Community 46
- Community 47
- Community 48
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 58
- Community 59
- Community 60
- Community 61
- Community 62
- Community 63
- Community 65
- Community 66
- Community 67
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 75
- Community 76
- Community 77
- Community 78
- Community 79
- Community 80
- Community 81
- Community 82
- Community 83
- Community 84
- Community 85
- Community 86
- Community 87
- Community 88
- Community 89
- Community 90
- Community 91
- Community 92
- Community 93
- Community 94
- Community 95
- Community 96
- Community 97
- Community 98
- Community 99
- Community 100
- Community 101
- Community 102
- Community 103
- Community 104
- Community 105
- Community 106
- Community 107
- Community 108
- Community 109
- Community 110
- Community 111
- Community 112
- Community 114
- Community 115
- Community 116

## God Nodes (most connected - your core abstractions)
1. `User` - 177 edges
2. `Employee` - 126 edges
3. `userWithRole()` - 70 edges
4. `Controller` - 66 edges
5. `Position` - 64 edges
6. `DomainError` - 60 edges
7. `ApprovalService` - 52 edges
8. `ApprovalRequest` - 47 edges
9. `LeaveRequest` - 41 edges
10. `LeaveType` - 39 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `ApprovalRequest`  [EXTRACTED]
  tests/Feature/Attendance/AttendanceCorrectionTest.php → app/Domain/Approval/Models/ApprovalRequest.php
- `{closure#3}()` --references--> `Employee`  [EXTRACTED]
  tests/Feature/Approval/ApprovalServiceTest.php → app/Domain/Employee/Models/Employee.php
- `{closure#2}()` --references--> `Employee`  [EXTRACTED]
  tests/Feature/Organization/SupervisorResolverTest.php → app/Domain/Employee/Models/Employee.php
- `{closure#2}()` --references--> `LeaveType`  [EXTRACTED]
  tests/Feature/Leave/LeaveCoreTest.php → app/Domain/Leave/Models/LeaveType.php
- `{closure#4}()` --references--> `LeaveBalanceService`  [EXTRACTED]
  routes/console.php → app/Domain/Leave/Services/LeaveBalanceService.php

## Import Cycles
- None detected.

## Communities (124 total, 50 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.06
Nodes (21): AttendanceQueries, {closure#1}(), {closure#2}(), RecordAttendance, AttendanceSource, API, MACHINE, WEB (+13 more)

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (12): Controller, ApprovalFlowController, AttendanceMasterController, DashboardController, EmployeeController, EmployeeImportController, NotificationController, OrgChartController (+4 more)

### Community 2 - "Community 2"
Cohesion: 0.05
Nodes (16): ApprovalDelegationFactory, ApprovalFlowFactory, ApprovalFlowStepFactory, ApprovalRequestFactory, AttendanceFactory, HolidayFactory, WorkLocationFactory, WorkScheduleFactory (+8 more)

### Community 3 - "Community 3"
Cohesion: 0.08
Nodes (12): ApprovalActionResource, ApprovalSummaryResource, DelegationResource, AttendanceCorrectionResource, AttendanceSummaryResource, HolidayResource, AssignmentResource, FamilyMemberResource (+4 more)

### Community 4 - "Community 4"
Cohesion: 0.12
Nodes (10): AddSalary, AssignPosition, SaveEmployee, EmployeeController, FindsVisibleEmployee, AssignmentRequest, EmployeeRequest, FamilyMemberRequest (+2 more)

### Community 5 - "Community 5"
Cohesion: 0.12
Nodes (14): ApprovalActionType, APPROVE, CANCEL, ESCALATED, REJECT, RESUBMIT, RETURN, SUBMIT (+6 more)

### Community 6 - "Community 6"
Cohesion: 0.16
Nodes (3): ApprovalDelegation, FamilyMember, HasPublicId

### Community 7 - "Community 7"
Cohesion: 0.09
Nodes (7): ApprovalDelegationPolicy, AttendanceCorrectionPolicy, LeaveBalancePolicy, LeaveRequestPolicy, OrgUnitPolicy, PositionPolicy, User

### Community 8 - "Community 8"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#12}(), {closure#1}(), {closure#1}(), approvalWorld(), DummyApprovable

### Community 10 - "Community 10"
Cohesion: 0.09
Nodes (9): Rbac, DatabaseSeeder, DemoUserSeeder, RolePermissionSeeder, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+1 more)

### Community 11 - "Community 11"
Cohesion: 0.07
Nodes (4): {closure#2}(), {closure#25}(), {closure#26}(), {closure#3}()

### Community 12 - "Community 12"
Cohesion: 0.13
Nodes (5): ApprovalRequest, ApprovalNotification, ApprovalRequestPolicy, {closure#1}(), {closure#2}()

### Community 13 - "Community 13"
Cohesion: 0.15
Nodes (3): Employee, SupervisorResolver, {closure#4}()

### Community 14 - "Community 14"
Cohesion: 0.08
Nodes (4): {closure#3}(), Geo, {closure#10}(), {closure#3}()

### Community 15 - "Community 15"
Cohesion: 0.13
Nodes (20): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#10}(), {closure#11}() (+12 more)

### Community 16 - "Community 16"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#6}(), {closure#7}(), EmployeeAssignment, {closure#5}(), PositionResource

### Community 17 - "Community 17"
Cohesion: 0.13
Nodes (6): SubmitAttendanceCorrection, AttendanceCorrectionController, PermissionRequestController, ResolvesAttendanceEmployee, AttendanceCorrectionController, AttendanceCorrectionRequest

### Community 18 - "Community 18"
Cohesion: 0.13
Nodes (19): {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+11 more)

### Community 19 - "Community 19"
Cohesion: 0.14
Nodes (5): SubmitLeaveRequest, LeaveRequest, {closure#3}(), {closure#2}(), LeaveRequestRequest

### Community 20 - "Community 20"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 21 - "Community 21"
Cohesion: 0.09
Nodes (3): {closure#1}(), {closure#1}(), {closure#1}()

### Community 22 - "Community 22"
Cohesion: 0.18
Nodes (9): {closure#1}(), {closure#10}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}() (+1 more)

### Community 23 - "Community 23"
Cohesion: 0.17
Nodes (8): SaveOrgUnit, OrgUnit, {closure#1}(), {closure#2}(), {closure#3}(), OrgUnitController, OrgUnitController, OrgUnitRequest

### Community 24 - "Community 24"
Cohesion: 0.15
Nodes (16): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#10}(), {closure#11}() (+8 more)

### Community 25 - "Community 25"
Cohesion: 0.09
Nodes (5): LeaveTypeSeeder, {closure#5}(), {closure#1}(), {closure#2}(), {closure#5}()

### Community 26 - "Community 26"
Cohesion: 0.13
Nodes (3): AttendanceMasterController, WorkLocationRequest, WorkLocationResource

### Community 27 - "Community 27"
Cohesion: 0.15
Nodes (4): WorkSchedule, WorkSchedulePolicy, WorkScheduleRequest, WorkScheduleResource

### Community 28 - "Community 28"
Cohesion: 0.14
Nodes (8): Position, {closure#4}(), {closure#5}(), {closure#6}(), {closure#9}(), {closure#1}(), DemoOrganizationSeeder, {closure#1}()

### Community 29 - "Community 29"
Cohesion: 0.12
Nodes (6): {closure#11}(), {closure#2}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 30 - "Community 30"
Cohesion: 0.18
Nodes (3): WorkdayCalendar, LeaveBalance, LeaveBalanceService

### Community 31 - "Community 31"
Cohesion: 0.13
Nodes (11): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#14}(), {closure#2}(), {closure#3}() (+3 more)

### Community 32 - "Community 32"
Cohesion: 0.16
Nodes (4): LeaveType, LeaveTypePolicy, LeaveTypeController, LeaveTypeRequest

### Community 33 - "Community 33"
Cohesion: 0.10
Nodes (11): {closure#1}(), {closure#1}(), {closure#1}(), attendanceTeam(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}() (+3 more)

### Community 34 - "Community 34"
Cohesion: 0.10
Nodes (4): {closure#10}(), {closure#13}(), {closure#17}(), {closure#2}()

### Community 35 - "Community 35"
Cohesion: 0.11
Nodes (9): ApprovalStatus, APPROVED, CANCEL_PENDING, CANCELLED, PENDING, REJECTED, RETURNED, {closure#10}() (+1 more)

### Community 36 - "Community 36"
Cohesion: 0.11
Nodes (3): {closure#1}(), EmployeeSalary, {closure#1}()

### Community 37 - "Community 37"
Cohesion: 0.18
Nodes (3): SaveDelegation, ApprovalDelegationController, ApprovalDelegationController

### Community 38 - "Community 38"
Cohesion: 0.12
Nodes (9): Approvable, ApprovalRequestType, ATTENDANCE_CORRECTION, BUSINESS_TRIP, LEAVE, MPP, OVERTIME, PERMISSION (+1 more)

### Community 40 - "Community 40"
Cohesion: 0.18
Nodes (4): AttemptLogin, AuthController, AuthController, UserResource

### Community 41 - "Community 41"
Cohesion: 0.23
Nodes (11): {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+3 more)

### Community 42 - "Community 42"
Cohesion: 0.23
Nodes (4): ImportEmployees, EmployeeImportController, {closure#1}(), ImportEmployeesRequest

### Community 43 - "Community 43"
Cohesion: 0.26
Nodes (4): SavePosition, PositionController, PositionController, PositionRequest

### Community 44 - "Community 44"
Cohesion: 0.22
Nodes (4): LeaveController, HandlesLeaveRequests, LeaveController, LeaveRequestResource

### Community 46 - "Community 46"
Cohesion: 0.13
Nodes (13): DomainError, {closure#12}(), {closure#18}(), {closure#21}(), {closure#22}(), {closure#31}(), {closure#33}(), {closure#6}() (+5 more)

### Community 48 - "Community 48"
Cohesion: 0.13
Nodes (11): {closure#1}(), CorrectionStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED (+3 more)

### Community 49 - "Community 49"
Cohesion: 0.13
Nodes (8): {closure#2}(), Gender, FEMALE, MALE, AssignmentType, DEFINITIF, PJS, PLT

### Community 52 - "Community 52"
Cohesion: 0.19
Nodes (3): ValidCondition, ApprovalFlowRequest, {closure#1}()

### Community 53 - "Community 53"
Cohesion: 0.14
Nodes (10): AttendanceStatus, ALPHA, CUTI, DINAS, HADIR, IZIN, LIBUR, PULANG_CEPAT (+2 more)

### Community 54 - "Community 54"
Cohesion: 0.18
Nodes (6): SubmitPermissionRequest, PermissionType, OFFICIAL, PERSONAL, TEMPORARY_LEAVE, PermissionRequestRequest

### Community 57 - "Community 57"
Cohesion: 0.27
Nodes (3): ApprovalService, {closure#1}(), CancelRequest

### Community 58 - "Community 58"
Cohesion: 0.15
Nodes (9): {closure#1}(), LeaveRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED (+1 more)

### Community 61 - "Community 61"
Cohesion: 0.17
Nodes (6): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 62 - "Community 62"
Cohesion: 0.15
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}()

### Community 65 - "Community 65"
Cohesion: 0.17
Nodes (9): EducationLevel, DIPLOMA, S1, SD, SMA, SMP, FamilyRelation, CHILD (+1 more)

### Community 66 - "Community 66"
Cohesion: 0.26
Nodes (3): EnsureActiveUser, SecurityHeaders, {closure#1}()

### Community 67 - "Community 67"
Cohesion: 0.20
Nodes (5): {closure#1}(), CreateActivityLogTable, AddBatchUuidColumnToActivityLogTable, {closure#1}(), {closure#2}()

### Community 68 - "Community 68"
Cohesion: 0.24
Nodes (3): {closure#1}(), ApprovalFlow, ApprovalFlowPolicy

### Community 69 - "Community 69"
Cohesion: 0.33
Nodes (3): ListEmployees, {closure#2}(), ListEmployeesRequest

### Community 70 - "Community 70"
Cohesion: 0.20
Nodes (4): ApprovalFlowSeeder, {closure#1}(), {closure#2}(), {closure#8}()

### Community 72 - "Community 72"
Cohesion: 0.20
Nodes (9): PtkpStatus, K0, K1, K2, K3, TK0, TK1, TK2 (+1 more)

### Community 76 - "Community 76"
Cohesion: 0.20
Nodes (3): {closure#1}(), {closure#7}(), {closure#9}()

### Community 82 - "Community 82"
Cohesion: 0.22
Nodes (8): PermissionRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED, RETURNED

### Community 84 - "Community 84"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#3}(), {closure#7}()

### Community 86 - "Community 86"
Cohesion: 0.25
Nodes (5): ApproverType, DIRECT_SUPERIOR, ROLE, SUPERIOR_AT_LEVEL, USER

### Community 89 - "Community 89"
Cohesion: 0.25
Nodes (6): BodLevel, BOD, BOD_1, BOD_2, BOD_3, BOD_4

### Community 92 - "Community 92"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 95 - "Community 95"
Cohesion: 0.29
Nodes (4): HolidayType, COLLECTIVE_LEAVE, COMPANY, NATIONAL

### Community 99 - "Community 99"
Cohesion: 0.33
Nodes (4): EmployeeStatus, ACTIVE, INACTIVE, TERMINATED

### Community 100 - "Community 100"
Cohesion: 0.33
Nodes (5): EmploymentType, CONTRACT, INTERN, OUTSOURCE, PERMANENT

### Community 103 - "Community 103"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 104 - "Community 104"
Cohesion: 0.33
Nodes (3): AddEventColumnToActivityLogTable, {closure#1}(), {closure#2}()

### Community 105 - "Community 105"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 106 - "Community 106"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 107 - "Community 107"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **98 isolated node(s):** `SUBMIT`, `APPROVE`, `REJECT`, `RETURN`, `RESUBMIT` (+93 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 650 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **50 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `Community 7` to `Community 0`, `Community 2`, `Community 4`, `Community 5`, `Community 6`, `Community 10`, `Community 12`, `Community 13`, `Community 15`, `Community 16`, `Community 17`, `Community 18`, `Community 19`, `Community 22`, `Community 23`, `Community 26`, `Community 27`, `Community 28`, `Community 29`, `Community 32`, `Community 36`, `Community 37`, `Community 40`, `Community 42`, `Community 43`, `Community 44`, `Community 45`, `Community 48`, `Community 49`, `Community 52`, `Community 54`, `Community 56`, `Community 57`, `Community 58`, `Community 60`, `Community 61`, `Community 64`, `Community 68`, `Community 69`, `Community 71`, `Community 73`, `Community 74`, `Community 79`, `Community 80`, `Community 81`, `Community 83`, `Community 84`, `Community 85`, `Community 87`, `Community 88`, `Community 91`, `Community 94`, `Community 98`, `Community 101`, `Community 102`, `Community 108`?**
  _High betweenness centrality (0.214) - this node is a cross-community bridge._
- **Are the 67 inferred relationships involving `userWithRole()` (e.g. with `{closure#12}()` and `{closure#2}()`) actually correct?**
  _`userWithRole()` has 67 INFERRED edges - model-reasoned connections that need verification._
- **What connects `SUBMIT`, `APPROVE`, `REJECT` to the rest of the system?**
  _98 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.05664568678267309 - nodes in this community are weakly interconnected._
- **Why does `Employee` connect `Community 13` to `Community 0`, `Community 1`, `Community 2`, `Community 3`, `Community 4`, `Community 6`, `Community 7`, `Community 8`, `Community 11`, `Community 12`, `Community 14`, `Community 15`, `Community 16`, `Community 17`, `Community 18`, `Community 19`, `Community 21`, `Community 22`, `Community 28`, `Community 29`, `Community 30`, `Community 31`, `Community 36`, `Community 38`, `Community 39`, `Community 41`, `Community 44`, `Community 48`, `Community 49`, `Community 51`, `Community 53`, `Community 54`, `Community 58`, `Community 59`, `Community 60`, `Community 62`, `Community 66`, `Community 73`, `Community 74`, `Community 83`, `Community 93`, `Community 97`, `Community 102`, `Community 108`?**
  _High betweenness centrality (0.172) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.06384180790960452 - nodes in this community are weakly interconnected._
- **Why does `userWithRole()` connect `Community 18` to `Community 7`, `Community 8`, `Community 10`, `Community 11`, `Community 12`, `Community 21`, `Community 25`, `Community 28`, `Community 31`, `Community 33`, `Community 35`, `Community 36`, `Community 41`, `Community 47`, `Community 55`, `Community 63`, `Community 70`, `Community 76`, `Community 84`, `Community 93`, `Community 94`, `Community 97`, `Community 98`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._