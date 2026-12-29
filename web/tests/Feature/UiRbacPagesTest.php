<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiRbacPagesTest extends TestCase
{
    public function test_semua_halaman_ui_memiliki_pemilih_peran_dan_banner_rbac(): void
    {
        $pages = [
            '/aturan-bpjs' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-admin-payroll"',
                'value="mock-payroll"',
                'value="mock-manajemen"',
                'value="mock-keuangan"',
                'id="btn-refresh-bpjs"',
                'id="rules-list-grid"',
            ],
            '/periode-payroll' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-payroll"',
                'value="mock-admin-payroll"',
                'value="mock-approver"',
                'value="mock-manajemen"',
                'value="mock-keuangan"',
                'id="cuti-readonly-notice"',
                'id="btn-tambah-periode"',
                'id="btn-ubah-periode"',
                'id="btn-ambil-cuti"',
            ],
            '/komponen-gaji' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-payroll"',
                'value="mock-admin-payroll"',
                'value="mock-approver"',
                'value="mock-manajemen"',
                'value="mock-keuangan"',
                'id="btn-tambah-baris"',
                'id="btn-simpan-komponen"',
                'id="btn-reset-form"',
            ],
            '/pratinjau-perhitungan' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-payroll"',
                'value="mock-admin-payroll"',
                'value="mock-approver"',
                'value="mock-manajemen"',
                'value="mock-keuangan"',
                'id="btn-hitung-pratinjau"',
                'id="link-ubah-komponen"',
            ],
            '/persetujuan-payroll' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-payroll"',
                'value="mock-approver"',
                'value="mock-admin-payroll"',
                'value="mock-manajemen"',
                'id="btn-hitung-payroll"',
                'id="btn-ajukan-payroll"',
                'id="btn-tolak-payroll"',
                'id="btn-setujui-payroll"',
            ],
            '/slip-gaji' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="mock-payroll"',
                'value="mock-admin-payroll"',
                'value="mock-karyawan"',
                'value="mock-karyawan-2"',
                'value="mock-manajemen"',
                'value="mock-keuangan"',
                'value="mock-approver"',
                'id="btn-terbitkan-slip"',
            ],
            '/termin-tenaga-ahli' => [
                'id="select-auth-role"',
                'id="banner-info-mode"',
                'value="mock-admin-payroll"',
                'value="mock-payroll"',
                'value="mock-pm"',
                'value="mock-keuangan"',
                'value="mock-tenaga-ahli"',
                'id="btn-buka-tambah-termin"',
                'id="btn-detail-edit"',
                'id="btn-detail-approve"',
                'id="btn-detail-bayar"',
            ],
            '/rekap-biaya' => [
                'id="select-auth-role"',
                'id="banner-role-info"',
                'value="manajemen"',
                'value="petugas_keuangan"',
                'value="layanan_e2"',
                'value="unauthorized"',
                'value="forbidden"',
                'id="btn-tampilkan-rekap"',
            ],
        ];

        foreach ($pages as $route => $expectedTokens) {
            $response = $this->get($route);
            $response->assertStatus(200);

            foreach ($expectedTokens as $needle) {
                $response->assertSee($needle, false);
            }
        }
    }
}
