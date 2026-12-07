# ERP F-5 — Aplikasi Laravel (web/)

Aplikasi web ERP PT Anaheim Nimbus Universal, Kelompok 5 Kelas F, modul payroll dan rekap biaya.

**Catatan penting:** Autentikasi F-1 dan referensi SDM F-2 memiliki mode mock/live. Tes integrasi menggunakan HTTP fake dan bukan bukti bahwa layanan upstream aktif. Integrasi API F-4 membaca cuti berstatus APPROVED dari http://localhost:3000. F-3 (kehadiran) belum diintegrasikan.

---

## Prasyarat

| Perangkat lunak | Versi yang diuji | Catatan |
| --- | --- | --- |
| PHP | 8.4.15 (via Herd) | PHP 8.2+ diperlukan Laravel 13 |
| Composer | 2.9.2 | Untuk dependensi PHP |
| Node.js | 25.2.1 | Untuk build aset frontend |
| npm | 11.6.2 | Untuk dependensi JS |

---

## Instalasi awal (clone baru)

Semua perintah dijalankan di dalam folder `web/` kecuali disebutkan lain.

### 1. Masuk ke folder aplikasi

```bash
cd web
```

### 2. Pasang dependensi PHP sesuai lockfile

```bash
composer install
```

Gunakan `composer install` (bukan `composer update`) agar versi mengikuti `composer.lock`.

### 3. Buat file konfigurasi lokal

Jika `.env` belum ada, salin dari contoh:

```bash
copy .env.example .env
```

Pada macOS/Linux gunakan `cp .env.example .env`.

### 4. Buat kunci aplikasi (hanya untuk instalasi awal)

```bash
php artisan key:generate
```

> **Jangan jalankan `key:generate` jika `.env` sudah memuat `APP_KEY` yang terisi.** Perintah ini hanya untuk instalasi pertama atau jika `.env` masih kosong. Mengganti kunci yang sudah ada akan membatalkan semua sesi yang sedang berjalan.

### 5. Siapkan database SQLite

Aplikasi dikonfigurasi menggunakan SQLite untuk kemudahan demo lokal.

```bash
# Buat file database jika belum ada
type nul > database\database.sqlite
```

Pada macOS/Linux:

```bash
touch database/database.sqlite
```

Kemudian jalankan migrasi:

```bash
php artisan migrate
```

> **Jangan gunakan `migrate:fresh` sebagai langkah rutin.** Gunakan `migrate:fresh` hanya jika Anda ingin mereset database dari awal secara sengaja.

### 6. Pasang dependensi JavaScript sesuai lockfile

```bash
npm ci
```

Gunakan `npm ci` (bukan `npm install`) agar versi mengikuti `package-lock.json`.

---

## Menjalankan untuk pengembangan

### Server Laravel (port 8001)

Port 8001 dipakai agar tidak bertabrakan dengan mock Python di port 8000.

```bash
php artisan serve --port=8001
```

Buka browser ke: http://127.0.0.1:8001

### Server Vite (mode pengembangan, opsional)

Jika ingin hot-reload aset saat mengembangkan frontend, jalankan Vite di terminal terpisah:

```bash
npm run dev
```

Biarkan kedua terminal (`php artisan serve` dan `npm run dev`) berjalan secara bersamaan.

### Build aset untuk produksi atau verifikasi

```bash
npm run build
```

Hasil build tersimpan di `public/build/`. Diperlukan agar aset tersedia tanpa server Vite.

---

## Menjalankan pengujian Laravel

```bash
php artisan test
```

Atau secara eksplisit dengan PHPUnit:

```bash
./vendor/bin/phpunit
```

Pengujian berada di `web/tests/Feature/`. Terpisah dari pengujian Python di root.

---

## Endpoint API demo

### 1. Rekap Biaya (FTR-K05-09 / API-K05-01)

```
GET /api/payroll/v1/rekap-biaya?periodeId=<UUID>
Authorization: Bearer <token>
```

| Token demo | Peran | Akses |
| --- | --- | --- |
| `mock-manajemen` | manajemen | Diizinkan (200) |
| `mock-keuangan` | petugas_keuangan | Diizinkan (200) |
| `mock-e2` | layanan_e2 | Diizinkan (200) |
| `mock-karyawan` | karyawan | Ditolak (403) |
| `mock-tenaga-ahli` | tenaga_ahli | Ditolak (403) |
| Token lain / kosong | tidak dikenal | Tidak terotorisasi (401) |

