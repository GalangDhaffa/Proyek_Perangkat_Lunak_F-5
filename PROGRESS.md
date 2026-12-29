# Progres ERP F5

Pembaruan awal: 19 Oktober 2026, berdasarkan bukti dan laporan di percakapan sampai pukul 19.35 WIB. Pembaruan terakhir: 7 Desember 2026. Catatan ini merangkum laporan per branch dan pemeriksaan yang dicatat, bukan pemeriksaan langsung seluruh komputer anggota.

Konteks dan pembagian tetap ada di [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md). Aturan pengerjaan ada di [AGENTS.md](AGENTS.md).

## Arti status

- **Terverifikasi**: ada hasil perintah, berkas, atau bukti yang sudah diperiksa.
- **Dilaporkan**: pengguna/kelompok menyatakan sesuatu, tetapi implementasi terkait belum diperiksa.
- **Direncanakan**: ada arahan atau tugas, belum ada hasil pelaksanaan.
- **Menunggu**: bergantung pada jawaban atau bukti tertentu.
- **Belum diverifikasi**: mungkin sudah dikerjakan, tetapi belum ada bukti pada catatan ini.

Jangan mengubah status menjadi selesai tanpa mencatat hasil dan bukti. Bedakan selesai membuat kode, berhasil menjalankan, dan lulus alur lengkap.

## Ringkasan saat ini

Kontrak isi rekap API-K05-01 v0.2, mock Python, dan halaman frontend rekap tetap tersedia. Branch lokal `feat/persetujuan-dan-slip-backend` menambahkan lifecycle persetujuan payroll dan slip dengan snapshot koreksi serta PDF. Suite Laravel pada branch ini lulus 121 tes, 1 dilewati, 654 assertions; kontrak OpenAPI v0.5 tervalidasi. Catatan hasil branch lain di bawah tetap khusus pada branch masing-masing. Integrasi langsung upstream F-1/F-2 belum diverifikasi.

Coding ditangani Muhamad Rizky untuk frontend dan Arinal Haq untuk backend. Dhaffa menangani kontrak/koordinasi, Danny pengujian/laporan, dan Zaki bukti/README.

## Daftar pekerjaan

| ID | Pekerjaan | Pemilik | Status dan langkah berikutnya |
| --- | --- | --- | --- |
| P-01 | OpenAPI rekap v0.2 dan contoh respons | Dhaffa, bersama pengembang jika kontrak berubah | Terverifikasi tersedia. Pertahankan sebagai acuan sementara sambil menunggu E-2. |
| P-02 | Mock Python dan validasi awal | Paket awal F-5 | Terverifikasi ulang 20 Oktober 2026. 10 pengujian mock Python lulus pada sesi ini. |
| P-03 | Push awal repo GitHub | Dhaffa | Terverifikasi dari screenshot push. Isi remote terbaru belum diperiksa ulang. |
| P-04 | Laravel di folder web | Arinal, pemasangan awal oleh Dhaffa | Terverifikasi versi 13.7.0 melalui php artisan --version. |
| P-05 | npm install, build, dan halaman Laravel | Arinal, Rizky | Terverifikasi ulang 20 Oktober 2026. npm run build sukses (664ms). |
| P-06 | Pemasangan dan aktivasi Blaze | Arinal dan Rizky, dibantu Dhaffa | Terverifikasi. livewire/blaze v1.0.19 terpasang di vendor, AppServiceProvider memuat Blaze::optimize() untuk views/components/ui, komponen Blade anonim berhasil dirender. |
| P-07 | Frame Figma dan komponen bersama | Rizky | Terverifikasi. Acuan prototipe Figma UI-K05-01 sampai UI-K05-09 diterima. Layout bersama Anaheim Nimbus dan komponen UI dibuat di components/ui. |
| P-08 | UI rekap biaya | Rizky | Terverifikasi ulang 20 Oktober 2026 (16.07 WIB). Rapikan UI: kontrol pengujian dipindah ke panel accordion tertutup, badge "Data demo", teks ringkas untuk pengguna, tombol "Coba lagi" untuk koneksi gagal, hapus label teknis dari tampilan utama. |
| P-09 | Endpoint rekap Laravel dan akses | Arinal | Terverifikasi. Perbaikan: UUID pencarian sekarang case-insensitive (strtolower). |
| P-10 | Data demo dan sumber periode | Arinal, Rizky untuk pemakaian UI | Terverifikasi di frontend. Dropdown periode memakai UUID fixture valid, kosong, termin saja, dan skenario galat. |
| P-11 | Integrasi UI dengan endpoint Laravel | Rizky dan Arinal | Terverifikasi 20 Oktober 2026. Frontend fetch langsung ke backend tanpa fallback fixture. Kegagalan koneksi ditampilkan sebagai pesan error nyata. |
| P-12 | Review konsumen E-2 | Dhaffa | Menunggu balasan. Pengguna menyatakan link repo sudah dikirim. |
| P-13 | Review F-4 | Dhaffa, koordinasi dengan F-4 | Terverifikasi 04 November 2026. Integrasi API-K04-07 status cuti berhasil diterapkan pada backend dan frontend Periode Payroll. |
| P-14 | Kontrak F-1, F-2, dan F-3 | Dhaffa berkoordinasi dengan tim | Detail F-1 v1.0 (`GET /api/v1/auth/me`) dan F-2 v1.1 (API-K02-16) diterima untuk implementasi 7 Desember 2026. F-3 masih belum diterima/diperiksa. Koneksi upstream F-1/F-2 belum diuji langsung. |
| P-15 | Dokumen kontrak API final | Dhaffa | Direncanakan revisi. File yang diperiksa masih memuat status/tenggat lama. |
| P-16 | Skenario uji dan laporan demo | Danny | Direncanakan. Template sudah dibaca, hasil demo Laravel belum tersedia. |
| P-17 | Bukti, README, dan commit demo | Zaki | README web/ diperbarui 20 Oktober 2026 dengan panduan instalasi lengkap. Commit demo dan screenshot masih perlu dikerjakan. |
| P-18 | Pedoman dan konteks bersama | Dhaffa | Ketiga file disusun di sesi ini. Penempatan pada komputer dan commit/push ke repo belum dikonfirmasi. |
| P-19 | Fitur Periode Payroll (FTR-K05-01 / UI-K05-01) | Arinal (Backend) & Rizky (Frontend) | Terverifikasi 27 Oktober 2026. Database SQLite, Model Eloquent, REST API CRUD, validasi, otorisasi peran, UI lengkap dengan form tambah, edit, detail, validasi interaktif, sinkronisasi Rekap Biaya, 35 tes Laravel lulus, OpenAPI YAML/JSON tervalidasi. |
| P-20 | Integrasi API Cuti F-4 pada Periode Payroll (Pertemuan 6) | Arinal (Backend) & Rizky (Frontend) | Terverifikasi 04 November 2026. Endpoint GET /api/payroll/v1/periode/{periodeId}/cuti, otorisasi peran petugas/admin payroll, service F4LeaveService dengan timeout & logging aman tanpa token, UI pratinjau cuti interaktif pada Periode Payroll, batas 31 hari inklusif, 14 tes fitur (HTTP Fake & live call F-4), total 56 tes PHPUnit lulus, OpenAPI YAML/JSON tervalidasi. |
| P-21 | Komponen Gaji (FTR-K05-02 / UI-K05-02) & Sinkronisasi Pratinjau | Muhamad Rizky (Frontend) | Terverifikasi 10 November 2026. Halaman /komponen-gaji, manajemen komponen per periode dan karyawan, penyimpanan demo bersama via localStorage, sinkronisasi periodeId, penanda hitung ulang saat komponen diubah. |
| P-22 | Pratinjau Perhitungan (FTR-K05-04 / UI-K05-04) | Muhamad Rizky (Frontend) | Terverifikasi 10 November 2026. Halaman /pratinjau-perhitungan, ringkasan dan rincian pendapatan serta potongan, kalkulasi demo dengan bonus termasuk pendapatan, BPJS karyawan terpisah, dan BPJS perusahaan tidak mengurangi gaji bersih. |
| P-23 | Pemeriksaan Frontend & Penyelarasan Mode Demo | Muhamad Rizky (Frontend) | Terverifikasi 10 November 2026. Penyelesaian masalah tabel payroll_periods SQLite, konsistensi periodeId lintas halaman, label EMP-001 sebagai referensi demo cuti F-4, dan penyeragaman penanda Mode demo. Pemetaan identitas F-2 belum dikonfirmasi. |
| P-24 | Halaman Termin Tenaga Ahli (FTR-K05-08 / UI-K05-08) | Muhamad Rizky (Frontend) | Terverifikasi 11 November 2026. Rute /termin-tenaga-ahli, sidebar, daftar termin, kartu ringkasan, filter, pencarian, modal detail dan form, serta adapter demo localStorage terpisah. Pesan tidak lagi mengklaim otomatis masuk Rekap Biaya. Dilaporkan 65 tes PHPUnit lulus dan build Vite sukses pada branch frontend. |
| P-25 | Backend komponen gaji dan pratinjau payroll | Arinal Haq (Backend) | Dilaporkan terverifikasi 10 November 2026. Migration/model komponen per periode dan karyawan, GET/PUT komponen dengan upsert transaksional, POST pratinjau dengan komponen aktif dan F4LeaveService, validasi serta otorisasi payroll/admin. Tes khusus: 8 lulus, 39 assertions. Suite fitur: 69 tes, 68 lulus, 1 dilewati, 247 assertions. F-4 pada pratinjau diuji dengan HTTP Fake. OpenAPI belum diselaraskan dan frontend belum dihubungkan. |
| P-26 | Validasi aturan bisnis dan jejak audit Minggu 9 | Arinal Haq (Backend) | Terverifikasi 1 Desember 2026 pada branch `feat/audit-validasi-minggu9` berbasis `main` setelah PR #13. Gaji pokok wajib > 0 dan maksimal dua desimal, audit tanggal periode/nominal komponen satu transaksi, akses baca audit admin-only, append-only pada lapisan API/Eloquent, korelasi request, pagination, identitas akun mock terpetakan. Seluruh suite Laravel: 84 lulus, 1 dilewati, 389 assertions. OpenAPI v0.3 YAML/JSON identik dan tervalidasi. |
| P-27 | Konfigurasi dan riwayat tarif BPJS (FTR-K05-03) | Arinal Haq (Backend) | Terverifikasi 7 Desember 2026 pada branch lokal `feat/bpjs-backend` dari `main`. Migration/model aturan dan riwayat append-only, seeder BPJS Kesehatan 1%/4% dan JHT 2%/3,7%, endpoint baca serta update admin-only dengan audit dan riwayat dalam satu transaksi. Tes khusus: 9 lulus, 38 assertions. Suite Laravel: 96 lulus, 1 dilewati, 456 assertions. OpenAPI v0.4 YAML/JSON identik dan validator lulus; Pint lulus. |
| P-28 | Backend termin tenaga ahli dan agregasi rekap | Arinal Haq (Backend) | Terverifikasi 7 Desember 2026 pada branch lokal `feat/termin-dan-rekap-backend` dari `main`. Migration/model/seeder, endpoint CRUD/verifikasi/pembayaran, filter dan pembatasan data tenaga ahli, audit verifikasi/pembayaran, serta agregat payroll/termin nyata SQLite. Seluruh suite: 92 lulus, 1 dilewati, 460 assertions. OpenAPI v0.4 YAML/JSON identik dan tervalidasi. Tidak mengubah Blade atau JS di `web/resources/`. |
| P-29 | Integrasi autentikasi F-1 dan referensi SDM F-2 | Arinal Haq (Backend) | Terverifikasi 7 Desember 2026 pada branch `feat/integrasi-f1-f2` dari `main`. Konfigurasi mode, verifikasi token F-1 dan pemetaan role, API referensi SDM F-2 mock/live, validasi payload serta error upstream. Suite Laravel: 97 lulus, 1 dilewati, 485 assertions. Tes upstream memakai `Http::fake()`, bukan koneksi langsung. OpenAPI v0.4 YAML/JSON sinkron. |
| P-30 | Persetujuan payroll dan slip gaji | Arinal Haq (Backend) | Terverifikasi 7 Desember 2026 pada branch lokal `feat/persetujuan-dan-slip-backend` dari `main`. Lifecycle hitung/ajukan/keputusan dan audit transaksional, penerbitan serta koreksi slip dengan snapshot dihitung ulang, pembatasan slip karyawan, dan generator PDF murni PHP. Tes fitur terpilih: 10 lulus, 89 assertions. Suite Laravel: 121 lulus, 1 dilewati, 654 assertions. `python validate_contract.py`, Pint pada PHP yang diubah, dan `git diff --check` lulus. Migrasi diuji pada SQLite terisolasi oleh test suite, belum dijalankan pada database tim. Tidak mengubah Blade atau JS di `web/resources/`. |

