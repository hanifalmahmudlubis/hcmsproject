# Graph Report - hcmsproject  (2026-12-21)

## Corpus Check
- 205 files · ~0 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1378 nodes · 3394 edges · 76 communities (49 shown, 27 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 229 edges (avg confidence: 0.85)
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
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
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
- Community 67
- Community 68
- Community 69
- Community 70
- Community 72

## God Nodes (most connected - your core abstractions)
1. `BusinessTrip` - 62 edges
2. `PayrollRun` - 62 edges
3. `PerformanceReview` - 46 edges
4. `PayrollItem` - 42 edges
5. `OvertimeRequest` - 37 edges
6. `PayrollRunService` - 36 edges
7. `PerformanceService` - 34 edges
8. `PayrollComponent` - 31 edges
9. `PayrollPeriod` - 30 edges
10. `PerformancePeriod` - 30 edges

## Surprising Connections (you probably didn't know these)
- `{closure#4}()` --references--> `PayrollRun`  [EXTRACTED]
  tests/Feature/Payroll/PayrollPublishTest.php → app/Domain/Payroll/Models/PayrollRun.php
- `{closure#26}()` --references--> `BusinessTrip`  [EXTRACTED]
  tests/Feature/BusinessTrip/BusinessTripTest.php → app/Domain/BusinessTrip/Models/BusinessTrip.php
- `{closure#19}()` --references_constant--> `PayrollRunType`  [EXTRACTED]
  tests/Feature/Payroll/PayrollRunTest.php → app/Domain/Payroll/Enums/PayrollRunType.php
- `{closure#3}()` --references--> `PayrollRunType`  [EXTRACTED]
  tests/Feature/Payroll/PayrollRunTest.php → app/Domain/Payroll/Enums/PayrollRunType.php
- `{closure#6}()` --references--> `BusinessTrip`  [EXTRACTED]
  tests/Feature/BusinessTrip/BusinessTripTest.php → app/Domain/BusinessTrip/Models/BusinessTrip.php

## Import Cycles
- None detected.

## Communities (76 total, 27 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.07
Nodes (19): AbsenceDeduction, Adjustments, BasicSalary, Bpjs, ChildAllowance, ComponentCalculator, EducationAllowance, IncomeTax (+11 more)

### Community 1 - "Community 1"
Cohesion: 0.05
Nodes (27): {closure#1}(), UpdateCompanySettings, {closure#1}(), CompanySettingsController, CompanySettingsRequest, CompanySettings, {closure#1}(), {closure#1}() (+19 more)

### Community 2 - "Community 2"
Cohesion: 0.08
Nodes (9): GeneratePayslipPdf, CalculatePayrollRun, GeneratePayslip, PayrollItem, PayslipPublished, PayrollItemPolicy, {closure#2}(), {closure#4}() (+1 more)

### Community 3 - "Community 3"
Cohesion: 0.05
Nodes (14): {closure#14}(), {closure#15}(), {closure#16}(), {closure#17}(), {closure#18}(), {closure#21}(), {closure#29}(), {closure#32}() (+6 more)

### Community 4 - "Community 4"
Cohesion: 0.08
Nodes (8): BusinessTripCostPolicy, EmployeeLoanPolicy, PayrollAdjustmentPolicy, PayrollComponentPolicy, PayrollPeriodPolicy, PayrollRunPolicy, PayrollSettingPolicy, PerformancePeriodPolicy

### Community 5 - "Community 5"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#2}(), UpdateUserAccess, {closure#2}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+2 more)

### Community 6 - "Community 6"
Cohesion: 0.10
Nodes (11): SavePayrollComponent, PayrollComponentKind, DEDUCTION, EARNING, EMPLOYER, PayrollComponent, PayrollComponentController, PayrollComponentController (+3 more)

### Community 7 - "Community 7"
Cohesion: 0.08
Nodes (6): OvertimeRequest, OvertimeRequestPolicy, OvertimeRequestRequest, OvertimeRequestResource, {closure#1}(), {closure#2}()

### Community 8 - "Community 8"
Cohesion: 0.08
Nodes (13): PayrollComponentSeeder, PayrollSettingSeeder, {closure#2}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+5 more)

### Community 9 - "Community 9"
Cohesion: 0.11
Nodes (16): {closure#11}(), {closure#12}(), {closure#14}(), {closure#16}(), {closure#18}(), {closure#19}(), {closure#5}(), {closure#6}() (+8 more)

### Community 10 - "Community 10"
Cohesion: 0.09
Nodes (13): KpiPolarity, HIGHER_BETTER, LOWER_BETTER, PerformanceCategory, BAIK, CUKUP, ISTIMEWA, KURANG (+5 more)

### Community 11 - "Community 11"
Cohesion: 0.11
Nodes (4): BusinessTrip, BusinessTripPolicy, {closure#26}(), {closure#6}()

### Community 12 - "Community 12"
Cohesion: 0.08
Nodes (15): PayrollRunType, OFFCYCLE, REGULAR, THR, {closure#10}(), {closure#12}(), {closure#16}(), {closure#18}() (+7 more)

### Community 13 - "Community 13"
Cohesion: 0.12
Nodes (8): PayrollPeriod, {closure#10}(), {closure#12}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 14 - "Community 14"
Cohesion: 0.15
Nodes (4): BusinessTripController, BusinessTripReportController, OvertimeRequestController, PayslipController

### Community 15 - "Community 15"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), AddReviewRequest, FinalizeReviewRequest (+3 more)

### Community 16 - "Community 16"
Cohesion: 0.11
Nodes (17): {closure#4}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+9 more)

### Community 18 - "Community 18"
Cohesion: 0.14
Nodes (8): PayrollRunService, PayrollRunController, {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), PayrollRunRequest, PayrollRunResource

### Community 19 - "Community 19"
Cohesion: 0.18
Nodes (21): PayrollCalculator, calc(), child(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+13 more)

### Community 20 - "Community 20"
Cohesion: 0.13
Nodes (4): AnnualAllowancePayment, PayrollAdjustment, AnnualAllowancePaymentFactory, PayrollAdjustmentFactory

### Community 21 - "Community 21"
Cohesion: 0.13
Nodes (3): PayrollPeriodController, PayslipController, PayrollPeriodResource

### Community 23 - "Community 23"
Cohesion: 0.31
Nodes (4): PerformanceReview, PerformanceService, PerformanceReviewController, PerformanceReviewResource

### Community 24 - "Community 24"
Cohesion: 0.10
Nodes (6): {closure#2}(), {closure#1}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#9}()

### Community 25 - "Community 25"
Cohesion: 0.18
Nodes (4): CreatePayrollAdjustment, PayrollAdjustmentController, PayrollAdjustmentController, PayrollAdjustmentRequest

### Community 26 - "Community 26"
Cohesion: 0.17
Nodes (3): IntegrationTokens, IntegrationTokenController, IntegrationTokenController

### Community 27 - "Community 27"
Cohesion: 0.20
Nodes (3): AuditLogController, BusinessTripController, OvertimeRequestController

### Community 28 - "Community 28"
Cohesion: 0.11
Nodes (7): {closure#10}(), {closure#13}(), {closure#16}(), {closure#4}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 30 - "Community 30"
Cohesion: 0.18
Nodes (5): CreatePayrollSetting, PayrollSettingController, PayrollSettingController, PayrollSettingRequest, PayrollSettingResource

### Community 31 - "Community 31"
Cohesion: 0.20
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 32 - "Community 32"
Cohesion: 0.15
Nodes (5): EmployeeLoanResource, PayrollAdjustmentResource, PayslipResource, AuditLogResource, IntegrationTokenResource

### Community 34 - "Community 34"
Cohesion: 0.24
Nodes (3): PerformancePeriod, PerformancePeriodController, PerformancePeriodResource

### Community 35 - "Community 35"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 36 - "Community 36"
Cohesion: 0.24
Nodes (4): CreateEmployeeLoan, EmployeeLoanController, EmployeeLoanController, EmployeeLoanRequest

### Community 37 - "Community 37"
Cohesion: 0.16
Nodes (4): QueuePayrollCalculation, {closure#2}(), {closure#3}(), PayrollPeriodRequest

### Community 38 - "Community 38"
Cohesion: 0.14
Nodes (6): PerformanceReviewStatus, CALIBRATION, FINAL, MANAGER_ASSESSMENT, SELF_ASSESSMENT, TARGET_SETTING

### Community 39 - "Community 39"
Cohesion: 0.19
Nodes (4): BusinessTripFactory, OvertimeRequestFactory, PayrollItemFactory, PerformancePeriodFactory

### Community 40 - "Community 40"
Cohesion: 0.15
Nodes (5): BusinessTripCostCategory, ACCOMMODATION, OTHER, PER_DIEM, TRANSPORT

### Community 43 - "Community 43"
Cohesion: 0.17
Nodes (7): PayrollRunStatus, CALCULATED, DRAFT, LOCKED, PUBLISHED, REVIEWED, PayrollRunFactory

### Community 44 - "Community 44"
Cohesion: 0.17
Nodes (5): PayrollSetting, PayrollSettingFactory, {closure#2}(), {closure#3}(), {closure#6}()

### Community 45 - "Community 45"
Cohesion: 0.22
Nodes (4): AuditLogQuery, AuditLogController, AuditLogFilterRequest, {closure#8}()

### Community 47 - "Community 47"
Cohesion: 0.24
Nodes (4): {closure#5}(), {closure#1}(), SubmitBusinessTrip, BusinessTripGuard

### Community 48 - "Community 48"
Cohesion: 0.30
Nodes (3): SaveBusinessTrip, BusinessTripRequest, BusinessTripResource

### Community 49 - "Community 49"
Cohesion: 0.20
Nodes (6): TaxTerCategory, A, B, C, TaxTerRate, TaxTerRateFactory

### Community 51 - "Community 51"
Cohesion: 0.18
Nodes (4): {closure#2}(), {closure#3}(), {closure#5}(), {closure#7}()

### Community 54 - "Community 54"
Cohesion: 0.20
Nodes (9): BusinessTripStatus, APPROVED, CANCEL_PENDING, CANCELLED, COMPLETED, DRAFT, PENDING, REJECTED (+1 more)

### Community 55 - "Community 55"
Cohesion: 0.24
Nodes (5): OvertimeDayType, REST_DAY, WORKDAY, OvertimeRule, OvertimeRuleFactory

### Community 57 - "Community 57"
Cohesion: 0.22
Nodes (8): OvertimeRequestStatus, APPROVED, CANCEL_PENDING, CANCELLED, DRAFT, PENDING, REJECTED, RETURNED

### Community 62 - "Community 62"
Cohesion: 0.29
Nodes (3): KpiItem, {closure#10}(), KpiItemFactory

### Community 72 - "Community 72"
Cohesion: 0.40
Nodes (4): PerformancePeriodStatus, CLOSED, DRAFT, OPEN

## Knowledge Gaps
- **49 isolated node(s):** `PER_DIEM`, `TRANSPORT`, `ACCOMMODATION`, `OTHER`, `DRAFT` (+44 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 402 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **27 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `PayrollItem` connect `Community 2` to `Community 5`, `Community 8`, `Community 12`, `Community 13`, `Community 14`, `Community 17`, `Community 20`, `Community 21`, `Community 22`, `Community 28`, `Community 32`, `Community 33`, `Community 37`, `Community 39`, `Community 41`, `Community 42`, `Community 44`, `Community 60`, `Community 61`, `Community 69`, `Community 70`?**
  _High betweenness centrality (0.084) - this node is a cross-community bridge._
- **What connects `PER_DIEM`, `TRANSPORT`, `ACCOMMODATION` to the rest of the system?**
  _49 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.06538461538461539 - nodes in this community are weakly interconnected._
- **Why does `BusinessTrip` connect `Community 11` to `Community 3`, `Community 5`, `Community 14`, `Community 16`, `Community 22`, `Community 27`, `Community 29`, `Community 39`, `Community 40`, `Community 47`, `Community 48`, `Community 56`, `Community 60`, `Community 66`, `Community 67`, `Community 69`, `Community 71`, `Community 74`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.05357142857142857 - nodes in this community are weakly interconnected._
- **Why does `PayrollCalculation` connect `Community 0` to `Community 13`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.07751937984496124 - nodes in this community are weakly interconnected._