### 2. Periode Payroll (FTR-K05-01 / UI-K05-01 / API-K05-02 s.d API-K05-05)

Halaman antarmuka: `http://127.0.0.1:8001/periode-payroll`

```
GET   /api/payroll/v1/periode              # Daftar periode (DB)
GET   /api/payroll/v1/periode/{periodeId}  # Detail periode (DB)
POST  /api/payroll/v1/periode              # Buat periode baru (Petugas/Admin Payroll)
PUT   /api/payroll/v1/periode/{periodeId}  # Perbarui periode penuh (Petugas/Admin Payroll)
PATCH /api/payroll/v1/periode/{periodeId}  # Perbarui periode parsial (Petugas/Admin Payroll)
```

| Token demo | Peran | Akses Baca (GET) | Akses Tulis (POST/PUT/PATCH) |
| --- | --- | --- | --- |
| `mock-payroll` / `mock-petugas-payroll` | petugas_payroll | Diizinkan (200) | Diizinkan (201/200) |
| `mock-admin-payroll` | admin_payroll | Diizinkan (200) | Diizinkan (201/200) |
| `mock-manajemen` | manajemen | Diizinkan (200) | Ditolak (403) |
| `mock-keuangan` | petugas_keuangan | Diizinkan (200) | Ditolak (403) |
| `mock-e2` | layanan_e2 | Diizinkan (200) | Ditolak (403) |
| `mock-karyawan` | karyawan | Ditolak (403) | Ditolak (403) |

### 3. Autentikasi F-1 dan Referensi SDM F-2

F-1 memverifikasi Bearer token melalui `GET {F1_BASE_URL}{F1_VERIFY_PATH}`. Mode `mock` hanya memakai token demo, `hybrid` mencoba token demo lebih dahulu lalu meneruskan token lain ke F-1, dan `live` selalu memverifikasi ke F-1. Identitas aktif dari F-1 memuat `akunId`, `employeeId`, `nama`, `kodePeran`, `jabatan`, dan `status`.

Role F-1 dipetakan case-insensitive: `ADMIN` menjadi `admin_payroll`; `AM`/`PETUGAS_PAYROLL` menjadi `petugas_payroll`; `CEO`/`COO`/`CTO`/`APPROVER_PAYROLL` menjadi `approver_payroll`; `PM` menjadi `pm`; `PETUGAS_KEUANGAN`/`FINANCE` menjadi `petugas_keuangan`; sedangkan `MANAJEMEN`, `LAYANAN_E2`, `KARYAWAN`, dan `TENAGA_AHLI` mempertahankan nama role yang sama.

Token demo tambahan: `mock-approver` mewakili `approver_payroll`, `mock-pm` mewakili `pm`, dan `mock-karyawan-2` mewakili akun karyawan kedua.

F-2 menyediakan referensi SDM melalui endpoint internal:

```
GET /api/payroll/v1/referensi-sdm
Authorization: Bearer <token F-5>
```

Mode `F2_SDM_MODE=mock` mengembalikan data seed dengan `source: seed_mock`. Mode `live` mengambil `GET /api/v1/referensi/sdm` dan menerima daftar di key `data` atau `items`. Kegagalan upstream menghasilkan HTTP 502/503 tanpa fallback ke data seed.

```env
F1_AUTH_MODE=mock
F1_BASE_URL=http://localhost:4100
F1_VERIFY_PATH=/api/v1/auth/me
F2_SDM_MODE=mock
F2_BASE_URL=http://localhost:8080
F2_TOKEN=
```

`F2_TOKEN` hanya digunakan di backend. Akses endpoint referensi dibatasi ke `petugas_payroll`, `admin_payroll`, dan `approver_payroll`. Integrasi upstream diuji memakai `Http::fake()`, bukan koneksi langsung ke F-1/F-2.

### 4. Integrasi Cuti F-4 (API-K05-06 / FTR-K05-01 / Pertemuan 6)

Endpoint internal backend Laravel untuk mengambil data cuti karyawan berstatus `APPROVED` dari layanan produsen F-4 (API-K04-07 `GET /api/v1/leave-status`). Parameter tanggal `from` dan `to` diambil langsung dari tanggal periode aktif yang tersimpan di database.

```
GET /api/payroll/v1/periode/{periodeId}/cuti?employeeId=<ID>
Authorization: Bearer <token>
```