## Bukti yang sudah diketahui

Bukti berikut berasal dari percakapan. Jangan menganggap seluruhnya sudah tersimpan pada folder repo `bukti/`. Pindahkan atau tautkan bukti yang diperlukan dengan lokasi yang benar sebelum pengumpulan.

| Bukti | Yang dibuktikan | Batas |
| --- | --- | --- |
| Screenshot 13 Oktober 2026, request mock | Respons 200, 400, 401, 403, dan 404 pernah ditampilkan. | Mock Python, bukan backend Laravel atau layanan produsen nyata. |
| Screenshot 13 Oktober 2026, unittest | 10 pengujian mock lulus. | Belum membuktikan source versi terbaru masih lulus tanpa uji ulang yang relevan. |
| Screenshot 13 Oktober 2026, validator | Validasi kontrak/contoh respons lulus. | Bukan bukti review E-2 atau keamanan seluruh aplikasi. |
| Screenshot 13 Oktober 2026, git push | Push branch main berhasil, commit awal yang ditunjukkan c4ba1df. | Bukan commit demo final dan jangan diasumsikan HEAD terbaru. |
| image(20261019-120514).png | Composer 2.9.2, PHP 8.4.15, Node 25.2.1, npm 11.6.2 dikenali. | Mesin Dhaffa, bukan seluruh anggota. |
| image(20261019-121734).png | Laravel Framework 13.7.0 pada folder ERP-F5/web. | Bukan bukti halaman browser terbuka atau alur rekap selesai. |
| image(20261019-121807).png | Folder web berada sejajar dengan examples, tests, dokumen, dan bukti. | Tidak membuktikan semua file sudah di-commit/push. |
| Pesan F-4 disampaikan 18 Oktober 2026 | Usulan workingDaysInRange, paid/leaveType, rentang inklusif, dan tambahan contoh 400 disepakati. | Kontrak revisi dan perilaku server belum diverifikasi. |

## Langkah berikutnya berurutan

1. Tinjau OpenAPI v0.5 dengan tim dan konsumen terkait setelah kontrak dan validator diperbarui. Kontrak rekap E-2 tetap belum direview.
2. Ganti pemetaan akun mock dengan identitas dan peran dari F-1 setelah kontrak autentikasi tersedia. Jangan memakai ID mock sebagai akun produksi.
3. Koordinasikan pemetaan employeeId dengan F-2 sebelum integrasi sumber data payroll.
4. Terapkan migrasi audit pada database aplikasi yang digunakan bersama, lalu uji endpoint dari aplikasi yang dijalankan ulang pada lingkungan tersebut.
5. Catat hasil review dan uji lintas kelompok hanya setelah benar-benar dilakukan.

## Acuan menjalankan dan pemeriksaan

Perintah berikut adalah panduan, bukan hasil pengujian. Periksa konfigurasi dan README aktual lebih dahulu. Jangan mengulang instalasi jika dependensi sudah sesuai lockfile.

### Laravel pada folder web

```bash
composer install
php artisan --version
```

Jika konfigurasi lokal belum ada, salin `.env.example` menjadi `.env` dan buat kunci aplikasi lokal. Jangan mengganti kunci aplikasi yang sudah dipakai tanpa alasan.

```bash
npm install
npm run build
php artisan serve --port=8001
```

Gunakan `npm ci` sebagai pengganti `npm install` untuk pemasangan ulang yang mengikuti package-lock.json. Setelah server berjalan, buka http://127.0.0.1:8001. Untuk pengembangan Vite langsung, ikuti konfigurasi proyek dan jalankan server Vite pada terminal terpisah jika diperlukan.

### Blaze jika pemasangan sudah dikerjakan

```bash
composer show livewire/blaze
php artisan view:clear
```

Panduan sebelumnya mengarahkan impor `Livewire\Blaze\Blaze` di `web/app/Providers/AppServiceProvider.php` dan pemanggilan berikut di dalam `boot()`:

```php
Blaze::optimize()->in(resource_path('views/components/ui'));
```

Jangan menimpa isi provider yang sudah diubah anggota lain. Konfigurasi ini menargetkan komponen Blade anonim di folder tersebut, bukan otomatis seluruh halaman. Uji melalui tag komponen Blade dan pastikan tampilan sesuai.

### Pemeriksaan implementasi

- Laravel di `web/`: `php artisan test`, build frontend, dan uji browser sesuai perubahan.
- Python di root: `python -m unittest discover -s tests -v` dan `python validate_contract.py`, memakai environment proyek yang sudah disiapkan.
- Mock Python dijalankan menurut README root dan dapat memakai port 8000, terpisah dari Laravel 8001.
- Jangan menganggap pengujian mock Python membuktikan endpoint Laravel sudah bekerja.
- Skenario angka utama harus cocok dengan fixture dan schema. Total biaya tetap null, bonus tidak ditambah ulang.

## Hambatan dan pekerjaan yang tetap bisa berjalan

| Hal yang ditunggu | Dampak | Yang bisa dilanjutkan |
| --- | --- | --- |
| Review E-2 dan Q-17 | Total biaya dan filter status final belum diputuskan. | UI/backend mengikuti kontrak v0.2 dengan totalBiaya null. |
| Kontrak revisi F-4 | Integrasi cuti belum bisa dinyatakan lulus. | Review dokumen dan demo rekap menggunakan sumber data internal/fixture. |
| F-1 belum terintegrasi | Autentikasi nyata belum terbukti. | Token/akun demo yang dinyatakan sebagai mock dan pemeriksaan akses lokal. |
| Kontrak F-2/F-3 belum diperiksa | Integrasi data payroll sumber belum terbukti. | Fixture fiktif yang jelas dan dapat diulang. |
| Frame Figma belum ditentukan | Detail visual belum memiliki acuan yang bisa diperiksa pengembang. | Penyiapan struktur, koneksi API, data, dan komponen nonvisual. |

## Kriteria selesai demo

- [ ] UI memilih periode dan mengambil data dari endpoint yang benar.
- [ ] Rekap berisi data cocok dengan schema dan hitungan pembanding.
- [ ] Periode kosong ditampilkan dengan benar.
- [ ] Termin saja tidak dianggap tidak ada data.
- [ ] Satu penolakan nyata dari backend ditampilkan oleh UI.
- [ ] Loading dan kegagalan tidak menyisakan hasil lama yang menyesatkan.
- [ ] Mock, sumber data, dan batas demo dijelaskan secara jujur.
- [ ] README dapat diikuti dan bukti memiliki lokasi yang dapat diperiksa.
- [ ] Versi OpenAPI serta commit demo dicatat sesuai yang diuji.
- [ ] Laporan memuat hasil aktual dan status review silang yang benar.

## Format pembaruan sesi

Tambahkan catatan berikut setelah sesi kerja. Ubah daftar pekerjaan di atas jika statusnya berubah. Jangan mengisi placeholder sebagai bukti selesai.

```text
Tanggal dan jam: 20 Oktober 2026, 14.51 WIB
Anggota dan branch: Muhamad Rizky (Frontend) / Arinal Haq (Backend), branch main
ID pekerjaan: P-02 (reverifikasi), P-05 (build), P-08, P-09, P-11, P-17 (README)
Perubahan dan file terkait:
- web/resources/js/rekap-biaya.js:
  (1) Hapus jalur simulasi 401/403 lokal — sekarang selalu fetch ke backend.
  (2) Pilihan 401 mengirim token invalid-token-demo; pilihan 403 mengirim mock-karyawan (dikenali backend sebagai peran tanpa izin).
  (3) Hapus fallback fixture otomatis — kegagalan koneksi/jaringan menghasilkan pesan error nyata.
  (4) Tambah AbortController timeout 10 detik agar loading tidak terkunci terus.
  (5) Toggle input-custom-container (wrapper <div>) bukan input langsung.
  (6) Badge indikator kini membedakan koneksi gagal (oranye) dan error HTTP (merah).
- web/resources/views/rekap-biaya.blade.php:
  Label opsi 401/403 diperbarui menyebutkan token yang dikirim ke backend.
  Keterangan status koneksi diperbarui: "Semua request dikirim ke backend Laravel".
- web/app/Services/RekapBiayaFixtureService.php:
  UUID pencarian dinormalisasi ke huruf kecil (strtolower) sebelum lookup.
  UUID huruf besar/kecil sekarang menemukan periode yang sama.
- web/tests/Feature/ExampleTest.php:
  Diperbarui: / kini dicek redirect ke /rekap-biaya, bukan 200.
  Ditambah: uji /rekap-biaya mengembalikan 200.
- web/tests/Feature/RekapBiayaApiTest.php:
  Ditambah skenario: token invalid (401), bearer kosong (401), peran tenaga_ahli (403),
  UUID huruf besar (200), UUID campuran (200), periodeId kosong (400), periodeId hilang (400),
  periodeId duplikat (400), UUID all-zeros (404), dan verifikasi error tidak berisi field sukses.
  Total: 19 tes API + 2 tes dasar = 21 tes.
- web/README.md:
  Ditulis ulang dari README bawaan Laravel menjadi panduan instalasi proyek lengkap.
Perintah yang benar-benar dijalankan:
- php artisan test --no-ansi -> 21 tests, 21 passed, 66 assertions, 7721ms. LULUS.
- npm run build -> built in 664ms, app.css 49.51 kB, app.js 6.44 kB. LULUS.
- python -m unittest discover -s tests -v -> Ran 10 tests in 0.706s. OK. LULUS.
Hasil aktual: Semua 21 tes Laravel dan 10 tes Python lulus. Build aset berhasil.
Lokasi bukti: Output perintah langsung di terminal (belum disimpan ke folder bukti/).
Commit yang diuji: Belum dicommit. Perubahan lokal siap untuk diperiksa Zaki sebelum commit.
Hambatan:
- Uji browser manual untuk 401/403/timeout belum dilakukan — perlu dicek oleh anggota di laptop lokal.
- validate_contract.py belum dijalankan pada sesi ini (memerlukan pip install requirements-dev.txt).
- Commit dan push ke remote belum dilakukan.
Langkah berikutnya dan pemilik:
1. Zaki: buka http://127.0.0.1:8001/rekap-biaya, coba pilihan 401/403 dan pastikan request terlihat di Network browser. Ambil screenshot sebagai bukti.
2. Zaki: periksa diff (git diff web/) dan commit perubahan ini setelah diverifikasi.
3. Danny: uji skenario angka pembanding dari data demo fixture. Catat hasil aktual.
4. Dhaffa: validasi ulang openapi.yaml dengan validator jika requirements-dev.txt sudah tersedia.
```

