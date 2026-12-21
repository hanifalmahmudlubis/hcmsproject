# Graph Report - hcmsproject  (2026-12-21)

## Corpus Check
- 124 files · ~0 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 825 nodes · 1962 edges · 37 communities (22 shown, 15 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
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
- Community 15
- Community 16
- Community 17
- Community 18
- Community 20
- Community 21
- Community 22
- Community 23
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

## God Nodes (most connected - your core abstractions)
1. `JobPosting` - 44 edges
2. `Training` - 43 edges
3. `JobRequisition` - 42 edges
4. `Document` - 34 edges
5. `JobApplication` - 34 edges
6. `TrainingParticipant` - 33 edges
7. `Announcement` - 32 edges
8. `Certification` - 24 edges
9. `TwoFactorAuth` - 17 edges
10. `TrainingController` - 17 edges

## Surprising Connections (you probably didn't know these)
- `integrationWith()` --calls--> `TEST`  [INFERRED]
  tests/Feature/System/IntegrationAbilityTest.php → app/Domain/Recruitment/Enums/ApplicationStage.php
- `{closure#4}()` --references--> `JobPosting`  [EXTRACTED]
  tests/Feature/Recruitment/RecruitmentTest.php → app/Domain/Recruitment/Models/JobPosting.php
- `{closure#5}()` --references--> `JobPosting`  [EXTRACTED]
  tests/Feature/Recruitment/RecruitmentTest.php → app/Domain/Recruitment/Models/JobPosting.php
- `{closure#2}()` --references--> `Training`  [EXTRACTED]
  tests/Feature/Training/TrainingTest.php → app/Domain/Training/Models/Training.php
- `{closure#2}()` --references--> `JobRequisition`  [EXTRACTED]
  tests/Feature/Recruitment/RecruitmentTest.php → app/Domain/Recruitment/Models/JobRequisition.php

## Import Cycles
- None detected.

## Communities (37 total, 15 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.05
Nodes (11): DocumentPolicy, {closure#1}(), Candidate, OnboardingTask, CandidatePolicy, JobPostingPolicy, JobRequisitionPolicy, OnboardingTaskPolicy (+3 more)

### Community 1 - "Community 1"
Cohesion: 0.06
Nodes (18): TwoFactorAuth, Totp, TwoFactorController, EnsureTwoFactorEnrolled, {closure#10}(), {closure#12}(), {closure#14}(), {closure#3}() (+10 more)

### Community 2 - "Community 2"
Cohesion: 0.05
Nodes (20): HireApplication, MoveApplicationStage, ApplicationStage, INTERVIEW, MEDICAL, OFFERING, SCREENING, TEST (+12 more)

### Community 3 - "Community 3"
Cohesion: 0.06
Nodes (10): SaveAnnouncement, {closure#1}(), VisibleAnnouncements, Announcement, AnnouncementPolicy, AnnouncementAudience, AnnouncementController, AnnouncementController (+2 more)

### Community 4 - "Community 4"
Cohesion: 0.09
Nodes (12): ApplyToPosting, JobPosting, ApplyFormToken, JobPostingController, {closure#1}(), PublicJobController, CareersController, JobPostingController (+4 more)

### Community 5 - "Community 5"
Cohesion: 0.05
Nodes (7): HtmlSanitizer, RemindExpiringDocuments, {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), integrationWith()

### Community 6 - "Community 6"
Cohesion: 0.11
Nodes (7): SubmitJobRequisition, JobRequisition, JobRequisitionController, JobRequisitionController, JobRequisitionRequest, JobRequisitionResource, {closure#2}()

### Community 7 - "Community 7"
Cohesion: 0.11
Nodes (8): {closure#3}(), {closure#4}(), EscalateApprovals, {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), notes()

### Community 8 - "Community 8"
Cohesion: 0.10
Nodes (9): AnnouncementFactory, AnnouncementReadFactory, CandidateFactory, JobApplicationFactory, JobPostingFactory, JobRequisitionFactory, OnboardingTaskFactory, TrainingFactory (+1 more)

### Community 9 - "Community 9"
Cohesion: 0.12
Nodes (13): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+5 more)

### Community 10 - "Community 10"
Cohesion: 0.18
Nodes (3): CertificationController, CertificationController, DocumentController

### Community 11 - "Community 11"
Cohesion: 0.19
Nodes (4): {closure#1}(), RegisterForTraining, Training, TrainingController

### Community 15 - "Community 15"
Cohesion: 0.11
Nodes (3): {closure#15}(), {closure#2}(), {closure#3}()

### Community 16 - "Community 16"
Cohesion: 0.21
Nodes (4): StoreCertification, CertificationRequest, ParticipantResultRequest, CertificationResource

### Community 17 - "Community 17"
Cohesion: 0.16
Nodes (3): Document, DocumentExpiring, DocumentFactory

### Community 22 - "Community 22"
Cohesion: 0.20
Nodes (3): Certification, CertificationExpiring, CertificationFactory

### Community 25 - "Community 25"
Cohesion: 0.25
Nodes (3): TrainingController, TrainingRequest, TrainingResource

### Community 30 - "Community 30"
Cohesion: 0.20
Nodes (9): RequisitionStatus, APPROVED, CANCEL_PENDING, CANCELLED, CLOSED, DRAFT, PENDING, REJECTED (+1 more)

### Community 31 - "Community 31"
Cohesion: 0.20
Nodes (9): ParticipantStatus, APPROVED, ATTENDED, CANCEL_PENDING, CANCELLED, COMPLETED, PENDING, REJECTED (+1 more)

### Community 33 - "Community 33"
Cohesion: 0.31
Nodes (3): UploadDocument, StoreDocumentRequest, DocumentResource

### Community 34 - "Community 34"
Cohesion: 0.22
Nodes (7): DocumentCategory, CERTIFICATE, CONTRACT, DIPLOMA, KTP, OTHER, SK

### Community 35 - "Community 35"
Cohesion: 0.50
Nodes (3): TrainingType, EXTERNAL, INTERNAL

## Knowledge Gaps
- **32 isolated node(s):** `CONTRACT`, `SK`, `CERTIFICATE`, `DIPLOMA`, `KTP` (+27 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 246 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **15 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `JobPosting` connect `Community 4` to `Community 0`, `Community 8`, `Community 12`, `Community 14`, `Community 20`, `Community 24`, `Community 27`?**
  _High betweenness centrality (0.069) - this node is a cross-community bridge._
- **What connects `CONTRACT`, `SK`, `CERTIFICATE` to the rest of the system?**
  _32 weakly-connected nodes found - possible missing edges._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.051560379918588875 - nodes in this community are weakly interconnected._
- **Why does `Document` connect `Community 17` to `Community 0`, `Community 3`, `Community 5`, `Community 10`, `Community 14`, `Community 15`, `Community 20`, `Community 23`, `Community 24`, `Community 27`, `Community 33`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.06001984126984127 - nodes in this community are weakly interconnected._
- **Why does `JobRequisition` connect `Community 6` to `Community 0`, `Community 4`, `Community 8`, `Community 10`, `Community 12`, `Community 14`, `Community 20`, `Community 36`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `Community 2` be split into smaller, more focused modules?**
  _Cohesion score 0.053939714436805924 - nodes in this community are weakly interconnected._