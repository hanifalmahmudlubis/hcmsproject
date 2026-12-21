# Rule: API v1

- Route di `routes/api.php` grup `prefix('v1')`, middleware `auth:sanctum`, `throttle`.
- Input: `FormRequest` (rules + `authorize()` atau Policy di controller). Output: `JsonResource` — jangan return model/array mentah.
- ID publik = `public_id` UUID. Jangan expose `id` integer.
- Format error tunggal: `{ "error": { "code", "message", "details" } }` lewat exception handler. Kode error UPPER_SNAKE.
- Status: 201 create, 202 async, 204 delete, 403 tidak berhak, 404 di luar scope, 409 konflik state, 422 validasi.
- List: pagination + filter allowlist + sort allowlist.
- Uang integer rupiah; waktu ISO 8601 dengan offset; tanggal `YYYY-MM-DD`.
- POST transaksional dukung header `Idempotency-Key`.
- Perubahan breaking → v2. Tambah field = boleh.
- Setiap endpoint baru: feature test (sukses, 422, 403/404) + update `docs/08-API-SPEC.md` bila menambah endpoint.