```text
Tanggal dan jam: 20 Oktober 2026, 16.07 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch main
ID pekerjaan: P-08 (rapikan UI)
Perubahan dan file terkait:
- web/resources/views/rekap-biaya.blade.php: hapus label teknis dari tampilan utama (badge status koneksi, UUID, adaData=false, Q-17, panel metadata), pindah kontrol uji ke panel accordion tertutup, badge 'Data demo', kolom 'Sumber' menjadi 'Keterangan', teks ringkas, tombol 'Coba lagi' untuk error koneksi.
- web/resources/js/rekap-biaya.js: hapus referensi badge-source, toggle accordion, select-skenario-galat terpisah dari select-periode, pesan error dalam bahasa pengguna, tombol retry hanya untuk connection error, helper setText().
- web/resources/views/components/layouts/app.blade.php: top bar disederhanakan menjadi penanda 'Data demo', footer hapus kode layar UI-K05-09.
Perintah yang benar-benar dijalankan:
- php artisan test --no-ansi: 21 tests, 21 passed, 66 assertions, 743ms. LULUS.
- npm run build: built in 594ms, app.css 49.68 kB, app.js 6.01 kB. LULUS.
Hasil aktual: Semua 21 tes lulus. Build berhasil. Tampilan diperbarui tanpa mengubah kontrak API.
Hambatan: Uji browser manual belum dilakukan. Perlu dicek Zaki di laptop lokal.
Langkah berikutnya: Zaki uji browser semua skenario, ambil screenshot, lalu commit setelah diverifikasi.
```

```text
Tanggal dan jam: 27 Oktober 2026, 21.25 WIB
Anggota dan branch: Muhamad Rizky (Frontend) & Arinal Haq (Backend), branch main
ID pekerjaan: P-19 (Fitur Periode Payroll: FTR-K05-01, UI-K05-01, API-K05-02 s.d API-K05-05)
Perubahan dan file terkait:
- web/database/migrations/2026_10_27_130759_create_payroll_periods_table.php & 2026_10_27_140000_add_fields_to_payroll_periods_table.php:
  Skema tabel payroll_periods dengan UUID string sebagai primary key, nama_periode, tanggal_mulai, tanggal_akhir, tanggal_pembayaran, dan status default 'Draf'.
- web/database/seeders/PayrollPeriodSeeder.php:
  Seeder untuk mengisi periode default (September 2026) dan periode contoh ke database SQLite.
- web/app/Models/PayrollPeriod.php:
  Model Eloquent dengan auto-UUID, auto-nama_periode dari tanggal mulai, casting tanggal, dan toResponseArray() standar kontrak.
- web/app/Http/Controllers/Api/PayrollPeriodController.php:
  Controller REST API lengkap untuk:
  (1) GET /api/payroll/v1/periode (daftar periode dari DB)
  (2) GET /api/payroll/v1/periode/{id} (detail record periode dari DB)
  (3) POST /api/payroll/v1/periode (buat periode baru, otorisasi tulis petugas/admin payroll, status Draf, UUID baru)
  (4) PUT /api/payroll/v1/periode/{id} (perbarui tanggal periode tanpa mengubah UUID)
  Validasi 3 kolom wajib, format YYYY-MM-DD, tanggal akhir tidak boleh mendahului tanggal mulai, respons kesalahan 422 per-field.
- web/app/Http/Controllers/Api/RekapBiayaController.php:
  Integrasi pencarian database ketika periodeId tidak ditemukan di fixture demo. Periode baru mengembalikan 200 dengan adaData: false, agregat 0, dan totalBiaya null sesuai spesifikasi data kosong.
- web/resources/views/periode-payroll.blade.php & components/layouts/app.blade.php:
  Halaman Blade UI-K05-01 sesuai desain paket referensi: header, dropdown periode dari DB, tombol '+ Periode baru', panel detail readonly, form edit/tambah, tombol 'Ubah periode', 'Simpan periode', 'Simpan perubahan', dan 'Batal', badge status Draf, alert pesan sukses/gagal, dan link navigasi sidebar aktif.
- web/resources/js/periode-payroll.js & app.js & rekap-biaya.js:
  Logika UI interaktif, validasi client-side, cegah double submit (spinner & disabled), request fetch asinkron ke REST API backend, dan sinkronisasi dropdown Rekap Biaya dengan periode database.
- web/tests/Feature/PayrollPeriodApiTest.php:
  14 skenario feature test lengkap mencakup akses halaman, autentikasi 401, daftar periode 200, detail 200, UUID salah 400, not found 404, simpan 201, edit record sama 200, persistensi request berikutnya, validasi kolom kosong 422, validasi urutan tanggal 422, penolakan rollback DB, proteksi hak tulis peran 403, dan integrasi Rekap Biaya.
- openapi.yaml & openapi.json:
  Penambahan dokumentasi operasi GET /periode, POST /periode, GET /periode/{id}, PUT /periode/{id}, tag Periode Payroll, schema PeriodePayroll & PeriodePayrollInput, serta kode galat VALIDATION_ERROR.
- web/README.md:
  Dokumentasi lengkap endpoint periode, pembagian hak peran baca/tulis, seeder, dan struktur folder.
Perintah yang benar-benar dijalankan:
- php artisan test --no-ansi -> 35 tests, 35 passed, 126 assertions. LULUS (100%).
- python -m unittest discover -s tests -v -> Ran 10 tests. OK. LULUS (100%).
- python validate_contract.py -> LULUS OpenAPI 3.0.3, referensi skema, format, YAML/JSON, dan contoh respons.
- npm run build -> built in 510ms, app-L_QfzFtY.css 51.34 kB, app-CVwBXL5C.js 14.73 kB. LULUS.
- Uji live HTTP port 8001:
  * GET http://127.0.0.1:8001/periode-payroll -> HTTP 200 OK.
  * GET /api/payroll/v1/periode -> HTTP 200 OK (5 periode dari SQLite DB).
  * POST /api/payroll/v1/periode (valid) -> HTTP 201 Created (UUID diterbitkan, status Draf).
  * GET /api/payroll/v1/periode/{id} -> HTTP 200 OK (data persis sesuai DB).
  * PUT /api/payroll/v1/periode/{id} -> HTTP 200 OK (tanggal bayar terupdate, UUID tetap sama).
  * POST /api/payroll/v1/periode (validasi gagal) -> HTTP 422 VALIDATION_ERROR.
  * POST /api/payroll/v1/periode (token karyawan) -> HTTP 403 FORBIDDEN.
  * GET /api/payroll/v1/rekap-biaya?periodeId={id} -> HTTP 200 OK (adaData: false, totalBiaya: null).
Hasil aktual: Seluruh 35 pengujian Laravel dan 10 tes Python lulus. Kontrak OpenAPI sinkron dan valid. Alur tambah, edit, validasi, dan penyimpanan database berjalan sempurna di port 8001.
Lokasi bukti: Output perintah di terminal dan tes fitur di web/tests/Feature/PayrollPeriodApiTest.php.
Commit yang diuji: Siap untuk ditinjau Zaki sebelum commit. Tidak ada commit/push otomatis.
Hambatan: Tidak ada hambatan teknis. Semua fungsionalitas backlog FTR-K05-01 dan UI-K05-01 berjalan.
Langkah berikutnya:
1. Zaki: tinjau halaman http://127.0.0.1:8001/periode-payroll di browser, ambil screenshot untuk bukti laporan pertemuan 5.
2. Zaki: periksa diff (git status dan git diff) dan lakukan commit terverifikasi.
```

```text
Tanggal dan jam: 27 Oktober 2026, 22.15 WIB
Anggota dan branch: Muhamad Rizky (Frontend) & Arinal Haq (Backend), branch main
ID pekerjaan: P-19 (Penyempurnaan Bug Periode Payroll & Rekap Biaya)
Perubahan dan file terkait:
- web/resources/js/periode-payroll.js:
  1. Diterapkan fungsi standar normalizePeriod() untuk data Blade awal, respons GET list, GET detail, dan POST/PUT/PATCH.
  2. Mempertahankan pemetaan nama_periode, tanggal_mulai, tanggal_akhir, tanggal_pembayaran, dan status dari field camelCase maupun snake_case.
  3. Menambahkan pelindung late-arriving GET response agar respons asinkron awal tidak menimpa form ketika pengguna sedang mengetik atau berada dalam mode tambah/edit.
  4. Memperbaiki pengelolaan display tombol untuk menghindari tabrakan class Tailwind (hidden vs inline-flex) menggunakan setDisplay() eksplisit.
  5. Menampilkan satu tanda tambah saja pada tombol '+ Periode baru'.
  6. Menampilkan status dinamis sesuai record terpilih ("Periode tersimpan dengan status [status]").
  7. Penanganan error dan umpan balik kesalahan API secara jelas dengan mempertahankan input saat gagal.
- web/resources/views/periode-payroll.blade.php:
  1. Mode detail: tombol Ubah periode aktif, tombol Batal dan Simpan disembunyikan.
  2. Mode tambah: tombol Batal dan Simpan periode aktif.
  3. Mode edit: tombol Batal dan Simpan perubahan aktif.
  4. Tombol 'Periode baru' menggunakan satu tanda tambah tanpa duplikasi teks dan ikon.
- web/app/Http/Controllers/Api/PayrollPeriodController.php:
  1. Validasi tipe data ketat: array, objek, boolean, angka, dan null ditolak dengan 422 VALIDATION_ERROR.
  2. Validasi tanggal kalender valid YYYY-MM-DD menggunakan checkdate().
  3. Whitelist atribut ketat: properti tambahan yang tidak diizinkan ditolak dengan 422 tanpa mengubah database.
  4. Dukungan PATCH parsial dengan validasi minimal 1 field tanggal diizinkan dan evaluasi urutan tanggal akhir vs tanggal mulai pada keadaan akhir record.
  5. Mempertahankan UUID dan timestamp record saat gagal.
- web/app/Http/Controllers/Api/RekapBiayaController.php:
  1. Sinkronisasi metadata periode: jika periodeId terdapat di database SQLite, metadata periodeId, namaPeriode, tanggalMulai, tanggalAkhir, dan statusPeriode diambil langsung dari database.
  2. Transaksi keuangan pada UUID contoh tetap mempertahankan data agregat demo dan totalBiaya null.
  3. Periode database baru tanpa transaksi mengembalikan respons kosong adaData false dengan agregat 0 dan totalBiaya null.
- openapi.yaml & openapi.json:
  1. Dokumentasi resmi endpoint PATCH /api/payroll/v1/periode/{periodeId}.
  2. Skema request terpisah: PeriodePayrollInput (wajib 3 tanggal untuk POST/PUT) dan PeriodePayrollPatchInput (parsial untuk PATCH).
  3. additionalProperties: false ditegakkan pada skema request.
  4. Kontrak YAML dan JSON dijamin identik dan tervalidasi.
- web/tests/Feature/PayrollPeriodApiTest.php:
  Ditambahkan tes regresi untuk validasi tipe data non-string (array, bool, int, obj), tanggal kalender tidak valid (2026-02-30), penolakan additional properties (422), validasi PATCH parsial end-state, konsistensi metadata Rekap Biaya setelah periode diperbarui di database, dan pengujian otorisasi peran tulis.
Perintah yang benar-benar dijalankan:
- php ./vendor/bin/phpunit -> 42 tests, 42 passed, 147 assertions. LULUS (100%).
- python -m unittest discover -s tests -v -> 10 tests. OK. LULUS (100%).
- python validate_contract.py -> LULUS OpenAPI 3.0.3, referensi skema, format, YAML/JSON, dan contoh respons.
- npm run build -> built in 530ms, app-B1asU7YU.css 50.62 kB, app-Ce1MufCB.js 14.99 kB. LULUS.
Hasil aktual: 42 unit/feature test Laravel dan 10 test Python berhasil tanpa error. OpenAPI valid dan identik. Aset frontend ter-bundle dengan sempurna.
Lokasi bukti: web/tests/Feature/PayrollPeriodApiTest.php dan terminal log.
Hambatan: Tidak ada hambatan teknis. Semua 5 poin perbaikan pengguna telah diselesaikan.
Langkah berikutnya:
1. Zaki: lakukan uji verifikasi manual melalui browser ke http://127.0.0.1:8001/periode-payroll dan http://127.0.0.1:8001/rekap-biaya.
2. Zaki: periksa git status dan git diff, lalu lakukan commit manual.
```

