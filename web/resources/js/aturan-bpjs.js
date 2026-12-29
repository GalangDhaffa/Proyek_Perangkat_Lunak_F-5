/**
 * Aturan BPJS Frontend Module - ERP PT Anaheim Nimbus Universal (Kelompok 5 F-5)
 * Mendukung FTR-K05-03: membaca aturan BPJS, mengubah tarif (admin-only),
 * dan menampilkan riwayat perubahan tarif dari API Laravel.
 */

import {
    applyRoleBannerState,
    getBpjsPermissions,
    setElementVisible,
} from './role-permissions.js';

const REQUEST_TIMEOUT_MS = 10000;
const LOCAL_PREFS_STORAGE_KEY = 'erpf5_bpjs_local_ui_prefs_v1';
const VALID_ROLE_TOKENS = ['mock-admin-payroll', 'mock-payroll', 'mock-manajemen', 'mock-keuangan'];
const TWO_DECIMAL_PATTERN = /^\d+(?:\.\d{1,2})?$/;

const DEFAULT_LOCAL_PREFS = {
    BPJS_KESEHATAN: {
        dasarUpah: 'Gaji Pokok + Tunjangan Tetap',
        batasUpah: 12000000,
        aktif: true,
    },
    JHT: {
        dasarUpah: 'Gaji Pokok',
        batasUpah: 0,
        aktif: true,
    },
};

export function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function formatPersen(value) {
    const num = Number(value);
    if (!Number.isFinite(num)) return '0%';
    return `${new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(num)}%`;
}

export function formatTanggalWaktuIndo(isoString) {
    if (!isoString) return '—';
    try {
        const date = new Date(isoString);
        if (Number.isNaN(date.getTime())) return String(isoString);
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta',
        }).format(date) + ' WIB';
    } catch {
        return String(isoString);
    }
}

export function validateBpjsRateInput(rawValue, label) {
    const trimmed = String(rawValue ?? '').trim();
    if (trimmed === '') {
        return { valid: false, value: null, message: `${label} wajib diisi.` };
    }
    if (!TWO_DECIMAL_PATTERN.test(trimmed)) {
        return { valid: false, value: null, message: `${label} harus berupa angka 0–100 dengan maksimal 2 angka desimal.` };
    }
    const parsed = Number(trimmed);
    if (!Number.isFinite(parsed) || parsed < 0 || parsed > 100) {
        return { valid: false, value: null, message: `${label} harus berada pada rentang 0 sampai 100%.` };
    }
    return { valid: true, value: Math.round(parsed * 100) / 100, message: null };
}

export function buildBpjsUpdatePayload({ tarifKaryawan, tarifPerusahaan }) {
    return {
        tarifKaryawan: Math.round(Number(tarifKaryawan) * 100) / 100,
        tarifPerusahaan: Math.round(Number(tarifPerusahaan) * 100) / 100,
    };
}

export function classifyBpjsApiError(error, defaultTitle = 'Gagal memproses aturan BPJS') {
    const status = Number(error?.status || 0);
    const code = error?.code || (status ? `HTTP_${status}` : 'API_ERROR');
    const details = Array.isArray(error?.details) ? error.details : [];

    let prefix = defaultTitle;
    if (status === 401 || code === 'UNAUTHORIZED') {
        prefix = 'Autentikasi ditolak';
    } else if (status === 403 || code === 'FORBIDDEN') {
        prefix = 'Akses ditolak';
    } else if (status === 404 || code === 'BPJS_RULE_NOT_FOUND') {
        prefix = 'Aturan BPJS tidak ditemukan';
    } else if (status === 422 || code === 'VALIDATION_ERROR') {
        prefix = 'Validasi tarif gagal';
    } else if (status >= 500 || code === 'INTERNAL_SERVER_ERROR' || code === 'NETWORK_ERROR' || code === 'REQUEST_TIMEOUT') {
        prefix = 'Kegagalan layanan';
    }

    return {
        title: `${prefix} (${code})`,
        message: error?.message || 'Terjadi kesalahan saat menghubungi server API BPJS.',
        details,
    };
}

