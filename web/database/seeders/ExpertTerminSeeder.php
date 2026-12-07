<?php

namespace Database\Seeders;

use App\Models\ExpertTermin;
use App\Models\PayrollPeriod;
use Illuminate\Database\Seeder;

class ExpertTerminSeeder extends Seeder
{
    public function run(): void
    {
        $period = PayrollPeriod::query()
            ->where('id', '01a1193d-2500-7c04-854b-8bf03c711dde')
            ->first();

        if ($period === null) {
            return;
        }

        $termins = [
            [
                'kode_termin' => 'TRM-2026-001',
                'expert_id' => 'EXP-001',
                'nama_tenaga_ahli' => 'Laras Anindita',
                'peran' => 'Konsultan Arsitektur Perangkat Lunak',
                'nomor_kontrak' => 'KTR/2026/XI/004',
                'project_id' => 'PRJ-ERP-2026',
                'nama_proyek' => 'Pengembangan ERP Anaheim Nimbus',
                'nama_termin' => 'Termin 1 - Arsitektur dan Desain Basis Data',
                'deliverable' => 'Dokumen arsitektur perangkat lunak dan skema basis data ERP.',
                'nominal' => 25_000_000,
                'tanggal_jatuh_tempo' => '2026-10-20',
                'tanggal_bayar' => '2026-10-25',
                'status' => 'Dibayar',
                'catatan_verifikasi' => 'Deliverable telah diperiksa dan disetujui PM.',
                'verified_by' => 'test-pm-001',
                'verified_at' => '2026-11-22 10:00:00',
                'paid_by' => 'test-finance-001',
                'paid_at' => '2026-10-25 10:00:00',
            ],
            [
                'kode_termin' => 'TRM-2026-002',
                'expert_id' => 'EXP-002',
                'nama_tenaga_ahli' => 'Dr. Hendra Wijaya',
                'peran' => 'Spesialis Keamanan Sistem',
                'nomor_kontrak' => 'KTR/2026/XI/007',
                'project_id' => 'PRJ-ERP-2026',
                'nama_proyek' => 'Pengembangan ERP Anaheim Nimbus',
                'nama_termin' => 'Termin 1 - Audit Keamanan',
                'deliverable' => 'Laporan audit keamanan sistem.',
                'nominal' => 15_000_000,
                'tanggal_jatuh_tempo' => '2026-11-28',
                'tanggal_bayar' => null,
                'status' => 'Disetujui PM',
                'catatan_verifikasi' => 'Milestone fase pertama telah disetujui PM.',
                'verified_by' => 'test-pm-001',
                'verified_at' => '2026-11-22 11:00:00',
                'paid_by' => null,
                'paid_at' => null,
            ],
            [
                'kode_termin' => 'TRM-2026-003',
                'expert_id' => 'EXP-003',
                'nama_tenaga_ahli' => 'Maya Puspita',
                'peran' => 'Konsultan UI/UX',
                'nomor_kontrak' => 'KTR/2026/XI/009',
                'project_id' => 'PRJ-ERP-2026',
                'nama_proyek' => 'Desain Antarmuka Anaheim Nimbus ERP',
                'nama_termin' => 'Termin 2 - Finalisasi Prototype',
                'deliverable' => 'File master design system dan prototype interaktif.',
                'nominal' => 10_000_000,
                'tanggal_jatuh_tempo' => '2026-12-05',
                'tanggal_bayar' => null,
                'status' => 'Menunggu Verifikasi PM',
                'catatan_verifikasi' => 'Menunggu pemeriksaan deliverable dari PM.',
                'verified_by' => null,
                'verified_at' => null,
                'paid_by' => null,
                'paid_at' => null,
            ],
        ];

        foreach ($termins as $termin) {
            ExpertTermin::query()->updateOrCreate(
                ['kode_termin' => $termin['kode_termin']],
                ['payroll_period_id' => $period->id, ...$termin],
            );
        }
    }
}