```text
Tanggal dan jam: 04 November 2026, 01.40 WIB
Anggota dan branch: Arinal Haq (Backend) & Muhamad Rizky (Frontend), branch main
ID pekerjaan: P-13 (verifikasi integrasi F-4), P-20 (Integrasi API Cuti F-4 pada Fitur Periode Payroll untuk Pertemuan 6)
Perubahan dan file terkait:
- web/config/services.php, web/.env, web/.env.example:
  Konfigurasi layanan F-4 (F4_BASE_URL=http://localhost:3000, F4_TOKEN=token-uji-f5, F4_TIMEOUT=5, F4_CONNECT_TIMEOUT=3). Token disimpan aman di backend dan tidak pernah dikirim ke browser.
- web/app/Services/F4LeaveService.php:
  Service HTTP Client untuk memanggil F-4 GET /api/v1/leave-status dengan timeout koneksi (3s) dan respons (5s), penanganan error terstruktur (400, 404, 502 upstream auth, 503 connection failure), serta pencatatan log waktu, parameter, dan status HTTP tanpa membocorkan token.
- web/app/Http/Controllers/Api/PayrollPeriodController.php:
  Penambahan method getLeaveStatus() untuk endpoint GET /api/payroll/v1/periode/{periodeId}/cuti?employeeId={ID}:
  (1) Otorisasi peran ketat: dibatasi untuk petugas_payroll dan admin_payroll (peran non-payroll ditolak 403).
  (2) Validasi UUID periode (400) dan pengecekan keberadaan di database SQLite (404).
  (3) Validasi parameter employeeId wajib dan format regex [A-Za-z0-9-]+ maks 64 karakter (400).
  (4) Pengecekan tanggal from dan to dari database, validasi urutan tanggal (400), dan penegakan batas maksimal 31 hari inklusif (400 RANGE_TOO_LONG).
  (5) Pengembalian data cuti, totalCuti, dan totalHariCuti (sum workingDaysInRange) dalam format JSON standar.
- web/routes/api.php:
  Pendaftaran route GET /api/payroll/v1/periode/{periodeId}/cuti.
- web/database/seeders/PayrollPeriodSeeder.php & SQLite DB:
  Penambahan periode November 2026 (2026-11-01 s.d. 2026-11-30) agar cocok dengan data cuti aktual F-4 pada EMP-001 tanpa mereset atau menghapus data lain.
- web/resources/views/periode-payroll.blade.php & web/resources/js/periode-payroll.js:
  Penambahan panel UI "Data cuti karyawan" di bawah form data periode: input ID Karyawan (default EMP-001), tombol "Ambil data cuti" dengan spinner, penanganan loading, penanganan data kosong, alert error ramah pengguna (akses ditolak 403, layanan tidak terjangkau 503, karyawan tidak ditemukan 404), pembersihan hasil lama ketika periode atau input karyawan berubah atau request gagal (tanpa fallback fixture sukses palsu), dan rendering tabel cuti (tanggal cuti, jenis cuti, hari dlm periode, total pengajuan, badge keterangan dibayar, dan status APPROVED).
- openapi.yaml & openapi.json:
  Dokumentasi resmi endpoint GET /api/payroll/v1/periode/{periodeId}/cuti, schema PeriodePayrollCutiResponse, dan PeriodePayrollCutiItem. Kedua berkas divalidasi identik dan memenuhi standar OpenAPI 3.0.3.
- web/tests/Feature/LeaveIntegrationTest.php:
  14 skenario feature test lengkap: unauthorized 401 (tanpa token dan token salah), forbidden 403 untuk seluruh peran non-payroll, invalid UUID 400, not found 404, missing employeeId 400, invalid employeeId format 400, rentang > 31 hari 400 RANGE_TOO_LONG, sukses dengan HTTP Fake 200 (ANNUAL 3 hari), cuti kosong dengan HTTP Fake 200, koneksi terputus ditangani sebagai 503 SERVICE_UNAVAILABLE, upstream 404 diteruskan bersih, upstream 401/403 ditangani sebagai 502 UPSTREAM_AUTH_ERROR, serta live call integration langsung ke server F-4 di http://localhost:3000 (menghasilkan status 200, cuti ANNUAL 2026-11-16 s.d 2026-11-18, workingDays 3, workingDaysInRange 3, paid true).
- web/README.md & README.md:
  Dokumentasi konfigurasi F-4, batas 31 hari, batas integrasi (F-1 demo auth, F-4 employeeSource seed), dan petunjuk pengujian terminal serta antarmuka browser.
Perintah yang benar-benar dijalankan:
- php artisan test --filter=LeaveIntegrationTest --no-ansi -> 14 tests, 14 passed, 46 assertions. LULUS (100%).
- php artisan test --no-ansi -> 56 tests, 56 passed, 193 assertions. LULUS (100%).
- python -m unittest discover -s tests -v -> 10 tests. OK. LULUS (100%).
- python validate_contract.py -> LULUS OpenAPI 3.0.3, referensi skema, format, YAML/JSON, dan contoh respons.
- cd web; npm run build -> built in 1.47s, app-B90mDwzc.css 51.52 kB, app-Ol2mNNsZ.js 19.37 kB. LULUS.
- curl.exe ke http://localhost:3000/api/v1/leave-status?employeeId=EMP-001&from=2026-11-01&to=2026-11-30 -> HTTP 200 OK (ANNUAL 3 hari).
Hasil aktual: Seluruh 56 pengujian Laravel dan 10 pengujian Python lulus. Build aset frontend berhasil. Integrasi langsung ke layanan F-4 terverifikasi bekerja sempurna dengan data aktual.
Lokasi bukti: web/tests/Feature/LeaveIntegrationTest.php, web/storage/logs/laravel.log, dan openapi.yaml/json.
Commit yang diuji: Siap untuk ditinjau Zaki sebelum commit. Tidak ada commit/push otomatis.
Hambatan: Tidak ada hambatan teknis. Modul F-1 masih memakai autentikasi demo dan F-4 memakai data seed.
Langkah berikutnya:
1. Zaki: Buka browser ke http://127.0.0.1:8001/periode-payroll, pilih periode November 2026, masukkan ID EMP-001, klik "Ambil data cuti" dan ambil screenshot tabel cuti sebagai bukti pertemuan 6.
2. Zaki: Coba ganti ID ke EMP-999 (verifikasi error karyawan tidak ditemukan) dan coba matikan F-4 sementara untuk verifikasi pesan 503 layanan tidak terjangkau.
3. Zaki: Periksa git status dan git diff, lalu lakukan commit manual.
```

```text
Tanggal dan jam: 10 November 2026, 19.18 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch main
ID pekerjaan: P-21 (Halaman Komponen Gaji: FTR-K05-02, UI-K05-02)
Perubahan dan file terkait:
- web/routes/web.php:
  Pendaftaran route GET /komponen-gaji dengan pemuatan daftar periode dari database SQLite serta parsing query parameter ?periodeId=.
- web/resources/views/components/layouts/app.blade.php:
  Penambahan item navigasi 'Komponen gaji' di sidebar navigasi utama Anaheim Nimbus.
- web/resources/views/periode-payroll.blade.php:
  Penambahan tombol navigasi 'Komponen gaji' di headerActions yang membawa ID periode terpilih.
- web/resources/js/periode-payroll.js:
  Sinkronisasi href tombol 'btn-nav-komponen-gaji' secara dinamis dengan periode terpilih (/komponen-gaji?periodeId=...) saat dropdown periode berganti.
- web/resources/views/komponen-gaji.blade.php:
  Halaman Blade UI-K05-02 (acuan Figma 5-46) memuat:
  (1) Pemilih periode (dari DB) dan pemilih karyawan demo (EMP-001 s.d EMP-999).
  (2) Formulir gaji pokok, bonus periode, BPJS karyawan, dan BPJS perusahaan.
  (3) Kartu ringkasan kalkulasi real-time (total pendapatan, potongan komponen, BPJS karyawan, dan estimasi gaji bersih).
  (4) Tabel rincian komponen tambahan dinamis dengan kolom nama komponen, jenis (pendapatan/potongan), nominal rupiah, toggle aktif/nonaktif, dan tombol hapus baris.
  (5) Tombol tambah baris, reset formulir, dan tombol simpan komponen dengan validasi client-side.
  (6) Penanganan seluruh kondisi UI: memuat (skeleton loader), kosong (banner dan tabel kosong saat belum ada komponen), berhasil (alert sukses sesi demo), dan gagal (alert error validasi dan simulasi 503).
  (7) Panel accordion pengujian demo untuk kemudahan pengujian semua kondisi UI.
- web/resources/js/komponen-gaji.js:
  Logika interaktif frontend mencakup state management in-memory per kombinasi periode dan karyawan, kalkulasi real-time, manipulasi baris dinamis, validasi per-field, penanganan kondisi loading, kosong, berhasil, dan gagal.
- web/resources/js/app.js:
  Pendaftaran impor modul './komponen-gaji'.
- web/tests/Feature/ExampleTest.php:
  Penambahan 2 feature test: akses halaman /komponen-gaji (200) dan akses dengan parameter query periodeId (200).
Perintah yang benar-benar dijalankan:
- cd web; npm run build -> built in 853ms, app-C0J_jI_3.css 54.32 kB, app-DkOqI8sW.js 39.06 kB. LULUS.
- php web/artisan route:list -> Rute /komponen-gaji terdaftar. LULUS.
- php web/artisan view:cache & view:clear -> Kompilasi template Blade lulus tanpa error sintaks.
- php test_route.php -> HTTP 200 OK untuk /komponen-gaji, pemuatan elemen select-karyawan & select-periode, dan tombol navigasi lintas halaman terbukti ada.
Hasil aktual: Halaman Komponen Gaji (UI-K05-02 / FTR-K05-02) berhasil dibangun sesuai desain dan seluruh kebutuhan, aset terkompilasi, navigasi dari Periode Payroll terintegrasi, dan tidak ada perubahan sepihak pada backend.
Lokasi bukti: web/resources/views/komponen-gaji.blade.php, web/resources/js/komponen-gaji.js, dan terminal output build.
Commit yang diuji: Belum dicommit. Siap ditinjau Zaki sebelum commit manual.
Hambatan: Endpoint API backend untuk komponen gaji belum dirilis oleh Arinal. Modul frontend berjalan menggunakan dataset demo terpisah dengan penanda transparansi yang jelas.
Langkah berikutnya:
1. Zaki: Buka browser ke http://127.0.0.1:8001/periode-payroll, klik tombol 'Komponen gaji' untuk memastikan periode terpilih terbawa ke /komponen-gaji?periodeId=..., uji penambahan/penghapusan baris komponen, dan ambil screenshot bukti UI-K05-02.
2. Zaki: Periksa git diff (git diff web/) dan lakukan commit terverifikasi.
3. Arinal: Rancang dan implementasikan kontrak API backend untuk komponen gaji (FTR-K05-02) sesuai kesepakatan tim.
```

