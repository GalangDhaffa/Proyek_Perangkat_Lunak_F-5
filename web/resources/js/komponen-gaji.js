/**
 * Komponen Gaji Frontend Module - ERP PT Anaheim Nimbus Universal (Kelompok 5 F-5)
 * Mendukung FTR-K05-02 dan UI-K05-02 (Figma node-id 5-46).
 *
 * Data API adalah pilihan awal. Dataset dan penyimpanan demo hanya dipakai jika
 * pengguna memilih mode demo secara eksplisit.
 */

import {
    applySdmDirectoryToSelect,
    classifySdmSourceLabel,
    FALLBACK_EMPLOYEE_ID,
    fetchSdmReference,
    isValidEmployeeId,
} from './sdm-reference.js';
import {
    applyRoleBannerState,
    getKomponenPermissions,
    setElementVisible,
} from './role-permissions.js';

export const MAX_NOMINAL = 9999999999999.99;
export const SUMMARY_UNAVAILABLE_SYMBOL = '—';
export const SUMMARY_INVALID_MESSAGE = 'Perbaiki input terlebih dahulu';

const REQUEST_TIMEOUT_MS = 10000;
const NUMERIC_INPUT_PATTERN = /^-?\d+(?:\.\d*)?$/;
const TWO_DECIMAL_PATTERN = /^-?\d+(?:\.\d{1,2})?$/;

/**
 * Format angka rupiah sesuai ketelitian aplikasi (maksimal dua desimal).
 */
export function formatRupiah(amount) {
    if (amount === null || amount === undefined || !Number.isFinite(Number(amount))) {
        return 'Rp0';
    }
    const normalized = Object.is(Number(amount), -0) || Number(amount) === 0 ? 0 : Number(amount);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(normalized).replace(/\s+/g, '');
}

export function amountToCents(amount) {
    return Math.round(Number(amount) * 100);
}

export function centsToAmount(cents) {
    return Math.round(cents) / 100;
}

/**
 * Validasi input nominal sesuai aturan backend Arinal (maks. 2 desimal, batas atas, dan > 0 untuk gaji pokok).
 */
export function validateNominalInput({
    rawValue,
    badInput = false,
    label,
    requiredPositive = false,
    required = false,
}) {
    if (badInput) {
        return { valid: false, value: null, message: `${label} wajib berupa angka yang valid.` };
    }

    const trimmed = String(rawValue ?? '').trim();
    if (trimmed === '') {
        if (requiredPositive || required) {
            return { valid: false, value: null, message: `${label} wajib diisi.` };
        }
        return { valid: true, value: 0, message: null };
    }

    if (!NUMERIC_INPUT_PATTERN.test(trimmed)) {
        return { valid: false, value: null, message: `${label} wajib berupa angka yang valid.` };
    }

    const num = Number(trimmed);
    if (!Number.isFinite(num)) {
        return { valid: false, value: null, message: `${label} wajib berupa angka yang valid.` };
    }

    if (requiredPositive && num <= 0) {
        return { valid: false, value: null, message: `${label} harus lebih dari nol` };
    }

    if (!requiredPositive && num < 0) {
        return { valid: false, value: null, message: `${label} tidak boleh bernilai negatif.` };
    }

    if (!TWO_DECIMAL_PATTERN.test(trimmed)) {
        return { valid: false, value: null, message: `${label} maksimal dua angka desimal.` };
    }

    if (num > MAX_NOMINAL) {
        return { valid: false, value: null, message: `${label} melebihi batas maksimal nominal.` };
    }

    return { valid: true, value: centsToAmount(amountToCents(num)), message: null };
}

/**
 * Validasi satu baris komponen tambahan.
 */
export function validateComponentRow({
    nama = '',
    jenis = 'pendapatan',
    nominalRaw = '',
    nominalBadInput = false,
    aktif = true,
}) {
    const trimmedNama = String(nama ?? '').trim();
    let namaError = null;
    if (trimmedNama.length === 0) {
        namaError = 'Nama komponen tidak boleh kosong.';
    } else if (trimmedNama.length > 100) {
        namaError = 'Nama komponen maksimal 100 karakter.';
    }

    const nominalResult = validateNominalInput({
        rawValue: nominalRaw,
        badInput: nominalBadInput,
        label: 'Nominal komponen',
        requiredPositive: false,
        required: true,
    });

    const normalizedJenis = jenis === 'potongan' ? 'potongan' : 'pendapatan';

    return {
        valid: namaError === null && nominalResult.valid,
        namaError,
        nominalError: nominalResult.message,
        nominalValid: nominalResult.valid,
        item: {
            nama: trimmedNama,
            jenis: normalizedJenis,
            nominal: nominalResult.valid ? nominalResult.value : 0,
            aktif: aktif === true,
        },
    };
}

/**
 * Evaluasi seluruh state formulir, validasi, dan ringkasan perhitungan sementara.
 */
export function evaluateFormState({
    gajiPokok = { rawValue: '', badInput: false },
    bonus = { rawValue: '0', badInput: false },
    bpjsKaryawan = { rawValue: '0', badInput: false },
    bpjsPerusahaan = { rawValue: '0', badInput: false },
    rows = [],
}) {
    const gajiPokokRes = validateNominalInput({
        ...gajiPokok,
        label: 'Gaji pokok',
        requiredPositive: true,
        required: true,
    });
    const bonusRes = validateNominalInput({
        ...bonus,
        label: 'Bonus periode',
        requiredPositive: false,
        required: false,
    });
    const bpjsKaryawanRes = validateNominalInput({
        ...bpjsKaryawan,
        label: 'BPJS karyawan',
        requiredPositive: false,
        required: false,
    });
    const bpjsPerusahaanRes = validateNominalInput({
        ...bpjsPerusahaan,
        label: 'BPJS perusahaan',
        requiredPositive: false,
        required: false,
    });

    const rowResults = rows.map(validateComponentRow);

    let activePendapatanCents = 0;
    let activePotonganCents = 0;
    let activePendapatanNominalInvalid = false;
    let activePotonganNominalInvalid = false;
    let anyRowNominalInvalid = false;
    let anyRowInvalid = false;

    const errors = [];
    if (!gajiPokokRes.valid) errors.push(gajiPokokRes.message);
    if (!bonusRes.valid) errors.push(bonusRes.message);
    if (!bpjsKaryawanRes.valid) errors.push(bpjsKaryawanRes.message);
    if (!bpjsPerusahaanRes.valid) errors.push(bpjsPerusahaanRes.message);

    rowResults.forEach((res, idx) => {
        if (!res.valid) anyRowInvalid = true;
        if (!res.nominalValid) anyRowNominalInvalid = true;
        if (res.namaError) errors.push(`Baris ${idx + 1}: ${res.namaError}`);
        if (res.nominalError) errors.push(`Baris ${idx + 1}: ${res.nominalError}`);

        if (res.item.aktif) {
            if (res.item.jenis === 'pendapatan') {
                if (!res.nominalValid) {
                    activePendapatanNominalInvalid = true;
                } else {
                    activePendapatanCents += amountToCents(res.item.nominal);
                }
            } else if (!res.nominalValid) {
                activePotonganNominalInvalid = true;
            } else {
                activePotonganCents += amountToCents(res.item.nominal);
            }
        }
    });

    const pendapatanAffected = !gajiPokokRes.valid || !bonusRes.valid || activePendapatanNominalInvalid;
    const potonganAffected = activePotonganNominalInvalid;
    const bpjsKaryawanAffected = !bpjsKaryawanRes.valid;
    const gajiBersihAffected = pendapatanAffected || potonganAffected || bpjsKaryawanAffected;

    const gajiPokokCents = gajiPokokRes.valid ? amountToCents(gajiPokokRes.value) : 0;
    const bonusCents = bonusRes.valid ? amountToCents(bonusRes.value) : 0;
    const bpjsKaryawanCents = bpjsKaryawanRes.valid ? amountToCents(bpjsKaryawanRes.value) : 0;

    const totalPendapatanCents = gajiPokokCents + bonusCents + activePendapatanCents;
    const totalGajiBersihCents = totalPendapatanCents - (activePotonganCents + bpjsKaryawanCents);

    const hasInvalidNominal =
        !gajiPokokRes.valid ||
        !bonusRes.valid ||
        !bpjsKaryawanRes.valid ||
        !bpjsPerusahaanRes.valid ||
        anyRowNominalInvalid;

    const hasAnyError = hasInvalidNominal || anyRowInvalid;

    return {
        valid: !hasAnyError,
        hasInvalidNominal,
        hasAnyError,
        errors,
        fieldErrors: {
            gajiPokok: gajiPokokRes.message,
            bonus: bonusRes.message,
            bpjsKaryawan: bpjsKaryawanRes.message,
            bpjsPerusahaan: bpjsPerusahaanRes.message,
            rows: rowResults.map(r => ({
                nama: r.namaError,
                nominal: r.nominalError,
            })),
        },
        summary: {
            totalPendapatan: pendapatanAffected ? SUMMARY_UNAVAILABLE_SYMBOL : formatRupiah(centsToAmount(totalPendapatanCents)),
            totalPotongan: potonganAffected ? SUMMARY_UNAVAILABLE_SYMBOL : formatRupiah(centsToAmount(activePotonganCents)),
            bpjsKaryawan: bpjsKaryawanAffected ? SUMMARY_UNAVAILABLE_SYMBOL : formatRupiah(centsToAmount(bpjsKaryawanCents)),
            gajiBersih: gajiBersihAffected ? SUMMARY_UNAVAILABLE_SYMBOL : formatRupiah(centsToAmount(totalGajiBersihCents)),
        },
        payload: {
            gajiPokok: gajiPokokRes.value,
            bonus: bonusRes.value,
            bpjsKaryawan: bpjsKaryawanRes.value,
            bpjsPerusahaan: bpjsPerusahaanRes.value,
            komponen: rowResults.map(r => r.item),
        },
    };
}

