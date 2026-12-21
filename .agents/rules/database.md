# Rule: Database (PostgreSQL / Supabase)

## Migration
- Semua perubahan skema via migration Laravel. Jangan ubah skema dari dashboard Supabase.
- RLS diaktifkan **otomatis** untuk semua tabel `public` setelah `migrate` (listener `App\Support\Database\EnableRowLevelSecurity`). Jangan mematikan listener ini; test `DatabaseSecurityTest` (TC-SEC-02) wajib tetap hijau.
- Uang `bigInteger`; persen `decimal(7,4)`; timestamp `timestampTz`; tanggal bisnis `date`.
- Status: `string` + CHECK constraint (bukan Postgres ENUM).
- FK selalu ber-index; definisikan `onDelete` secara sadar (umumnya `restrict` untuk transaksi).
- Unique constraint untuk invariant bisnis (mis. `attendances(employee_id,date)`, `payroll_items(run_id,employee_id)`) — jangan hanya cek di PHP.
- Tabel besar: index `CONCURRENTLY` (migration `$withinTransaction = false`), pola expand → backfill → contract.
- `down()` harus aman atau tulis komentar kenapa tidak reversible.
- Migration yang sudah di-merge ke main tidak diedit; buat migration baru.

## Query
- Eloquent / query builder dengan binding. DILARANG interpolasi input ke `DB::raw`, `whereRaw`, `orderByRaw`.
- Kolom sort/filter dari user divalidasi terhadap allowlist.
- Cegah N+1: `with()` eager loading; aktifkan `Model::preventLazyLoading()` di non-production.
- Pagination wajib untuk list (maks 100).
- Operasi saldo/approval/payroll: `DB::transaction()` + `lockForUpdate()`.

## Data sensitif
- NIK KTP, NPWP, rekening: cast `encrypted`; kolom `_hash` (HMAC) bila perlu pencarian exact.
- Jangan pernah select data sensitif ke log.

## Koneksi Supabase
- `sslmode=require`. Session pooler/direct untuk server persisten. Jika transaction pooler (6543): `PDO::ATTR_EMULATE_PREPARES => true`.
- Jangan menjalankan perintah apa pun ke DB production dari agent.