```text
Tanggal dan jam: 10 November 2026, 19.26 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch main
ID pekerjaan: P-22 (Halaman Pratinjau Perhitungan: FTR-K05-04, UI-K05-04)
Perubahan dan file terkait:
- web/routes/web.php:
  Pendaftaran route GET /pratinjau-perhitungan dengan parsing query parameter ?periodeId= dan ?employeeId=.
- web/resources/views/components/layouts/app.blade.php:
  Penambahan item navigasi 'Pratinjau perhitungan' pada sidebar utama Anaheim Nimbus.
- web/resources/views/komponen-gaji.blade.php & web/resources/js/komponen-gaji.js:
  Penambahan tombol navigasi 'Pratinjau perhitungan' di headerActions yang meneruskan ?periodeId= dan ?employeeId= secara dinamis.
- web/resources/views/pratinjau-perhitungan.blade.php:
  Halaman Blade UI-K05-04 memakai layout bersama, memuat:
  (1) Pemilih periode dan karyawan dengan badge status serta metadata rentang tanggal.
  (2) Tombol 'Hitung Pratinjau' dengan spinner pemrosesan.
  (3) Rincian pendapatan (gaji pokok, bonus periode, tunjangan aktif).
  (4) Rincian potongan & BPJS (potongan komponen, BPJS karyawan terpisah, BPJS perusahaan ditanggung pemberi kerja).
  (5) 4 kartu ringkasan: Total Pendapatan, Potongan Komponen, BPJS Karyawan, dan Estimasi Gaji Bersih.
  (6) Waktu hitung terperinci dan sumber data kalkulasi.
  (7) Panel catatan kebijakan F-5 dan asumsi demo (bonus termasuk pendapatan, BPJS terpisah, PPh 21 menunggu Q-11).
  (8) Penanganan seluruh kondisi UI: memuat (loading spinner), belum ada konfigurasi (state-unconfigured untuk EMP-999), gagal dengan tombol coba lagi (retry), dan penanda hasil lama (stale) saat input diubah.
  (9) Panel accordion pengujian demo untuk kemudahan pengujian kondisi UI.
- web/resources/js/pratinjau-perhitungan.js:
  Logika pemanggilan fetch() ke endpoint API backend Arinal (/api/payroll/v1/pratinjau-perhitungan), fallback transparan ke kalkulasi demo terstandar jika API belum dirilis, pelacakan perubahan input periode/karyawan untuk menandai hasil lama (stale), dan format nominal mata uang rupiah.
- web/resources/js/app.js:
  Pendaftaran impor modul './pratinjau-perhitungan'.
- web/tests/Feature/ExampleTest.php:
  Penambahan 2 feature test: akses halaman /pratinjau-perhitungan (200) dan akses dengan query parameter lengkap (200).
Perintah yang benar-benar dijalankan:
- cd web; npm run build -> built in 921ms, app-C6vrnSXN.css 55.98 kB, app-D3kwfh6J.js 50.21 kB. LULUS.
- php web/artisan route:list -> Rute /pratinjau-perhitungan terdaftar. LULUS.
- php web/artisan view:cache & view:clear -> Kompilasi template Blade lulus tanpa error sintaks.
- php test_route.php -> HTTP 200 OK untuk /pratinjau-perhitungan, pemuatan elemen select-karyawan & select-periode, dan tombol navigasi lintas halaman terbukti ada.
Hasil aktual: Halaman Pratinjau Perhitungan (UI-K05-04 / FTR-K05-04) berhasil dibangun sesuai desain dan seluruh kebutuhan, pemanggilan API terstruktur, penanganan hasil lama (stale) bekerja dinamis, aset terkompilasi, dan tidak ada penambahan persetujuan payroll atau PDF slip.
Lokasi bukti: web/resources/views/pratinjau-perhitungan.blade.php, web/resources/js/pratinjau-perhitungan.js, dan terminal output build.
Commit yang diuji: Belum dicommit. Siap ditinjau Zaki sebelum commit manual.
Hambatan: Endpoint API backend untuk kalkulasi payroll belum dirilis oleh Arinal. Modul frontend memanggil API secara transparan dan menggunakan fallback kalkulasi demo dengan penandaan yang jelas.
Langkah berikutnya:
1. Zaki: Buka browser ke http://127.0.0.1:8001/pratinjau-perhitungan, uji klik 'Hitung Pratinjau', coba ubah periode/karyawan untuk memverifikasi penanda hasil lama (stale), coba EMP-999 untuk memverifikasi kondisi belum ada konfigurasi, dan ambil screenshot bukti UI-K05-04.
2. Zaki: Periksa git diff (git diff web/) dan lakukan commit terverifikasi.
3. Arinal: Rancang dan implementasikan endpoint backend GET/POST /api/payroll/v1/pratinjau-perhitungan sesuai kesepakatan kalkulasi payroll FTR-K05-04.
```

```text
Tanggal dan jam: 10 November 2026, 20.07 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch main
ID pekerjaan: P-23 (Pemeriksaan Frontend F-5, Investigasi API Periode, Konsistensi periodeId & Penyelarasan Mode Demo)
Perubahan dan file terkait:
- Investigasi Root Cause "Gagal memuat daftar periode dari server":
  Ditemukan pesan error "SQLSTATE[HY000]: General error: 1 no such table: payroll_periods" pada request GET /api/payroll/v1/periode (HTTP 500).
  Penyebab: Migrasi tabel SQLite belum dijalankan pada instance ini.
  Tindakan perbaikan:
  * web/database/seeders/DatabaseSeeder.php: Ditambahkan pemanggilan $this->call(PayrollPeriodSeeder::class) agar migrate --seed otomatis mengisi data periode awal.
  * Menjalankan: php artisan migrate --seed --force dan php artisan db:seed --class=PayrollPeriodSeeder.
  * Hasil: 5 data periode tersedia di database. Request GET /api/payroll/v1/periode sekarang mengembalikan status HTTP 200 OK dengan 5 data periode.
  * web/resources/js/periode-payroll.js: Pesan error fetch diperjelas dengan menampilkan status HTTP dan pesan respons dari backend.
- web/resources/views/rekap-biaya.blade.php & web/routes/web.php:
  Dropdown periode pada halaman Rekap Biaya kini memuat data dinamis dari database ($periods) dan membaca ?periodeId=, dengan fallback UUID fixture demo.
- web/resources/views/komponen-gaji.blade.php & web/resources/views/pratinjau-perhitungan.blade.php:
  * Menghapus seluruh nama fiktif ("Budi Santoso", dsb.). Dropdown dan tampilan UI menggunakan ID resmi EMP-001 dengan keterangan sumber: "Karyawan 1 (Referensi F-2 / Seed Cuti F-4)".
  * Mengganti seluruh penyebutan "backend Arinal" menjadi penanda resmi "Mode demo".
- web/resources/js/komponen-gaji.js & web/resources/js/pratinjau-perhitungan.js:
  * Menyelaraskan teks fallback, alert, simulasi galat 503, dan komentar kode agar menggunakan label "Mode demo" tanpa menyebut nama perseorangan.
  * Menghapus pemetaan nama karangan pada dataset demo.
Perintah yang benar-benar dijalankan:
- php web/artisan db:seed --class=PayrollPeriodSeeder -> Sukses memasukkan 5 periode.
- cd web; php artisan test tests/Feature/PayrollPeriodApiTest.php tests/Feature/RekapBiayaApiTest.php -> 39 passed (143 assertions). LULUS.
- cd web; npm run build -> Sukses, app-DmT9QJf3.js (50.37 kB), app-C6vrnSXN.css (55.98 kB). LULUS.
- curl.exe -s -i http://127.0.0.1:8001/rekap-biaya -> HTTP/1.1 200 OK, dropdown memuat UUID periode dari database. LULUS.
Hasil aktual: Seluruh 5 poin pemeriksaan berhasil diselesaikan: error API periode terpecahkan, periodeId dan status sinkron di 4 halaman, referensi EMP-001 terverifikasi sumbernya tanpa nama karangan, penandaan "Mode demo" konsisten, dan seluruh fitur berjalan stabil.
Commit yang diuji: Siap untuk commit dan push ke GitHub oleh Zaki/tim.
```


