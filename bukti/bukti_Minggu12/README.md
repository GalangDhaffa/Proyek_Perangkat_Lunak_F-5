# Bukti Pengujian Penerimaan Internal — Minggu 12 (Kelompok 5 / ERP-F5)

- **Modul:** F-5 (Payroll, Slip Gaji, Pembayaran Tenaga Ahli)
- **Repository F-5:** https://github.com/GalangDhaffa/Proyek_Perangkat_Lunak_F-5
- **Branch / SHA F-5:** `feat/integrasi-f3` (`f8960a9e0dff2e2384aab55a8ff18cff1d4b1861`)
- **Repository F-3:** https://github.com/dhiaullaturua/PPL2026_F3 (`main`, `8d9957ec60b762df6e3209881958439f06bcf277`)
- **Tanggal Uji:** 22 Desember 2026
- **Data & Token:** Seluruh data fiktif dan hanya memakai token simulasi (`mock-...`).

## Daftar Bukti Pengujian Postman

| No | File | Endpoint / Skenario | Status HTTP |
| :--- | :--- | :--- | :--- |
| 01 | `01_GET_periode_401_tanpa_token.png` | `GET /api/payroll/v1/periode` tanpa token | `401 Unauthorized` |
| 02 | `02_GET_periode_200_mock_payroll.png` | `GET /api/payroll/v1/periode` (`mock-payroll`) | `200 OK` |
| 03 | `03_GET_presensi_F3_live_200_OK.png` | `GET /api/payroll/v1/periode/{id}/presensi?employeeId=EMP-001` (live F-5 -> F-3 `:8084`) | `200 OK` |
| 04 | `04_GET_rekap_biaya_401_tanpa_token.png` | `GET /api/payroll/v1/rekap-biaya` tanpa token | `401 Unauthorized` |
| 05 | `05_GET_rekap_biaya_Oktober2026_200_OK.png` | `GET /api/payroll/v1/rekap-biaya` Oktober 2026 (`totalTermin: 25000000`, `jumlahTermin: 1`) | `200 OK` |
| 06 | `06_GET_rekap_biaya_November2026_200_OK.png` | `GET /api/payroll/v1/rekap-biaya` November 2026 (`jumlahKaryawan: 1`, `totalGajiBersih: 6640000`, `totalTermin: 25000000`) | `200 OK` |
| 07 | `07_GET_rekap_biaya_403_mock_karyawan.png` | `GET /api/payroll/v1/rekap-biaya` (`mock-karyawan`) | `403 Forbidden` |
| 08 | `08_GET_rekap_biaya_404_UUID_tidak_dikenal.png` | `GET /api/payroll/v1/rekap-biaya` UUID tidak dikenal | `404 Not Found` |
| 09 | `09_GET_periode_detail_200_mock_approver.png` | `GET /api/payroll/v1/periode/{id}` (`mock-approver`) | `200 OK` |
| 10 | `10_GET_slip_200_mock_karyawan_EMP001.png` | `GET /api/payroll/v1/slip` (`mock-karyawan`, isolasi `EMP-001`) | `200 OK` |
| 11 | `11_POST_slip_terbit_403_mock_karyawan.png` | `POST /api/payroll/v1/periode/{id}/slip/terbit` (`mock-karyawan`) | `403 Forbidden` |