| Token demo | Peran | Akses Cuti |
| --- | --- | --- |
| `mock-payroll` / `mock-petugas-payroll` | petugas_payroll | Diizinkan (200) |
| `mock-admin-payroll` | admin_payroll | Diizinkan (200) |
| `mock-manajemen` / `mock-keuangan` / `mock-e2` | non-payroll | Ditolak (403) |
| `mock-karyawan` / `mock-tenaga-ahli` | karyawan | Ditolak (403) |
| Token tidak ada / tidak valid | - | Tidak terotorisasi (401) |

#### Konfigurasi Integrasi F-4 (.env):
```env
F4_BASE_URL=http://localhost:3000
F4_TOKEN=token-uji-f5
F4_TIMEOUT=5
F4_CONNECT_TIMEOUT=3
```
Token `F4_TOKEN` hanya disimpan di sisi backend Laravel dan tidak pernah dikirim ke browser JavaScript atau dicatat di log.

#### Batasan Integrasi:
- Rentang tanggal periode dibatasi maksimal **31 hari inklusif** mengikuti kontrak F-4.
- Mode default F-1 tetap `mock`; mode `hybrid` dan `live` tersedia tetapi belum diuji ke layanan upstream langsung.
- F-4 saat ini berjalan dengan `employeeSource: seed` (data karyawan `EMP-001` merujuk seed lokal).
- Data cuti yang diambil adalah untuk informasi penyiapan periode payroll (belum dihitung otomatis sebagai potongan gaji payroll atau klaim kesiapan modul payroll secara utuh).

### 5. Komponen Gaji dan Audit (tugas Minggu 9)

```
GET /api/payroll/v1/periode/{periodeId}/komponen?employeeId=EMP-001
PUT /api/payroll/v1/periode/{periodeId}/komponen
GET /api/payroll/v1/audit
```

Komponen dan perubahan tanggal periode hanya dapat diubah oleh `petugas_payroll` atau `admin_payroll`. `gajiPokok` wajib lebih dari nol. Semua nominal menerima paling banyak dua angka desimal, dan respons penolakan tetap memakai `code`, `message`, serta `details` dengan HTTP 422. Tanggal akhir periode harus sama dengan atau setelah tanggal mulai.

Setiap perubahan tanggal periode atau nilai pada Komponen Gaji menyimpan nilai sebelum/sesudah, pelaku, peran, waktu server ber-offset zona waktu, ID peristiwa, hasil, dan `requestId`. Perubahan bisnis dan audit memakai satu transaksi. Kegagalan tulis audit membatalkan perubahan bisnis dan menghasilkan HTTP 500. PUT/PATCH identik dapat dicoba ulang dan tidak membuat audit duplikat maupun memperbarui waktu perubahan.

Audit tersimpan pada tabel `payroll_audit_logs` di database aplikasi. Hanya `admin_payroll` dapat membaca. Endpoint mengembalikan maksimal 100 peristiwa terbaru per halaman dan menyediakan `page` untuk membaca seluruh riwayat. API tidak menyediakan operasi ubah/hapus audit, dan model audit menolak perubahan/penghapusan melalui Eloquent.

| Token | Akun uji pada audit | Peran | Izin audit |
| --- | --- | --- | --- |
| `mock-payroll` / `mock-petugas-payroll` | `test-payroll-officer-001`, Akun Uji Petugas Payroll | petugas_payroll | Tidak dapat membaca |
| `mock-admin-payroll` | `test-payroll-admin-001`, Akun Uji Admin Payroll | admin_payroll | Dapat membaca |
| `mock-manajemen` | `test-management-001`, Akun Uji Manajemen | manajemen | Ditolak |
| `mock-keuangan` | `test-finance-001`, Akun Uji Keuangan | petugas_keuangan | Ditolak |
| `mock-e2` | `test-e2-service-001`, Akun Uji Layanan E-2 | layanan_e2 | Ditolak |

Identitas di atas berasal dari pemetaan token yang diproses backend dan disimpan pada event audit agar dapat ditelusuri di demo. Token serta identitas ini adalah simulasi lokal, bukan sesi pengguna atau integrasi F-1. Penggantian ke identitas autentikasi produksi perlu menunggu kontrak F-1 dan pemetaan perannya.

Contoh perubahan gaji pokok:

