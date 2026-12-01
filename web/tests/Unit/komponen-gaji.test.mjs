import test from 'node:test';
import assert from 'node:assert/strict';

import {
    MAX_NOMINAL,
    SUMMARY_INVALID_MESSAGE,
    SUMMARY_UNAVAILABLE_SYMBOL,
    classifyApiError,
    evaluateFormState,
    formatRupiah,
    validateComponentRow,
    validateNominalInput,
} from '../../resources/js/komponen-gaji.js';

test('formatRupiah memformat bilangan bulat dan desimal hingga 2 angka', () => {
    assert.equal(formatRupiah(6000000), 'Rp6.000.000');
    assert.equal(formatRupiah(0), 'Rp0');
    assert.equal(formatRupiah(-0), 'Rp0');
    assert.equal(formatRupiah(0.01), 'Rp0,01');
    assert.equal(formatRupiah(6000000.5), 'Rp6.000.000,5');
});

test('validasi gaji pokok menolak nol, negatif, kosong, lebih dari 2 desimal, dan menerima > 0 maks 2 desimal', () => {
    const validSixMillion = validateNominalInput({
        rawValue: '6000000',
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(validSixMillion.valid, true);
    assert.equal(validSixMillion.value, 6000000);

    const validSmallDecimal = validateNominalInput({
        rawValue: '0.01',
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(validSmallDecimal.valid, true);
    assert.equal(validSmallDecimal.value, 0.01);

    for (const zeroOrNegative of ['0', '0.00', '-1', '-500000', '-0.01']) {
        const res = validateNominalInput({
            rawValue: zeroOrNegative,
            label: 'Gaji pokok',
            requiredPositive: true,
            required: true,
        });
        assert.equal(res.valid, false);
        assert.equal(res.message, 'Gaji pokok harus lebih dari nol');
    }

    const emptyRes = validateNominalInput({
        rawValue: '',
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(emptyRes.valid, false);
    assert.equal(emptyRes.message, 'Gaji pokok wajib diisi.');

    const tooManyDecimals = validateNominalInput({
        rawValue: '123.456',
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(tooManyDecimals.valid, false);
    assert.match(tooManyDecimals.message, /dua angka desimal/i);

    const badInputRes = validateNominalInput({
        rawValue: '',
        badInput: true,
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(badInputRes.valid, false);

    const overMax = validateNominalInput({
        rawValue: String(MAX_NOMINAL + 1),
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    assert.equal(overMax.valid, false);
});

test('ringkasan perhitungan menampilkan tanda — pada kartu terdampak saat input invalid lalu pulih saat valid', () => {
    // 1. Kondisi valid Rp6.000.000 + potongan komponen 100.000 + BPJS karyawan 60.000
    const validState = evaluateFormState({
        gajiPokok: { rawValue: '6000000', badInput: false },
        bonus: { rawValue: '0', badInput: false },
        bpjsKaryawan: { rawValue: '60000', badInput: false },
        bpjsPerusahaan: { rawValue: '240000', badInput: false },
        rows: [
            { nama: 'Potongan Keterlambatan', jenis: 'potongan', nominalRaw: '100000', aktif: true },
        ],
    });
    assert.equal(validState.valid, true);
    assert.equal(validState.hasInvalidNominal, false);
    assert.equal(validState.summary.totalPendapatan, 'Rp6.000.000');
    assert.equal(validState.summary.totalPotongan, 'Rp100.000');
    assert.equal(validState.summary.bpjsKaryawan, 'Rp60.000');
    assert.equal(validState.summary.gajiBersih, 'Rp5.840.000');

    // 2. Ubah gaji pokok menjadi 0 -> Total Pendapatan & Gaji Bersih terdampak (—), Potongan & BPJS tetap terbaca
    const invalidBaseSalary = evaluateFormState({
        gajiPokok: { rawValue: '0', badInput: false },
        bonus: { rawValue: '0', badInput: false },
        bpjsKaryawan: { rawValue: '60000', badInput: false },
        bpjsPerusahaan: { rawValue: '240000', badInput: false },
        rows: [
            { nama: 'Potongan Keterlambatan', jenis: 'potongan', nominalRaw: '100000', aktif: true },
        ],
    });
    assert.equal(invalidBaseSalary.valid, false);
    assert.equal(invalidBaseSalary.hasInvalidNominal, true);
    assert.equal(invalidBaseSalary.fieldErrors.gajiPokok, 'Gaji pokok harus lebih dari nol');
    assert.equal(invalidBaseSalary.summary.totalPendapatan, SUMMARY_UNAVAILABLE_SYMBOL);
    assert.equal(invalidBaseSalary.summary.gajiBersih, SUMMARY_UNAVAILABLE_SYMBOL);
    assert.equal(invalidBaseSalary.summary.totalPotongan, 'Rp100.000');
    assert.equal(invalidBaseSalary.summary.bpjsKaryawan, 'Rp60.000');

    // 3. Ubah kembali menjadi valid -> ringkasan pulih
    const recoveredState = evaluateFormState({
        gajiPokok: { rawValue: '6000000', badInput: false },
        bonus: { rawValue: '500000.25', badInput: false },
        bpjsKaryawan: { rawValue: '60000', badInput: false },
        bpjsPerusahaan: { rawValue: '240000', badInput: false },
        rows: [
            { nama: 'Potongan Keterlambatan', jenis: 'potongan', nominalRaw: '100000', aktif: true },
        ],
    });
    assert.equal(recoveredState.valid, true);
    assert.equal(recoveredState.summary.totalPendapatan, 'Rp6.500.000,25');
    assert.equal(recoveredState.summary.gajiBersih, 'Rp6.340.000,25');
    assert.equal(SUMMARY_INVALID_MESSAGE, 'Perbaiki input terlebih dahulu');
});

test('validasi baris komponen memeriksa nama wajib dan ketelitian nominal', () => {
    const invalidRow = validateComponentRow({
        nama: '   ',
        jenis: 'pendapatan',
        nominalRaw: '150.123',
        aktif: true,
    });
    assert.equal(invalidRow.valid, false);
    assert.equal(invalidRow.namaError, 'Nama komponen tidak boleh kosong.');
    assert.match(invalidRow.nominalError, /dua angka desimal/i);
});

test('classifyApiError memetakan respons error backend Arinal (422, 403, 401, 500)', () => {
    const err422 = classifyApiError({
        status: 422,
        code: 'VALIDATION_ERROR',
        message: 'Data komponen payroll yang dikirimkan tidak valid.',
        details: [{ field: 'gajiPokok', message: 'The gaji pokok field must be greater than 0.' }],
    });
    assert.equal(err422.title, 'Validasi server gagal (VALIDATION_ERROR)');
    assert.equal(err422.details.length, 1);

    const err403 = classifyApiError({
        status: 403,
        code: 'FORBIDDEN',
        message: 'Hanya petugas atau admin payroll yang memiliki izin mengelola komponen dan pratinjau payroll.',
        details: [],
    });
    assert.equal(err403.title, 'Akses ditolak (FORBIDDEN)');

    const err401 = classifyApiError({
        status: 401,
        code: 'UNAUTHORIZED',
        message: 'Token tidak tersedia atau tidak valid.',
        details: [],
    });
    assert.equal(err401.title, 'Autentikasi ditolak (UNAUTHORIZED)');

    const err500 = classifyApiError({
        status: 500,
        code: 'INTERNAL_SERVER_ERROR',
        message: 'Terjadi kendala pada server saat memproses permintaan.',
        details: [],
    });
    assert.equal(err500.title, 'Kegagalan layanan (INTERNAL_SERVER_ERROR)');
});