/**
 * Klasifikasikan error API sesuai bentuk respons backend Arinal ({ code, message, details }).
 */
export function classifyApiError(error, defaultTitle = 'Gagal memproses komponen payroll') {
    const code = error?.code || (error?.status ? `HTTP_${error.status}` : 'API_ERROR');
    const status = Number(error?.status || 0);
    const details = Array.isArray(error?.details) ? error.details : [];

    let titlePrefix = defaultTitle;
    if (status === 401 || code === 'UNAUTHORIZED') {
        titlePrefix = 'Autentikasi ditolak';
    } else if (status === 403 || code === 'FORBIDDEN') {
        titlePrefix = 'Akses ditolak';
    } else if (status === 422 || code === 'VALIDATION_ERROR') {
        titlePrefix = 'Validasi server gagal';
    } else if (status === 400 || code === 'INVALID_PERIODE_ID' || code === 'INVALID_EMPLOYEE_ID') {
        titlePrefix = 'Permintaan tidak valid';
    } else if (status === 404 || code === 'PERIODE_NOT_FOUND') {
        titlePrefix = 'Data periode tidak ditemukan';
    } else if (
        status >= 500 ||
        code === 'INTERNAL_SERVER_ERROR' ||
        code === 'NETWORK_ERROR' ||
        code === 'REQUEST_TIMEOUT'
    ) {
        titlePrefix = 'Kegagalan layanan';
    }

    return {
        title: `${titlePrefix} (${code})`,
        message: error?.message || 'Terjadi kesalahan saat menghubungi layanan payroll.',
        details,
    };
}

// Dataset Karyawan & Komponen Demo (FTR-K05-02 / Sesuai Aturan F-5)
// Catatan: EMP-001 adalah referensi demo cuti F-4. Jangan mengklaim referensi F-2 sebelum pemetaan dikonfirmasi.
const DEMO_EMPLOYEES = [
    {
        id: 'EMP-001',
        nama: 'EMP-001 (Referensi demo cuti F-4)',
        sumber: 'Referensi demo cuti F-4',
        jabatan: 'Belum tersedia',
        departemen: 'Belum tersedia',
        gajiPokok: 7000000,
        bonus: 750000,
        bpjsKaryawan: 65000,
        bpjsPerusahaan: 260000,
        komponen: [
            {
                id: 'k-1',
                nama: 'Potongan Keterlambatan',
                jenis: 'potongan',
                nominal: 200000,
                aktif: true,
            },
        ],
    },
    {
        id: 'EMP-002',
        nama: 'EMP-002',
        sumber: 'Data demo tambahan',
        jabatan: 'Belum tersedia',
        departemen: 'Belum tersedia',
        gajiPokok: 6500000,
        bonus: 500000,
        bpjsKaryawan: 65000,
        bpjsPerusahaan: 260000,
        komponen: [
            {
                id: 'k-2',
                nama: 'Tunjangan Komunikasi',
                jenis: 'pendapatan',
                nominal: 250000,
                aktif: true,
            },
            {
                id: 'k-3',
                nama: 'Iuran Koperasi',
                jenis: 'potongan',
                nominal: 100000,
                aktif: true,
            },
        ],
    },
    {
        id: 'EMP-003',
        nama: 'EMP-003',
        sumber: 'Data demo tambahan',
        jabatan: 'Belum tersedia',
        departemen: 'Belum tersedia',
        gajiPokok: 8000000,
        bonus: 0,
        bpjsKaryawan: 80000,
        bpjsPerusahaan: 320000,
        komponen: [
            {
                id: 'k-4',
                nama: 'Tunjangan On-Call',
                jenis: 'pendapatan',
                nominal: 600000,
                aktif: true,
            },
        ],
    },
    {
        id: 'EMP-999',
        nama: 'EMP-999 (Karyawan Baru)',
        sumber: 'Karyawan baru (belum ada konfigurasi)',
        jabatan: 'Belum tersedia',
        departemen: 'Belum tersedia',
        gajiPokok: 0,
        bonus: 0,
        bpjsKaryawan: 0,
        bpjsPerusahaan: 0,
        komponen: [],
    },
];

