# Rule: Approval

- Gunakan `ApprovalService::start()` saat submit dan `ApprovalService::act()` untuk aksi. Jangan mengubah `status` pengajuan langsung dari modul.
- Model pengajuan implement `Approvable` (`requester`, `approvalContext`, `onApproved`, `onRejected`, `onCancelled`). Efek samping (potong saldo, tandai absensi) HANYA di hook tersebut.
- `act()` dalam transaksi + `lockForUpdate()` pada `approval_requests`. Aksi ganda → 409.
- Yang boleh bertindak: `current_approver_id`, delegatee aktif, atau pemegang `current_role`. Dicek di Policy.
- Pemohon tidak boleh approve diri sendiri; approver = pemohon → naik level.
- Reject/return wajib catatan.
- `approval_actions` append-only — tidak ada update/delete.
- Flow default diatur lewat seeder/konfigurasi, bukan if-else di kode.
