import test from 'node:test';
import assert from 'node:assert/strict';

import {
    buildTerminPayload,
    classifyTerminApiError,
    formatRupiah,
    normalizeTerminRecord,
} from '../../resources/js/termin-tenaga-ahli.js';

test('buildTerminPayload hanya menyertakan field yang diizinkan ExpertTerminController', () => {
    const payload = buildTerminPayload({
        periodeId: '01a1193d-2500-7c04-854b-8bf03c711dde',
        expertId: 'EXP-001',
        namaTenagaAhli: 'Laras Anindita',
        peran: 'Konsultan',
        nomorKontrak: 'KTR/2026/XI/004',
        projectId: 'PRJ-ERP-2026',
        namaProyek: 'ERP Anaheim Nimbus',
        namaTermin: 'Termin 1',
        deliverable: 'Dokumen SAD',
        nominal: 25000000,
        tanggalJatuhTempo: '2026-11-20',
        status: 'Dibayar',
        tanggalBayar: '2026-11-25',
    });

    assert.deepEqual(Object.keys(payload).sort(), [
        'deliverable',
        'expertId',
        'namaProyek',
        'namaTenagaAhli',
        'namaTermin',
        'nominal',
        'nomorKontrak',
        'peran',
        'periodeId',
        'projectId',
        'tanggalJatuhTempo',
    ]);
    assert.equal(payload.nominal, 25000000);
    assert.equal(buildTerminPayload({ periodeId: 'semua' }).periodeId, null);
});

test('normalizeTerminRecord dan formatRupiah memproses respons API dengan benar', () => {
    const item = normalizeTerminRecord({
        id: 'TRM-2026-001',
        kodeTermin: 'TRM-2026-001',
        periodeId: '01a1193d-2500-7c04-854b-8bf03c711dde',
        expertId: 'EXP-001',
        namaTenagaAhli: 'Laras Anindita',
        peran: 'Konsultan',
        nomorKontrak: 'KTR/2026/XI/004',
        projectId: 'PRJ-ERP-2026',
        namaProyek: 'ERP Anaheim Nimbus',
        namaTermin: 'Termin 1',
        deliverable: 'Dokumen SAD',
        nominal: 25000000,
        tanggalJatuhTempo: '2026-10-20',
        tanggalBayar: '2026-10-25',
        status: 'Dibayar',
    });
    assert.equal(item.id, 'TRM-2026-001');
    assert.equal(item.projectId, 'PRJ-ERP-2026');
    assert.equal(formatRupiah(item.nominal), 'Rp25.000.000');
});

test('classifyTerminApiError memetakan error 403, 409, dan 422 dari server', () => {
    const err403 = classifyTerminApiError({
        status: 403,
        code: 'FORBIDDEN',
        message: 'Pemanggil tidak memiliki izin untuk operasi termin ini.',
        details: [],
    });
    assert.equal(err403.title, 'Akses ditolak (FORBIDDEN)');

    const err409 = classifyTerminApiError({
        status: 409,
        code: 'TERMIN_CONFLICT',
        message: 'Termin hanya dapat dibayar setelah berstatus Disetujui PM.',
        details: [],
    });
    assert.equal(err409.title, 'Konflik status termin (TERMIN_CONFLICT)');

    const err422 = classifyTerminApiError({
        status: 422,
        code: 'VALIDATION_ERROR',
        message: 'Data termin tidak valid.',
        details: [{ field: 'nominal', message: 'The nominal field must be greater than 0.' }],
    });
    assert.equal(err422.title, 'Validasi server gagal (VALIDATION_ERROR)');
    assert.equal(err422.details.length, 1);
});
