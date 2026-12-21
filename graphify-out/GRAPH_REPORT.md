# Graph Report - hcmsproject  (2026-12-21)

## Corpus Check
- Corpus is ~19,000 words - fits in a single context window. You may not need a graph.

## Summary
- 277 nodes · 467 edges · 11 communities
- Extraction: 76% EXTRACTED · 24% INFERRED · 0% AMBIGUOUS · INFERRED: 111 edges (avg confidence: 0.89)
- Token cost: 260,759 input · 0 output

## Community Hubs (Navigation)
- Domain Services & Roadmap
- API Conventions
- System Architecture & Jobs
- Database Schema
- Approval & Architecture Rules
- Attendance Rules
- Payroll Rules & Assumptions
- API Endpoints
- White-label & UI/UX
- DB & Frontend Rules
- Security & RBAC

## God Nodes (most connected - your core abstractions)
1. `Modules M1-M16 with priorities P0/P1/P2` - 17 edges
2. `ApprovalService (start/act)` - 8 edges
3. `Service/Action Layer (single source of business logic)` - 8 edges
4. `Background jobs & scheduler` - 7 edges
5. `Stage 1 Skeleton of all features` - 7 edges
6. `Stage 5 Leave & Permission` - 7 edges
7. `Stage 8 Payroll output & API (MVP)` - 7 edges
8. `Stage 13 Hardening & release` - 7 edges
9. `approval_flows / flow_steps / requests / actions / delegations tables` - 6 edges
10. `RLS enabled without policy (deny-all)` - 6 edges

## Surprising Connections (you probably didn't know these)
- `act() in DB transaction with SELECT FOR UPDATE; duplicate -> 409` --semantically_similar_to--> `DB::transaction + lockForUpdate for balance/approval/payroll`  [INFERRED] [semantically similar]
  docs/04-APPROVAL-WORKFLOW.md → .agents/rules/database.md
- `FR-APV Approval Engine` --semantically_similar_to--> `Requester cannot approve own request; escalate level`  [INFERRED] [semantically similar]
  docs/02-FUNCTIONAL-REQUIREMENTS.md → .agents/rules/approval.md
- `Payslip PDF in private bucket via signed URL` --semantically_similar_to--> `Private Supabase upload + signed URL <=5 min`  [INFERRED] [semantically similar]
  docs/05-PAYROLL-CALCULATION.md → .agents/rules/security.md
- `Rule: Payroll` --references--> `Take home pay (THP>=0 else flag)`  [INFERRED]
  .agents/rules/payroll.md → docs/05-PAYROLL-CALCULATION.md
- `Domain modules app/Domain/<Modul>` --implements--> `ADR-0001 Modular monolith Laravel (web+API share Service layer)`  [INFERRED]
  .agents/rules/architecture.md → docs/adr/0001-modular-monolith.md

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Approval request flow (submit -> resolve approver -> act -> hook)** — docs_04_approval_workflow_leaveservice, docs_04_approval_workflow_approvalservice, docs_04_approval_workflow_approvable, docs_04_approval_workflow_approver_type, docs_03_organization_bod_atasanlangsung, _agents_rules_architecture_supervisorresolver, docs_04_approval_workflow_approval_tables [EXTRACTED 1.00]
- **Payroll calculation pipeline** — _agents_rules_payroll_payrollinputloader, _agents_rules_payroll_payrollcomponentcalculator, docs_05_payroll_calculation_calculation_order, docs_05_payroll_calculation_calculation_snapshot, _agents_rules_payroll_effective_dated_rates, docs_05_payroll_calculation_payroll_run_lifecycle, docs_05_payroll_calculation_pph21_ter, docs_05_payroll_calculation_take_home_pay [INFERRED 0.85]
- **Data protection controls (RLS, encryption, policy scope, private storage)** — _agents_rules_database_row_level_security, _agents_rules_database_encrypted_sensitive, _agents_rules_security_policy_scope, _agents_rules_security_private_upload_signed_url, _agents_rules_security_uu_pdp, docs_adr_0002_auth_laravel_adr [INFERRED 0.75]
- **IDOR/BOLA defense in depth** — docs_07_database_design_public_id_uuid, docs_08_api_spec_404_for_unauthorized, docs_09_security_rbac_employeescope_visibleto, docs_12_testing_qa_tc_sec, docs_09_security_rbac_owasp_checklist [INFERRED 0.85]
- **MVP stage chain (Stages 0-8)** — docs_17_implementation_stages_stage_0, docs_17_implementation_stages_stage_1, docs_17_implementation_stages_stage_2, docs_17_implementation_stages_stage_3, docs_17_implementation_stages_stage_4, docs_17_implementation_stages_stage_5, docs_17_implementation_stages_stage_6, docs_17_implementation_stages_stage_7, docs_17_implementation_stages_stage_8 [EXTRACTED 1.00]
- **White-label configuration** — docs_06_architecture_white_label, docs_07_database_design_company_settings, docs_16_design_system_white_label_color_tokens, docs_06_architecture_adr_0004 [INFERRED 0.85]

## Communities (11 total, 0 thin omitted)

### Community 0 - "Domain Services & Roadmap"
Cohesion: 0.08
Nodes (39): Approvable contract, ApprovalService, app/Domain modular folder structure, Payroll Calculators (BasicSalary, Bpjs, Pph21Ter...), Attendance endpoints, EmployeeScope::visibleTo (row-level data scope), 2FA TOTP for HR/payroll/super_admin, 11 Roadmap & Sprint Plan (+31 more)

