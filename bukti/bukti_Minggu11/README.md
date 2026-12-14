# Bukti Pengujian Minggu 11 — Kelompok 5 Kelas F (F-5)

Repositori: https://github.com/GalangDhaffa/Proyek_Perangkat_Lunak_F-5 (branch: `main`, SHA perbaikan: `de79d8193ad5f03f00a0ee149f661ad482ab70a2`)
Acuan kontrak API: `openapi.yaml` / `openapi.json` (v0.3/v0.4) dan `F5_Minggu11_Postman_Collection.json`

## Indeks Bukti (B-01 s.d. B-06)

| ID | Berkas / Rujukan | Keterangan |
|---|---|---|
| B-01 | `B01_PHPUnit_Minggu11_129_Passed.png` & `../minggu10/` (`B01_Cuti_F4_Live.png`, `B04_Auth_F1_dan_SDM_F2.png`) | Hasil `F1_AUTH_MODE=mock php artisan test --no-ansi` (129 passed, 0 failed, 728 assertions, 1 skipped saat F-4 offline) serta bukti live F-1, F-2, F-4. |
| B-02 | `B02_Slip_Gaji_Desktop_Payroll.png` | Perbaikan `BUG-INT-06`: kolom `GAJI BERSIH` pada `/slip-gaji` tampil `Rp6.640.000` (sesuai PDF). |
| B-03 | `B03a_Hak_Akses_Karyawan_EMP001.png`, `B03b_Hak_Akses_Ditolak_403.png`, `B03c_Isolasi_Data_EMP002.png` | Uji hak akses `/slip-gaji`: tombol `Terbitkan Ulang` & `Terbitkan Slip` tersembunyi pada `mock-karyawan`, penolakan `403 FORBIDDEN`, dan isolasi `0 slip` pada `mock-karyawan-2`. |
| B-04 | `B04_Tampilan_Ponsel_Slip_Gaji.png` | Uji tampilan ponsel (`390x844` Chrome DevTools) setelah perbaikan sidebar drawer mobile pada `app.blade.php`. |
| B-05 | `../minggu10/B03_Alur_Inti_SQLite_F5.png` | Verifikasi termin tenaga ahli (`Oktober 2026`, 3 termin Rp50.000.000 total, Rp25.000.000 `Dibayar`). |
| B-06 | Bukti Postman Kelompok E-2 (`https://github.com/Diana-museo/proyek-perangkat-lunak-E2`, SHA `1b41543b41aa96963fce8a8db60d19c8e7da3e3e`) | Uji langsung `API-K05-01` oleh E-2: `200 OK` (583 ms), `401 UNAUTHORIZED` (422 ms), dan `404 PERIODE_NOT_FOUND` (514 ms). |
