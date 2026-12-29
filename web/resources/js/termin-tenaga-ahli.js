/**
 * Termin Tenaga Ahli Frontend Module - ERP PT Anaheim Nimbus Universal (Kelompok 5 F-5)
 * Mendukung FTR-K05-08 dan UI-K05-08.
 *
 * Mode API Laravel (SQLite) adalah mode default (/api/payroll/v1/termin).
 * Mode demo (localStorage) hanya digunakan sebagai cadangan ketika dipilih eksplisit.
 */

import {
    applyRoleBannerState,
    getTerminPermissions,
    setElementVisible,
} from './role-permissions.js';

const REQUEST_TIMEOUT_MS = 10000;
const STORAGE_KEY = 'erpf5_demo_termin_data';
const VALID_ROLE_TOKENS = [
    'mock-admin-payroll',
    'mock-payroll',
    'mock-pm',
    'mock-keuangan',
    'mock-tenaga-ahli',
];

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

export function formatTanggalIndo(dateStr) {
    if (!dateStr) return '—';
    try {
        const parts = String(dateStr).slice(0, 10).split('-');
        if (parts.length === 3) {
            const d = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2])));
            return new Intl.DateTimeFormat('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(d);
        }
        return dateStr;
    } catch {
        return dateStr;
    }
}

export function getLocalTodayYyyyMmDd() {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
}

export function normalizeTerminRecord(raw) {
    if (!raw || typeof raw !== 'object') return null;
    const kode = String(raw.kodeTermin || raw.id || '');
    return {
        id: kode,
        kodeTermin: kode,
        periodeId: raw.periodeId ? String(raw.periodeId) : null,
        expertId: String(raw.expertId || ''),
        namaTenagaAhli: String(raw.namaTenagaAhli || ''),
        peran: String(raw.peran || ''),
        nomorKontrak: String(raw.nomorKontrak || ''),
        projectId: String(raw.projectId || ''),
        namaProyek: String(raw.namaProyek || ''),
        namaTermin: String(raw.namaTermin || ''),
        deliverable: String(raw.deliverable || ''),
        nominal: Number(raw.nominal) || 0,
        tanggalJatuhTempo: raw.tanggalJatuhTempo ? String(raw.tanggalJatuhTempo).slice(0, 10) : '',
        tanggalBayar: raw.tanggalBayar ? String(raw.tanggalBayar).slice(0, 10) : null,
        status: String(raw.status || 'Draf'),
        catatanVerifikasi: raw.catatanVerifikasi ? String(raw.catatanVerifikasi) : '',
        verifiedBy: raw.verifiedBy || null,
        verifiedAt: raw.verifiedAt || null,
        paidBy: raw.paidBy || null,
        paidAt: raw.paidAt || null,
    };
}

/**
 * Susun payload JSON sesuai INPUT_FIELDS ExpertTerminController.
 */
export function buildTerminPayload(values) {
    const rawPeriode = values.periodeId ? String(values.periodeId).trim() : '';
    const periodeId = rawPeriode && rawPeriode !== 'semua' ? rawPeriode : null;

    return {
        periodeId,
        expertId: String(values.expertId || '').trim(),
        namaTenagaAhli: String(values.namaTenagaAhli || '').trim(),
        peran: String(values.peran || '').trim(),
        nomorKontrak: String(values.nomorKontrak || '').trim(),
        projectId: String(values.projectId || '').trim(),
        namaProyek: String(values.namaProyek || '').trim(),
        namaTermin: String(values.namaTermin || '').trim(),
        deliverable: String(values.deliverable || '').trim(),
        nominal: Math.round(Number(values.nominal) * 100) / 100,
        tanggalJatuhTempo: String(values.tanggalJatuhTempo || '').trim(),
    };
}

export function classifyTerminApiError(error, defaultTitle = 'Gagal memproses data termin') {
    const status = Number(error?.status || 0);
    const code = error?.code || (status ? `HTTP_${status}` : 'API_ERROR');
    const details = Array.isArray(error?.details) ? error.details : [];

    let prefix = defaultTitle;
    if (status === 401 || code === 'UNAUTHORIZED') {
        prefix = 'Autentikasi ditolak';
    } else if (status === 403 || code === 'FORBIDDEN') {
        prefix = 'Akses ditolak';
    } else if (status === 404 || code === 'TERMIN_NOT_FOUND') {
        prefix = 'Termin tidak ditemukan';
    } else if (status === 409 || code === 'TERMIN_CONFLICT') {
        prefix = 'Konflik status termin';
    } else if (status === 422 || code === 'VALIDATION_ERROR') {
        prefix = 'Validasi server gagal';
    } else if (status >= 500 || code === 'INTERNAL_SERVER_ERROR' || code === 'NETWORK_ERROR' || code === 'REQUEST_TIMEOUT') {
        prefix = 'Kegagalan layanan';
    }

    return {
        title: `${prefix} (${code})`,
        message: error?.message || 'Terjadi kesalahan saat menghubungi server API termin.',
        details,
    };
}

// ── Data Awal Mock Bawaan (Cadangan Mode Demo) ──────────────────────────────
const DEFAULT_TERMIN_SEED = [
    {
        id: 'TRM-2026-001',
        periodeId: '01a1193d-2500-7c04-854b-8bf03c711dde',
        expertId: 'EXP-001',
        namaTenagaAhli: 'Laras Anindita',
        peran: 'Konsultan Arsitektur Perangkat Lunak',
        nomorKontrak: 'KTR/2026/XI/004',
        projectId: 'PRJ-ERP-2026',
        namaProyek: 'Pengembangan ERP Anaheim Nimbus',
        namaTermin: 'Termin 1 - Arsitektur & Desain Basis Data',
        deliverable: 'Dokumen Software Architecture Document (SAD) dan skema relational database ERP.',
        nominal: 25000000,
        tanggalJatuhTempo: '2026-11-20',
        tanggalBayar: '2026-11-25',
        status: 'Dibayar',
        catatanVerifikasi: 'Diverifikasi oleh Project Manager pada 2026-11-22 dan diproses pembayaran.',
    },
    {
        id: 'TRM-2026-002',
        periodeId: '01a1193d-2500-7c04-854b-8bf03c711dde',
        expertId: 'EXP-002',
        namaTenagaAhli: 'Dr. Hendra Wijaya',
        peran: 'Spesialis Keamanan Siber & Audit Sistem',
        nomorKontrak: 'KTR/2026/XI/007',
        projectId: 'PRJ-ERP-2026',
        namaProyek: 'Pengembangan ERP Anaheim Nimbus',
        namaTermin: 'Termin 1 - Audit Keamanan & Vulnerability Assessment',
        deliverable: 'Laporan penetration testing awal modul payroll dan pengerasan konfigurasi server API.',
        nominal: 15000000,
        tanggalJatuhTempo: '2026-11-28',
        tanggalBayar: null,
        status: 'Disetujui PM',
        catatanVerifikasi: 'Milestone fase 1 telah diperiksa dan disetujui PM untuk proses pencairan.',
    },
    {
        id: 'TRM-2026-003',
        periodeId: '01a1193d-2500-7c04-854b-8bf03c711dde',
        expertId: 'EXP-003',
        namaTenagaAhli: 'Maya Puspita, S.Kom.',
        peran: 'Konsultan UI/UX Design System',
        nomorKontrak: 'KTR/2026/XI/009',
        projectId: 'PRJ-ERP-2026',
        namaProyek: 'Desain Antarmuka Anaheim Nimbus ERP',
        namaTermin: 'Termin 2 - Finalisasi Prototype Figma UI-K05',
        deliverable: 'File master design system komponen UI-K05 dan alur interaktif payroll.',
        nominal: 10000000,
        tanggalJatuhTempo: '2026-12-05',
        tanggalBayar: null,
        status: 'Menunggu Verifikasi PM',
        catatanVerifikasi: 'Menunggu review hasil deliverable dari Project Manager.',
    },
];