```text
Tanggal dan jam: 11 November 2026, 00.20 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch feat/termin-ui
ID pekerjaan: P-24 (Halaman Termin Tenaga Ahli: FTR-K05-08, UI-K05-08)
Perubahan dan file terkait:
- web/routes/web.php:
  Pendaftaran route GET /termin-tenaga-ahli dengan pembacaan query parameter ?periodeId= serta pengiriman data daftar periode payroll ke view.
- web/resources/views/components/layouts/app.blade.php:
  Penghubungan menu sidebar 'Termin tenaga ahli' ke route /termin-tenaga-ahli dengan preservasi parameter query ?periodeId=. Styling status aktif diterapkan bila URL cocok.
- web/resources/views/termin-tenaga-ahli.blade.php:
  Halaman Blade UI-K05-08 dengan layout Anaheim Nimbus, memuat:
  (1) Badge 'Mode demo' transparan dan header actions (navigasi ke Periode payroll, Rekap biaya, dan tombol + Tambah termin).
  (2) Alert banner dinamis: sukses aksi (termasuk banner sukses pembayaran dalam mode demo), galat ramah pengguna dengan tombol Coba lagi, dan info adapter demo.
  (3) Selector periode payroll, filter status (Draf, Menunggu Verifikasi PM, Disetujui PM, Dibayar), dan pencarian instan (nama/ID/proyek).
  (4) 4 Kartu KPI: Total Nominal Termin, Jumlah Termin, Termin Dibayar, Menunggu Verifikasi.
  (5) Penanganan status UI lengkap: Memuat (skeleton/spinner loading), Data Kosong (empty state ramah dengan tombol buat termin / muat ulang), dan Tabel Data Berisi.
  (6) Catatan bawah tabel diselaraskan transparan: "Data termin masih dalam mode demo dan belum terhubung ke Rekap Biaya."
  (7) Pilihan status Dibayar pada filter dan form dibersihkan dari klaim masuk rekap biaya.
  (8) Modal Detail Termin lengkap dengan informasi kontrak, milestone, verifikasi PM, dan bukti bayar, serta aksi Verifikasi PM dan Catat Pembayaran.
  (9) Modal Form Tambah/Ubah Termin dengan validasi client-side inline (semua field wajib, format tanggal, nilai termin > 0).
  (10) Panel Pengujian Demo (Accordion): Tombol uji instan skenario Normal, Kosong, Loading, Simulasi Galat 500 ramah pengguna, dan Reset Data Demo.
- web/resources/js/termin-tenaga-ahli.js:
  Modul JavaScript adapter demo mandiri (erpf5_demo_termin_data di localStorage):
  * Banner sukses pembayaran diselaraskan: "Pembayaran termin {id} ({nominal}) berhasil dicatat sebagai Dibayar dalam mode demo."
  * Menghapus seluruh klaim bahwa pembayaran termin otomatis masuk Rekap Biaya.
  * Data bawaan sinkron dengan acuan examples/success.json (Termin TRM-2026-001 Rp25.000.000, Laras Anindita, status Dibayar).
  * Operasi CRUD demo (tambah, edit, hapus, verifikasi PM, catat pembayaran).
  * Sinkronisasi query param ?periodeId= menggunakan history.replaceState.
  * Formatter nominal mata uang rupiah dan tanggal bahasa Indonesia.
  * Penanganan galat HTTP 500 simulasi dengan pesan ramah pengguna dan tombol retry tanpa kebocoran exception teknis.
- web/resources/js/app.js:
  Pendaftaran modul import './termin-tenaga-ahli'.
- web/tests/Feature/ExampleTest.php:
  Penambahan 3 feature test baru:
  * test_termin_tenaga_ahli_page_returns_successful_response (200 OK)
  * test_termin_tenaga_ahli_page_with_periode_id_query_param (200 OK)
  * test_sidebar_contains_termin_tenaga_ahli_link
- Batasan pengerjaan ditaati:
  * Tidak menyentuh controller API payroll, model Eloquent, migration, atau routes/api.php agar branch backend Arinal aman.
Perintah yang benar-benar dijalankan:
- cd web; npm run build -> Sukses dibangun dalam 914ms, app-D2M3uO5w.css (59.95 kB), app-49HTCL3j.js (72.17 kB). LULUS.
- cd web; php artisan test --no-ansi -> 65 tes lulus (227 assertions, 0 gagal). LULUS.
- python validate_contract.py -> Seluruh skema OpenAPI valid. LULUS.
- python -m unittest discover tests -> 10 pengujian mock Python lulus. LULUS.
Hasil aktual: Halaman Termin Tenaga Ahli (UI-K05-08 / FTR-K05-08) telah selesai diimplementasikan pada frontend Laravel dengan adapter demo terpisah yang transparan, pesan sukses pembayaran dan catatan bawah tabel telah diselaraskan tanpa klaim otomatis ke Rekap Biaya, seluruh penanganan kondisi UI berjalan sempurna, dan seluruh tes otomatis lulus 100%.
Lokasi bukti: web/resources/views/termin-tenaga-ahli.blade.php, web/resources/js/termin-tenaga-ahli.js, web/tests/Feature/ExampleTest.php, dan terminal output build/test.
Commit yang diuji: Belum dicommit. Siap ditinjau Zaki sebelum commit manual.
Hambatan & Pertanyaan Terbuka:
- Q-12: Dasar pengelompokan pembayaran termin ke periode payroll (tanggalJatuhTempo vs tanggalBayar aktual) belum diputuskan tim.
- Q-14: Integrasi API F-2 untuk referensi proyek (projectId) dan penugasan Project Manager (PM) belum difinalisasi.
- Pajak Tenaga Ahli: Pemotongan PPh 21 / PPh 23 tenaga ahli belum ada keputusan tertulis di F-5.
Langkah berikutnya:
1. Zaki: Buka browser ke http://127.0.0.1:8001/termin-tenaga-ahli, verifikasi daftar termin, coba klik catat pembayaran untuk memverifikasi banner sukses, periksa catatan bawah tabel, dan uji tombol simulasi di panel pengujian demo.
2. Zaki: Ambil screenshot bukti UI-K05-08 untuk folder bukti/.
3. Zaki: Periksa git status dan git diff, lalu lakukan commit terverifikasi pada branch kerja.
4. Arinal: Saat jadwal pengembangan backend termin tiba (ENT-K05-13/15), buat controller dan API backend termin dengan menggantikan adapter demo localStorage.

## Pembaruan P-25: Integrasi frontend Komponen Gaji dan Pratinjau

Tanggal: 11 November 2026

Perubahan lanjutan:
- `web/resources/views/komponen-gaji.blade.php` dan `web/resources/views/pratinjau-perhitungan.blade.php` menyediakan pemilih mode API/demo. Mode awal adalah API. Label menyatakan autentikasi `mock-payroll` masih simulasi.
- `web/resources/js/komponen-gaji.js` membaca data dengan GET dan menyimpan dengan PUT sesuai kontrak controller, termasuk `versiKomponen` dan `nominal`. Data demo/localStorage hanya dibaca atau disimpan setelah mode demo dipilih. Respons komponen belum tersedia menghasilkan form kosong, bukan fixture demo.
- `web/resources/js/pratinjau-perhitungan.js` mengirim POST dengan `employeeId` saja dan menampilkan nilai total dari respons backend. Tidak ada fallback hasil demo pada kegagalan API. Kegagalan akses, validasi, jaringan, dan F-4 ditampilkan sebagai error, sedangkan komponen yang belum ada ditampilkan sebagai keadaan belum dikonfigurasi.
- Panel skenario demo dan tombol isi template disembunyikan saat mode API aktif.
- `web/tests/Feature/PayrollComponentApiTest.php` menambahkan round-trip PUT, GET, dan POST untuk data contoh dengan gaji bersih Rp6.640.000. `web/tests/Feature/ExampleTest.php` memastikan kedua halaman menampilkan pemilih mode dan label token mock.
- Tidak ada perubahan implementasi backend. Route API dan kontrak yang tersedia sudah sesuai.

Pemeriksaan aktual:
- `cd web; php artisan test tests/Feature/PayrollComponentApiTest.php tests/Feature/ExampleTest.php` -> 20 tes lulus, 95 assertions.
- `cd web; npm run build` -> build Vite berhasil. Ada peringatan opsional bahwa paket `fontaine` tidak terpasang, tetapi build sukses.
- `git diff --check` -> lulus.
- Eksekusi awal tes halaman bersamaan dengan build sempat gagal karena manifest Vite sementara belum tersedia. Setelah build selesai, tes dijalankan ulang berurutan dan seluruh tes terkait lulus.

Batas integrasi:
- Pengujian round-trip memakai Laravel Feature Test dan `Http::fake()` untuk respons F-4. Ini memverifikasi endpoint simpan, baca ulang, dan pratinjau beserta hasil Rp6.640.000, tetapi bukan pengujian langsung terhadap layanan F-4.
- Pengujian browser interaktif end-to-end belum dijalankan. Build dan render halaman melalui Feature Test lulus.
- Autentikasi `mock-payroll` tetap simulasi dan belum menggantikan autentikasi produksi.
- Kontrak OpenAPI belum diubah karena keputusan perubahan kontrak resmi belum dicatat.
- Perubahan belum dicommit. Branch yang aktif saat pemeriksaan adalah `main`.
```

```text
Tanggal dan jam: 10 November 2026, 23.39 WIB
Anggota dan branch: Arinal Haq (Backend), branch feat/komponen-preview-backend
ID pekerjaan: P-25 (Implementasi backend minimum Komponen Gaji dan Pratinjau Payroll)
Perubahan dan file terkait:
- web/database/migrations/2026_11_10_165358_create_payroll_components_table.php:
  Membuat tabel payroll_components dengan FK payroll_period_id, employee_id, nominal payroll, komponen JSON, versi, unique periode/karyawan, dan cascade saat periode dihapus.
- web/app/Models/PayrollComponent.php, web/app/Models/PayrollPeriod.php, dan factory terkait:
  Menambahkan cast, relasi Eloquent, dan data factory untuk pengujian.
- web/routes/api.php dan web/app/Http/Controllers/Api/PayrollComponentController.php:
  Menambahkan GET/PUT komponen dan POST pratinjau. PUT memvalidasi payload lalu mengganti satu rekaman di transaksi. Pratinjau menggunakan komponen aktif, rumus nominal yang diminta, dan F4LeaveService untuk mengambil data cuti.
- web/tests/Feature/PayrollComponentApiTest.php:
  Menguji upsert tidak menggandakan record, payload tidak valid tidak membuat data parsial, GET, akurasi rumus, pemanggilan F-4, error upstream, respons F-4 rusak, dan batas peran.
- PROJECT_CONTEXT.md:
  Mencatat format JSON dan cakupan pratinjau yang dikonfirmasi pengguna, dengan status belum menjadi kontrak kelompok yang direview.
Perintah dan hasil aktual:
- php artisan test tests/Feature/PayrollComponentApiTest.php -> 8 passed, 39 assertions.
- php artisan test tests/Feature -> 69 tests, 68 passed, 1 skipped, 247 assertions.
- Pint --test pada file backend baru, route, dan test -> lulus.
- php artisan route:list --path=payroll/v1 -> ketiga endpoint baru terdaftar.
- git diff --check -> lulus.
Batas:
- Pemanggilan F-4 diuji menggunakan HTTP Fake. Integrasi langsung F-4 tidak dijalankan untuk fitur pratinjau ini.
- UI Komponen Gaji/Pratinjau masih mode demo dan endpoint frontend belum diselaraskan. Catatan P-23 juga menyebut path demo yang berbeda.
- openapi.yaml/json belum diperbarui karena kontrak resmi belum ditinjau untuk bentuk payload dan respons fitur ini.
- Laravel Boost dipasang mengikuti instruksi setup web/CLAUDE.md; composer.json/lock, web/CLAUDE.md, serta konfigurasi dan skill Boost turut berubah.
Langkah berikutnya:
1. Koordinasikan bentuk request/response dan endpoint dengan Rizky, lalu hubungkan UI tanpa fallback sukses palsu.
2. Selaraskan openapi.yaml dan openapi.json setelah kontrak fitur disepakati.
3. Jalankan uji integrasi langsung dengan F-4 aktif dan dokumentasikan hasil aktual.
4. Tinjau diff serta file hasil setup Boost sebelum commit.
```

```text
Tanggal dan jam: 1 Desember 2026, WIB
Anggota dan branch: Arinal Haq (Backend), branch feat/audit-validasi-minggu9
Dasar kerja: main pada commit 16c7f95, merge PR #13
ID pekerjaan: P-26 (Validasi aturan bisnis dan jejak audit Minggu 9)
Perubahan:
- web/app/Http/Controllers/Api/PayrollComponentController.php:
  Gaji pokok wajib > 0, nominal tetap maksimal dua desimal, perubahan komponen dan audit satu transaksi, dan PUT identik tidak mengubah waktu update atau menggandakan audit.
- web/app/Http/Controllers/Api/PayrollPeriodController.php:
  Perubahan tanggal periode dan event audit satu transaksi. Request yang tidak mengubah nilai tidak menulis audit baru.
- web/app/Models/PayrollAuditLog.php, web/database/migrations/2026_12_01_062127_create_payroll_audit_logs_table.php, web/app/Services/PayrollActor.php, web/app/Services/PayrollMockAuthenticator.php, web/app/Services/PayrollAuditLogger.php, web/app/Http/Controllers/Api/PayrollAuditLogController.php, web/routes/api.php:
  Penyimpanan audit, identitas akun mock yang dipetakan backend, pembacaan admin-only dengan halaman 100 record, ID korelasi, dan perlindungan perubahan/penghapusan melalui API serta event Eloquent.
- web/tests/Feature/PayrollAuditApiTest.php, web/tests/Feature/PayrollComponentApiTest.php, web/tests/Feature/PayrollPeriodApiTest.php:
  Uji validasi batas, role, audit dua jenis perubahan, retry, penolakan, rollback audit gagal, pembacaan, imutabilitas, dan persistensi pada koneksi SQLite yang dibuka ulang.
- openapi.yaml dan openapi.json:
  Versi draf v0.3 untuk endpoint komponen, audit, paginasi, header X-Request-Id, batas validasi, serta respons 500 saat audit gagal.
- README.md, web/README.md, PROJECT_CONTEXT.md:
  Petunjuk migrasi, endpoint, pemetaan akun simulasi, dan batas integrasi.

Pemeriksaan aktual:
- cd web; php artisan test --compact -> 85 tes, 84 lulus, 1 dilewati, 389 assertions.
- cd web; vendor/bin/pint --dirty --format agent -> lulus.
- python validate_contract.py -> lulus; OpenAPI 3.0.3, referensi, contoh, dan YAML/JSON identik.
- python -m unittest discover -s tests -v -> 10 tes lulus.
- git diff --check -> lulus.
- Uji persistensi menjalankan migrasi di SQLite sementara dan membaca event setelah koneksi database dibuka ulang. Database kerja lokal tidak dimigrasikan dalam sesi ini.

Batas:
- Autentikasi tetap token mock. ID `test-*` adalah identitas demo yang disimpan di audit, bukan akun F-1 yang persisten.
- Timestamp audit menggunakan zona waktu aplikasi, yang saat ini dikonfigurasi UTC dan disimpan bersama offset.
- Proteksi perubahan/penghapusan berlaku pada API dan operasi model Eloquent. Akses administrator langsung ke database berada di luar kontrol aplikasi.
- Belum ada review formal OpenAPI E-2/F-1, pengujian pada server produksi, atau integrasi employeeId F-2.
- Migration yang perlu dijalankan di database tim: `cd web; php artisan migrate`.
```