function readLocalPrefs() {
    try {
        const raw = localStorage.getItem(LOCAL_PREFS_STORAGE_KEY);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object') {
                return parsed;
            }
        }
    } catch {
        // Abaikan kegagalan localStorage pada browser terbatas
    }
    return {};
}

function writeLocalPref(ruleKey, pref) {
    try {
        const current = readLocalPrefs();
        current[ruleKey] = pref;
        localStorage.setItem(LOCAL_PREFS_STORAGE_KEY, JSON.stringify(current));
    } catch {
        // Abaikan kegagalan localStorage pada browser terbatas
    }
}

function getLocalPrefForRule(rule) {
    const prefs = readLocalPrefs();
    const byId = prefs[rule.id];
    if (byId && typeof byId === 'object') {
        return byId;
    }
    const defaults = DEFAULT_LOCAL_PREFS[rule.kodeProgram] || {
        dasarUpah: 'Gaji Pokok',
        batasUpah: 0,
        aktif: true,
    };
    return defaults;
}

export function initAturanBpjs() {
    const root = document.getElementById('aturan-bpjs-app');
    if (!root) return;

    const selectAuthRole = document.getElementById('select-auth-role');
    const bannerRoleInfo = document.getElementById('banner-role-info');
    const textRoleInfo = document.getElementById('text-role-info');
    const btnRefreshBpjs = document.getElementById('btn-refresh-bpjs');

    const alertSukses = document.getElementById('alert-sukses');
    const textSukses = document.getElementById('text-sukses');
    const btnCloseAlertSukses = document.getElementById('btn-close-alert-sukses');

    const alertError = document.getElementById('alert-error');
    const titleError = document.getElementById('title-error');
    const textError = document.getElementById('text-error');
    const listError = document.getElementById('list-error');
    const btnCloseAlertError = document.getElementById('btn-close-alert-error');

    const badgeTotalRules = document.getElementById('badge-total-rules');
    const rulesStateLoading = document.getElementById('rules-state-loading');
    const rulesStateError = document.getElementById('rules-state-error');
    const rulesErrorTitle = document.getElementById('rules-error-title');
    const rulesErrorMessage = document.getElementById('rules-error-message');
    const btnRetryRules = document.getElementById('btn-retry-rules');
    const rulesStateEmpty = document.getElementById('rules-state-empty');
    const btnRetryRulesEmpty = document.getElementById('btn-retry-rules-empty');
    const rulesListGrid = document.getElementById('rules-list-grid');

    const btnRefreshRiwayat = document.getElementById('btn-refresh-riwayat');
    const riwayatStateLoading = document.getElementById('riwayat-state-loading');
    const riwayatStateEmpty = document.getElementById('riwayat-state-empty');
    const riwayatStateError = document.getElementById('riwayat-state-error');
    const riwayatErrorTitle = document.getElementById('riwayat-error-title');
    const riwayatErrorMessage = document.getElementById('riwayat-error-message');
    const btnRetryRiwayat = document.getElementById('btn-retry-riwayat');
    const riwayatStateContent = document.getElementById('riwayat-state-content');
    const textRiwayatSummary = document.getElementById('text-riwayat-summary');
    const tbodyRiwayatBpjs = document.getElementById('tbody-riwayat-bpjs');

    let rulesSeq = 0;
    let historySeq = 0;

    const urlParams = new URLSearchParams(window.location.search);
    const tokenParam = urlParams.get('token');
    if (selectAuthRole && tokenParam && VALID_ROLE_TOKENS.includes(tokenParam)) {
        selectAuthRole.value = tokenParam;
    }

    function show(el) {
        if (el) el.classList.remove('hidden');
    }

    function hide(el) {
        if (el) el.classList.add('hidden');
    }

    function getActiveToken() {
        return selectAuthRole ? selectAuthRole.value : 'mock-admin-payroll';
    }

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
        if (textSukses) textSukses.textContent = message;
        if (alertSukses) {
            alertSukses.classList.remove('hidden');
            alertSukses.classList.add('flex');
        }
    }

    function showErrorAlert(error, defaultTitle = 'Gagal memproses aturan BPJS') {
        hide(alertSukses);
        const classified = classifyBpjsApiError(error, defaultTitle);
        if (titleError) titleError.textContent = classified.title;
        if (textError) textError.textContent = classified.message;
        if (listError) {
            listError.innerHTML = '';
            classified.details.forEach((detail) => {
                const li = document.createElement('li');
                li.textContent = detail?.message || detail?.field || 'Periksa kembali input Anda.';
                listError.appendChild(li);
            });
            if (listError.children.length > 0) show(listError);
            else hide(listError);
        }
        if (alertError) {
            alertError.classList.remove('hidden');
            alertError.classList.add('flex');
        }
    }

    function applyRuleFormAccessState(form, canWrite) {
        if (!form) return;
        const fields = form.querySelectorAll('input[name="tarifKaryawan"], input[name="tarifPerusahaan"], select[name="dasarUpah"], input[name="batasUpah"], input[name="aktif"]');
        fields.forEach((field) => {
            field.disabled = !canWrite;
            if (field.type !== 'checkbox') {
                field.classList.toggle('bg-slate-50', !canWrite);
                field.classList.toggle('text-slate-500', !canWrite);
                field.classList.toggle('cursor-not-allowed', !canWrite);
                field.classList.toggle('bg-white', canWrite);
            } else {
                field.classList.toggle('cursor-not-allowed', !canWrite);
            }
        });
        const cardActions = form.querySelector('[data-role="card-actions"]');
        const btnReset = form.querySelector('[data-role="btn-reset"]');
        const btnSimpan = form.querySelector('[data-role="btn-simpan"]');
        setElementVisible(cardActions, canWrite, 'flex');
        setElementVisible(btnReset, canWrite);
        setElementVisible(btnSimpan, canWrite, 'inline-flex');
    }

    function syncRoleBanner() {
        const token = getActiveToken();
        const perms = getBpjsPermissions(token);

        if (perms.canWrite) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `Peran <strong>${escapeHtml(token)}</strong> (Admin Payroll) dapat membaca daftar aturan, melihat riwayat, dan menyimpan perubahan tarif ke <span class="font-mono">PUT /api/payroll/v1/bpjs/{id}</span>.`,
            });
        } else {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: `<strong>Mode baca-saja untuk peran ini:</strong> Peran <strong>${escapeHtml(token)}</strong> (${escapeHtml(perms.role || 'non-admin')}) hanya memiliki izin membaca aturan dan riwayat BPJS. Input formulir dinonaktifkan dan tombol Simpan Perubahan / Reset disembunyikan.`,
            });
        }

        if (rulesListGrid) {
            rulesListGrid.querySelectorAll('form.bpjs-rule-form').forEach((form) => {
                applyRuleFormAccessState(form, perms.canWrite);
            });
        }
    }

    async function requestBpjsApi(url, options = {}) {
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
                const timeoutErr = new Error('Permintaan ke server BPJS melebihi batas waktu. Silakan coba lagi.');
                timeoutErr.status = 0;
                timeoutErr.code = 'REQUEST_TIMEOUT';
                timeoutErr.details = [];
                throw timeoutErr;
            }
            const netErr = new Error('Gagal menghubungi server Laravel. Pastikan server aktif dan koneksi tersedia.');
            netErr.status = 0;
            netErr.code = 'NETWORK_ERROR';
            netErr.details = [];
            throw netErr;
        } finally {
            clearTimeout(timeoutId);
        }

        let body = {};
        try {
            body = await response.json();
        } catch {
            if (response.ok) {
                const parseErr = new Error('Respons API BPJS bukan JSON yang valid.');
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

        return {
            body,
            requestId: response.headers.get('X-Request-Id'),
        };
    }

    function setRulesViewState(state) {
        if (state === 'loading') {
            show(rulesStateLoading);
            hide(rulesStateError);
            hide(rulesStateEmpty);
            hide(rulesListGrid);
        } else if (state === 'error') {
            hide(rulesStateLoading);
            show(rulesStateError);
            hide(rulesStateEmpty);
            hide(rulesListGrid);
        } else if (state === 'empty') {
            hide(rulesStateLoading);
            hide(rulesStateError);
            show(rulesStateEmpty);
            hide(rulesListGrid);
        } else {
            hide(rulesStateLoading);
            hide(rulesStateError);
            hide(rulesStateEmpty);
            show(rulesListGrid);
        }
    }

    function setHistoryViewState(state) {
        if (state === 'loading') {
            show(riwayatStateLoading);
            hide(riwayatStateEmpty);
            hide(riwayatStateError);
            hide(riwayatStateContent);
        } else if (state === 'empty') {
            hide(riwayatStateLoading);
            show(riwayatStateEmpty);
            hide(riwayatStateError);
            hide(riwayatStateContent);
        } else if (state === 'error') {
            hide(riwayatStateLoading);
            hide(riwayatStateEmpty);
            show(riwayatStateError);
            hide(riwayatStateContent);
        } else {
            hide(riwayatStateLoading);
            hide(riwayatStateEmpty);
            hide(riwayatStateError);
            show(riwayatStateContent);
        }
    }

    function updateHistoryCountBadge(count) {
        const cardHeaderBadges = document.querySelectorAll('#riwayat-card-wrapper span.rounded-full');
        cardHeaderBadges.forEach((badge) => {
            if (badge.textContent && badge.textContent.trim().endsWith('catatan')) {
                badge.textContent = `${count} catatan`;
            }
        });
    }

    function renderRules(rules) {
        if (!rulesListGrid) return;
        rulesListGrid.innerHTML = '';

        if (badgeTotalRules) {
            badgeTotalRules.textContent = `${rules.length} program`;
        }

        if (!Array.isArray(rules) || rules.length === 0) {
            setRulesViewState('empty');
            return;
        }

        rules.forEach((rule) => {
            const pref = getLocalPrefForRule(rule);
            const card = document.createElement('div');
            card.className = 'bg-white rounded-xl border border-slate-200/90 shadow-xs p-6';

            const safeId = escapeHtml(rule.id);
            const safeKode = escapeHtml(rule.kodeProgram);
            const safeNama = escapeHtml(rule.namaProgram);
            const karyawanVal = Number(rule.tarifKaryawan ?? 0);
            const perusahaanVal = Number(rule.tarifPerusahaan ?? 0);
            const batasUpahVal = Number(pref.batasUpah ?? 0);
            const aktifChecked = pref.aktif !== false;

            card.innerHTML = `
                <form class="bpjs-rule-form space-y-5" data-rule-id="${safeId}" data-rule-name="${safeNama}" novalidate>
                    <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900 tracking-tight">${safeNama}</h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 font-mono">
                                    ${safeKode}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 font-mono mt-1">ID: ${safeId}</p>
                        </div>
                        <span data-role="aktif-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${aktifChecked ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'}">
                            ${aktifChecked ? 'Aktif' : 'Nonaktif'}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="tarif-karyawan-${safeId}" class="block text-xs font-semibold text-slate-700">
                                Tarif porsi karyawan (%) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="tarif-karyawan-${safeId}"
                                name="tarifKaryawan"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                                value="${escapeHtml(karyawanVal)}"
                                data-original="${escapeHtml(karyawanVal)}"
                                class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-2xs"
                            >
                        </div>
                        <div class="space-y-1.5">
                            <label for="tarif-perusahaan-${safeId}" class="block text-xs font-semibold text-slate-700">
                                Tarif porsi perusahaan (%) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="tarif-perusahaan-${safeId}"
                                name="tarifPerusahaan"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                                value="${escapeHtml(perusahaanVal)}"
                                data-original="${escapeHtml(perusahaanVal)}"
                                class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-2xs"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="dasar-upah-${safeId}" class="block text-xs font-semibold text-slate-700">
                                Dasar upah
                            </label>
                            <select
                                id="dasar-upah-${safeId}"
                                name="dasarUpah"
                                class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-2xs"
                            >
                                <option value="Gaji Pokok">Gaji Pokok</option>
                                <option value="Gaji Pokok + Tunjangan Tetap">Gaji Pokok + Tunjangan Tetap</option>
                                <option value="UMR / Upah Minimum">UMR / Upah Minimum</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="batas-upah-${safeId}" class="block text-xs font-semibold text-slate-700">
                                Batas atas upah (Rp)
                            </label>
                            <input
                                id="batas-upah-${safeId}"
                                name="batasUpah"
                                type="number"
                                min="0"
                                step="1000"
                                value="${escapeHtml(batasUpahVal)}"
                                placeholder="0 (tanpa batas)"
                                class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-2xs"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-1">
                        <label for="aktif-${safeId}" class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer select-none">
                            <input
                                id="aktif-${safeId}"
                                name="aktif"
                                type="checkbox"
                                ${aktifChecked ? 'checked' : ''}
                                class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span>Aturan program BPJS aktif</span>
                        </label>
                    </div>

                    <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200/80 rounded-lg px-3 py-2 leading-relaxed">
                        <strong>Catatan kontrak API:</strong> <span class="font-mono">PUT /api/payroll/v1/bpjs/{id}</span> menyimpan <em>tarif porsi karyawan</em> dan <em>tarif porsi perusahaan</em> ke database beserta riwayat audit. Dasar upah, batas upah, dan status aktif disimpan lokal sebagai preferensi tampilan.
                    </p>

                    <div data-role="card-error" class="hidden p-3 text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg"></div>

                    <div data-role="card-actions" class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            data-role="btn-reset"
                            class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors shadow-2xs"
                        >
                            Reset
                        </button>
                        <button
                            type="submit"
                            data-role="btn-simpan"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 active:bg-blue-800 transition-colors shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg data-role="spinner" class="hidden w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span data-role="btn-label">Simpan perubahan</span>
                        </button>
                    </div>
                </form>
            `;

            const form = card.querySelector('form.bpjs-rule-form');
            const selectDasarUpah = form.querySelector('select[name="dasarUpah"]');
            const inputBatasUpah = form.querySelector('input[name="batasUpah"]');
            const checkboxAktif = form.querySelector('input[name="aktif"]');
            const aktifBadge = form.querySelector('[data-role="aktif-badge"]');
            const btnReset = form.querySelector('[data-role="btn-reset"]');

            if (selectDasarUpah && pref.dasarUpah) {
                selectDasarUpah.value = pref.dasarUpah;
            }

            applyRuleFormAccessState(form, getBpjsPermissions(getActiveToken()).canWrite);

            if (checkboxAktif && aktifBadge) {
                checkboxAktif.addEventListener('change', () => {
                    const isChecked = checkboxAktif.checked;
                    aktifBadge.textContent = isChecked ? 'Aktif' : 'Nonaktif';
                    aktifBadge.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${
                        isChecked
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-slate-100 text-slate-600 border-slate-200'
                    }`;
                });
            }

            if (btnReset) {
                btnReset.addEventListener('click', () => {
                    const inputKaryawan = form.querySelector('input[name="tarifKaryawan"]');
                    const inputPerusahaan = form.querySelector('input[name="tarifPerusahaan"]');
                    const cardError = form.querySelector('[data-role="card-error"]');
                    if (inputKaryawan) inputKaryawan.value = inputKaryawan.dataset.original || '0';
                    if (inputPerusahaan) inputPerusahaan.value = inputPerusahaan.dataset.original || '0';
                    if (cardError) {
                        cardError.textContent = '';
                        hide(cardError);
                    }
                    hideAlerts();
                });
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                await handleRuleSubmit(form, rule, {
                    selectDasarUpah,
                    inputBatasUpah,
                    checkboxAktif,
                });
            });

            rulesListGrid.appendChild(card);
        });

        setRulesViewState('success');
    }

    async function handleRuleSubmit(form, rule, localControls) {
        if (!getBpjsPermissions(getActiveToken()).canWrite) {
            return;
        }
        const inputKaryawan = form.querySelector('input[name="tarifKaryawan"]');
        const inputPerusahaan = form.querySelector('input[name="tarifPerusahaan"]');
        const cardError = form.querySelector('[data-role="card-error"]');
        const btnSimpan = form.querySelector('[data-role="btn-simpan"]');
        const spinner = form.querySelector('[data-role="spinner"]');
        const btnLabel = form.querySelector('[data-role="btn-label"]');

        if (cardError) {
            cardError.textContent = '';
            hide(cardError);
        }
        hideAlerts();

        const checkKaryawan = validateBpjsRateInput(inputKaryawan?.value, 'Tarif porsi karyawan');
        const checkPerusahaan = validateBpjsRateInput(inputPerusahaan?.value, 'Tarif porsi perusahaan');

        const validationErrors = [];
        if (!checkKaryawan.valid) validationErrors.push(checkKaryawan.message);
        if (!checkPerusahaan.valid) validationErrors.push(checkPerusahaan.message);

        if (validationErrors.length > 0) {
            if (cardError) {
                cardError.textContent = validationErrors.join(' ');
                show(cardError);
            }
            return;
        }

        const payload = buildBpjsUpdatePayload({
            tarifKaryawan: checkKaryawan.value,
            tarifPerusahaan: checkPerusahaan.value,
        });

        if (btnSimpan) btnSimpan.disabled = true;
        if (spinner) show(spinner);
        if (btnLabel) btnLabel.textContent = 'Menyimpan...';

        try {
            const { body, requestId } = await requestBpjsApi(
                `/api/payroll/v1/bpjs/${encodeURIComponent(rule.id)}`,
                {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                },
            );

            if (inputKaryawan) {
                inputKaryawan.value = body.tarifKaryawan ?? payload.tarifKaryawan;
                inputKaryawan.dataset.original = String(body.tarifKaryawan ?? payload.tarifKaryawan);
            }
            if (inputPerusahaan) {
                inputPerusahaan.value = body.tarifPerusahaan ?? payload.tarifPerusahaan;
                inputPerusahaan.dataset.original = String(body.tarifPerusahaan ?? payload.tarifPerusahaan);
            }

            writeLocalPref(rule.id, {
                dasarUpah: localControls.selectDasarUpah?.value || 'Gaji Pokok',
                batasUpah: Number(localControls.inputBatasUpah?.value || 0),
                aktif: Boolean(localControls.checkboxAktif?.checked),
            });

            if (requestId) {
                showSuccessAlert(`Tarif ${rule.namaProgram} berhasil diperbarui (Request ID: ${requestId}).`);
            } else {
                showSuccessAlert(`Konfigurasi ${rule.namaProgram} sesuai dengan nilai tersimpan (tidak ada perubahan nominal tarif).`);
            }

            await loadBpjsHistory();
        } catch (err) {
            showErrorAlert(err, `Gagal menyimpan tarif ${rule.namaProgram}`);
            if (cardError) {
                cardError.textContent = err.message || 'Gagal menyimpan perubahan tarif.';
                show(cardError);
            }
        } finally {
            if (btnSimpan) btnSimpan.disabled = false;
            if (spinner) hide(spinner);
            if (btnLabel) btnLabel.textContent = 'Simpan perubahan';
        }
    }

    function renderHistory(histories) {
        if (!tbodyRiwayatBpjs) return;
        tbodyRiwayatBpjs.innerHTML = '';

        const total = Array.isArray(histories) ? histories.length : 0;
        updateHistoryCountBadge(total);

        if (total === 0) {
            setHistoryViewState('empty');
            return;
        }

        if (textRiwayatSummary) {
            textRiwayatSummary.textContent = `Menampilkan ${total} catatan perubahan tarif BPJS.`;
        }

        histories.forEach((item) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/70 transition-colors';

            const programLabel = escapeHtml(item.namaProgram || item.kodeProgram || 'Program BPJS');
            const kodeBadge = item.kodeProgram
                ? `<span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-medium bg-slate-100 text-slate-600">${escapeHtml(item.kodeProgram)}</span>`
                : '';

            tr.innerHTML = `
                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                    ${escapeHtml(formatTanggalWaktuIndo(item.diubahPada))}
                </td>
                <td class="px-4 py-3 text-xs font-medium text-slate-900 whitespace-nowrap">
                    <span>${programLabel}</span>${kodeBadge}
                </td>
                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                    <span class="text-slate-400">${escapeHtml(formatPersen(item.tarifKaryawanLama))}</span>
                    <span class="mx-1 text-slate-400">&rarr;</span>
                    <span class="font-semibold text-slate-900">${escapeHtml(formatPersen(item.tarifKaryawanBaru))}</span>
                </td>
                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                    <span class="text-slate-400">${escapeHtml(formatPersen(item.tarifPerusahaanLama))}</span>
                    <span class="mx-1 text-slate-400">&rarr;</span>
                    <span class="font-semibold text-slate-900">${escapeHtml(formatPersen(item.tarifPerusahaanBaru))}</span>
                </td>
                <td class="px-4 py-3 text-xs text-slate-700 font-mono whitespace-nowrap">
                    ${escapeHtml(item.diubahOleh || '—')}
                </td>
                <td class="px-4 py-3 text-[11px] text-slate-500 font-mono whitespace-nowrap">
                    ${escapeHtml(item.requestId || '—')}
                </td>
            `;

            tbodyRiwayatBpjs.appendChild(tr);
        });

        setHistoryViewState('success');
    }

    async function loadBpjsRules() {
        const currentSeq = ++rulesSeq;
        setRulesViewState('loading');
        if (badgeTotalRules) badgeTotalRules.textContent = 'Memuat...';

        try {
            const { body } = await requestBpjsApi('/api/payroll/v1/bpjs', { method: 'GET' });
            if (currentSeq !== rulesSeq) return;
            const rules = Array.isArray(body.data) ? body.data : [];
            renderRules(rules);
        } catch (err) {
            if (currentSeq !== rulesSeq) return;
            const classified = classifyBpjsApiError(err, 'Gagal memuat aturan BPJS');
            if (rulesErrorTitle) rulesErrorTitle.textContent = classified.title;
            if (rulesErrorMessage) rulesErrorMessage.textContent = classified.message;
            if (badgeTotalRules) badgeTotalRules.textContent = 'Gagal memuat';
            setRulesViewState('error');
        }
    }

    async function loadBpjsHistory() {
        const currentSeq = ++historySeq;
        setHistoryViewState('loading');
        if (btnRefreshRiwayat) btnRefreshRiwayat.disabled = true;

        try {
            const { body } = await requestBpjsApi('/api/payroll/v1/bpjs/riwayat', { method: 'GET' });
            if (currentSeq !== historySeq) return;
            const histories = Array.isArray(body.data) ? body.data : [];
            renderHistory(histories);
        } catch (err) {
            if (currentSeq !== historySeq) return;
            const classified = classifyBpjsApiError(err, 'Gagal memuat riwayat perubahan tarif');
            if (riwayatErrorTitle) riwayatErrorTitle.textContent = classified.title;
            if (riwayatErrorMessage) riwayatErrorMessage.textContent = classified.message;
            updateHistoryCountBadge(0);
            setHistoryViewState('error');
        } finally {
            if (currentSeq === historySeq && btnRefreshRiwayat) {
                btnRefreshRiwayat.disabled = false;
            }
        }
    }

    async function loadAllData() {
        if (btnRefreshBpjs) btnRefreshBpjs.disabled = true;
        try {
            await Promise.all([loadBpjsRules(), loadBpjsHistory()]);
        } finally {
            if (btnRefreshBpjs) btnRefreshBpjs.disabled = false;
        }
    }

    if (btnCloseAlertSukses) {
        btnCloseAlertSukses.addEventListener('click', () => hide(alertSukses));
    }

    if (btnCloseAlertError) {
        btnCloseAlertError.addEventListener('click', () => hide(alertError));
    }

    if (selectAuthRole) {
        selectAuthRole.addEventListener('change', () => {
            hideAlerts();
            syncRoleBanner();
            loadAllData();
        });
    }

    if (btnRefreshBpjs) {
        btnRefreshBpjs.addEventListener('click', () => {
            hideAlerts();
            loadAllData();
        });
    }

    if (btnRetryRules) {
        btnRetryRules.addEventListener('click', () => loadBpjsRules());
    }

    if (btnRetryRulesEmpty) {
        btnRetryRulesEmpty.addEventListener('click', () => loadBpjsRules());
    }

    if (btnRefreshRiwayat) {
        btnRefreshRiwayat.addEventListener('click', () => loadBpjsHistory());
    }

    if (btnRetryRiwayat) {
        btnRetryRiwayat.addEventListener('click', () => loadBpjsHistory());
    }

    syncRoleBanner();
    loadAllData();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAturanBpjs);
    } else {
        initAturanBpjs();
    }
}
