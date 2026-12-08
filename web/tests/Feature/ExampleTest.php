<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Route / seharusnya redirect ke /rekap-biaya (302), bukan langsung 200.
     */
    public function test_root_redirects_to_rekap_biaya(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/rekap-biaya');
    }

    /**
     * Halaman utama rekap biaya dapat diakses dan mengembalikan 200.
     */
    public function test_rekap_biaya_page_returns_successful_response(): void
    {
        $response = $this->get('/rekap-biaya');

        $response->assertStatus(200);
    }

    /**
     * Halaman komponen gaji dapat diakses dan mengembalikan 200.
     */
    public function test_komponen_gaji_page_returns_successful_response(): void
    {
        $response = $this->get('/komponen-gaji');

        $response->assertStatus(200);
        $response->assertSee('Komponen gaji');
        $response->assertSee('select-karyawan');
        $response->assertSee('select-periode');
        $response->assertSee('select-data-mode');
        $response->assertSee('mock-payroll');
        $response->assertSee('ringkasan-invalid-notice');
        $response->assertSee('Perbaiki input terlebih dahulu');
        $response->assertSee('step="0.01"', false);
        $response->assertSee('min="0.01"', false);
    }

    /**
     * Halaman komponen gaji dapat diakses dengan membawa parameter periodeId.
     */
    public function test_komponen_gaji_page_with_periode_id_query_param(): void
    {
        $response = $this->get('/komponen-gaji?periodeId=01a1193d-2500-7c04-854b-8bf03c711dde&employeeId=EMP-002');

        $response->assertStatus(200);
        $response->assertSee('01a1193d-2500-7c04-854b-8bf03c711dde');
        $response->assertSee('EMP-002');
    }

    /**
     * Halaman pratinjau perhitungan dapat diakses dan mengembalikan 200.
     */
    public function test_pratinjau_perhitungan_page_returns_successful_response(): void
    {
        $response = $this->get('/pratinjau-perhitungan');

        $response->assertStatus(200);
        $response->assertSee('Pratinjau perhitungan');
        $response->assertSee('select-karyawan');
        $response->assertSee('select-periode');
        $response->assertSee('btn-hitung-pratinjau');
        $response->assertSee('select-data-mode');
        $response->assertSee('mock-payroll');
    }

    /**
     * Halaman pratinjau perhitungan dapat diakses dengan parameter periodeId dan employeeId.
     */
    public function test_pratinjau_perhitungan_page_with_query_params(): void
    {
        $response = $this->get('/pratinjau-perhitungan?periodeId=01a1193d-2500-7c04-854b-8bf03c711dde&employeeId=EMP-002');

        $response->assertStatus(200);
        $response->assertSee('01a1193d-2500-7c04-854b-8bf03c711dde');
        $response->assertSee('EMP-002');
    }

    /**
     * Memastikan pelabelan EMP-001 adalah "Referensi demo cuti F-4" tanpa klaim referensi F-2,
     * serta placeholder jabatan dan departemen adalah "Belum tersedia".
     */
    public function test_emp_001_label_and_placeholders(): void
    {
        $komponen = $this->get('/komponen-gaji');
        $komponen->assertStatus(200);
        $komponen->assertSee('Referensi demo cuti F-4');
        $komponen->assertDontSee('Referensi F-2 / Seed Cuti F-4');
        $komponen->assertDontSee('Contoh F-2');

        $pratinjau = $this->get('/pratinjau-perhitungan');
        $pratinjau->assertStatus(200);
        $pratinjau->assertSee('Referensi demo cuti F-4');
        $pratinjau->assertDontSee('Referensi F-2 / Seed Cuti F-4');
        $pratinjau->assertSee('Belum tersedia');
    }

    /**
     * Halaman periode payroll mendukung retensi query param periodeId.
     */
    public function test_periode_payroll_page_with_periode_id(): void
    {
        $response = $this->get('/periode-payroll?periodeId=01a1193d-2500-7c04-854b-8bf03c711dde');
        $response->assertStatus(200);
        $response->assertSee('01a1193d-2500-7c04-854b-8bf03c711dde');
    }

    /**
     * Halaman termin tenaga ahli dapat diakses dan mengembalikan status 200 (Mode demo).
     */
    public function test_termin_tenaga_ahli_page_returns_successful_response(): void
    {
        $response = $this->get('/termin-tenaga-ahli');

        $response->assertStatus(200);
        $response->assertSee('Termin tenaga ahli');
        $response->assertSee('select-periode');
        $response->assertSee('select-filter-status');
        $response->assertSee('btn-buka-tambah-termin');
        $response->assertSee('select-data-mode');
        $response->assertSee('Mode API Laravel (SQLite)');
        $response->assertSee('Mode demo');
        $response->assertSee('select-auth-role');
        $response->assertSee('mock-admin-payroll');
        $response->assertSee('mock-payroll');
        $response->assertSee('mock-pm');
        $response->assertSee('mock-keuangan');
        $response->assertSee('Rekap Biaya');
    }

    /**
     * Halaman termin tenaga ahli mendukung retensi query param periodeId.
     */
    public function test_termin_tenaga_ahli_page_with_periode_id_query_param(): void
    {
        $response = $this->get('/termin-tenaga-ahli?periodeId=01a1193d-2500-7c04-854b-8bf03c711dde');

        $response->assertStatus(200);
        $response->assertSee('01a1193d-2500-7c04-854b-8bf03c711dde');
    }

    /**
     * Sidebar memuat tautan ke /termin-tenaga-ahli.
     */
    public function test_sidebar_contains_termin_tenaga_ahli_link(): void
    {
        $response = $this->get('/rekap-biaya');
        $response->assertStatus(200);
        $response->assertSee('/termin-tenaga-ahli');
    }

    /**
     * Halaman aturan BPJS dapat diakses dan mengembalikan status 200.
     */
    public function test_aturan_bpjs_page_returns_successful_response(): void
    {
        $response = $this->get('/aturan-bpjs');

        $response->assertStatus(200);
        $response->assertSee('Aturan BPJS');
        $response->assertSee('select-auth-role');
        $response->assertSee('mock-admin-payroll');
        $response->assertSee('mock-payroll');
        $response->assertSee('rules-list-grid');
        $response->assertSee('table-riwayat-bpjs');
    }

    /**
     * Halaman aturan BPJS dan sidebar meneruskan query param periodeId.
     */
    public function test_aturan_bpjs_page_and_sidebar_preserve_periode_id(): void
    {
        $periodeId = '01a1193d-2500-7c04-854b-8bf03c711dde';
        $response = $this->get('/aturan-bpjs?periodeId=' . $periodeId);

        $response->assertStatus(200);
        $response->assertSee($periodeId);
        $response->assertSee('/aturan-bpjs?periodeId=' . $periodeId);
    }

    /**
     * Halaman persetujuan payroll dapat diakses dan mengembalikan status 200.
     */
    public function test_persetujuan_payroll_page_returns_successful_response(): void
    {
        $response = $this->get('/persetujuan-payroll');

        $response->assertStatus(200);
        $response->assertSee('Persetujuan payroll');
        $response->assertSee('Lingkungan Uji F-5');
        $response->assertSee('select-periode');
        $response->assertSee('select-auth-role');
        $response->assertSee('mock-payroll');
        $response->assertSee('mock-approver');
        $response->assertSee('mock-admin-payroll');
        $response->assertSee('btn-hitung-payroll');
        $response->assertSee('btn-ajukan-payroll');
        $response->assertSee('btn-setujui-payroll');
        $response->assertSee('btn-tolak-payroll');
        $response->assertSee('table-riwayat-keputusan');
    }

    /**
     * Halaman slip gaji dapat diakses dan mengembalikan status 200.
     */
    public function test_slip_gaji_page_returns_successful_response(): void
    {
        $response = $this->get('/slip-gaji');

        $response->assertStatus(200);
        $response->assertSee('Slip gaji');
        $response->assertSee('Lingkungan Uji F-5');
        $response->assertSee('select-periode');
        $response->assertSee('select-auth-role');
        $response->assertSee('mock-payroll');
        $response->assertSee('mock-karyawan');
        $response->assertSee('mock-karyawan-2');
        $response->assertSee('btn-terbitkan-slip');
        $response->assertSee('table-slip-gaji');
    }

    /**
     * Sidebar memuat tautan persetujuan payroll dan slip gaji serta meneruskan query param.
     */
    public function test_sidebar_preserves_query_params_for_persetujuan_and_slip(): void
    {
        $periodeId = '01a1193d-2500-7c04-854b-8bf03c711dde';
        $employeeId = 'EMP-001';
        $response = $this->get('/persetujuan-payroll?periodeId=' . $periodeId . '&employeeId=' . $employeeId);

        $response->assertStatus(200);
        $response->assertSee('/persetujuan-payroll?periodeId=' . $periodeId . '&amp;employeeId=' . $employeeId, false);
        $response->assertSee('/slip-gaji?periodeId=' . $periodeId . '&amp;employeeId=' . $employeeId, false);
    }
}