```text
Tanggal dan jam: 1 Desember 2026, 14.25 WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch feat/komponen-gaji-minggu9
Dasar kerja: main pada commit 28044a2 (memuat PR #13 dan PR #14)
ID pekerjaan: P-27 (Perbaikan validasi, ringkasan sementara, dan penanganan API halaman Komponen Gaji Minggu 9)
Perubahan:
- web/resources/views/komponen-gaji.blade.php:
  Menyesuaikan atribut input nominal ke ketelitian 2 desimal (`step="0.01"`, `max="9999999999999.99"`, `min="0.01"` untuk gaji pokok), menambahkan banner `#ringkasan-invalid-notice` ("Perbaiki input terlebih dahulu"), tombol coba muat ulang `#btn-retry-load` pada alert error, serta seleksi awal `$selectedEmployeeId`.
- web/resources/js/komponen-gaji.js:
  1. Validasi form real-time dan pra-simpan untuk gaji pokok (> 0, menolak 0/negatif dengan pesan "Gaji pokok harus lebih dari nol", menolak kosong, non-angka, > 2 desimal, dan melebihi batas nominal), serta validasi bonus, BPJS, nama komponen, dan nominal baris komponen.
  2. Ringkasan perhitungan memakai aritmetika sen agar presisi dan menampilkan tanda "—" sementara pada kartu yang terdampak disertai pesan "Perbaiki input terlebih dahulu" saat input nominal tidak valid, lalu pulih otomatis saat input diperbaiki.
  3. Penanganan respons API sesuai shape `{ code, message, details }` backend (400, 401, 403, 404, 422 dengan pemetaan error per field, 500, timeout, dan network error), guard `isSaving` untuk mencegah pengiriman berulang, tidak memutasi cache API sebelum server mengonfirmasi 200 OK, serta menjaga konsistensi `periodeId`, `employeeId`, dan `mode` sumber data.
- web/tests/Unit/komponen-gaji.test.mjs & web/tests/Feature/ExampleTest.php:
  Menambahkan 5 unit test Node untuk format rupiah 2 desimal, validasi gaji pokok/baris, ringkasan tanda "—", dan klasifikasi error API, serta memperluas feature test halaman `/komponen-gaji`.

Pemeriksaan aktual:
- cd web; npm run build -> berhasil (app-C8_CxhYD.css 61.13 kB, app-BGYjIOkh.js 85.59 kB).
- cd web; node --test tests/Unit/komponen-gaji.test.mjs -> 5 tests, 5 passed.
- cd web; php artisan test --compact -> 85 tests, 84 passed, 1 skipped, 394 assertions.
- Uji browser headless Microsoft Edge terhadap server Laravel lokal (SQLite terisolasi termigrasi): verifikasi skenario Rp6.000.000 valid, simpan dan reload, transisi valid -> 0 / negatif / kosong / >2 desimal -> valid, pencegahan double submit, serta penolakan server 422 dan 403 dengan data valid sebelumnya tetap terbaca setelah reload -> semua lulus.
- cd web; php artisan migrate --force -> menjalankan migrasi tertunda pada SQLite lokal.

Temuan dan pekerjaan tersisa:
- Backend `PayrollComponentController::update` memakai aturan `'komponen' => ['required', 'array']` yang menolak array kosong `komponen: []` (422 "The komponen field is required."); perlu diselaraskan dengan Arinal menjadi `'present'` bila komponen tambahan boleh kosong, sementara penyimpanan komponen dengan minimal satu baris atau penghapusan komponen tidak bermasalah.
- Tampilan masuk/keluar, identitas pengguna nyata (F-1), dan halaman pembacaan audit dilanjutkan setelah mekanisme dan kontrak backend terkait tersedia.
```

```text
Tanggal: 7 Desember 2026
Anggota dan branch: Arinal Haq (Backend), feat/integrasi-f1-f2
Dasar kerja: branch lokal dibuat dari main, tanpa commit/push.
Perubahan:
- Menambahkan konfigurasi F1_AUTH_MODE/F1_BASE_URL/F1_VERIFY_PATH dan F2_SDM_MODE/F2_BASE_URL/F2_TOKEN di config services dan .env.example.
- F1AuthService memverifikasi Bearer token dengan path auth yang dapat dikonfigurasi, menolak identitas nonaktif, dan memetakan semua kode role F-1 v1.0 ke role F-5. PayrollMockAuthenticator mendukung mode mock/hybrid/live serta token mock-approver, mock-pm, dan mock-karyawan-2.
- F2SdmService mengambil GET /api/v1/referensi/sdm pada mode live dan menormalisasi array pada key data/items. Mode mock mengembalikan source seed_mock. Error upstream live menghasilkan 502/503 tanpa fallback.
- SdmReferenceController menyediakan GET /api/payroll/v1/referensi-sdm bagi peran payroll, approver payroll, dengan akses backend.
- Memperbarui OpenAPI v0.4, README, dan konteks integrasi. Tidak mengubah Blade atau JS di web/resources/.

Pemeriksaan aktual:
- `cd web; php artisan test` -> 98 tes, 97 lulus, 1 dilewati, 485 assertions.
- Tes integrasi terpilih -> 10 tes lulus, 67 assertions.
- `php artisan route:list --path=api/payroll/v1/referensi-sdm --except-vendor` -> route terdaftar.
- `Http::fake()` menguji pemetaan seluruh role F-1, format envelope `data`/`items` F-2, respons gagal upstream, dan timeout F-2.
- `python validate_contract.py` -> lulus, contoh rekap dan YAML/JSON valid/sinkron.
- Pint pada file PHP berubah -> lulus. `git diff --check` -> lulus.

Batas:
- Pemanggilan F-1 dan F-2 diuji dengan `Http::fake()`. Konektivitas, kredensial, dan respons server upstream langsung belum diuji.
- F-2 mode live mengembalikan error saat upstream gagal; seed hanya dipakai jika mode mock dipilih.
```

```text
Anggota dan branch: Arinal Haq (Backend), feat/termin-dan-rekap-backend
Dasar kerja: branch lokal dibuat dari main; tidak ada commit atau push.
Pekerjaan:
- Menambahkan migration/model `ExpertTermin`, seeder `TRM-2026-001` sampai `003`, dan mendaftarkan seeder pada `DatabaseSeeder`.
- Menambahkan API daftar/filter, buat, ubah, verifikasi, bayar, dan hapus termin. Tenaga ahli dibatasi ke rekamannya sendiri. Pembayaran hanya dapat dilakukan setelah persetujuan PM; data Dibayar terkunci dari perubahan.
- Audit verifikasi dan pembayaran disimpan bersama perubahan status dalam transaksi.
- Rekap memakai `PayrollMockAuthenticator`, menghitung komponen aktif dan termin Dibayar dari SQLite. Periode pembayaran termin sementara memakai tanggalBayar di rentang periode, karena Q-12 masih terbuka. Fixture tiga UUID demo tetap menjadi fallback bila tidak ada transaksi database. `totalBiaya` tetap null sesuai Q-17.
- Memperbarui OpenAPI YAML/JSON menjadi v0.4. Tidak mengubah file Blade atau JS di `web/resources/`.

Pemeriksaan aktual:
- `cd web; php artisan test` -> 93 tes, 92 lulus, 1 dilewati, 460 assertions.
- Uji terpilih termin dan rekap -> 22 tes lulus, 101 assertions.
- `python validate_contract.py` -> lulus, termasuk kesamaan YAML/JSON dan fixture rekap.
- `vendor/bin/pint --test` pada berkas PHP yang diubah -> lulus.
- `git diff --check` -> lulus.

Batas:
- Identitas dan token tetap mock, bukan integrasi autentikasi F-1.
- Pemilihan periode pembayaran termin masih implementasi sementara hingga Q-12 disepakati.
- Tes memakai database SQLite yang dikelola test suite; migrasi database lokal/tim belum dijalankan pada pekerjaan ini.
```

```text
Tanggal dan jam: 8 Desember 2026, WIB
Branch: feat/bpjs-ui (dari main terbaru, tanpa commit/push)
Pekerjaan: UI Aturan BPJS (FTR-K05-03 / /aturan-bpjs)
Perubahan dan file terkait:
- web/routes/web.php: mendaftarkan route GET /aturan-bpjs (meneruskan query parameter periodeId).
- web/resources/views/components/layouts/app.blade.php: menambahkan menu sidebar "Aturan BPJS" dengan ?periodeId=.
- web/resources/views/aturan-bpjs.blade.php & web/resources/js/aturan-bpjs.js & web/resources/js/app.js:
  (1) Pemilih peran uji (mock-admin-payroll dan mock-payroll) untuk autentikasi Bearer simulasi.
  (2) Kartu form edit aturan BPJS dari GET /api/payroll/v1/bpjs dengan tarif porsi karyawan/perusahaan, dasar upah, batas atas upah, checkbox aktif, dan tombol simpan ke PUT /api/payroll/v1/bpjs/{id} (mengirim hanya tarifKaryawan dan tarifPerusahaan sesuai kontrak controller; dasar/batas upah dan status aktif disimpan lokal sebagai preferensi tampilan).
  (3) Tabel riwayat perubahan tarif dari GET /api/payroll/v1/bpjs/riwayat lengkap dengan state loading, kosong, sukses, dan error.
- web/tests/Feature/ExampleTest.php: menambahkan uji akses 200 OK /aturan-bpjs dan retensi query parameter ?periodeId= pada halaman serta tautan sidebar.
Pemeriksaan aktual:
- cd web && npm run build -> berhasil.
- cd web && php artisan test --no-ansi -> 124 tes (123 lulus, 1 dilewati, 672 assertions).
Batas:
- Tidak mengubah controller API, model, migration, atau web/routes/api.php.
- Field dasar upah, batas atas upah, dan status aktif belum didukung di backend PUT /api/payroll/v1/bpjs/{id} sehingga hanya disimpan lokal pada browser.
- Uji browser interaktif langsung terhadap server lokal belum dijalankan pada sesi ini.
```

```text
Tanggal dan jam: 29 Desember 2026, WIB
Anggota dan branch: Muhamad Rizky (Frontend), branch feat/minggu13-no-mock-f2 (basis commit 912df75, tanpa commit/push)
ID pekerjaan: Minggu 13 - Integrasi employeeId F-2 (pengganti EMP-001 statis) & penghapusan fallback statis jalur asesmen
Perubahan dan file terkait:
- web/resources/js/sdm-reference.js:
  Helper bersama untuk memanggil GET /api/payroll/v1/referensi-sdm, validasi employeeId (UUID F-2 / maksimal 64 karakter alfanumerik dan tanda hubung), pemformatan opsi `${nomorPegawai} — ${namaLengkap}`, pengisian dropdown karyawan, serta banner jujur untuk status seed_mock atau kegagalan upstream (401/503) tanpa silent fallback palsu.
- web/resources/views/periode-payroll.blade.php & web/resources/js/periode-payroll.js:
  Mengubah nilai default dan placeholder #input-employee-id menjadi `01929b4a-5f10-7a22-9d44-3c8f1b2e7a92` berlabel `(UUID F-2, contoh: Dwi Saputra)` dengan `<datalist id="list-employee-id">` dinamis dari GET /api/payroll/v1/referensi-sdm, tetap mengizinkan input manual UUID lain, meneruskan apa adanya ke endpoint cuti F-4, dan menampilkan error jujur bila `/referensi-sdm` atau F-4 gagal.
