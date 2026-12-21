<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Peta role → permission (docs/09 §1–§2). Satu sumber untuk seeder & test.
 * Scope baris data (siapa melihat karyawan mana) TIDAK diatur di sini — itu Policy/Scope.
 */
final class Rbac
{
    public const PERMISSIONS = [
        'team.view',
        'employee.view', 'employee.create', 'employee.update', 'employee.import', 'employee.mutate',
        'org.view', 'org.manage',
        'attendance.view', 'attendance.manage', 'attendance.correct',
        'leave.view', 'leave.manage',
        'overtime.view', 'overtime.manage',
        'business_trip.view', 'business_trip.manage',
        'approval.flow.manage',
        'payroll.view', 'payroll.manage', 'payroll.configure', 'payroll.lock', 'payroll.publish', 'payroll.export',
        'performance.view', 'performance.manage',
        'recruitment.request', 'recruitment.manage',
        'training.manage',
        'document.view', 'document.manage',
        'announcement.manage',
        'audit.view',
        'system.configure',
    ];

    /** Ability token integrasi (Sanctum) yang boleh dipilih admin — docs/09 §4 "abilities minimal". */
    public const INTEGRATION_ABILITIES = ['employees.read', 'attendance.read', 'leave.read', 'payroll.read'];

    private const MANAGER = [
        'team.view', 'employee.view', 'org.view', 'attendance.view', 'leave.view',
        'overtime.view', 'business_trip.view', 'performance.view', 'document.view', 'recruitment.request',
    ];

    /**
     * @return array<string, list<string>>
     */
    public static function roles(): array
    {
        return [
            'employee' => [],
            'manager' => self::MANAGER,
            'bod' => self::MANAGER,
            'hr_admin' => [
                ...self::MANAGER,
                'employee.create', 'employee.update', 'employee.import', 'employee.mutate',
                'org.manage', 'attendance.manage', 'attendance.correct', 'leave.manage',
                'overtime.manage', 'performance.manage', 'document.manage', 'announcement.manage',
            ],
            'hr_recruiter' => ['recruitment.manage'],
            'hr_training' => ['training.manage'],
            'payroll_officer' => ['payroll.view', 'payroll.manage', 'payroll.configure', 'payroll.export'],
            'payroll_approver' => ['payroll.view', 'payroll.lock', 'payroll.publish', 'payroll.export'],
            'finance' => ['business_trip.view', 'business_trip.manage'],
            // Separation of duties: super_admin TIDAK otomatis melihat gaji (docs/09 §3).
            'super_admin' => ['system.configure', 'approval.flow.manage', 'audit.view', 'org.view'],
            // Hanya baca; dibatasi lagi oleh ability token (middleware `abilities:`) dan default-deny `token.scope`.
            'integration' => ['employee.view', 'attendance.view', 'payroll.view'],
        ];
    }
}