```http
PUT /api/payroll/v1/periode/01a1193d-2500-7c88-854b-8bf03c711dde/komponen HTTP/1.1
Authorization: Bearer mock-payroll
Content-Type: application/json
X-Request-Id: component-change-001

{
  "employeeId": "EMP-001",
  "gajiPokok": 7000000,
  "bonus": 500000,
  "bpjsKaryawan": 65000,
  "bpjsPerusahaan": 260000,
  "versiKomponen": 2,
  "komponen": []
}
```

Respons berhasil mengembalikan objek komponen dengan HTTP 200 dan header `X-Request-Id: component-change-001`. Gaji nol, negatif, kosong, atau nominal dengan lebih dari dua angka desimal ditolak tanpa mengganti data yang sebelumnya tersimpan.

Untuk membaca jejak audit:

```http
GET /api/payroll/v1/audit?page=1 HTTP/1.1
Authorization: Bearer mock-admin-payroll
```

Respons mencakup `data`, `total`, `limit`, `page`, dan `lastPage`. Setiap item memakai `eventId`, `occurredAt`, `actor` (`id`, `name`, `role`), `action`, `object` (`type`, `id`, `context`), `before`, `after`, `result`, dan `requestId`. Respons yang benar-benar mengubah data juga mengirim header `X-Request-Id`; bila klien tidak mengirim ID korelasi valid, backend membuat UUID.

### ID periode fixture demo & database

| Skenario | periodeId |
| --- | --- |
| Payroll & termin | `01a1193d-2500-7c04-854b-8bf03c711dde` |
| Periode kosong | `01a1193d-2500-7c05-854b-8bf03c711dde` |
| Termin saja | `01a1193d-2500-7c06-854b-8bf03c711dde` |

Untuk mengisi data awal ke database SQLite:
```bash
php artisan db:seed --class=PayrollPeriodSeeder
```

UUID tidak dikenal tapi format valid → 404. Format salah / kosong / duplikat → 400. Validasi input gagal → 422.

Contoh dengan `curl.exe` di PowerShell:

```powershell
curl.exe -i -H "Authorization: Bearer mock-payroll" "http://127.0.0.1:8001/api/payroll/v1/periode"
```

---

## Catatan teknis

- `totalBiaya` selalu `null` sesuai kontrak draf v0.2 (menunggu kesepakatan Q-17). UI menampilkan "Belum ditetapkan".
- Bonus sudah termasuk dalam `totalPendapatan`, tidak ditambahkan lagi.
- `totalPotongan` adalah potongan komponen karyawan di luar BPJS. `totalBpjsKaryawan` dicatat terpisah.
- Pemformatan rupiah dilakukan di frontend. Nilai JSON berupa angka tanpa pemisah ribuan.
- UUID pencarian bersifat case-insensitive (huruf besar/kecil dianggap sama).
- Periode baru yang dibuat di database otomatis terintegrasi dengan Rekap Biaya dan mengembalikan respons `adaData: false`, agregat 0, dan `totalBiaya: null` jika belum memiliki transaksi.

---

## Struktur folder utama

```
web/
├── app/
│   ├── Http/Controllers/Api/
│   │   ├── RekapBiayaController.php                    # Endpoint rekap
│   │   └── PayrollPeriodController.php                 # Endpoint periode & cuti F-4
│   ├── Models/
│   │   └── PayrollPeriod.php                           # Model Eloquent periode payroll
│   └── Services/
│       ├── RekapBiayaFixtureService.php                # Fixture demo backend
│       └── F4LeaveService.php                          # HTTP Client integrasi API cuti F-4
├── database/
│   ├── migrations/                                     # Migrasi tabel payroll_periods
│   └── seeders/PayrollPeriodSeeder.php                 # Seeder periode awal
├── resources/
│   ├── js/
│   │   ├── app.js                                      # Entrypoint JS
│   │   ├── rekap-biaya.js                              # Modul frontend rekap
│   │   └── periode-payroll.js                          # Modul frontend periode & cuti
│   └── views/
│       ├── components/layouts/app.blade.php            # Layout bersama & navigasi
│       ├── rekap-biaya.blade.php                       # Halaman rekap biaya
│       └── periode-payroll.blade.php                   # Halaman periode payroll & cuti
├── routes/
│   ├── api.php                                         # Route API
│   └── web.php                                         # Route halaman web
└── tests/Feature/
    ├── ExampleTest.php                                 # Uji dasar
    ├── RekapBiayaApiTest.php                           # Uji endpoint rekap
    ├── PayrollPeriodApiTest.php                        # Uji endpoint periode payroll
    └── LeaveIntegrationTest.php                        # Uji integrasi API cuti F-4
```