### Community 1 - "API Conventions"
Cohesion: 0.07
Nodes (33): REST /api/v1 (Sanctum, throttle), Rule: API v1, Single error format {error:{code,message,details}}, Idempotency-Key header for transactional POST, public_id UUID (no integer id exposure), CompanySettings service / config(hcms.*), Domain modules app/Domain/<Modul>, Thin controllers (FormRequest -> Action/Service -> Resource) (+25 more)

### Community 2 - "System Architecture & Jobs"
Cohesion: 0.10
Nodes (21): 06 System Architecture, ADR-0001 Single logic layer, AttendanceService, Background jobs & scheduler, CalculatePayrollRun job, Check-in request flow, Supabase Session/Transaction Pooler config, EscalateApprovals job (+13 more)

### Community 3 - "Database Schema"
Cohesion: 0.10
Nodes (24): 07 Database Design, annual_allowance_payments (T_DIK guard), approval_actions (append-only), approval_requests table, attendances table UNIQUE(employee_id,date), employee_assignments (DEFINITIF/PLT/PJS), employees table, Core ERD (+16 more)

### Community 4 - "Approval & Architecture Rules"
Cohesion: 0.14
Nodes (23): approval_actions append-only, Rule: Approval, Default flows via seeder/config, not if-else, Requester cannot approve own request; escalate level, Action = one use case, called from Web/API/Livewire/Job, Rule: Architecture, SupervisorResolver, FR-APV Approval Engine (+15 more)

### Community 5 - "Attendance Rules"
Cohesion: 0.13
Nodes (24): attendances UNIQUE(employee_id,date); ALREADY_CHECKED_IN 409, Rule: Attendance, Geofence haversine (Support/Geo), Server time (UTC) for attendance, ignore device time, WorkdayCalendar, Mandatory rules (ALWAYS list), Audit log for sensitive actions, Modules M1-M16 with priorities P0/P1/P2 (+16 more)

### Community 6 - "Payroll Rules & Assumptions"
Cohesion: 0.16
Nodes (20): Money as bigInteger rupiah, Rule: Payroll, Rates/limits in tables with effective_from (no hardcoded regulation), PayrollComponentCalculator, PayrollInputLoader, TODO(verify) for uncertain regulation, Assumptions A1-A8, FR-PAY Payroll (+12 more)

### Community 7 - "API Endpoints"
Cohesion: 0.10
Nodes (15): 08 REST API Specification v1, Approval inbox endpoints, Auth endpoints (/auth/login, /me, /integration-tokens), Standard error response format, Idempotency-Key header, Payroll endpoints, Public jobs/apply endpoints, API rate limits (+7 more)

### Community 8 - "White-label & UI/UX"
Cohesion: 0.12
Nodes (17): ADR-0004 Single-tenant per deployment, White-label (config/hcms.php + company_settings), company_settings table, 10 UI/UX Sitemap & Wireframe, Accessibility requirements, Dashboard per role, Notifications (in-app + email), Approval inbox wireframe (+9 more)

### Community 9 - "DB & Frontend Rules"
Cohesion: 0.16
Nodes (15): Rule: Database (PostgreSQL/Supabase), Encrypted NIK/NPWP/bank + HMAC _hash, Migration rules (expand-backfill-contract, no edit merged), ENABLE ROW LEVEL SECURITY on every table, DB::transaction + lockForUpdate for balance/approval/payroll, Design system x-ui.* components, Rule: Frontend (Blade+Livewire+Tailwind), Loading / empty / error states (+7 more)

### Community 10 - "Security & RBAC"
Cohesion: 0.15
Nodes (11): ADR-0002 Laravel auth instead of Supabase Auth, 09 Security, RBAC & Data Privacy, Audit log, Default roles (employee, manager, hr_admin, payroll_*, super_admin...), OWASP checklist, Permission naming modul.aksi, UU 27/2022 PDP privacy controls, Sitemap (+3 more)

## Knowledge Gaps
- **66 isolated node(s):** `Hard rules (NEVER list)`, `Mandatory agent workflow (understand, plan, small change, test, verify, report)`, `Stop and report when code and docs conflict`, `Plan mode for >3 files, migrations, payroll, approval engine`, `Model & effort recommendation at end of reply` (+61 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 79 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `AGENTS.md agent instructions` connect `API Conventions` to `Approval & Architecture Rules`, `Attendance Rules`, `Payroll Rules & Assumptions`, `DB & Frontend Rules`?**
  _High betweenness centrality (0.114) - this node is a cross-community bridge._
- **Are the 16 inferred relationships involving `Modules M1-M16 with priorities P0/P1/P2` (e.g. with `FR-ANN Announcement` and `FR-API Public API`) actually correct?**
  _`Modules M1-M16 with priorities P0/P1/P2` has 16 INFERRED edges - model-reasoned connections that need verification._
- **What connects `Hard rules (NEVER list)`, `Mandatory agent workflow (understand, plan, small change, test, verify, report)`, `Stop and report when code and docs conflict` to the rest of the system?**
  _66 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Domain Services & Roadmap` be split into smaller, more focused modules?**
  _Cohesion score 0.07641196013289037 - nodes in this community are weakly interconnected._
- **Why does `07 Database Design` connect `Database Schema` to `Domain Services & Roadmap`, `System Architecture & Jobs`, `API Endpoints`, `White-label & UI/UX`, `Security & RBAC`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Should `API Conventions` be split into smaller, more focused modules?**
  _Cohesion score 0.07112375533428165 - nodes in this community are weakly interconnected._
- **Why does `Stage 1 Skeleton of all features` connect `Domain Services & Roadmap` to `Database Schema`, `API Endpoints`, `White-label & UI/UX`?**
  _High betweenness centrality (0.077) - this node is a cross-community bridge._