export function initTerminTenagaAhli() {
    const root = document.getElementById('termin-tenaga-ahli-app');
    if (!root) return;

    // ── Elemen DOM ──────────────────────────────────────────────────────────
    const badgeApiMode            = document.getElementById('badge-api-mode');
    const selectDataMode          = document.getElementById('select-data-mode');
    const wrapperAuthRole         = document.getElementById('wrapper-auth-role');
    const selectAuthRole          = document.getElementById('select-auth-role');
    const bannerInfoMode          = document.getElementById('banner-info-mode');
    const textInfoMode            = document.getElementById('text-info-mode');
    const textCatatanTabel        = document.getElementById('text-catatan-tabel');
    const textLoadingSub          = document.getElementById('text-loading-sub');
    const textFooterMode          = document.getElementById('text-footer-mode');

    const selectPeriode           = document.getElementById('select-periode');
    const selectFilterStatus      = document.getElementById('select-filter-status');
    const inputSearch             = document.getElementById('input-search');
    const textPeriodeRentang      = document.getElementById('text-periode-rentang');

    const btnNavKePeriode         = document.getElementById('btn-nav-ke-periode');
    const btnNavKeRekap           = document.getElementById('btn-nav-ke-rekap');
    const btnBukaTambahTermin     = document.getElementById('btn-buka-tambah-termin');

    // Alerts
    const alertSukses             = document.getElementById('alert-sukses');
    const textSukses              = document.getElementById('text-sukses');
    const btnCloseAlertSukses     = document.getElementById('btn-close-alert-sukses');

    const alertError              = document.getElementById('alert-error');
    const titleError              = document.getElementById('title-error');
    const textError               = document.getElementById('text-error');
    const listError               = document.getElementById('list-error');
    const btnRetryError           = document.getElementById('btn-retry-error');
    const btnCloseAlertError      = document.getElementById('btn-close-alert-error');

    // Stat Cards
    const statTotalTermin         = document.getElementById('stat-total-termin');
    const statJumlahTermin        = document.getElementById('stat-jumlah-termin');
    const statTerminDibayar       = document.getElementById('stat-termin-dibayar');
    const statTerminDibayarCount  = document.getElementById('stat-termin-dibayar-count');
    const statTerminMenunggu      = document.getElementById('stat-termin-menunggu');
    const statTerminMenungguCount = document.getElementById('stat-termin-menunggu-count');

    // States
    const stateLoading            = document.getElementById('state-loading');
    const stateEmpty              = document.getElementById('state-empty');
    const stateContent            = document.getElementById('state-content');
    const tbodyTermin             = document.getElementById('tbody-termin');
    const badgeTotalBaris         = document.getElementById('badge-total-baris');
    const btnEmptyTambah          = document.getElementById('btn-empty-tambah');
    const btnEmptyMuatDemo        = document.getElementById('btn-empty-muat-demo');

    // Modal Detail
    const modalDetail             = document.getElementById('modal-detail');
    const detailJudul             = document.getElementById('detail-judul');
    const detailKode              = document.getElementById('detail-kode');
    const detailNominal           = document.getElementById('detail-nominal');
    const detailBadgeStatus       = document.getElementById('detail-badge-status');
    const detailExpertNama        = document.getElementById('detail-expert-nama');
    const detailExpertPeran       = document.getElementById('detail-expert-peran');
    const detailExpertId          = document.getElementById('detail-expert-id');
    const detailKontrak           = document.getElementById('detail-kontrak');
    const detailProyek            = document.getElementById('detail-proyek');
    const detailJatuhTempo        = document.getElementById('detail-jatuh-tempo');
    const detailTanggalBayar      = document.getElementById('detail-tanggal-bayar');
    const detailDeliverable       = document.getElementById('detail-deliverable');
    const detailCatatanVerifikasi = document.getElementById('detail-catatan-verifikasi');
    const btnCloseModalDetail     = document.getElementById('btn-close-modal-detail');
    const btnCloseDetailSecondary = document.getElementById('btn-close-detail-secondary');
    const btnDetailEdit           = document.getElementById('btn-detail-edit');
    const btnDetailApprove        = document.getElementById('btn-detail-approve');
    const btnDetailBayar          = document.getElementById('btn-detail-bayar');

    // Modal Form
    const modalForm               = document.getElementById('modal-form');
    const formModalTitle          = document.getElementById('form-modal-title');
    const formTermin              = document.getElementById('form-termin');
    const modalFormError          = document.getElementById('modal-form-error');
    const modalFormErrorTitle     = document.getElementById('modal-form-error-title');
    const modalFormErrorText      = document.getElementById('modal-form-error-text');
    const modalFormErrorList      = document.getElementById('modal-form-error-list');
    const inputFormId             = document.getElementById('input-form-id');
    const selectFormExpert        = document.getElementById('select-form-expert');
    const wrapperExpertKustom     = document.getElementById('wrapper-expert-kustom');
    const inputKustomNama         = document.getElementById('input-kustom-nama');
    const inputKustomPeran        = document.getElementById('input-kustom-peran');
    const inputFormNama           = document.getElementById('input-form-nama');
    const inputFormKontrak        = document.getElementById('input-form-kontrak');
    const inputFormProjectId      = document.getElementById('input-form-project-id');
    const inputFormProyek         = document.getElementById('input-form-proyek');
    const selectFormPeriode       = document.getElementById('select-form-periode');
    const inputFormNominal        = document.getElementById('input-form-nominal');
    const inputFormJatuhTempo     = document.getElementById('input-form-jatuh-tempo');
    const wrapperDemoTanggalBayar = document.getElementById('wrapper-demo-tanggal-bayar');
    const inputFormTanggalBayar   = document.getElementById('input-form-tanggal-bayar');
    const wrapperDemoStatus       = document.getElementById('wrapper-demo-status');
    const selectFormStatus        = document.getElementById('select-form-status');
    const textareaFormDeliverable = document.getElementById('textarea-form-deliverable');

    const btnBatalForm            = document.getElementById('btn-batal-form');
    const btnCloseModalForm       = document.getElementById('btn-close-modal-form');
    const btnSimpanForm           = document.getElementById('btn-simpan-form');
    const iconFormSpinner         = document.getElementById('icon-form-spinner');
    const textTombolFormSimpan    = document.getElementById('text-tombol-form-simpan');

    // Accordion Pengujian Demo
    const sectionPanelUjiDemo     = document.getElementById('section-panel-uji-demo');
    const btnTogglePanelUji       = document.getElementById('btn-toggle-panel-uji');
    const panelPengujian          = document.getElementById('panel-pengujian');
    const iconToggleUji           = document.getElementById('icon-toggle-uji');
    const btnUjiNormal            = document.getElementById('btn-uji-skenario-normal');
    const btnUjiKosong            = document.getElementById('btn-uji-skenario-kosong');
    const btnUjiLoading           = document.getElementById('btn-uji-simulasi-loading');
    const btnUjiError             = document.getElementById('btn-uji-simulasi-error');
    const btnUjiReset             = document.getElementById('btn-uji-reset-demo');

    // ── Internal State ──────────────────────────────────────────────────────
    let terminRecords = [];
    let initialPeriods = [];
    let activeDetailTerminId = null;
    let isSaving = false;
    let isMutating = false;
    let loadRequestSeq = 0;

    try {
        const rawP = root.dataset.initialPeriods;
        if (rawP) initialPeriods = JSON.parse(rawP);
    } catch {
        initialPeriods = [];
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (selectDataMode) {
        const hasDemoOption = Array.from(selectDataMode.options).some(opt => opt.value === 'demo');
        selectDataMode.value = hasDemoOption && urlParams.get('mode') === 'demo' ? 'demo' : 'api';
    }
    const tokenParam = urlParams.get('token');
    if (selectAuthRole && tokenParam && VALID_ROLE_TOKENS.includes(tokenParam)) {
        selectAuthRole.value = tokenParam;
    }

    function isApiMode() {
        return !selectDataMode || selectDataMode.value === 'api';
    }

    function getActiveToken() {
        return selectAuthRole ? selectAuthRole.value : 'mock-admin-payroll';
    }

    function getTerminUiPermissions() {
        return getTerminPermissions(getActiveToken());
    }

    function applyTerminRoleUiState() {
        if (!isApiMode()) {
            setElementVisible(btnBukaTambahTermin, true, 'inline-flex');
            setElementVisible(btnEmptyTambah, true, 'inline-flex');
            if (bannerInfoMode && textInfoMode) {
                applyRoleBannerState(bannerInfoMode, textInfoMode, {
                    isReadOnly: true,
                    html: '<strong>Mode demo (localStorage):</strong> Data termin disimpan hanya di penyimpanan lokal browser dan tidak dikirim ke API atau masuk ke Rekap Biaya server.',
                });
            }
            return;
        }

        const perms = getTerminUiPermissions();
        setElementVisible(btnBukaTambahTermin, perms.canCreateOrEdit, 'inline-flex');
        setElementVisible(btnEmptyTambah, perms.canCreateOrEdit, 'inline-flex');

        let bannerHtml = '<strong>Mode API Laravel (SQLite) &mdash; Admin Payroll:</strong> Memiliki akses penuh untuk membuat, mengubah, menghapus draf, memverifikasi PM, dan mencatat pembayaran termin (Dibayar masuk ke Rekap Biaya).';
        if (perms.role === 'petugas_keuangan') {
            bannerHtml = '<strong>Mode baca-saja pembuatan termin (Petugas Keuangan):</strong> Tombol Tambah/Ubah/Hapus disembunyikan karena peran ini hanya dapat melihat daftar termin dan mencatat pembayaran (<em>Tandai Dibayar</em>) pada termin berstatus <strong>Disetujui PM</strong>.';
        } else if (perms.role === 'pm') {
            bannerHtml = '<strong>Mode API Laravel (SQLite) &mdash; Project Manager:</strong> Dapat membuat/mengubah draf termin serta memverifikasi pengajuan termin (<em>Verifikasi PM</em>). Pencatatan pembayaran hanya tersedia untuk Petugas Keuangan atau Admin Payroll.';
        } else if (perms.role === 'petugas_payroll') {
            bannerHtml = '<strong>Mode API Laravel (SQLite) &mdash; Petugas Payroll:</strong> Dapat membuat, mengubah, dan menghapus draf termin. Verifikasi PM dan pencatatan pembayaran hanya tersedia untuk peran berwenang.';
        } else if (perms.role === 'tenaga_ahli') {
            bannerHtml = '<strong>Mode API Laravel (SQLite) &mdash; Tenaga Ahli (test-expert-001):</strong> Hanya menampilkan serta mengizinkan pembuatan/ubah draf termin milik Anda sendiri.';
        }

        applyRoleBannerState(bannerInfoMode, textInfoMode, {
            isReadOnly: perms.isReadOnlyData,
            html: bannerHtml,
        });
    }

    // ── Helper UI ───────────────────────────────────────────────────────────
    function show(el) { if (el) el.classList.remove('hidden'); }
    function hide(el) { if (el) el.classList.add('hidden'); }

    function hideAlerts() {
        hide(alertSukses);
        hide(alertError);
        if (listError) {
            listError.innerHTML = '';
            hide(listError);
        }
    }

    function showSuccessAlert(message) {
        hide(alertError);
        textSukses.textContent = message;
        show(alertSukses);
        alertSukses.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function showApiErrorAlert(error, defaultTitle = 'Terjadi Kesalahan') {
        hide(alertSukses);
        const classified = classifyTerminApiError(error, defaultTitle);
        if (titleError) titleError.textContent = classified.title;
        textError.textContent = classified.message;
        if (listError) {
            listError.innerHTML = '';
            classified.details.forEach(detail => {
                const li = document.createElement('li');
                li.textContent = detail?.message || detail?.field || 'Periksa kembali data yang dikirim.';
                listError.appendChild(li);
            });
            if (listError.children.length > 0) show(listError);
            else hide(listError);
        }
        show(alertError);
        alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function getStatusBadgeClassAndLabel(status) {
        switch (status) {
            case 'Dibayar':
                return {
                    className: 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200',
                    label: 'Dibayar',
                };
            case 'Disetujui PM':
                return {
                    className: 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200',
                    label: 'Disetujui PM',
                };
            case 'Ditolak':
                return {
                    className: 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200',
                    label: 'Ditolak',
                };
            case 'Menunggu Verifikasi PM':
                return {
                    className: 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200',
                    label: 'Menunggu PM',
                };
            default:
                return {
                    className: 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200',
                    label: status || 'Draf',
                };
        }
    }

    function getStatusBadgeHtml(status) {
        const badge = getStatusBadgeClassAndLabel(status);
        return `<span class="${badge.className}">${escapeHtml(badge.label)}</span>`;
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

    // ── Demo Storage Adapter (Hanya Mode Demo) ──────────────────────────────
    function loadRecordsFromStorage() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    return parsed.map(normalizeTerminRecord).filter(Boolean);
                }
            }
        } catch (e) {
            console.warn('[termin-tenaga-ahli] Gagal membaca storage demo:', e);
        }

        saveRecordsToStorage(DEFAULT_TERMIN_SEED);
        return JSON.parse(JSON.stringify(DEFAULT_TERMIN_SEED));
    }

    function saveRecordsToStorage(records) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(records));
        } catch (e) {
            console.warn('[termin-tenaga-ahli] Gagal menyimpan storage demo:', e);
        }
    }

    // ── API Client ──────────────────────────────────────────────────────────
    async function requestTerminApi(url, options = {}) {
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
        } catch (err) {
            clearTimeout(timeoutId);
            if (err && err.name === 'AbortError') {
                const timeoutError = new Error('Permintaan ke server termin melebihi batas waktu. Silakan coba lagi.');
                timeoutError.status = 0;
                timeoutError.code = 'REQUEST_TIMEOUT';
                timeoutError.details = [];
                throw timeoutError;
            }
            const netError = new Error('Gagal menghubungi server Laravel. Periksa koneksi atau pastikan server aktif.');
            netError.status = 0;
            netError.code = 'NETWORK_ERROR';
            netError.details = [];
            throw netError;
        } finally {
            clearTimeout(timeoutId);
        }

        let body = {};
        try {
            body = await response.json();
        } catch {
            if (response.ok) {
                const parseErr = new Error('Respons API termin bukan JSON yang valid.');
                parseErr.status = response.status;
                parseErr.code = 'INVALID_API_RESPONSE';
                parseErr.details = [];
                throw parseErr;
            }
        }

        if (!response.ok) {
            const apiErr = new Error(body.message || `Permintaan API gagal (HTTP ${response.status}).`);
            apiErr.status = response.status;
            apiErr.code = body.code || (response.status >= 500 ? 'INTERNAL_SERVER_ERROR' : `HTTP_${response.status}`);
            apiErr.details = Array.isArray(body.details) ? body.details : [];
            throw apiErr;
        }

        return body;
    }

    // ── Sinkronisasi Mode & Navigasi ────────────────────────────────────────
    function updateNavigationLinks() {
        const currentPid = (selectPeriode && selectPeriode.value !== 'semua') ? selectPeriode.value : '';

        if (btnNavKePeriode) {
            btnNavKePeriode.href = currentPid ? `/periode-payroll?periodeId=${encodeURIComponent(currentPid)}` : '/periode-payroll';
        }
        if (btnNavKeRekap) {
            btnNavKeRekap.href = currentPid ? `/rekap-biaya?periodeId=${encodeURIComponent(currentPid)}` : '/rekap-biaya';
        }

        if (window.history && window.history.replaceState) {
            const params = new URLSearchParams();
            if (currentPid) params.set('periodeId', currentPid);
            if (!isApiMode()) params.set('mode', 'demo');
            const qs = params.toString();
            const target = qs ? `${window.location.pathname}?${qs}` : window.location.pathname;
            window.history.replaceState(null, '', target);
        }
    }

    function syncModeUi() {
        const api = isApiMode();

        if (badgeApiMode) {
            if (api) {
                badgeApiMode.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span> Mode API Laravel (SQLite)';
                badgeApiMode.className = 'inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-full';
            } else {
                badgeApiMode.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Mode demo (localStorage)';
                badgeApiMode.className = 'inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full';
            }
        }

        if (wrapperAuthRole) {
            if (api) show(wrapperAuthRole);
            else hide(wrapperAuthRole);
        }

        if (sectionPanelUjiDemo) {
            if (api) {
                hide(sectionPanelUjiDemo);
                if (panelPengujian) hide(panelPengujian);
            } else {
                show(sectionPanelUjiDemo);
            }
        }

        if (btnEmptyMuatDemo) {
            if (api) hide(btnEmptyMuatDemo);
            else show(btnEmptyMuatDemo);
        }

        if (wrapperDemoTanggalBayar) {
            if (api) hide(wrapperDemoTanggalBayar);
            else show(wrapperDemoTanggalBayar);
        }

        if (wrapperDemoStatus) {
            if (api) hide(wrapperDemoStatus);
            else show(wrapperDemoStatus);
        }

        applyTerminRoleUiState();

        if (textCatatanTabel) {
            textCatatanTabel.textContent = api
                ? 'Data termin tersimpan di database SQLite melalui API Laravel dan termin berstatus Dibayar masuk ke Rekap Biaya.'
                : 'Data termin masih dalam mode demo (localStorage) dan tidak masuk ke Rekap Biaya.';
        }

        if (textLoadingSub) {
            textLoadingSub.textContent = api
                ? 'Mengambil data dari API Laravel'
                : 'Memuat data adapter demo lokal';
        }

        if (textFooterMode) {
            textFooterMode.textContent = api
                ? 'Mode API Laravel (SQLite) · autentikasi simulasi token mock.'
                : 'Mode demo (localStorage) · data simulasi lokal browser.';
        }

        updateNavigationLinks();
    }

    function updatePeriodeMeta() {
        if (!selectPeriode) return;
        const pVal = selectPeriode.value;

        if (pVal === 'semua') {
            textPeriodeRentang.textContent = 'Menampilkan seluruh periode';
        } else {
            const found = initialPeriods.find(p => String(p.uuid || p.id || '').toLowerCase() === pVal.toLowerCase());
            if (found) {
                const mulai = found.tanggal_mulai || found.tanggalMulai || '—';
                const akhir = found.tanggal_akhir || found.tanggalAkhir || '—';
                textPeriodeRentang.textContent = `${mulai} s.d. ${akhir}`;
            } else {
                textPeriodeRentang.textContent = '—';
            }
        }

        updateNavigationLinks();
    }

    // ── Muat Data Termin ────────────────────────────────────────────────────
    async function loadTerminData({ preserveSuccessAlert = false } = {}) {
        if (!preserveSuccessAlert) {
            hideAlerts();
        } else {
            hide(alertError);
        }

        if (!isApiMode()) {
            hide(stateLoading);
            terminRecords = loadRecordsFromStorage();
            renderTerminTable();
            return;
        }

        const reqSeq = ++loadRequestSeq;
        hide(stateContent);
        hide(stateEmpty);
        show(stateLoading);

        try {
            const res = await requestTerminApi('/api/payroll/v1/termin');
            if (reqSeq !== loadRequestSeq) return;

            const list = Array.isArray(res?.data) ? res.data : null;
            if (list === null) {
                throw Object.assign(new Error('Format respons daftar termin dari server tidak valid.'), {
                    status: 502,
                    code: 'INVALID_API_RESPONSE',
                    details: [],
                });
            }

            terminRecords = list.map(normalizeTerminRecord).filter(Boolean);
            hide(stateLoading);
            renderTerminTable();
        } catch (error) {
            if (reqSeq !== loadRequestSeq) return;
            terminRecords = [];
            hide(stateLoading);
            hide(stateContent);
            hide(stateEmpty);
            resetKpiToZero();
            showApiErrorAlert(error, 'Gagal memuat data termin');
        }
    }

    function resetKpiToZero() {
        statTotalTermin.textContent = formatRupiah(0);
        statJumlahTermin.textContent = '0';
        statTerminDibayar.textContent = formatRupiah(0);
        statTerminDibayarCount.textContent = '0 termin terealisasi';
        statTerminMenunggu.textContent = formatRupiah(0);
        statTerminMenungguCount.textContent = '0 termin dalam antrean';
        badgeTotalBaris.textContent = '0 termin';
    }

    // ── Filter & Render Tabel Termin ────────────────────────────────────────
    function getFilteredTermin() {
        const currentPid = selectPeriode ? selectPeriode.value : 'semua';
        const currentStatus = selectFilterStatus ? selectFilterStatus.value : 'semua';
        const searchKeyword = (inputSearch ? inputSearch.value.trim().toLowerCase() : '');

        return terminRecords.filter(item => {
            if (currentPid !== 'semua') {
                if (!item.periodeId || item.periodeId.toLowerCase() !== currentPid.toLowerCase()) {
                    return false;
                }
            }

            if (currentStatus !== 'semua') {
                if (item.status !== currentStatus) {
                    return false;
                }
            }

            if (searchKeyword.length > 0) {
                const matchKode = (item.id || '').toLowerCase().includes(searchKeyword);
                const matchNamaTermin = (item.namaTermin || '').toLowerCase().includes(searchKeyword);
                const matchNamaAhli = (item.namaTenagaAhli || '').toLowerCase().includes(searchKeyword);
                const matchKontrak = (item.nomorKontrak || '').toLowerCase().includes(searchKeyword);
                const matchProyek = (item.namaProyek || '').toLowerCase().includes(searchKeyword);
                if (!matchKode && !matchNamaTermin && !matchNamaAhli && !matchKontrak && !matchProyek) {
                    return false;
                }
            }

            return true;
        });
    }

    function renderTerminTable() {
        const filtered = getFilteredTermin();

        let totalNominal = 0;
        let totalDibayar = 0;
        let countDibayar = 0;
        let totalMenunggu = 0;
        let countMenunggu = 0;

        filtered.forEach(item => {
            const nom = Number(item.nominal) || 0;
            totalNominal += nom;

            if (item.status === 'Dibayar') {
                totalDibayar += nom;
                countDibayar++;
            } else if (item.status === 'Menunggu Verifikasi PM' || item.status === 'Draf') {
                totalMenunggu += nom;
                countMenunggu++;
            }
        });

        statTotalTermin.textContent = formatRupiah(totalNominal);
        statJumlahTermin.textContent = String(filtered.length);
        statTerminDibayar.textContent = formatRupiah(totalDibayar);
        statTerminDibayarCount.textContent = `${countDibayar} termin terealisasi`;
        statTerminMenunggu.textContent = formatRupiah(totalMenunggu);
        statTerminMenungguCount.textContent = `${countMenunggu} termin dalam antrean`;

        badgeTotalBaris.textContent = `${filtered.length} termin`;
        tbodyTermin.innerHTML = '';

        if (filtered.length === 0) {
            hide(stateContent);
            show(stateEmpty);
            return;
        }

        hide(stateEmpty);
        show(stateContent);

        const perms = getTerminUiPermissions();

        filtered.forEach(item => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/60 transition-colors group';
            const canEdit = isApiMode()
                ? (perms.canCreateOrEdit && item.status !== 'Dibayar')
                : item.status !== 'Dibayar';
            const canDelete = isApiMode()
                ? (perms.canDeleteDraft && item.status === 'Draf')
                : true;

            tr.innerHTML = `
                <td class="px-4 py-3.5">
                    <div class="font-semibold text-slate-900">${escapeHtml(item.namaTermin)}</div>
                    <div class="text-[11px] font-mono text-slate-400 mt-0.5">${escapeHtml(item.id)}</div>
                </td>
                <td class="px-4 py-3.5">
                    <div class="font-medium text-slate-800">${escapeHtml(item.namaTenagaAhli)}</div>
                    <div class="text-[11px] text-slate-500">${escapeHtml(item.peran || 'Tenaga Ahli')}</div>
                </td>
                <td class="px-4 py-3.5">
                    <div class="font-medium text-slate-700">${escapeHtml(item.nomorKontrak || '—')}</div>
                    <div class="text-[11px] text-slate-400">${escapeHtml(item.namaProyek || '—')}</div>
                </td>
                <td class="px-4 py-3.5 text-xs text-slate-600">
                    <div><span class="text-slate-400">Tempo:</span> ${formatTanggalIndo(item.tanggalJatuhTempo)}</div>
                    ${item.tanggalBayar ? `<div class="text-emerald-700 font-medium mt-0.5"><span class="text-emerald-600/70">Bayar:</span> ${formatTanggalIndo(item.tanggalBayar)}</div>` : ''}
                </td>
                <td class="px-4 py-3.5 text-right font-mono font-bold text-slate-900">
                    ${formatRupiah(item.nominal)}
                </td>
                <td class="px-4 py-3.5 text-center">
                    ${getStatusBadgeHtml(item.status)}
                </td>
                <td class="px-4 py-3.5 text-center">
                    <div class="flex items-center justify-center gap-1.5">
                        <button
                            type="button"
                            class="btn-row-detail px-2 py-1 text-xs font-semibold text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-md transition-colors"
                            data-id="${escapeHtml(item.id)}"
                            title="Lihat detail termin"
                        >
                            Detail
                        </button>
                        ${canEdit ? `
                        <button
                            type="button"
                            class="btn-row-edit px-2 py-1 text-xs font-semibold text-slate-600 hover:text-amber-600 hover:bg-amber-50 rounded-md transition-colors"
                            data-id="${escapeHtml(item.id)}"
                            title="Ubah termin"
                        >
                            Ubah
                        </button>` : ''}
                        ${canDelete ? `
                        <button
                            type="button"
                            class="btn-row-delete p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition-colors"
                            data-id="${escapeHtml(item.id)}"
                            title="Hapus termin"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>` : ''}
                    </div>
                </td>
            `;

            tbodyTermin.appendChild(tr);
        });

        attachRowActionEvents();
    }

    // ── Event Baris Tabel (Detail, Ubah, Hapus) ─────────────────────────────
    function attachRowActionEvents() {
        tbodyTermin.querySelectorAll('.btn-row-detail').forEach(btn => {
            btn.addEventListener('click', () => openModalDetail(btn.dataset.id));
        });

        tbodyTermin.querySelectorAll('.btn-row-edit').forEach(btn => {
            btn.addEventListener('click', () => openModalForm('edit', btn.dataset.id));
        });

        tbodyTermin.querySelectorAll('.btn-row-delete').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (isMutating) return;
                const id = btn.dataset.id;
                if (!confirm(`Hapus termin ${id}?`)) return;

                if (!isApiMode()) {
                    terminRecords = terminRecords.filter(t => t.id !== id);
                    saveRecordsToStorage(terminRecords);
                    renderTerminTable();
                    showSuccessAlert(`Termin ${id} berhasil dihapus dari sesi demo.`);
                    return;
                }

                isMutating = true;
                hideAlerts();
                try {
                    await requestTerminApi(`/api/payroll/v1/termin/${encodeURIComponent(id)}`, {
                        method: 'DELETE',
                    });
                    await loadTerminData({ preserveSuccessAlert: true });
                    showSuccessAlert(`Termin ${id} berhasil dihapus dari database SQLite.`);
                } catch (error) {
                    showApiErrorAlert(error, 'Gagal menghapus termin');
                } finally {
                    isMutating = false;
                }
            });
        });
    }

    // ── Modal Detail Logic ──────────────────────────────────────────────────
    function openModalDetail(id) {
        const item = terminRecords.find(t => t.id === id);
        if (!item) return;

        activeDetailTerminId = id;
        detailJudul.textContent = item.namaTermin || 'Rincian Termin Tenaga Ahli';
        detailKode.textContent = item.id;
        detailNominal.textContent = formatRupiah(item.nominal);

        if (detailBadgeStatus) {
            const badge = getStatusBadgeClassAndLabel(item.status);
            detailBadgeStatus.className = badge.className;
            detailBadgeStatus.textContent = badge.label;
        }

        detailExpertNama.textContent = item.namaTenagaAhli || '—';
        detailExpertPeran.textContent = item.peran || 'Tenaga Ahli Konsultan';
        detailExpertId.textContent = item.expertId || 'EXP-001';

        detailKontrak.textContent = item.nomorKontrak || '—';
        detailProyek.textContent = item.projectId ? `${item.projectId} · ${item.namaProyek || '—'}` : (item.namaProyek || '—');
        detailJatuhTempo.textContent = formatTanggalIndo(item.tanggalJatuhTempo);
        detailTanggalBayar.textContent = item.tanggalBayar ? formatTanggalIndo(item.tanggalBayar) : 'Belum dibayar';

        detailDeliverable.textContent = item.deliverable || 'Tidak ada catatan deliverable yang dilampirkan.';
        detailCatatanVerifikasi.textContent = item.catatanVerifikasi || 'Belum ada catatan verifikasi resmi.';

        const perms = getTerminUiPermissions();
        const canEditDetail = isApiMode()
            ? (perms.canCreateOrEdit && item.status !== 'Dibayar')
            : item.status !== 'Dibayar';
        setElementVisible(btnDetailEdit, canEditDetail, 'inline-flex');

        if (isApiMode()) {
            const canVerifyItem = perms.canVerifyPm && ['Draf', 'Menunggu Verifikasi PM', 'Ditolak'].includes(item.status);
            const canPayItem = perms.canPay && item.status === 'Disetujui PM';
            setElementVisible(btnDetailApprove, canVerifyItem, 'inline-flex');
            setElementVisible(btnDetailBayar, canPayItem, 'inline-flex');
        } else if (item.status === 'Dibayar') {
            setElementVisible(btnDetailApprove, false);
            setElementVisible(btnDetailBayar, false);
        } else if (item.status === 'Disetujui PM') {
            setElementVisible(btnDetailApprove, false);
            setElementVisible(btnDetailBayar, true, 'inline-flex');
        } else {
            setElementVisible(btnDetailApprove, true, 'inline-flex');
            setElementVisible(btnDetailBayar, true, 'inline-flex');
        }

        show(modalDetail);
    }

    function closeModalDetail() {
        hide(modalDetail);
        activeDetailTerminId = null;
    }

    function setDetailActionButtonsDisabled(disabled) {
        if (btnDetailApprove) btnDetailApprove.disabled = disabled;
        if (btnDetailBayar) btnDetailBayar.disabled = disabled;
        if (btnDetailEdit) btnDetailEdit.disabled = disabled;
    }

    if (btnCloseModalDetail) btnCloseModalDetail.addEventListener('click', closeModalDetail);
    if (btnCloseDetailSecondary) btnCloseDetailSecondary.addEventListener('click', closeModalDetail);

    // Tombol Verifikasi PM di Modal Detail
    if (btnDetailApprove) {
        btnDetailApprove.addEventListener('click', async () => {
            if (isMutating || !activeDetailTerminId) return;
            if (isApiMode() && !getTerminUiPermissions().canVerifyPm) return;
            const targetId = activeDetailTerminId;

            if (!isApiMode()) {
                const item = terminRecords.find(t => t.id === targetId);
                if (item) {
                    item.status = 'Disetujui PM';
                    item.catatanVerifikasi = `Diverifikasi dan disetujui PM pada ${getLocalTodayYyyyMmDd()}.`;
                    saveRecordsToStorage(terminRecords);
                    renderTerminTable();
                    closeModalDetail();
                    showSuccessAlert(`Termin ${item.id} berhasil diverifikasi dengan status "Disetujui PM".`);
                }
                return;
            }

            isMutating = true;
            setDetailActionButtonsDisabled(true);
            hideAlerts();

            try {
                const saved = await requestTerminApi(`/api/payroll/v1/termin/${encodeURIComponent(targetId)}/verifikasi`, {
                    method: 'POST',
                    body: JSON.stringify({ keputusan: 'Setuju' }),
                });
                closeModalDetail();
                await loadTerminData({ preserveSuccessAlert: true });
                showSuccessAlert(`Termin ${saved.id || targetId} berhasil diverifikasi PM dengan status "${saved.status || 'Disetujui PM'}".`);
            } catch (error) {
                closeModalDetail();
                showApiErrorAlert(error, 'Verifikasi PM gagal');
            } finally {
                isMutating = false;
                setDetailActionButtonsDisabled(false);
            }
        });
    }

    // Tombol Catat Pembayaran di Modal Detail
    if (btnDetailBayar) {
        btnDetailBayar.addEventListener('click', async () => {
            if (isMutating || !activeDetailTerminId) return;
            if (isApiMode() && !getTerminUiPermissions().canPay) return;
            const targetId = activeDetailTerminId;

            if (!isApiMode()) {
                const item = terminRecords.find(t => t.id === targetId);
                if (item) {
                    item.status = 'Dibayar';
                    if (!item.tanggalBayar) {
                        item.tanggalBayar = getLocalTodayYyyyMmDd();
                    }
                    saveRecordsToStorage(terminRecords);
                    renderTerminTable();
                    closeModalDetail();
                    showSuccessAlert(`Pembayaran termin ${item.id} (${formatRupiah(item.nominal)}) berhasil dicatat sebagai Dibayar dalam mode demo.`);
                }
                return;
            }

            isMutating = true;
            setDetailActionButtonsDisabled(true);
            hideAlerts();

            try {
                const today = getLocalTodayYyyyMmDd();
                const saved = await requestTerminApi(`/api/payroll/v1/termin/${encodeURIComponent(targetId)}/bayar`, {
                    method: 'POST',
                    body: JSON.stringify({ tanggalBayar: today }),
                });
                closeModalDetail();
                await loadTerminData({ preserveSuccessAlert: true });
                showSuccessAlert(`Pembayaran termin ${saved.id || targetId} (${formatRupiah(saved.nominal)}) berhasil dicatat sebagai Dibayar.`);
            } catch (error) {
                closeModalDetail();
                showApiErrorAlert(error, 'Pencatatan pembayaran gagal');
            } finally {
                isMutating = false;
                setDetailActionButtonsDisabled(false);
            }
        });
    }

    if (btnDetailEdit) {
        btnDetailEdit.addEventListener('click', () => {
            const currentId = activeDetailTerminId;
            closeModalDetail();
            openModalForm('edit', currentId);
        });
    }

    // ── Modal Form Tambah / Edit ────────────────────────────────────────────
    function hideModalFormError() {
        hide(modalFormError);
        if (modalFormErrorList) {
            modalFormErrorList.innerHTML = '';
            hide(modalFormErrorList);
        }
    }

    function showModalFormError(error, defaultTitle = 'Gagal menyimpan termin') {
        const classified = classifyTerminApiError(error, defaultTitle);
        if (modalFormErrorTitle) modalFormErrorTitle.textContent = classified.title;
        if (modalFormErrorText) modalFormErrorText.textContent = classified.message;
        if (modalFormErrorList) {
            modalFormErrorList.innerHTML = '';
            classified.details.forEach(detail => {
                const li = document.createElement('li');
                li.textContent = detail?.message || detail?.field || 'Periksa kembali input formulir.';
                modalFormErrorList.appendChild(li);
            });
            if (modalFormErrorList.children.length > 0) show(modalFormErrorList);
            else hide(modalFormErrorList);
        }
        show(modalFormError);
        applyServerFormFieldErrors(classified.details);
    }

    function applyServerFormFieldErrors(details) {
        if (!Array.isArray(details)) return;
        const fieldMap = {
            namaTermin: [inputFormNama, 'error-form-nama'],
            nomorKontrak: [inputFormKontrak, 'error-form-kontrak'],
            projectId: [inputFormProjectId, 'error-form-project-id'],
            namaProyek: [inputFormProyek, 'error-form-proyek'],
            nominal: [inputFormNominal, 'error-form-nominal'],
            tanggalJatuhTempo: [inputFormJatuhTempo, 'error-form-jatuh-tempo'],
            deliverable: [textareaFormDeliverable, 'error-form-deliverable'],
        };

        details.forEach(detail => {
            if (!detail || !fieldMap[detail.field]) return;
            const [inp, errId] = fieldMap[detail.field];
            if (inp) inp.classList.add('border-rose-400', 'bg-rose-50/20');
            const errEl = document.getElementById(errId);
            if (errEl) {
                errEl.textContent = detail.message || 'Nilai tidak valid.';
                show(errEl);
            }
        });
    }

    function clearFormValidation() {
        hideModalFormError();
        [inputFormNama, inputFormKontrak, inputFormProjectId, inputFormProyek, inputFormNominal, inputFormJatuhTempo, textareaFormDeliverable].forEach(inp => {
            if (inp) inp.classList.remove('border-rose-400', 'bg-rose-50/20');
        });
        [
            'error-form-nama',
            'error-form-kontrak',
            'error-form-project-id',
            'error-form-proyek',
            'error-form-nominal',
            'error-form-jatuh-tempo',
            'error-form-deliverable',
        ].forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.textContent = ''; hide(el); }
        });
    }

    function openModalForm(mode = 'create', id = null) {
        const perms = getTerminUiPermissions();
        if (isApiMode() && !perms.canCreateOrEdit) return;
        hideAlerts();
        clearFormValidation();

        if (mode === 'edit' && id) {
            const item = terminRecords.find(t => t.id === id);
            if (!item) return;

            formModalTitle.textContent = `Ubah Data Termin (${item.id})`;
            inputFormId.value = item.id;
            inputFormNama.value = item.namaTermin || '';
            inputFormKontrak.value = item.nomorKontrak || '';
            if (inputFormProjectId) inputFormProjectId.value = item.projectId || 'PRJ-ERP-2026';
            inputFormProyek.value = item.namaProyek || '';
            inputFormNominal.value = item.nominal || '';
            inputFormJatuhTempo.value = item.tanggalJatuhTempo || '';
            if (inputFormTanggalBayar) inputFormTanggalBayar.value = item.tanggalBayar || '';
            if (selectFormStatus) selectFormStatus.value = item.status || 'Draf';
            textareaFormDeliverable.value = item.deliverable || '';

            const expertOpt = Array.from(selectFormExpert.options).find(o => o.value === item.expertId);
            if (expertOpt) {
                selectFormExpert.value = item.expertId;
                hide(wrapperExpertKustom);
            } else {
                selectFormExpert.value = 'CUSTOM';
                show(wrapperExpertKustom);
                inputKustomNama.value = item.namaTenagaAhli || '';
                inputKustomPeran.value = item.peran || '';
            }
            if (selectFormExpert) {
                selectFormExpert.disabled = Boolean(isApiMode() && perms.isExpertScoped);
            }

            if (item.periodeId && selectFormPeriode) {
                const matchOpt = Array.from(selectFormPeriode.options).find(
                    o => o.value.toLowerCase() === item.periodeId.toLowerCase()
                );
                if (matchOpt) selectFormPeriode.value = matchOpt.value;
            }

            textTombolFormSimpan.textContent = 'Simpan perubahan';
        } else {
            formModalTitle.textContent = 'Tambah Termin Tenaga Ahli Baru';
            inputFormId.value = '';
            inputFormNama.value = '';
            inputFormKontrak.value = 'KTR/2026/XI/004';
            if (inputFormProjectId) inputFormProjectId.value = 'PRJ-ERP-2026';
            inputFormProyek.value = 'Pengembangan ERP Anaheim Nimbus';
            inputFormNominal.value = '25000000';
            inputFormJatuhTempo.value = '2026-11-20';
            if (inputFormTanggalBayar) inputFormTanggalBayar.value = '';
            if (selectFormStatus) selectFormStatus.value = 'Draf';
            textareaFormDeliverable.value = '';

            selectFormExpert.selectedIndex = 0;
            hide(wrapperExpertKustom);

            if (isApiMode() && perms.isExpertScoped && selectFormExpert) {
                let expertSelfOpt = Array.from(selectFormExpert.options).find(o => o.value === 'test-expert-001');
                if (!expertSelfOpt) {
                    expertSelfOpt = document.createElement('option');
                    expertSelfOpt.value = 'test-expert-001';
                    expertSelfOpt.dataset.nama = 'Tenaga Ahli Konsultan';
                    expertSelfOpt.dataset.peran = 'Tenaga Ahli';
                    expertSelfOpt.textContent = 'test-expert-001 — Tenaga Ahli (Akun Saya)';
                    selectFormExpert.insertBefore(expertSelfOpt, selectFormExpert.firstChild);
                }
                selectFormExpert.value = 'test-expert-001';
                selectFormExpert.disabled = true;
            } else if (selectFormExpert) {
                selectFormExpert.disabled = false;
            }

            if (selectPeriode && selectPeriode.value !== 'semua' && selectFormPeriode) {
                selectFormPeriode.value = selectPeriode.value;
            }

            textTombolFormSimpan.textContent = 'Simpan termin';
        }

        show(modalForm);
        inputFormNama.focus();
    }

    function closeModalForm() {
        hide(modalForm);
        clearFormValidation();
    }

    if (btnBukaTambahTermin) btnBukaTambahTermin.addEventListener('click', () => openModalForm('create'));
    if (btnEmptyTambah) btnEmptyTambah.addEventListener('click', () => openModalForm('create'));
    if (btnBatalForm) btnBatalForm.addEventListener('click', closeModalForm);
    if (btnCloseModalForm) btnCloseModalForm.addEventListener('click', closeModalForm);

    if (selectFormExpert) {
        selectFormExpert.addEventListener('change', () => {
            if (selectFormExpert.value === 'CUSTOM') {
                show(wrapperExpertKustom);
            } else {
                hide(wrapperExpertKustom);
            }
        });
    }

    // ── Validasi & Simpan Form Termin ───────────────────────────────────────
    function setFieldError(inputEl, errId, message) {
        if (inputEl) inputEl.classList.add('border-rose-400', 'bg-rose-50/20');
        const errEl = document.getElementById(errId);
        if (errEl) {
            errEl.textContent = message;
            show(errEl);
        }
    }

    function validateTerminForm() {
        clearFormValidation();
        let isValid = true;

        if (!inputFormNama.value.trim()) {
            setFieldError(inputFormNama, 'error-form-nama', 'Nama / judul termin wajib diisi.');
            isValid = false;
        }

        if (!inputFormKontrak.value.trim()) {
            setFieldError(inputFormKontrak, 'error-form-kontrak', 'Nomor kontrak wajib diisi.');
            isValid = false;
        }

        if (inputFormProjectId && !inputFormProjectId.value.trim()) {
            setFieldError(inputFormProjectId, 'error-form-project-id', 'ID proyek wajib diisi.');
            isValid = false;
        }

        if (!inputFormProyek.value.trim()) {
            setFieldError(inputFormProyek, 'error-form-proyek', 'Nama proyek wajib diisi.');
            isValid = false;
        }

        const nominalRaw = inputFormNominal.value.trim();
        const nominal = Number(nominalRaw);
        if (!nominalRaw || !Number.isFinite(nominal) || nominal <= 0) {
            setFieldError(inputFormNominal, 'error-form-nominal', 'Nominal termin harus berupa angka lebih dari 0.');
            isValid = false;
        } else if (!/^\d+(?:\.\d{1,2})?$/.test(nominalRaw)) {
            setFieldError(inputFormNominal, 'error-form-nominal', 'Nominal termin maksimal dua angka desimal.');
            isValid = false;
        } else if (nominal > 9999999999999.99) {
            setFieldError(inputFormNominal, 'error-form-nominal', 'Nominal termin melebihi batas maksimal.');
            isValid = false;
        }

        if (!inputFormJatuhTempo.value.trim()) {
            setFieldError(inputFormJatuhTempo, 'error-form-jatuh-tempo', 'Tanggal jatuh tempo wajib diisi.');
            isValid = false;
        }

        if (!textareaFormDeliverable.value.trim()) {
            setFieldError(textareaFormDeliverable, 'error-form-deliverable', 'Deliverable / lingkup pekerjaan wajib diisi.');
            isValid = false;
        }

        return isValid;
    }

    function readFormValues() {
        const optExpert = selectFormExpert.options[selectFormExpert.selectedIndex];
        let expertId = selectFormExpert.value;
        let namaTenagaAhli = optExpert?.dataset?.nama || 'Laras Anindita';
        let peran = optExpert?.dataset?.peran || 'Konsultan';

        if (expertId === 'CUSTOM') {
            namaTenagaAhli = inputKustomNama.value.trim() || 'Tenaga Ahli Kustom';
            peran = inputKustomPeran.value.trim() || 'Konsultan Spesialis';
            expertId = `EXP-${Date.now().toString().slice(-4)}`;
        }

        const periodeId = selectFormPeriode ? selectFormPeriode.value : (selectPeriode ? selectPeriode.value : '');
        const nominal = Number(inputFormNominal.value.trim()) || 0;

        return {
            id: inputFormId.value.trim(),
            periodeId,
            expertId,
            namaTenagaAhli,
            peran,
            nomorKontrak: inputFormKontrak.value.trim(),
            projectId: inputFormProjectId ? inputFormProjectId.value.trim() : 'PRJ-ERP-2026',
            namaProyek: inputFormProyek.value.trim(),
            namaTermin: inputFormNama.value.trim(),
            deliverable: textareaFormDeliverable.value.trim(),
            nominal,
            tanggalJatuhTempo: inputFormJatuhTempo.value.trim(),
            tanggalBayar: inputFormTanggalBayar ? inputFormTanggalBayar.value.trim() : '',
            status: selectFormStatus ? selectFormStatus.value : 'Draf',
        };
    }

    if (formTermin) {
        formTermin.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isApiMode() && !getTerminUiPermissions().canCreateOrEdit) return;
            if (isSaving || !validateTerminForm()) return;

            const formValues = readFormValues();
            const isEdit = Boolean(formValues.id);

            isSaving = true;
            btnSimpanForm.disabled = true;
            show(iconFormSpinner);
            textTombolFormSimpan.textContent = 'Menyimpan…';

            if (!isApiMode()) {
                setTimeout(() => {
                    const status = formValues.status || 'Draf';
                    const tanggalBayar = formValues.tanggalBayar || (status === 'Dibayar' ? getLocalTodayYyyyMmDd() : null);

                    if (isEdit) {
                        const idx = terminRecords.findIndex(t => t.id === formValues.id);
                        if (idx !== -1) {
                            terminRecords[idx] = {
                                ...terminRecords[idx],
                                ...buildTerminPayload(formValues),
                                tanggalBayar,
                                status,
                            };
                        }
                    } else {
                        const newId = `TRM-2026-${String(terminRecords.length + 1).padStart(3, '0')}`;
                        terminRecords.push({
                            id: newId,
                            kodeTermin: newId,
                            ...buildTerminPayload(formValues),
                            tanggalBayar,
                            status,
                            catatanVerifikasi: status === 'Disetujui PM' ? 'Diverifikasi saat pembuatan termin.' : 'Draf termin baru.',
                        });
                    }

                    saveRecordsToStorage(terminRecords);
                    renderTerminTable();
                    isSaving = false;
                    btnSimpanForm.disabled = false;
                    hide(iconFormSpinner);
                    closeModalForm();
                    showSuccessAlert('Data termin tenaga ahli berhasil disimpan (Sesi Demo).');
                }, 200);
                return;
            }

            try {
                const payload = buildTerminPayload(formValues);
                const url = isEdit
                    ? `/api/payroll/v1/termin/${encodeURIComponent(formValues.id)}`
                    : '/api/payroll/v1/termin';
                const method = isEdit ? 'PUT' : 'POST';

                const saved = await requestTerminApi(url, {
                    method,
                    body: JSON.stringify(payload),
                });

                closeModalForm();
                await loadTerminData({ preserveSuccessAlert: true });
                showSuccessAlert(
                    isEdit
                        ? `Perubahan termin ${saved.id || formValues.id} berhasil disimpan ke database SQLite.`
                        : `Termin baru ${saved.id || ''} berhasil disimpan ke database SQLite dengan status Draf.`
                );
            } catch (error) {
                showModalFormError(error, isEdit ? 'Gagal memperbarui termin' : 'Gagal menyimpan termin baru');
            } finally {
                isSaving = false;
                btnSimpanForm.disabled = false;
                hide(iconFormSpinner);
                textTombolFormSimpan.textContent = isEdit ? 'Simpan perubahan' : 'Simpan termin';
            }
        });
    }

    // ── Event Kontrol Mode, Peran, Filter & Pencarian ───────────────────────
    if (selectDataMode) {
        selectDataMode.addEventListener('change', () => {
            syncModeUi();
            loadTerminData();
        });
    }

    if (selectAuthRole) {
        selectAuthRole.addEventListener('change', () => {
            applyTerminRoleUiState();
            if (isApiMode()) {
                loadTerminData();
            }
        });
    }

    if (btnRetryError) {
        btnRetryError.addEventListener('click', () => {
            hide(alertError);
            loadTerminData();
        });
    }

    if (btnCloseAlertSukses) btnCloseAlertSukses.addEventListener('click', () => hide(alertSukses));
    if (btnCloseAlertError) btnCloseAlertError.addEventListener('click', () => hide(alertError));

    if (selectPeriode) {
        selectPeriode.addEventListener('change', () => {
            updatePeriodeMeta();
            renderTerminTable();
        });
    }

    if (selectFilterStatus) {
        selectFilterStatus.addEventListener('change', renderTerminTable);
    }

    if (inputSearch) {
        inputSearch.addEventListener('input', renderTerminTable);
    }

    // ── Panel Pengujian Demo (Accordion — Hanya Mode Demo) ──────────────────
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
            if (isApiMode()) return;
            terminRecords = JSON.parse(JSON.stringify(DEFAULT_TERMIN_SEED));
            saveRecordsToStorage(terminRecords);
            if (selectFilterStatus) selectFilterStatus.value = 'semua';
            if (inputSearch) inputSearch.value = '';
            renderTerminTable();
            showSuccessAlert('Skenario Normal berhasil dimuat (3 termin demo).');
        });
    }

    if (btnUjiKosong) {
        btnUjiKosong.addEventListener('click', () => {
            if (isApiMode()) return;
            terminRecords = [];
            saveRecordsToStorage(terminRecords);
            renderTerminTable();
            showSuccessAlert('Skenario Kosong berhasil diterapkan (0 termin).');
        });
    }

    if (btnUjiLoading) {
        btnUjiLoading.addEventListener('click', () => {
            if (isApiMode()) return;
            hideAlerts();
            hide(stateContent);
            hide(stateEmpty);
            show(stateLoading);

            setTimeout(() => {
                hide(stateLoading);
                renderTerminTable();
            }, 600);
        });
    }

    if (btnUjiError) {
        btnUjiError.addEventListener('click', () => {
            if (isApiMode()) return;
            hide(stateLoading);
            hide(stateContent);
            hide(stateEmpty);
            showApiErrorAlert(
                {
                    status: 500,
                    code: 'INTERNAL_SERVER_ERROR',
                    message: 'Simulasi: Terjadi kendala pada server saat memproses data termin tenaga ahli.',
                    details: [],
                },
                'Simulasi Galat Server'
            );
        });
    }

    if (btnUjiReset) {
        btnUjiReset.addEventListener('click', () => {
            if (isApiMode()) return;
            localStorage.removeItem(STORAGE_KEY);
            terminRecords = loadRecordsFromStorage();
            if (selectFilterStatus) selectFilterStatus.value = 'semua';
            if (inputSearch) inputSearch.value = '';
            renderTerminTable();
            showSuccessAlert('Data demo termin tenaga ahli berhasil di-reset ke nilai default.');
        });
    }

    if (btnEmptyMuatDemo) {
        btnEmptyMuatDemo.addEventListener('click', () => {
            if (isApiMode()) return;
            terminRecords = JSON.parse(JSON.stringify(DEFAULT_TERMIN_SEED));
            saveRecordsToStorage(terminRecords);
            renderTerminTable();
        });
    }

    // ── Inisialisasi Pertama Kali ───────────────────────────────────────────
    syncModeUi();
    updatePeriodeMeta();
    loadTerminData();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTerminTenagaAhli);
    } else {
        initTerminTenagaAhli();
    }
}
