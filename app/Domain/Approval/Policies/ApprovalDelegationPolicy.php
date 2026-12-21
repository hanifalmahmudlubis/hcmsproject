<?php

declare(strict_types=1);

namespace App\Domain\Approval\Policies;

/**
 * Kerangka Tahap 1 — default deny: method yang tidak didefinisikan = ditolak.
 * Aturan kepemilikan/approver diisi saat modul diimplementasikan (docs/04 §6, docs/09).
 */
class ApprovalDelegationPolicy {}