export function initKomponenGaji() {
    const root = document.getElementById('komponen-gaji-app');
    if (!root) return;

    // ── Elemen DOM ──────────────────────────────────────────────────────────
    const selectDataMode         = document.getElementById('select-data-mode');
    const wrapperAuthRole        = document.getElementById('wrapper-auth-role');
    const selectAuthRole         = document.getElementById('select-auth-role');
    const bannerRoleInfo         = document.getElementById('banner-role-info');
    const textRoleInfo           = document.getElementById('text-role-info');
    const badgeApiMode           = document.getElementById('badge-api-mode');
    const selectPeriode          = document.getElementById('select-periode');
    const selectKaryawan         = document.getElementById('select-karyawan');
    const btnNavKePeriode        = document.getElementById('btn-nav-ke-periode');
    const btnNavKePratinjau      = document.getElementById('btn-nav-ke-pratinjau');

    const textPeriodeRentang     = document.getElementById('text-periode-rentang');
    const badgePeriodeStatus     = document.getElementById('badge-periode-status');
    const textKaryawanSumber     = document.getElementById('text-karyawan-sumber');
    const textKaryawanDept       = document.getElementById('text-karyawan-departemen');
    const textKaryawanJabatan    = document.getElementById('text-karyawan-jabatan');
    const bannerSdmStatus        = document.getElementById('banner-sdm-status');

    // Alerts
    const alertSukses            = document.getElementById('alert-sukses');
    const textSukses             = document.getElementById('text-sukses');
    const btnCloseAlertSukses    = document.getElementById('btn-close-alert-sukses');

    const alertError             = document.getElementById('alert-error');
    const titleError             = document.getElementById('title-error');
    const textError              = document.getElementById('text-error');
    const listError              = document.getElementById('list-error');
    const actionsErrorLoad       = document.getElementById('actions-error-load');
    const btnRetryLoad           = document.getElementById('btn-retry-load');
    const btnCloseAlertError     = document.getElementById('btn-close-alert-error');

    // States
    const stateLoading           = document.getElementById('state-loading');
    const stateEmptyBanner       = document.getElementById('state-empty-banner');
    const btnIsiTemplate         = document.getElementById('btn-isi-template-standar');
    const formKomponenGaji       = document.getElementById('form-komponen-gaji');

    // Inputs Pokok & BPJS
    const inputGajiPokok         = document.getElementById('input-gaji-pokok');
    const inputBonus             = document.getElementById('input-bonus');
    const inputBpjsKaryawan      = document.getElementById('input-bpjs-karyawan');
    const inputBpjsPerusahaan    = document.getElementById('input-bpjs-perusahaan');

    const errorGajiPokok         = document.getElementById('error-gaji-pokok');
    const errorBonus             = document.getElementById('error-bonus');
    const errorBpjsKaryawan      = document.getElementById('error-bpjs-karyawan');
    const errorBpjsPerusahaan    = document.getElementById('error-bpjs-perusahaan');

    // Stat Cards & Notice
    const ringkasanInvalidNotice = document.getElementById('ringkasan-invalid-notice');
    const textRingkasanInvalid   = document.getElementById('text-ringkasan-invalid');
    const statTotalPendapatan    = document.getElementById('stat-total-pendapatan');
    const statTotalPotongan      = document.getElementById('stat-total-potongan');
    const statBpjsKaryawan       = document.getElementById('stat-bpjs-karyawan');
    const statGajiBersih         = document.getElementById('stat-gaji-bersih');

    // Tabel Komponen
    const tbodyKomponen          = document.getElementById('tbody-komponen');
    const stateTabelKosong       = document.getElementById('state-tabel-kosong');
    const btnTambahBaris         = document.getElementById('btn-tambah-baris');

    // Footer Tombol
    const btnResetForm           = document.getElementById('btn-reset-form');
    const btnSimpanKomponen      = document.getElementById('btn-simpan-komponen');
    const iconSimpanSpinner      = document.getElementById('icon-simpan-spinner');
    const textTombolSimpan       = document.getElementById('text-tombol-simpan');

    // Accordion Pengujian Demo
    const btnTogglePanelUji      = document.getElementById('btn-toggle-panel-uji');
    const panelPengujian         = document.getElementById('panel-pengujian');
    const iconToggleUji          = document.getElementById('icon-toggle-uji');
    const btnUjiNormal           = document.getElementById('btn-uji-normal');
    const btnUjiKosong           = document.getElementById('btn-uji-kosong');
    const btnUjiGagalValidasi    = document.getElementById('btn-uji-gagal-validasi');
    const btnUjiSimulasiError    = document.getElementById('btn-uji-simulasi-error');

    const DEMO_STORAGE_PREFIX = 'erpf5_demo_komponen_';
    const DEMO_STALE_PREFIX   = 'erpf5_demo_stale_';
    const INVALID_INPUT_CLASSES = ['border-rose-400', 'focus:ring-rose-500', 'bg-rose-50/20'];

    const stateCache = new Map();
    const apiStateCache = new Map();
    const apiVersions = new Map();
    let sdmEmployees = new Map();
    let sdmSource = null;
    let isSaving = false;
    let forceShowAllErrors = false;

    const VALID_ROLE_TOKENS = [
        'mock-payroll',
        'mock-admin-payroll',
        'mock-approver',
        'mock-manajemen',
        'mock-keuangan',
    ];
    const urlParams = new URLSearchParams(window.location.search);
    const initialMode = urlParams.get('mode') === 'demo' ? 'demo' : 'api';
    if (selectDataMode) {
        selectDataMode.value = initialMode;
    }
    const tokenParam = urlParams.get('token');
    if (selectAuthRole && tokenParam && VALID_ROLE_TOKENS.includes(tokenParam)) {
        selectAuthRole.value = tokenParam;
    }

    function isApiMode() {
        return !selectDataMode || selectDataMode.value === 'api';
    }

    function getActiveToken() {
        return selectAuthRole ? selectAuthRole.value : (root.dataset.apiToken || 'mock-payroll');
    }

    function getKomponenUiPermissions() {
        return getKomponenPermissions(getActiveToken());
    }

    function applyKomponenRoleUiState() {
        const api = isApiMode();
        const perms = getKomponenUiPermissions();
        const canWriteUi = !api || perms.canWrite;

        setElementVisible(wrapperAuthRole, api, 'block');
        setElementVisible(btnTambahBaris, canWriteUi, 'inline-flex');
        setElementVisible(btnSimpanKomponen, canWriteUi, 'inline-flex');
        setElementVisible(btnResetForm, canWriteUi, 'inline-flex');
        setElementVisible(btnNavKePratinjau, canWriteUi, 'inline-flex');
        if (btnIsiTemplate) {
            setElementVisible(btnIsiTemplate, !api && canWriteUi, 'inline-flex');
        }

        [inputGajiPokok, inputBonus, inputBpjsKaryawan, inputBpjsPerusahaan].forEach(inp => {
            if (!inp) return;
            inp.disabled = !canWriteUi;
            inp.classList.toggle('bg-slate-50', !canWriteUi);
            inp.classList.toggle('text-slate-500', !canWriteUi);
            inp.classList.toggle('cursor-not-allowed', !canWriteUi);
        });

        if (tbodyKomponen) {
            tbodyKomponen.querySelectorAll('tr').forEach(row => {
                row.querySelectorAll('input, select').forEach(ctrl => {
                    ctrl.disabled = !canWriteUi;
                    if (ctrl.type !== 'checkbox') {
                        ctrl.classList.toggle('bg-slate-50', !canWriteUi);
                        ctrl.classList.toggle('cursor-not-allowed', !canWriteUi);
                    }
                });
                const btnHapus = row.querySelector('.btn-row-hapus');
                setElementVisible(btnHapus, canWriteUi, 'inline-flex');
            });
        }

        if (!api) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: '<strong>Mode demo lokal:</strong> Data komponen disimpan hanya di <span class="font-mono">localStorage</span> browser dan tidak dikirim ke API backend.',
            });
            return;
        }

        const roleLabels = {
            petugas_payroll: 'Petugas Payroll',
            admin_payroll: 'Admin Payroll',
            approver_payroll: 'Approver Payroll',
            manajemen: 'Manajemen',
            petugas_keuangan: 'Petugas Keuangan',
        };
        const label = roleLabels[perms.role] || 'Petugas Payroll';

        if (!perms.canWrite) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: `<strong>Mode baca-saja untuk peran ini (${label}):</strong> Tombol Tambah baris, Reset, Simpan komponen, dan Hapus disembunyikan karena pengelolaan komponen gaji (<span class="font-mono">GET/PUT .../komponen</span>) hanya tersedia untuk Petugas Payroll atau Admin Payroll.`,
            });
        } else {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `<strong>Akses kelola komponen gaji (${label}):</strong> Dapat memuat dan menyimpan komponen gaji melalui API Laravel (token simulasi, data demo localStorage hanya dipakai pada Mode demo lokal).`,
            });
        }
    }

    function show(el, flex = false) {
        if (!el) return;
        el.classList.remove('hidden');
        if (flex) el.classList.add('flex');
    }

    function hide(el, flex = false) {
        if (!el) return;
        el.classList.add('hidden');
        if (flex) el.classList.remove('flex');
    }

    function setModeBadge() {
        if (badgeApiMode) {
            badgeApiMode.textContent = isApiMode() ? 'API Laravel · autentikasi simulasi' : 'Mode demo lokal';
            badgeApiMode.className = isApiMode()
                ? 'inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-full'
                : 'inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full';
        }
        if (btnTogglePanelUji) btnTogglePanelUji.classList.toggle('hidden', isApiMode());
        if (panelPengujian && isApiMode()) panelPengujian.classList.add('hidden');
        if (btnIsiTemplate) btnIsiTemplate.classList.toggle('hidden', isApiMode());
        applyKomponenRoleUiState();
    }

    function emptyComponentData(employeeId) {
        return {
            id: employeeId,
            nama: employeeId,
            jabatan: 'Belum tersedia',
            departemen: 'Belum tersedia',
            gajiPokok: 0,
            bonus: 0,
            bpjsKaryawan: 0,
            bpjsPerusahaan: 0,
            komponen: [],
        };
    }

    function defaultMessageForStatus(status) {
        if (status === 401) return 'Token tidak tersedia atau tidak valid.';
        if (status === 403) return 'Anda tidak memiliki izin untuk mengelola komponen gaji.';
        if (status === 404) return 'Data komponen atau periode payroll tidak ditemukan.';
        if (status === 422) return 'Data komponen payroll yang dikirimkan tidak valid.';
        if (status >= 500) return 'Terjadi kendala pada server saat memproses permintaan.';
        return `Permintaan API gagal (HTTP ${status}).`;
    }

    async function requestPayrollApi(url, options = {}) {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

        let response;
        try {
            response = await fetch(url, {
                ...options,
                signal: options.signal || controller.signal,
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${getActiveToken()}`,
                    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                    ...options.headers,
                },
            });
        } catch (networkErr) {
            clearTimeout(timeoutId);
            if (networkErr && networkErr.name === 'AbortError') {
                const timeoutErr = new Error('Permintaan ke server payroll melebihi batas waktu. Silakan coba lagi.');
                timeoutErr.status = 0;
                timeoutErr.code = 'REQUEST_TIMEOUT';
                timeoutErr.details = [];
                throw timeoutErr;
            }
            const connErr = new Error('Gagal menghubungi layanan payroll. Periksa koneksi atau pastikan server aktif.');
            connErr.status = 0;
            connErr.code = 'NETWORK_ERROR';
            connErr.details = [];
            throw connErr;
        } finally {
            clearTimeout(timeoutId);
        }

        let body = {};
        try {
            body = await response.json();
        } catch {
            if (response.ok) {
                const parseErr = new Error('Respons API payroll bukan JSON yang valid.');
                parseErr.status = response.status;
                parseErr.code = 'INVALID_API_RESPONSE';
                parseErr.details = [];
                throw parseErr;
            }
        }

        if (!response.ok) {
            const error = new Error(body.message || defaultMessageForStatus(response.status));
            error.status = response.status;
            error.code = body.code || (response.status >= 500 ? 'INTERNAL_SERVER_ERROR' : `HTTP_${response.status}`);
            error.details = Array.isArray(body.details) ? body.details : [];
            throw error;
        }

        return body;
    }

    function setInputErrorState(inputEl, errorEl, message) {
        if (inputEl) {
            if (message) {
                inputEl.classList.add(...INVALID_INPUT_CLASSES);
                inputEl.setAttribute('aria-invalid', 'true');
            } else {
                inputEl.classList.remove(...INVALID_INPUT_CLASSES);
                inputEl.removeAttribute('aria-invalid');
            }
        }
        if (errorEl) {
            errorEl.textContent = message || '';
            if (message) {
                show(errorEl);
            } else {
                hide(errorEl);
            }
        }
    }

    function applyServerFieldErrors(details) {
        if (!Array.isArray(details) || details.length === 0) return;

        const fieldMap = {
            gajiPokok: [inputGajiPokok, errorGajiPokok],
            bonus: [inputBonus, errorBonus],
            bpjsKaryawan: [inputBpjsKaryawan, errorBpjsKaryawan],
            bpjsPerusahaan: [inputBpjsPerusahaan, errorBpjsPerusahaan],
        };

        const rows = tbodyKomponen ? tbodyKomponen.querySelectorAll('tr') : [];

        details.forEach(detail => {
            if (!detail || typeof detail.field !== 'string') return;
            const field = detail.field;
            const msg = detail.message || 'Nilai tidak valid.';

            if (fieldMap[field]) {
                const [inp, errEl] = fieldMap[field];
                if (inp) inp.dataset.touched = 'true';
                setInputErrorState(inp, errEl, msg);
                return;
            }

            const rowMatch = field.match(/^komponen\.(\d+)\.(nama|nominal)$/);
            if (rowMatch) {
                const idx = Number(rowMatch[1]);
                const subField = rowMatch[2];
                const row = rows[idx];
                if (!row) return;
                const inp = row.querySelector(subField === 'nama' ? '.input-row-nama' : '.input-row-nominal');
                const errEl = row.querySelector(subField === 'nama' ? '.error-row-nama' : '.error-row-nominal');
                if (inp) inp.dataset.touched = 'true';
                setInputErrorState(inp, errEl, msg);
            }
        });
    }

    function showApiError(error, title = 'Gagal memuat komponen payroll', { isLoadError = false } = {}) {
        const classified = classifyApiError(error, title);
        titleError.textContent = classified.title;
        textError.textContent = classified.message;
        listError.innerHTML = '';
        classified.details.forEach(detail => {
            const li = document.createElement('li');
            li.textContent = detail?.message || detail?.field || 'Periksa kembali data yang dikirim.';
            listError.appendChild(li);
        });
        if (listError.children.length > 0) {
            show(listError);
        } else {
            hide(listError);
        }
        if (actionsErrorLoad) {
            if (isLoadError) {
                show(actionsErrorLoad);
            } else {
                hide(actionsErrorLoad);
            }
        }
        applyServerFieldErrors(classified.details);
        show(alertError, true);
        alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function getStorageKey(periodeId, employeeId) {
        return `${periodeId || 'default'}:${employeeId || 'EMP-001'}`;
    }

    function getSharedStorageKey(periodeId, employeeId) {
        return `${DEMO_STORAGE_PREFIX}${periodeId || 'default'}_${employeeId || 'EMP-001'}`;
    }

    function getSharedStaleKey(periodeId, employeeId) {
        return `${DEMO_STALE_PREFIX}${periodeId || 'default'}_${employeeId || 'EMP-001'}`;
    }

    function getApiStaleKey(periodeId, employeeId) {
        return `erpf5_api_stale_${periodeId || 'default'}_${employeeId || 'EMP-001'}`;
    }

    function getEmployeeData(employeeId) {
        return DEMO_EMPLOYEES.find(e => e.id === employeeId) || DEMO_EMPLOYEES[0];
    }

    function getWorkingData(periodeId, employeeId) {
        const key = getStorageKey(periodeId, employeeId);
        if (isApiMode()) {
            return apiStateCache.get(key) || emptyComponentData(employeeId);
        }
        if (stateCache.has(key)) {
            return stateCache.get(key);
        }

        const sharedKey = getSharedStorageKey(periodeId, employeeId);
        try {
            const savedRaw = localStorage.getItem(sharedKey);
            if (savedRaw) {
                const parsed = JSON.parse(savedRaw);
                stateCache.set(key, parsed);
                return parsed;
            }
        } catch (e) {
            console.warn('[komponen-gaji] Gagal membaca shared demo storage:', e);
        }

        const base = getEmployeeData(employeeId);
        const cloned = JSON.parse(JSON.stringify(base));
        stateCache.set(key, cloned);
        return cloned;
    }

    function setWorkingData(periodeId, employeeId, data, persistToStorage = false) {
        const key = getStorageKey(periodeId, employeeId);
        const cloned = JSON.parse(JSON.stringify(data));
        if (isApiMode()) {
            apiStateCache.set(key, cloned);
            return;
        }
        stateCache.set(key, cloned);

        if (persistToStorage) {
            try {
                localStorage.setItem(getSharedStorageKey(periodeId, employeeId), JSON.stringify(cloned));
                localStorage.setItem(getSharedStaleKey(periodeId, employeeId), 'true');
            } catch (e) {
                console.warn('[komponen-gaji] Gagal menulis ke shared demo storage:', e);
            }
        }
    }

    // ── Baca Periode & Karyawan Awal ────────────────────────────────────────
    let initialPeriods = [];
    try {
        const rawPeriods = root.dataset.initialPeriods;
        if (rawPeriods) {
            initialPeriods = JSON.parse(rawPeriods);
        }
    } catch {
        initialPeriods = [];
    }

    const selectedPeriodeIdFromAttr = root.dataset.selectedPeriodeId;
    if (selectedPeriodeIdFromAttr && selectPeriode) {
        const match = Array.from(selectPeriode.options).find(
            opt => opt.value.toLowerCase() === selectedPeriodeIdFromAttr.toLowerCase()
        );
        if (match) {
            selectPeriode.value = match.value;
        }
    }

    const selectedEmployeeIdFromAttr = root.dataset.selectedEmployeeId || new URLSearchParams(window.location.search).get('employeeId') || '';

    function populateDemoEmployeeOptions(preferredId = '') {
        if (!selectKaryawan) return;
        selectKaryawan.innerHTML = '';
        DEMO_EMPLOYEES.forEach(emp => {
            const opt = document.createElement('option');
            opt.value = emp.id;
            opt.textContent = emp.id === 'EMP-001'
                ? 'EMP-001 — Referensi demo cuti F-4'
                : `${emp.id} — ${emp.sumber}`;
            selectKaryawan.appendChild(opt);
        });
        const match = Array.from(selectKaryawan.options).find(
            opt => opt.value.toLowerCase() === String(preferredId || '').toLowerCase()
        );
        selectKaryawan.value = match ? match.value : 'EMP-001';
        if (bannerSdmStatus) {
            hide(bannerSdmStatus);
            bannerSdmStatus.textContent = '';
        }
    }

    async function loadSdmDirectory(preferredId = '') {
        if (!selectKaryawan) return;
        const perms = getKomponenUiPermissions();
        if (!perms.canReadSdm) {
            sdmEmployees = new Map();
            sdmSource = null;
            if (selectKaryawan.options.length === 0) {
                const opt = document.createElement('option');
                opt.value = preferredId || FALLBACK_EMPLOYEE_ID;
                opt.textContent = `${opt.value} — Mode baca-saja`;
                selectKaryawan.appendChild(opt);
            }
            if (bannerSdmStatus) {
                bannerSdmStatus.className = 'p-3 bg-amber-50/80 border border-amber-200 rounded-lg text-xs text-amber-900';
                bannerSdmStatus.textContent = 'Daftar referensi SDM (/referensi-sdm) hanya tersedia untuk Petugas Payroll, Admin Payroll, atau Approver Payroll.';
                show(bannerSdmStatus);
            }
            updateEmployeeMeta(selectKaryawan.value);
            return;
        }
        if (textKaryawanSumber) textKaryawanSumber.textContent = 'Memuat referensi SDM…';
        const result = await fetchSdmReference({ token: getActiveToken() });
        const applied = applySdmDirectoryToSelect({
            selectEl: selectKaryawan,
            bannerEl: bannerSdmStatus,
            result,
            preferredEmployeeId: preferredId,
        });
        sdmEmployees = applied.employeeMap;
        sdmSource = applied.source;
        updateEmployeeMeta(selectKaryawan.value);
    }

    function updateNavigationLinks() {
        const currentPid = selectPeriode ? selectPeriode.value : '';
        const currentEmpId = selectKaryawan ? selectKaryawan.value : '';

        const params = new URLSearchParams();
        if (currentPid) params.set('periodeId', currentPid);
        if (currentEmpId) params.set('employeeId', currentEmpId);
        params.set('mode', isApiMode() ? 'api' : 'demo');

        const paramString = params.toString() ? `?${params.toString()}` : '';
        const navParams = new URLSearchParams();
        if (currentPid) navParams.set('periodeId', currentPid);
        if (currentEmpId) navParams.set('employeeId', currentEmpId);
        const navQuery = navParams.toString() ? `?${navParams.toString()}` : '';
        const periodeOnlyQuery = currentPid ? `?periodeId=${encodeURIComponent(currentPid)}` : '';

        if (btnNavKePeriode) {
            btnNavKePeriode.href = `/periode-payroll${periodeOnlyQuery}`;
        }

        if (btnNavKePratinjau) {
            btnNavKePratinjau.href = `/pratinjau-perhitungan${paramString}`;
        }

        document.querySelectorAll('aside nav a').forEach(link => {
            try {
                const linkUrl = new URL(link.getAttribute('href') || '', window.location.origin);
                if (linkUrl.pathname === '/komponen-gaji' || linkUrl.pathname === '/pratinjau-perhitungan') {
                    link.setAttribute('href', `${linkUrl.pathname}${navQuery}`);
                } else if (
                    linkUrl.pathname === '/periode-payroll' ||
                    linkUrl.pathname === '/termin-tenaga-ahli' ||
                    linkUrl.pathname === '/rekap-biaya'
                ) {
                    link.setAttribute('href', `${linkUrl.pathname}${periodeOnlyQuery}`);
                }
            } catch {
                // Abaikan tautan yang tidak valid
            }
        });

        if (window.history && window.history.replaceState && paramString) {
            const newUrl = `${window.location.pathname}${paramString}`;
            window.history.replaceState(null, '', newUrl);
        }
    }

    function hideAlerts() {
        hide(alertSukses, true);
        hide(alertError, true);
        if (actionsErrorLoad) hide(actionsErrorLoad);
        if (listError) {
            listError.innerHTML = '';
            hide(listError);
        }
    }

    function clearTouchedFlags() {
        forceShowAllErrors = false;
        [inputGajiPokok, inputBonus, inputBpjsKaryawan, inputBpjsPerusahaan].forEach(inp => {
            if (inp) delete inp.dataset.touched;
        });
        if (tbodyKomponen) {
            tbodyKomponen.querySelectorAll('input').forEach(inp => {
                delete inp.dataset.touched;
            });
        }
    }

    function clearValidationErrors() {
        setInputErrorState(inputGajiPokok, errorGajiPokok, null);
        setInputErrorState(inputBonus, errorBonus, null);
        setInputErrorState(inputBpjsKaryawan, errorBpjsKaryawan, null);
        setInputErrorState(inputBpjsPerusahaan, errorBpjsPerusahaan, null);

        if (tbodyKomponen) {
            tbodyKomponen.querySelectorAll('tr').forEach(row => {
                setInputErrorState(row.querySelector('.input-row-nama'), row.querySelector('.error-row-nama'), null);
                setInputErrorState(row.querySelector('.input-row-nominal'), row.querySelector('.error-row-nominal'), null);
            });
        }
    }

    function updatePeriodeMeta() {
        if (!selectPeriode) return;
        const selectedVal = String(selectPeriode.value || '').toLowerCase();
        const found = initialPeriods.find(p => String(p.uuid || p.id || '').toLowerCase() === selectedVal);

        if (found) {
            const mulai = found.tanggal_mulai || found.tanggalMulai || '—';
            const akhir = found.tanggal_akhir || found.tanggalAkhir || '—';
            textPeriodeRentang.textContent = `${mulai} s.d. ${akhir}`;
            badgePeriodeStatus.textContent = found.status || 'Draf';
        } else {
            textPeriodeRentang.textContent = '—';
            badgePeriodeStatus.textContent = 'Draf';
        }

        updateNavigationLinks();
    }

    function updateEmployeeMeta(employeeId) {
        if (isApiMode()) {
            const sdmItem = sdmEmployees.get(employeeId);
            if (textKaryawanSumber) {
                textKaryawanSumber.textContent = sdmSource
                    ? classifySdmSourceLabel(sdmSource)
                    : 'Memuat referensi SDM…';
            }
            if (textKaryawanDept) textKaryawanDept.textContent = 'Belum tersedia';
            if (textKaryawanJabatan) textKaryawanJabatan.textContent = sdmItem?.namaJabatan || 'Belum tersedia';
            return;
        }

        const empInfo = getEmployeeData(employeeId);
        if (textKaryawanSumber) {
            textKaryawanSumber.textContent = empInfo.sumber || 'Referensi karyawan';
        }
        if (textKaryawanDept) textKaryawanDept.textContent = empInfo.departemen || 'Belum tersedia';
        if (textKaryawanJabatan) textKaryawanJabatan.textContent = empInfo.jabatan || 'Belum tersedia';
    }

    function readFormSnapshotFromDom() {
        const rows = [];
        if (tbodyKomponen) {
            tbodyKomponen.querySelectorAll('tr').forEach((row, idx) => {
                const inputNama = row.querySelector('.input-row-nama');
                const selectJenis = row.querySelector('.select-row-jenis');
                const inputNominal = row.querySelector('.input-row-nominal');
                const checkboxAktif = row.querySelector('.checkbox-row-aktif');

                rows.push({
                    id: row.dataset.id || `k-new-${idx}`,
                    nama: inputNama ? inputNama.value : '',
                    jenis: selectJenis ? selectJenis.value : 'pendapatan',
                    nominalRaw: inputNominal ? inputNominal.value : '',
                    nominalBadInput: Boolean(inputNominal?.validity?.badInput),
                    aktif: checkboxAktif ? checkboxAktif.checked : true,
                });
            });
        }

        return {
            gajiPokok: {
                rawValue: inputGajiPokok ? inputGajiPokok.value : '',
                badInput: Boolean(inputGajiPokok?.validity?.badInput),
            },
            bonus: {
                rawValue: inputBonus ? inputBonus.value : '0',
                badInput: Boolean(inputBonus?.validity?.badInput),
            },
            bpjsKaryawan: {
                rawValue: inputBpjsKaryawan ? inputBpjsKaryawan.value : '0',
                badInput: Boolean(inputBpjsKaryawan?.validity?.badInput),
            },
            bpjsPerusahaan: {
                rawValue: inputBpjsPerusahaan ? inputBpjsPerusahaan.value : '0',
                badInput: Boolean(inputBpjsPerusahaan?.validity?.badInput),
            },
            rows,
        };
    }

    function applyInlineFieldErrors(evaluation, { showAll = false } = {}) {
        const shouldShow = (el) => showAll || forceShowAllErrors || el?.dataset?.touched === 'true';

        setInputErrorState(
            inputGajiPokok,
            errorGajiPokok,
            shouldShow(inputGajiPokok) ? evaluation.fieldErrors.gajiPokok : null
        );
        setInputErrorState(
            inputBonus,
            errorBonus,
            shouldShow(inputBonus) ? evaluation.fieldErrors.bonus : null
        );
        setInputErrorState(
            inputBpjsKaryawan,
            errorBpjsKaryawan,
            shouldShow(inputBpjsKaryawan) ? evaluation.fieldErrors.bpjsKaryawan : null
        );
        setInputErrorState(
            inputBpjsPerusahaan,
            errorBpjsPerusahaan,
            shouldShow(inputBpjsPerusahaan) ? evaluation.fieldErrors.bpjsPerusahaan : null
        );

        if (tbodyKomponen) {
            const rowEls = tbodyKomponen.querySelectorAll('tr');
            rowEls.forEach((row, idx) => {
                const rowErr = evaluation.fieldErrors.rows[idx] || { nama: null, nominal: null };
                const inputNama = row.querySelector('.input-row-nama');
                const errNama = row.querySelector('.error-row-nama');
                const inputNominal = row.querySelector('.input-row-nominal');
                const errNominal = row.querySelector('.error-row-nominal');

                setInputErrorState(inputNama, errNama, shouldShow(inputNama) ? rowErr.nama : null);
                setInputErrorState(inputNominal, errNominal, shouldShow(inputNominal) ? rowErr.nominal : null);
            });
        }
    }

    function recalculateTotals({ showAllErrors = false } = {}) {
        const evaluation = evaluateFormState(readFormSnapshotFromDom());

        statTotalPendapatan.textContent = evaluation.summary.totalPendapatan;
        statTotalPotongan.textContent = evaluation.summary.totalPotongan;
        statBpjsKaryawan.textContent = evaluation.summary.bpjsKaryawan;
        statGajiBersih.textContent = evaluation.summary.gajiBersih;

        if (ringkasanInvalidNotice) {
            if (evaluation.hasInvalidNominal) {
                if (textRingkasanInvalid) textRingkasanInvalid.textContent = SUMMARY_INVALID_MESSAGE;
                show(ringkasanInvalidNotice, true);
            } else {
                hide(ringkasanInvalidNotice, true);
            }
        }

        applyInlineFieldErrors(evaluation, { showAll: showAllErrors });
        return evaluation;
    }

    function focusFirstInvalidInput(evaluation) {
        if (evaluation.fieldErrors.gajiPokok && inputGajiPokok) {
            inputGajiPokok.focus();
            return;
        }
        if (evaluation.fieldErrors.bonus && inputBonus) {
            inputBonus.focus();
            return;
        }
        if (evaluation.fieldErrors.bpjsKaryawan && inputBpjsKaryawan) {
            inputBpjsKaryawan.focus();
            return;
        }
        if (evaluation.fieldErrors.bpjsPerusahaan && inputBpjsPerusahaan) {
            inputBpjsPerusahaan.focus();
            return;
        }
        if (tbodyKomponen) {
            const rowEls = tbodyKomponen.querySelectorAll('tr');
            for (let i = 0; i < evaluation.fieldErrors.rows.length; i += 1) {
                const rowErr = evaluation.fieldErrors.rows[i];
                const row = rowEls[i];
                if (!row) continue;
                if (rowErr.nama) {
                    row.querySelector('.input-row-nama')?.focus();
                    return;
                }
                if (rowErr.nominal) {
                    row.querySelector('.input-row-nominal')?.focus();
                    return;
                }
            }
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function createKomponenRowElement(item, index) {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50/50 transition-colors group';
        tr.dataset.index = String(index);
        tr.dataset.id = item.id || `row-${index}-${Date.now()}`;

        const isPendapatan = item.jenis !== 'potongan';
        const isAktif = item.aktif !== false;
        const nominalValue = item.nominal !== undefined && item.nominal !== null ? item.nominal : 0;

        tr.innerHTML = `
            <td class="px-4 py-3 align-top">
                <input
                    type="text"
                    maxlength="100"
                    class="input-row-nama w-full bg-white border border-slate-300 rounded-lg px-3 py-1.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-2xs"
                    placeholder="Contoh: Tunjangan Transport / Potongan Absen"
                    value="${escapeHtml(item.nama || '')}"
                    aria-label="Nama komponen"
                >
                <p class="error-row-nama hidden text-[11px] text-rose-600 font-medium mt-1"></p>
            </td>
            <td class="px-4 py-3 align-top">
                <div class="relative">
                    <select
                        class="select-row-jenis w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-2xs ${
                            isPendapatan ? 'text-emerald-700 bg-emerald-50/30' : 'text-rose-700 bg-rose-50/30'
                        }"
                        aria-label="Jenis komponen"
                    >
                        <option value="pendapatan" ${isPendapatan ? 'selected' : ''}>+ Pendapatan</option>
                        <option value="potongan" ${!isPendapatan ? 'selected' : ''}>&minus; Potongan</option>
                    </select>
                </div>
            </td>
            <td class="px-4 py-3 align-top">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-semibold text-slate-400">
                        Rp
                    </span>
                    <input
                        type="number"
                        min="0"
                        max="9999999999999.99"
                        step="0.01"
                        class="input-row-nominal w-full bg-white border border-slate-300 rounded-lg pl-8 pr-2.5 py-1.5 text-sm text-slate-800 font-mono focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-2xs"
                        placeholder="0"
                        value="${escapeHtml(String(nominalValue))}"
                        aria-label="Nominal komponen"
                    >
                </div>
                <p class="error-row-nominal hidden text-[11px] text-rose-600 font-medium mt-1"></p>
            </td>
            <td class="px-4 py-3 text-center align-top">
                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none mt-1">
                    <input
                        type="checkbox"
                        class="checkbox-row-aktif w-4 h-4 text-blue-600 rounded-sm border-slate-300 focus:ring-blue-500 cursor-pointer"
                        ${isAktif ? 'checked' : ''}
                    >
                    <span class="badge-status-aktif text-[11px] font-semibold px-2 py-0.5 rounded ${
                        isAktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                    }">
                        ${isAktif ? 'Aktif' : 'Nonaktif'}
                    </span>
                </label>
            </td>
            <td class="px-4 py-3 text-center align-top">
                <button
                    type="button"
                    class="btn-row-hapus p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors mt-0.5"
                    title="Hapus baris ini"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </td>
        `;

        const inputNama = tr.querySelector('.input-row-nama');
        const selectJenis = tr.querySelector('.select-row-jenis');
        const inputNominal = tr.querySelector('.input-row-nominal');
        const checkboxAktif = tr.querySelector('.checkbox-row-aktif');
        const badgeAktif = tr.querySelector('.badge-status-aktif');
        const btnHapus = tr.querySelector('.btn-row-hapus');

        if (selectJenis) {
            selectJenis.addEventListener('change', () => {
                const pendapatan = selectJenis.value === 'pendapatan';
                selectJenis.className = `select-row-jenis w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-2xs ${
                    pendapatan ? 'text-emerald-700 bg-emerald-50/30' : 'text-rose-700 bg-rose-50/30'
                }`;
                if (!isApiMode()) syncWorkingDataFromDom();
                recalculateTotals();
            });
        }

        if (inputNominal) {
            const onNominalChange = () => {
                inputNominal.dataset.touched = 'true';
                if (!isApiMode()) syncWorkingDataFromDom();
                recalculateTotals();
            };
            inputNominal.addEventListener('input', onNominalChange);
            inputNominal.addEventListener('blur', onNominalChange);
        }

        if (inputNama) {
            const onNamaChange = () => {
                inputNama.dataset.touched = 'true';
                if (!isApiMode()) syncWorkingDataFromDom();
                recalculateTotals();
            };
            inputNama.addEventListener('input', onNamaChange);
            inputNama.addEventListener('blur', onNamaChange);
        }

        if (checkboxAktif && badgeAktif) {
            checkboxAktif.addEventListener('change', () => {
                const isChecked = checkboxAktif.checked;
                badgeAktif.textContent = isChecked ? 'Aktif' : 'Nonaktif';
                badgeAktif.className = `badge-status-aktif text-[11px] font-semibold px-2 py-0.5 rounded ${
                    isChecked ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                }`;
                if (!isApiMode()) syncWorkingDataFromDom();
                recalculateTotals();
            });
        }

        if (btnHapus) {
            btnHapus.addEventListener('click', () => {
                if (isSaving) return;
                tr.remove();
                if (tbodyKomponen.children.length === 0) {
                    show(stateTabelKosong);
                }
                if (!isApiMode()) syncWorkingDataFromDom();
                recalculateTotals();
            });
        }

        return tr;
    }

    function renderKomponenRows(komponenList) {
        tbodyKomponen.innerHTML = '';

        if (!komponenList || komponenList.length === 0) {
            show(stateTabelKosong);
            return;
        }

        hide(stateTabelKosong);
        komponenList.forEach((item, index) => {
            tbodyKomponen.appendChild(createKomponenRowElement(item, index));
        });
    }

    function syncWorkingDataFromDom() {
        if (isApiMode()) return;
        const currentPeriodeId = selectPeriode.value;
        const currentEmpId = selectKaryawan.value;
        const currentData = getWorkingData(currentPeriodeId, currentEmpId);
        const snapshot = readFormSnapshotFromDom();

        currentData.gajiPokok = Number(snapshot.gajiPokok.rawValue) || 0;
        currentData.bonus = Number(snapshot.bonus.rawValue) || 0;
        currentData.bpjsKaryawan = Number(snapshot.bpjsKaryawan.rawValue) || 0;
        currentData.bpjsPerusahaan = Number(snapshot.bpjsPerusahaan.rawValue) || 0;
        currentData.komponen = snapshot.rows.map(r => ({
            id: r.id,
            nama: r.nama.trim(),
            jenis: r.jenis,
            nominal: Number(r.nominalRaw) || 0,
            aktif: r.aktif,
        }));

        setWorkingData(currentPeriodeId, currentEmpId, currentData);
    }

    function populateFormWithData(data, { preserveAlerts = false } = {}) {
        if (!preserveAlerts) hideAlerts();
        clearTouchedFlags();
        clearValidationErrors();

        const currentEmpId = selectKaryawan.value;
        updateEmployeeMeta(currentEmpId);

        const gajiPokokVal = Number(data.gajiPokok);
        inputGajiPokok.value = Number.isFinite(gajiPokokVal) && gajiPokokVal > 0 ? String(gajiPokokVal) : '';
        inputBonus.value = String(Number.isFinite(Number(data.bonus)) ? Number(data.bonus) : 0);
        inputBpjsKaryawan.value = String(Number.isFinite(Number(data.bpjsKaryawan)) ? Number(data.bpjsKaryawan) : 0);
        inputBpjsPerusahaan.value = String(Number.isFinite(Number(data.bpjsPerusahaan)) ? Number(data.bpjsPerusahaan) : 0);

        renderKomponenRows(data.komponen || []);

        const isCompletelyEmpty = (!gajiPokokVal || gajiPokokVal <= 0) && (!data.komponen || data.komponen.length === 0);
        if (isCompletelyEmpty) {
            show(stateEmptyBanner);
        } else {
            hide(stateEmptyBanner);
        }

        recalculateTotals();
        updateNavigationLinks();
        applyKomponenRoleUiState();
    }

    function renderForm() {
        const currentPeriodeId = selectPeriode.value;
        const currentEmpId = selectKaryawan.value;
        const data = getWorkingData(currentPeriodeId, currentEmpId);
        populateFormWithData(data);
    }

    function isValidComponentResponse(result, expectedEmployeeId) {
        return Boolean(
            result &&
            result.employeeId === expectedEmployeeId &&
            Number.isFinite(Number(result.gajiPokok)) &&
            Number.isFinite(Number(result.bonus)) &&
            Number.isFinite(Number(result.bpjsKaryawan)) &&
            Number.isFinite(Number(result.bpjsPerusahaan)) &&
            Number.isInteger(Number(result.versiKomponen)) &&
            Array.isArray(result.komponen) &&
            result.komponen.every(item =>
                item &&
                typeof item.nama === 'string' &&
                ['pendapatan', 'potongan'].includes(item.jenis) &&
                Number.isFinite(Number(item.nominal)) &&
                typeof item.aktif === 'boolean'
            )
        );
    }

    function mapResponseToComponentData(result, employeeId) {
        return {
            ...emptyComponentData(employeeId),
            gajiPokok: Number(result.gajiPokok),
            bonus: Number(result.bonus),
            bpjsKaryawan: Number(result.bpjsKaryawan),
            bpjsPerusahaan: Number(result.bpjsPerusahaan),
            komponen: result.komponen.map((item, idx) => ({
                id: `api-${idx + 1}`,
                nama: item.nama,
                jenis: item.jenis,
                nominal: Number(item.nominal),
                aktif: item.aktif === true,
            })),
        };
    }

    async function loadApiComponents() {
        if (!isApiMode()) {
            hide(stateLoading);
            show(formKomponenGaji);
            renderForm();
            return;
        }

        const perms = getKomponenUiPermissions();
        if (!perms.canRead) {
            hideAlerts();
            hide(stateLoading);
            hide(stateEmptyBanner);
            show(formKomponenGaji);
            renderForm();
            applyKomponenRoleUiState();
            return;
        }

        const periodeId = selectPeriode ? selectPeriode.value : '';
        const employeeId = selectKaryawan ? selectKaryawan.value : '';
        const key = getStorageKey(periodeId, employeeId);
        const requestId = (loadApiComponents.requestId || 0) + 1;
        loadApiComponents.requestId = requestId;
        let loadError = null;
        let isUnconfigured = false;

        hideAlerts();
        hide(formKomponenGaji);
        hide(stateEmptyBanner);
        show(stateLoading);
        updateEmployeeMeta(employeeId);

        try {
            if (!periodeId || !employeeId) {
                throw Object.assign(new Error('Pilih periode dan karyawan terlebih dahulu.'), {
                    status: 400,
                    code: 'INVALID_SELECTION',
                    details: [],
                });
            }
            if (!isValidEmployeeId(employeeId)) {
                throw Object.assign(new Error('Format ID karyawan tidak valid. Gunakan huruf, angka, dan tanda hubung maksimal 64 karakter.'), {
                    status: 400,
                    code: 'INVALID_EMPLOYEE_ID',
                    details: [],
                });
            }
            const params = new URLSearchParams({ employeeId });
            const result = await requestPayrollApi(
                `/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/komponen?${params.toString()}`
            );
            if (requestId !== loadApiComponents.requestId) return;
            if (!isValidComponentResponse(result, employeeId)) {
                throw Object.assign(new Error('Format respons komponen payroll tidak valid.'), {
                    status: 502,
                    code: 'INVALID_API_RESPONSE',
                    details: [],
                });
            }
            apiVersions.set(key, Number(result.versiKomponen));
            apiStateCache.set(key, mapResponseToComponentData(result, employeeId));
        } catch (error) {
            if (requestId !== loadApiComponents.requestId) return;
            if (error.code === 'PAYROLL_COMPONENT_NOT_FOUND') {
                isUnconfigured = true;
                apiVersions.set(key, 0);
                apiStateCache.set(key, emptyComponentData(employeeId));
            } else {
                loadError = error;
            }
        } finally {
            if (requestId === loadApiComponents.requestId) {
                hide(stateLoading);
                if (loadError) {
                    hide(formKomponenGaji);
                    hide(stateEmptyBanner);
                    showApiError(loadError, 'Gagal memuat komponen payroll', { isLoadError: true });
                } else {
                    show(formKomponenGaji);
                    renderForm();
                    if (isUnconfigured) {
                        show(stateEmptyBanner);
                    }
                }
            }
        }
    }

    function addKomponenRow() {
        if (isSaving || (isApiMode() && !getKomponenUiPermissions().canWrite)) return;
        hide(stateTabelKosong);

        const newIndex = tbodyKomponen.children.length;
        const tr = createKomponenRowElement(
            {
                id: `k-new-${Date.now()}-${newIndex}`,
                nama: '',
                jenis: 'pendapatan',
                nominal: 0,
                aktif: true,
            },
            newIndex
        );

        tbodyKomponen.appendChild(tr);

        const inputBaru = tr.querySelector('.input-row-nama');
        if (inputBaru) {
            inputBaru.focus();
        }

        if (!isApiMode()) syncWorkingDataFromDom();
        recalculateTotals();
    }

    function setSavingUiState(saving) {
        isSaving = saving;
        if (btnSimpanKomponen) btnSimpanKomponen.disabled = saving;
        if (btnResetForm) btnResetForm.disabled = saving;
        if (btnTambahBaris) btnTambahBaris.disabled = saving;
        if (selectPeriode) selectPeriode.disabled = saving;
        if (selectKaryawan) selectKaryawan.disabled = saving;
        if (selectDataMode) selectDataMode.disabled = saving;

        if (saving) {
            show(iconSimpanSpinner);
            if (textTombolSimpan) textTombolSimpan.textContent = 'Menyimpan…';
        } else {
            hide(iconSimpanSpinner);
            if (textTombolSimpan) textTombolSimpan.textContent = 'Simpan komponen';
        }
    }

    // ── Submit Formulir (Simpan Komponen) ────────────────────────────────────
    formKomponenGaji.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isSaving || (isApiMode() && !getKomponenUiPermissions().canWrite)) return;

        hideAlerts();
        forceShowAllErrors = true;
        const evaluation = recalculateTotals({ showAllErrors: true });

        if (!evaluation.valid) {
            titleError.textContent = 'Terjadi kesalahan validasi formulir';
            textError.textContent = `Ditemukan ${evaluation.errors.length} kesalahan pengisian yang perlu diperbaiki:`;
            listError.innerHTML = '';
            evaluation.errors.forEach(msg => {
                const li = document.createElement('li');
                li.textContent = msg;
                listError.appendChild(li);
            });
            show(listError);
            show(alertError, true);
            focusFirstInvalidInput(evaluation);
            alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return;
        }

        const currentPeriodeId = selectPeriode ? selectPeriode.value : '';
        const currentEmpId = selectKaryawan ? selectKaryawan.value : '';

        if (!currentPeriodeId || !currentEmpId) {
            showApiError(
                {
                    status: 400,
                    code: 'INVALID_SELECTION',
                    message: 'Pilih periode payroll dan karyawan terlebih dahulu sebelum menyimpan.',
                    details: [],
                },
                'Gagal menyimpan komponen payroll'
            );
            return;
        }
        if (!isValidEmployeeId(currentEmpId)) {
            showApiError(
                {
                    status: 400,
                    code: 'INVALID_EMPLOYEE_ID',
                    message: 'Format ID karyawan tidak valid. Gunakan huruf, angka, dan tanda hubung maksimal 64 karakter.',
                    details: [],
                },
                'Gagal menyimpan komponen payroll'
            );
            return;
        }

        setSavingUiState(true);

        try {
            if (isApiMode()) {
                const key = getStorageKey(currentPeriodeId, currentEmpId);
                const nextVersion = Math.max(1, (apiVersions.get(key) || 0) + 1);
                const payload = {
                    employeeId: currentEmpId,
                    gajiPokok: evaluation.payload.gajiPokok,
                    bonus: evaluation.payload.bonus,
                    bpjsKaryawan: evaluation.payload.bpjsKaryawan,
                    bpjsPerusahaan: evaluation.payload.bpjsPerusahaan,
                    versiKomponen: nextVersion,
                    komponen: evaluation.payload.komponen,
                };

                const saved = await requestPayrollApi(
                    `/api/payroll/v1/periode/${encodeURIComponent(currentPeriodeId)}/komponen`,
                    { method: 'PUT', body: JSON.stringify(payload) }
                );

                if (!isValidComponentResponse(saved, currentEmpId)) {
                    throw Object.assign(new Error('Format respons penyimpanan komponen payroll tidak valid.'), {
                        status: 502,
                        code: 'INVALID_API_RESPONSE',
                        details: [],
                    });
                }

                const savedData = mapResponseToComponentData(saved, currentEmpId);
                apiVersions.set(key, Number(saved.versiKomponen));
                apiStateCache.set(key, savedData);

                try {
                    localStorage.setItem(getApiStaleKey(currentPeriodeId, currentEmpId), 'true');
                } catch (storageError) {
                    console.warn('[komponen-gaji] Gagal menandai pratinjau API sebagai stale:', storageError);
                }

                populateFormWithData(savedData, { preserveAlerts: true });
                textSukses.textContent = `Komponen gaji untuk ${currentEmpId} berhasil disimpan melalui API Laravel. Pratinjau perlu dihitung ulang.`;
            } else {
                const empInfo = getEmployeeData(currentEmpId);
                const demoData = {
                    ...emptyComponentData(currentEmpId),
                    nama: empInfo.nama,
                    gajiPokok: evaluation.payload.gajiPokok,
                    bonus: evaluation.payload.bonus,
                    bpjsKaryawan: evaluation.payload.bpjsKaryawan,
                    bpjsPerusahaan: evaluation.payload.bpjsPerusahaan,
                    komponen: evaluation.payload.komponen.map((item, idx) => ({
                        id: `demo-${Date.now()}-${idx + 1}`,
                        ...item,
                    })),
                };
                setWorkingData(currentPeriodeId, currentEmpId, demoData, true);
                populateFormWithData(demoData, { preserveAlerts: true });
                textSukses.textContent = `Komponen gaji untuk ${empInfo.nama} (${empInfo.id}) berhasil disimpan di penyimpanan demo lokal.`;
            }

            show(alertSukses, true);
            alertSukses.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            showApiError(error, 'Gagal menyimpan komponen payroll');
        } finally {
            setSavingUiState(false);
        }
    });

    // ── Input Listeners Gaji Pokok & Agregat ──────────────────────────────────
    [inputGajiPokok, inputBonus, inputBpjsKaryawan, inputBpjsPerusahaan].forEach(inputEl => {
        if (!inputEl) return;
        const onInputChange = () => {
            inputEl.dataset.touched = 'true';
            if (!isApiMode()) syncWorkingDataFromDom();
            recalculateTotals();
        };
        inputEl.addEventListener('input', onInputChange);
        inputEl.addEventListener('blur', onInputChange);
    });

    if (btnTambahBaris) {
        btnTambahBaris.addEventListener('click', addKomponenRow);
    }

    if (btnIsiTemplate) {
        btnIsiTemplate.addEventListener('click', () => {
            if (isSaving || isApiMode()) return;
            inputGajiPokok.value = '5000000';
            inputBonus.value = '0';
            inputBpjsKaryawan.value = '50000';
            inputBpjsPerusahaan.value = '200000';

            const contohKomponen = [
                { id: `k-${Date.now()}-1`, nama: 'Tunjangan Operasional', jenis: 'pendapatan', nominal: 300000, aktif: true },
                { id: `k-${Date.now()}-2`, nama: 'Iuran Kas Karyawan', jenis: 'potongan', nominal: 50000, aktif: true },
            ];

            renderKomponenRows(contohKomponen);
            hide(stateEmptyBanner);
            clearTouchedFlags();
            syncWorkingDataFromDom();
            recalculateTotals();
        });
    }

    if (btnResetForm) {
        btnResetForm.addEventListener('click', async () => {
            if (isSaving || (isApiMode() && !getKomponenUiPermissions().canWrite)) return;
            const currentPeriodeId = selectPeriode.value;
            const currentEmpId = selectKaryawan.value;
            if (isApiMode()) {
                await loadApiComponents();
                return;
            }
            try {
                localStorage.removeItem(getSharedStorageKey(currentPeriodeId, currentEmpId));
                localStorage.setItem(getSharedStaleKey(currentPeriodeId, currentEmpId), 'true');
            } catch (e) {
                console.warn('[komponen-gaji] Gagal mereset shared storage:', e);
            }
            const base = getEmployeeData(currentEmpId);
            setWorkingData(currentPeriodeId, currentEmpId, base, false);
            renderForm();
        });
    }

    async function switchContextWithLoading() {
        if (isSaving) return;
        hideAlerts();
        updateNavigationLinks();
        if (isApiMode()) {
            await loadApiComponents();
            return;
        }
        show(stateLoading);
        hide(formKomponenGaji);
        hide(stateEmptyBanner);

        setTimeout(() => {
            hide(stateLoading);
            show(formKomponenGaji);
            renderForm();
        }, 200);
    }

    if (selectKaryawan) {
        selectKaryawan.addEventListener('change', switchContextWithLoading);
    }

    if (selectPeriode) {
        selectPeriode.addEventListener('change', () => {
            if (isSaving) return;
            updatePeriodeMeta();
            switchContextWithLoading();
        });
    }

    if (selectAuthRole) {
        selectAuthRole.addEventListener('change', async () => {
            if (isSaving) return;
            hideAlerts();
            applyKomponenRoleUiState();
            if (isApiMode()) {
                await loadSdmDirectory(selectKaryawan ? selectKaryawan.value : '');
                updateNavigationLinks();
                await loadApiComponents();
            }
        });
    }

    if (selectDataMode) {
        selectDataMode.addEventListener('change', async () => {
            if (isSaving) return;
            const currentEmp = selectKaryawan ? selectKaryawan.value : '';
            setModeBadge();
            hideAlerts();
            if (isApiMode()) {
                await loadSdmDirectory(currentEmp);
                updateNavigationLinks();
                await loadApiComponents();
            } else {
                populateDemoEmployeeOptions(currentEmp);
                updateNavigationLinks();
                hide(stateLoading);
                show(formKomponenGaji);
                renderForm();
            }
        });
    }

    if (btnRetryLoad) {
        btnRetryLoad.addEventListener('click', async () => {
            if (isSaving) return;
            if (isApiMode() && (!sdmSource || sdmSource === 'fallback_error')) {
                await loadSdmDirectory(selectKaryawan ? selectKaryawan.value : selectedEmployeeIdFromAttr);
            }
            await loadApiComponents();
        });
    }

    if (btnCloseAlertSukses) {
        btnCloseAlertSukses.addEventListener('click', () => hide(alertSukses, true));
    }

    if (btnCloseAlertError) {
        btnCloseAlertError.addEventListener('click', () => hide(alertError, true));
    }

    // ── Panel Pengujian Demo (Accordion & Skenario) ─────────────────────────
    if (btnTogglePanelUji && panelPengujian) {
        btnTogglePanelUji.addEventListener('click', () => {
            const isCurrentlyOpen = !panelPengujian.classList.contains('hidden');
            panelPengujian.classList.toggle('hidden', isCurrentlyOpen);
            btnTogglePanelUji.setAttribute('aria-expanded', String(!isCurrentlyOpen));
            if (iconToggleUji) {
                iconToggleUji.style.transform = isCurrentlyOpen ? '' : 'rotate(90deg)';
            }
        });
    }

    if (btnUjiNormal) {
        btnUjiNormal.addEventListener('click', () => {
            if (isSaving) return;
            selectKaryawan.value = 'EMP-001';
            switchContextWithLoading();
        });
    }

    if (btnUjiKosong) {
        btnUjiKosong.addEventListener('click', () => {
            if (isSaving) return;
            selectKaryawan.value = 'EMP-999';
            switchContextWithLoading();
        });
    }

    if (btnUjiGagalValidasi) {
        btnUjiGagalValidasi.addEventListener('click', () => {
            if (isSaving) return;
            hideAlerts();
            inputGajiPokok.value = '0';
            inputBonus.value = '-50000';
            addKomponenRow();
            forceShowAllErrors = true;
            const evaluation = recalculateTotals({ showAllErrors: true });

            titleError.textContent = 'Simulasi Validasi Gagal Berhasil Ditampilkan';
            textError.textContent = 'Contoh pesan validasi ketika gaji pokok bernilai nol/kosong atau input tidak valid:';
            listError.innerHTML = '';
            evaluation.errors.forEach(msg => {
                const li = document.createElement('li');
                li.textContent = msg;
                listError.appendChild(li);
            });
            show(listError);
            show(alertError, true);
            alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    }

    if (btnUjiSimulasiError) {
        btnUjiSimulasiError.addEventListener('click', () => {
            if (isSaving) return;
            hideAlerts();
            showApiError(
                {
                    status: 503,
                    code: 'SERVICE_UNAVAILABLE',
                    message: 'Simulasi: Layanan API backend payroll tidak dapat dihubungi pada Mode demo.',
                    details: [
                        { field: 'layanan', message: 'Pilih sumber data API Laravel untuk menguji endpoint backend aktif.' },
                    ],
                },
                'Simulasi gangguan layanan'
            );
        });
    }

    // ── Inisialisasi Pertama Kali ───────────────────────────────────────────
    setModeBadge();
    updatePeriodeMeta();
    if (isApiMode()) {
        loadSdmDirectory(selectedEmployeeIdFromAttr).then(() => {
            updateNavigationLinks();
            return loadApiComponents();
        });
    } else {
        populateDemoEmployeeOptions(selectedEmployeeIdFromAttr || FALLBACK_EMPLOYEE_ID);
        updateEmployeeMeta(selectKaryawan ? selectKaryawan.value : FALLBACK_EMPLOYEE_ID);
        renderForm();
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKomponenGaji);
    } else {
        initKomponenGaji();
    }
}