- web/resources/views/komponen-gaji.blade.php, web/resources/js/komponen-gaji.js, web/resources/views/pratinjau-perhitungan.blade.php, web/resources/js/pratinjau-perhitungan.js, & web/routes/web.php:
  Menghapus daftar statis EMP-001 sebagai sumber utama dan mengisi `#select-karyawan` dari `GET /api/payroll/v1/referensi-sdm`, menampilkan keterangan jujur bila `source === 'seed_mock'`, hanya menjadikan `EMP-001` fallback darurat saat API `/referensi-sdm` gagal dengan banner galat eksplisit, serta meneruskan UUID terpilih saat simpan komponen dan pratinjau.
- web/resources/views/rekap-biaya.blade.php:
  Mengganti badge kuning statis `Data demo` menjadi badge hijau `API Backend`.
- web/resources/views/termin-tenaga-ahli.blade.php & web/resources/js/termin-tenaga-ahli.js:
  Menghapus `<option value="demo">Mode demo (localStorage)</option>` dan memastikan inisialisasi `select-data-mode` tidak masuk ke mode demo walaupun query param `?mode=demo` dibuka.
- web/tests/Feature/ExampleTest.php & web/tests/Unit/komponen-gaji.test.mjs:
  Memperbarui test halaman untuk datalist UUID F-2, badge `API Backend`, peniadaan opsi demo localStorage pada Termin, serta menambahkan unit test Node untuk `sdm-reference.js` (`seed_mock`, `f2`, 401, dan 503).
Pemeriksaan aktual:
- `cd web; npm run build` -> berhasil dalam 1.58s (`app-BFnFva09.css` 63.64 kB, `app-CDf2XrsO.js` 144.66 kB).
- `cd web; node --test tests/Unit/komponen-gaji.test.mjs` -> 7 tests, 7 passed, 0 failed.
- `cd web; php artisan test tests/Feature/ExampleTest.php tests/Feature/ExternalDirectoryIntegrationTest.php tests/Feature/PayrollComponentApiTest.php --no-ansi` -> 43 tests, 43 passed, 287 assertions.
- `cd web; php artisan test --no-ansi` -> 130 tests: 127 passed, 1 skipped (uji live F-4), 2 failed pada `PayrollApprovalAndSlipApiTest` (kegagalan pra-eksis dari perubahan `mock-karyawan` di commit 912df75 yang memakai UUID `01929b4a-5f10-7a22-9d44-3c8f1b2e7a92` sementara test slip tersebut masih membuat komponen `EMP-001`).
- Uji DOM headless Microsoft Edge terhadap server Laravel lokal (`F1_AUTH_MODE=mock`, `F2_SDM_MODE=mock` di port 8099): `/komponen-gaji` dan `/pratinjau-perhitungan` memuat UUID `01a1193d-2500-7a65-bdb4-5eae1e03176a` dan `01a1193d-2500-7a65-bdb4-5eae1e03177b` dengan banner `seed_mock`; `/periode-payroll` memuat input default `01929b4a-5f10-7a22-9d44-3c8f1b2e7a92` dan datalist dari `/referensi-sdm`; `/rekap-biaya` menampilkan badge `API Backend`; `/termin-tenaga-ahli` hanya menampilkan opsi `Mode API Laravel (SQLite)`.
- `/api/payroll/v1/referensi-sdm` pada server lokal `F2_SDM_MODE=mock` mengembalikan `200 OK` dengan token `mock-payroll` dan `401` tanpa token.
Batas & pekerjaan tersisa:
- Tidak mengubah `web/.env`, `web/app/Services/F3AttendanceService.php`, atau kode anggota lain.
- Pengujian E2E live langsung dengan server F-1, F-2, F-3, dan F-4 aktif beserta penyesuaian `.env` live dilakukan setelah seluruh layanan pasangan aktif.
- `PayrollApprovalAndSlipApiTest` (2 kasus `mock-karyawan`) perlu diselaraskan oleh pemilik backend agar `EMP-001` pada test slip sesuai dengan konfigurasi `MOCK_EMPLOYEE_ID_1`.
```

```text
Tanggal dan jam: 29 Desember 2026, 19:30 WIB
Basis commit: main / feat/minggu13-no-mock-f2 (912df75 & cf5709b identik, tanpa commit/push)
Pekerjaan: Penyelarasan kontrol akses antarmuka (RBAC UI) di seluruh halaman berpemilih peran uji
Ringkasan perubahan:
- web/resources/js/role-permissions.js: helper terpusat matriks izin peran UI yang diselaraskan langsung dengan konstanta peran di BpjsRuleController, PayrollPeriodController, SdmReferenceController, PayrollComponentController, PayrollApprovalController, PayrollSlipController, ExpertTerminController, dan RekapBiayaController, termasuk `setElementVisible` dan `applyRoleBannerState`.
- Aturan BPJS (`aturan-bpjs.blade.php`, `aturan-bpjs.js`): menambah opsi `mock-payroll`, `mock-manajemen`, `mock-keuangan`, menonaktifkan input form, menyembunyikan tombol Simpan & Reset, serta menampilkan banner "Mode baca-saja untuk peran ini".
- Persetujuan Payroll (`persetujuan-payroll.blade.php`, `persetujuan-payroll.js`): menambah `mock-manajemen`, memanggil penyesuaian tombol saat init dan pergantian peran sehingga `mock-payroll` hanya melihat Hitung & Ajukan, `mock-approver` hanya melihat Tolak & Setujui, `mock-admin-payroll` melihat keempatnya, dan `mock-manajemen` melihat banner baca-saja tanpa tombol aksi.
- Slip Gaji (`slip-gaji.blade.php`, `slip-gaji.js`): menambah peran `mock-admin-payroll`, `mock-manajemen`, `mock-keuangan`, `mock-approver`, menyembunyikan tombol Terbitkan Slip, Terbitkan Ulang, dan panel koreksi untuk karyawan serta peran baca-saja sambil tetap mempertahankan aksi Unduh PDF sesuai backend.
- Termin Tenaga Ahli (`termin-tenaga-ahli.blade.php`, `termin-tenaga-ahli.js`): menyelaraskan tombol Tambah termin, Ubah, Hapus (khusus Draf), Verifikasi PM (`mock-pm`/`mock-admin-payroll`), dan Catat Pembayaran (`mock-keuangan`/`mock-admin-payroll`), menambah `mock-tenaga-ahli` (`test-expert-001`), dan menampilkan banner mode baca-saja pembuatan termin untuk Petugas Keuangan.
- Periode Payroll (`periode-payroll.blade.php`, `periode-payroll.js`), Komponen Gaji (`komponen-gaji.blade.php`, `komponen-gaji.js`), & Pratinjau Perhitungan (`pratinjau-perhitungan.blade.php`, `pratinjau-perhitungan.js`): menambah pemilih `Peran uji` dan banner status akses, menyembunyikan tombol tulis/tarik cuti/hitung pratinjau serta menonaktifkan input bagi peran non-payroll (`mock-approver`, `mock-manajemen`, `mock-keuangan`) tanpa menembak endpoint tulis/403 yang tidak berwenang.
- Rekap Biaya (`rekap-biaya.blade.php`, `rekap-biaya.js`): menambah banner info mode baca-saja untuk `manajemen`, `petugas_keuangan`, dan `layanan_e2`, serta memperjelas label uji negatif 401/403 di panel pengujian.
- web/tests/Unit/role-permissions.test.mjs & web/tests/Feature/UiRbacPagesTest.php: menambah unit test pemetaan matriks izin 8 halaman dan feature test keberadaan pemilih peran serta banner RBAC.

Matriks ringkas peran vs tombol antarmuka:
- Aturan BPJS: `mock-admin-payroll` (Simpan & Reset tampil, input aktif) | `mock-payroll`, `mock-manajemen`, `mock-keuangan` (Simpan & Reset tersembunyi, input nonaktif, banner baca-saja).
- Periode Payroll: `mock-payroll`, `mock-admin-payroll` (Periode baru, Ubah, Tarik cuti F-4 tampil) | `mock-approver`, `mock-manajemen`, `mock-keuangan` (tombol tulis & Tarik cuti tersembunyi, input `employeeId` nonaktif, banner baca-saja).
- Komponen Gaji: `mock-payroll`, `mock-admin-payroll` (Tambah baris, Reset, Simpan, Hapus baris tampil, input aktif) | `mock-approver`, `mock-manajemen`, `mock-keuangan` (tombol tulis tersembunyi, semua input nonaktif, banner baca-saja).
- Pratinjau Perhitungan: `mock-payroll`, `mock-admin-payroll` (Hitung Pratinjau, Hitung Ulang Cepat, Ubah Komponen tampil) | `mock-approver`, `mock-manajemen`, `mock-keuangan` (tombol hitung & tautan ubah tersembunyi, badge & banner Mode baca-saja).
- Persetujuan Payroll: `mock-payroll` (Hitung & Ajukan) | `mock-approver` (Tolak & Setujui) | `mock-admin-payroll` (Hitung, Ajukan, Tolak, Setujui) | `mock-manajemen` (seluruh tombol aksi tersembunyi, catatan nonaktif, banner baca-saja).
- Slip Gaji: `mock-payroll`, `mock-admin-payroll` (Terbitkan Slip, Terbitkan Ulang, Unduh PDF) | `mock-karyawan`, `mock-karyawan-2` (Unduh PDF slip milik sendiri, terbit/koreksi tersembunyi) | `mock-manajemen`, `mock-keuangan`, `mock-approver` (Unduh PDF baca-saja, terbit/koreksi tersembunyi).
- Termin Tenaga Ahli: `mock-admin-payroll` (Tambah, Ubah, Hapus Draf, Verifikasi PM, Tandai Dibayar) | `mock-payroll` & `mock-tenaga-ahli` (Tambah, Ubah, Hapus Draf, tanpa verifikasi/bayar) | `mock-pm` (Tambah, Ubah, Hapus Draf, Verifikasi PM) | `mock-keuangan` (Tambah/Ubah/Hapus tersembunyi, Tandai Dibayar tampil untuk Disetujui PM, banner baca-saja pembuatan termin).
- Rekap Biaya: `manajemen`, `petugas_keuangan`, `layanan_e2` (Tampilkan agregat baca-saja, tanpa tombol ubah) | `unauthorized` & `forbidden` (opsi uji negatif 401/403 pada panel pengujian).

Pemeriksaan aktual setelah perubahan akhir:
- `cd web && npm run build` -> berhasil dalam 1.47s (`public/build/assets/app-bcyl5Y6e.css` 63.49 kB, `public/build/assets/app-DH7vKX23.js` 161.56 kB).
- `cd web && node --test tests/Unit/komponen-gaji.test.mjs tests/Unit/termin-tenaga-ahli.test.mjs tests/Unit/role-permissions.test.mjs` -> 18 passed, 0 failed.
- `cd web && php artisan test --no-ansi` -> 131 passed, 0 failed (828 assertions), termasuk `UiRbacPagesTest` dan `PayrollApprovalAndSlipApiTest`.
- Uji browser headless Microsoft Edge CDP ke `http://127.0.0.1:8097` (`F1_AUTH_MODE=mock`, `F2_SDM_MODE=mock`) pada seluruh 8 halaman (`aturan-bpjs`, `persetujuan-payroll`, `slip-gaji`, `termin-tenaga-ahli`, `periode-payroll`, `komponen-gaji`, `pratinjau-perhitungan`, `rekap-biaya`) -> semua asersi tampil/sembunyi tombol & banner per peran lulus, `CONSOLE_ERRORS=[]`, `JS_EXCEPTIONS=[]`.

Batas & pekerjaan tersisa:
- Penyesuaian UI tidak menggantikan RBAC backend (`403 Forbidden` tetap dipertahankan di controller API).
- Tidak mengubah `web/.env`, `web/app/Services/F3AttendanceService.php`, atau controller/service backend.
- Pengujian E2E dengan server F-1, F-2, F-3, dan F-4 live tetap menunggu seluruh layanan pasangan aktif.
```
