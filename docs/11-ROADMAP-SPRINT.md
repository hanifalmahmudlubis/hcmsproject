# 11 — Roadmap & Sprint Plan

Asumsi: **1 developer** (dibantu AI), sprint 2 minggu. Estimasi kasar, bukan komitmen — revisi setelah Sprint 1 berdasarkan velocity nyata.

## Fase 1 — MVP (P0) · ±8 sprint (~4 bulan)

| Sprint | Fokus | Deliverable (Definition of Done per item: lihat 14-CODING-CONVENTIONS) |
|---|---|---|
| S0 (1 minggu) | Fondasi | Laravel 12 project, koneksi Supabase, Pest, CI (lint+test), auth login, layout dasar, roles seeder, RLS helper + test, `company_settings` |
| S1 | Organisasi & Karyawan | org_units tree, positions + bod_level, assignments, employees CRUD + family, resolver atasan + unit test edge case, import CSV |
| S2 | Approval Engine | flows/steps/requests/actions, resolver, approve/reject/return/cancel, policy, inbox, delegasi, notifikasi in-app |
| S3 | Absensi | lokasi & geofence, jadwal, libur, check-in/out + foto ke Storage, status harian, scheduler ALPHA, rekap |
| S4 | Cuti & Izin | leave types, saldo (reserve/use), hitung hari kerja, flow Atasan→HR, izin keluar kantor, kalender tim, koreksi absen |
| S5 | Lembur + fondasi Payroll | overtime request & aktual, komponen, settings ber-effective date, periode, tabel pajak seed |
| S6 | Payroll kalkulasi | calculators (basic, T_JAB, T_ANAK, T_DIK, OT, BPJS, PPh21 TER + Desember), run state machine, snapshot, test kasus §7 payroll |
| S7 | Payroll output + API | slip PDF, publish, export Excel/bank CSV, API v1 lengkap modul P0, Scramble docs, rate limit, audit log |
| S8 | Hardening & UAT | security review, IDOR test semua endpoint, load test check-in & payroll, perbaikan, UAT paralel payroll |

**Milestone MVP:** karyawan absen, ajukan cuti/izin/lembur, atasan & HR approve, payroll bulanan + slip gaji, API v1.

## Fase 2 — P1 · ±5 sprint
| Sprint | Fokus |
|---|---|
| S9 | Business Trip (anggaran, approval by nominal, realisasi) |
| S10 | Performance/KPI → integrasi tunjangan kinerja |
| S11 | Document Management + reminder kedaluwarsa |
| S12 | Announcement, dashboard per role, laporan |
| S13 | 2FA, THR off-cycle run, eskalasi SLA, bulk approve |

## Fase 3 — P2
- Recruitment + halaman karir + onboarding
- Training & sertifikasi + matriks kompetensi
- Face recognition (setelah keputusan ADR-0005 & consent/legal)
- Webhook keluar, integrasi mesin absen
- (Opsional) PWA offline check-in queue, mobile app via API

## Risiko jadwal
| Risiko | Respon |
|---|---|
| Payroll/pajak lebih kompleks dari perkiraan | Prioritaskan S6; potong P1, bukan kualitas payroll |
| Aturan perusahaan nyata berbeda dari asumsi | Semua aturan konfigurable; validasi asumsi A1–A8 sebelum S1 |
| Scope creep | Fitur baru masuk backlog, bukan sprint berjalan |

## Backlog format (GitHub Issues)
`[MODUL] Judul` · label: `P0/P1/P2`, `type:feature|bug|chore`, `area:backend|ui|db` · isi: user story, acceptance criteria, catatan teknis, test yang dibutuhkan.
