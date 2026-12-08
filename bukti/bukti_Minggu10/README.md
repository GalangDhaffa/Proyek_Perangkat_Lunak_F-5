# Indeks Bukti Minggu 10 — Kelompok F-5

- **Repo F-5 (`main`):** `GalangDhaffa/Proyek_Perangkat_Lunak_F-5` (`ac0099143abf0eafb21ab0342f47b21dd1546f99`)
- **Repo F-1 (`main`, v0.8.0):** `Izra29/PPL_F1` (`6ffb52f5ae5bc98bb565ba91993ae512d0447612`)
- **Repo F-2 (`main`, v1.0.0):** `derrwnd/PPL-F-2` (`61061a9643c94c8a3dc6869829d417cf6fa303a6`)
- **Repo F-4 (`v1.3.1`):** `ComradeChandra/ppl-kelompok04-f4-cuti`
- **Repo F-3 (`main`, Terhambat):** `dhiaullaturua/PPL2026_F3` (`d6ed074043e8f4018d8f58a2e61266b86f34343f`)

## Daftar Berkas Bukti
1. `B01_F4_Cuti_Oktober_2026.png` — INT-01: UI `/periode-payroll` menarik cuti `EMP-001` dari F-4 (`200 OK`, `2026-10-20` s.d. `2026-10-22`, `ANNUAL`, 3 hari, `paid: true`).
2. `B02_F4_Unavailable_503.png` — INT-02: Penanganan UI saat layanan F-4 port `3000` mati (`503 SERVICE_UNAVAILABLE` tanpa fallback palsu).
3. `B03_Persetujuan_Payroll.png`, `B03_Slip_Gaji_UI.png`, `B03_Slip_Gaji_EMP-001_Nov2026.pdf`, `B03_Aturan_BPJS.png` — INT-03: Alur persetujuan `Disetujui` (`Request ID: 2921a114-382b-4823-96ce-20b80c35bb06`), slip PDF `Rp 6.640.000,00`, dan Aturan BPJS aktif.
4. `B04_F1_F5_F2_Live_200OK.png` — INT-04: Uji live end-to-end `GET /api/payroll/v1/referensi-sdm` (`F-1 -> F-5 -> F-2`, `HTTP 200 OK`, `"source": "f2"`, 11 data SDM).
5. `B05_Rekap_Biaya_November_2026.png` — INT-05: Tampilan `/rekap-biaya` F-5 (`November 2026`, bersih `Rp6.640.000`, `totalBiaya: Belum ditetapkan` / `null`).
