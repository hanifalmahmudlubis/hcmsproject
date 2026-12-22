<?php

/*
|--------------------------------------------------------------------------
| HCMS — konfigurasi white-label & registry fitur
|--------------------------------------------------------------------------
| Nilai perusahaan di sini hanya DEFAULT. Nilai aktif dibaca lewat
| App\Support\CompanySettings (tabel company_settings menimpa config ini).
| Jangan menulis nama perusahaan klien nyata di file ini.
*/

return [

    'company' => [
        'name' => env('HCMS_COMPANY_NAME', 'PT Contoh Aero Nusantara'),
        'short_name' => env('HCMS_COMPANY_SHORT_NAME', 'HCMS'),
        'address' => env('HCMS_COMPANY_ADDRESS', ''),
        'npwp' => env('HCMS_COMPANY_NPWP', ''),
        'logo_path' => env('HCMS_COMPANY_LOGO', null),
        // Hex tanpa '#'. Harus lulus kontras AA dengan teks putih (lihat docs/16).
        'primary_color' => env('HCMS_PRIMARY_COLOR', '2F5D8C'),
    ],

    // Semua timestamp disimpan UTC (APP_TIMEZONE=UTC); ini zona tampilan default.
    'display_timezone' => env('HCMS_DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    'attendance' => [
        // Akurasi GPS (meter) di atas ini → LOW_ACCURACY (AC FR-ATT-02: ≤ 50 m dianggap valid).
        'max_accuracy_m' => (int) env('HCMS_ATT_MAX_ACCURACY_M', 50),
        // FR-ATT-03: true = check-in di luar area ditolak; false = diizinkan dengan alasan wajib.
        'block_outside_area' => (bool) env('HCMS_ATT_BLOCK_OUTSIDE', false),
        // FR-ATT-04: foto selfie wajib saat absen.
        'photo_required' => (bool) env('HCMS_ATT_PHOTO_REQUIRED', true),
        // Disk PRIVATE untuk foto (produksi: disk S3 Supabase private bucket). Jangan pakai disk 'public'.
        'photo_disk' => env('HCMS_ATT_PHOTO_DISK', 'local'),
        // Check-out boleh menutup check-in terbuka maksimal sekian jam (shift malam lintas tanggal).
        'max_shift_hours' => 20,
    ],

    'leave' => [
        // FR-LV-03: hak cuti tahunan muncul setelah masa kerja sekian bulan (UU Ketenagakerjaan: 12). TODO(verify) kebijakan perusahaan.
        'annual_eligibility_months' => (int) env('HCMS_LEAVE_ELIGIBILITY_MONTHS', 12),
        // Sisa cuti tahunan yang boleh dibawa ke tahun berikutnya (0 = hangus). TODO(verify) kebijakan perusahaan.
        'carry_over_max_days' => (int) env('HCMS_LEAVE_CARRY_OVER_MAX', 0),
        // Carry-over hangus setelah tanggal ini di tahun berjalan (MM-DD).
        'carry_over_expires' => env('HCMS_LEAVE_CARRY_OVER_EXPIRES', '06-30'),
    ],

    'overtime' => [
        // FR-OT-04: batas lembur (PP 35/2021: 4 jam/hari, 18 jam/minggu). TODO(verify) dengan HR legal.
        'max_daily_minutes' => (int) env('HCMS_OT_MAX_DAILY_MIN', 240),
        'max_weekly_minutes' => (int) env('HCMS_OT_MAX_WEEKLY_MIN', 1080),
    ],

    'approval' => [
        // FR-APV-06: SLA default per step bila approval_flow_steps.sla_hours kosong. 16 jam = 2 hari kerja × 8 jam. TODO(verify) dengan HR.
        'default_sla_hours' => (int) env('HCMS_APPROVAL_SLA_HOURS', 16),
    ],

    'recruitment' => [
        // FR-REC-05: anonimisasi kandidat setelah semua lamarannya selesai/ditutup sekian hari. TODO(verify) UU PDP / legal.
        'retention_days' => (int) env('HCMS_REC_RETENTION_DAYS', 365),
        // Anti-bot tanpa captcha pihak ketiga: form harus diisi minimal sekian detik dan token berumur maks sekian menit.
        'min_fill_seconds' => (int) env('HCMS_REC_MIN_FILL_SECONDS', 3),
        'max_form_age_minutes' => 180,
        // Checklist onboarding default: [judul, due_date = join_date + sekian hari].
        'onboarding_tasks' => [
            ['Lengkapi berkas administrasi karyawan', 3],
            ['Serah terima perangkat kerja & akun', 1],
            ['Orientasi perusahaan & kebijakan', 7],
            ['Perkenalan dengan tim & atasan langsung', 7],
            ['Daftarkan BPJS Kesehatan & Ketenagakerjaan', 14],
        ],
    ],

    'training' => [
        // FR-TRN-04: pengingat sertifikasi kedaluwarsa H-sekian.
        'expiry_reminder_days' => [60, 30],
    ],

    'payroll' => [
        // Cut-off data absen/lembur: tanggal mulai (bulan lalu) s/d tanggal akhir (bulan ini).
        'cutoff_start_day' => 21,
        'cutoff_end_day' => 20,
    ],

    'documents' => [
        // FR-DOC-02/05: disk PRIVATE (produksi: bucket S3 private), maks 5 MB (di FormRequest).
        'disk' => env('HCMS_DOCUMENTS_DISK', 'local'),
        // FR-DOC-03: kategori yang boleh dibaca atasan (document.view) atas bawahannya.
        'supervisor_categories' => ['CONTRACT', 'SK', 'CERTIFICATE'],
        // FR-DOC-04: pengingat kedaluwarsa pada H-n.
        'remind_days' => [30, 7],
    ],

    'system' => [
        // Masa berlaku default token integrasi (hari, 1–365). docs/09 §4: "integration sesuai setting".
        'integration_token_days' => (int) env('HCMS_INTEGRATION_TOKEN_DAYS', 90),
    ],

    'security' => [
        // docs/09 §4: role yang wajib 2FA. enforce=false hanya untuk suite test lama (actingAs).
        'two_factor_roles' => ['super_admin', 'hr_admin', 'payroll_officer', 'payroll_approver'],
        'enforce_two_factor' => (bool) env('HCMS_ENFORCE_TWO_FACTOR', true),
    ],

    /*
    | Registry status fitur — lihat docs/17-IMPLEMENTATION-STAGES.md.
    | status: skeleton | in_progress | done
    */
    'features' => [
        'employee' => ['label' => 'Karyawan', 'status' => 'done', 'stage' => 2],
        'organization' => ['label' => 'Organisasi', 'status' => 'done', 'stage' => 2],
        'approval' => ['label' => 'Persetujuan', 'status' => 'done', 'stage' => 3],
        'attendance' => ['label' => 'Absensi', 'status' => 'done', 'stage' => 4],
        'leave' => ['label' => 'Cuti', 'status' => 'done', 'stage' => 5],
        'permission' => ['label' => 'Izin', 'status' => 'done', 'stage' => 5],
        'overtime' => ['label' => 'Lembur', 'status' => 'done', 'stage' => 6],
        'payroll' => ['label' => 'Payroll', 'status' => 'done', 'stage' => 7],
        'business_trip' => ['label' => 'Perjalanan Dinas', 'status' => 'done', 'stage' => 9],
        'performance' => ['label' => 'Kinerja', 'status' => 'done', 'stage' => 10],
        'document' => ['label' => 'Dokumen', 'status' => 'done', 'stage' => 11],
        'announcement' => ['label' => 'Pengumuman', 'status' => 'done', 'stage' => 11],
        'recruitment' => ['label' => 'Rekrutmen', 'status' => 'done', 'stage' => 12],
        'training' => ['label' => 'Pelatihan', 'status' => 'done', 'stage' => 12],
        'system' => ['label' => 'Pengaturan Sistem', 'status' => 'done', 'stage' => 13],
    ],

    /*
    | Menu sidebar (desktop) — item hanya tampil jika route-nya terdaftar
    | DAN user punya permission (jika 'can' diisi). Sumber: docs/10 sitemap.
    | 'group' = judul kelompok di sidebar.
    | 'any' = tampil jika user punya salah satu permission.
    */
    'menu' => [
        ['label' => 'Beranda', 'route' => 'dashboard', 'icon' => 'home'],
        ['group' => 'Layanan Karyawan', 'label' => 'Absensi', 'icon' => 'clock', 'feature' => 'attendance', 'children' => [
            ['label' => 'Check-in / Check-out', 'route' => 'attendance.check-in'],
            ['label' => 'Riwayat Kehadiran', 'route' => 'attendance.index'],
            ['label' => 'Koreksi Absen', 'route' => 'attendance-corrections.index'],
        ]],
        ['group' => 'Layanan Karyawan', 'label' => 'Pengajuan', 'icon' => 'document-plus', 'children' => [
            ['label' => 'Cuti', 'route' => 'leave-requests.index', 'feature' => 'leave'],
            ['label' => 'Izin', 'route' => 'permission-requests.index', 'feature' => 'permission'],
            ['label' => 'Lembur', 'route' => 'overtime-requests.index', 'feature' => 'overtime'],
            ['label' => 'Perjalanan Dinas', 'route' => 'business-trips.index', 'feature' => 'business_trip'],
        ]],
        ['group' => 'Layanan Karyawan', 'label' => 'Persetujuan', 'route' => 'approvals.inbox', 'icon' => 'check-badge', 'feature' => 'approval'],
        ['group' => 'Layanan Karyawan', 'label' => 'Slip Gaji', 'route' => 'payslips.index', 'icon' => 'banknotes', 'feature' => 'payroll'],
        ['group' => 'Layanan Karyawan', 'label' => 'Kinerja', 'route' => 'performance.reviews.index', 'icon' => 'chart-bar', 'feature' => 'performance'],
        ['group' => 'Layanan Karyawan', 'label' => 'Pelatihan', 'route' => 'trainings.index', 'icon' => 'academic-cap', 'feature' => 'training'],
        ['group' => 'Layanan Karyawan', 'label' => 'Dokumen Saya', 'route' => 'documents.mine', 'icon' => 'folder', 'feature' => 'document'],
        ['group' => 'Layanan Karyawan', 'label' => 'Pengumuman', 'route' => 'announcements.index', 'icon' => 'megaphone', 'feature' => 'announcement'],
        ['group' => 'Kelola', 'label' => 'Tim Saya', 'route' => 'team.index', 'icon' => 'user-group', 'can' => 'team.view'],
        ['group' => 'Kelola', 'label' => 'Admin SDM', 'icon' => 'users', 'any' => ['employee.view', 'org.manage', 'attendance.manage', 'leave.manage', 'recruitment.manage', 'training.manage', 'announcement.manage'], 'children' => [
            ['label' => 'Karyawan', 'route' => 'employees.index', 'can' => 'employee.view', 'feature' => 'employee'],
            ['label' => 'Organisasi & Jabatan', 'route' => 'org-units.index', 'can' => 'org.view', 'feature' => 'organization'],
            ['label' => 'Lokasi, Jadwal & Libur', 'route' => 'work-locations.index', 'can' => 'attendance.manage', 'feature' => 'attendance'],
            ['label' => 'Jenis & Saldo Cuti', 'route' => 'leave-types.index', 'can' => 'leave.manage', 'feature' => 'leave'],
            ['label' => 'Rekrutmen', 'route' => 'job-postings.index', 'can' => 'recruitment.manage', 'feature' => 'recruitment'],
            ['label' => 'Kelola Pelatihan', 'route' => 'trainings.manage', 'can' => 'training.manage', 'feature' => 'training'],
            ['label' => 'Kelola Pengumuman', 'route' => 'announcements.manage', 'can' => 'announcement.manage', 'feature' => 'announcement'],
        ]],
        ['group' => 'Kelola', 'label' => 'Payroll', 'icon' => 'calculator', 'can' => 'payroll.view', 'feature' => 'payroll', 'children' => [
            ['label' => 'Periode & Run', 'route' => 'payroll.runs.index', 'can' => 'payroll.view'],
            ['label' => 'Komponen & Tarif', 'route' => 'payroll.components.index', 'can' => 'payroll.configure'],
            ['label' => 'Adjustment & Pinjaman', 'route' => 'payroll.adjustments.index', 'can' => 'payroll.configure'],
            ['label' => 'Laporan & Export', 'route' => 'payroll.reports.index', 'can' => 'payroll.export'],
        ]],
        ['group' => 'Kelola', 'label' => 'Pengaturan Sistem', 'icon' => 'cog', 'any' => ['system.configure', 'approval.flow.manage', 'audit.view'], 'feature' => 'system', 'children' => [
            ['label' => 'Perusahaan', 'route' => 'settings.company', 'can' => 'system.configure'],
            ['label' => 'User & Role', 'route' => 'settings.users.index', 'can' => 'system.configure'],
            ['label' => 'Alur Approval', 'route' => 'settings.approval-flows.index', 'can' => 'approval.flow.manage'],
            ['label' => 'Token API', 'route' => 'settings.api-tokens.index', 'can' => 'system.configure'],
            ['label' => 'Audit Log', 'route' => 'settings.audit-logs.index', 'can' => 'audit.view'],
        ]],
    ],

    // Bottom navigation mobile (maks 5) — docs/16 §4.
    'mobile_nav' => [
        ['label' => 'Beranda', 'route' => 'dashboard', 'icon' => 'home'],
        ['label' => 'Absen', 'route' => 'attendance.check-in', 'icon' => 'clock'],
        ['label' => 'Ajukan', 'route' => 'leave-requests.index', 'icon' => 'document-plus'],
        ['label' => 'Inbox', 'route' => 'approvals.inbox', 'icon' => 'check-badge'],
        ['label' => 'Profil', 'route' => 'profile.show', 'icon' => 'user'],
    ],
];
