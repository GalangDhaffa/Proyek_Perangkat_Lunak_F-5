/**
 * Slip Gaji Frontend Module - ERP PT Anaheim Nimbus Universal (Kelompok 5 F-5)
 * Mendukung FTR-K05-06/07: Terbitkan Slip, Terbitkan Ulang (Koreksi), Daftar Slip, & Unduh PDF.
 */

import {
    applyRoleBannerState,
    getSlipPermissions,
    setElementVisible,
} from './role-permissions.js';

const REQUEST_TIMEOUT_MS = 10000;
const VALID_ROLE_TOKENS = [
    'mock-payroll',
    'mock-admin-payroll',
    'mock-manajemen',
    'mock-keuangan',
    'mock-approver',
    'mock-karyawan',
    'mock-karyawan-2',
];

function formatRupiah(amount) {
    if (amount === null || amount === undefined || !Number.isFinite(Number(amount))) {
        return 'Rp0';
    }
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(Number(amount)).replace(/\s+/g, '');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

export function initSlipGaji() {
    const root = document.getElementById('slip-gaji-app');
    if (!root) return;

    const selectPeriode = document.getElementById('select-periode');
    const selectAuthRole = document.getElementById('select-auth-role');
    const bannerRoleInfo = document.getElementById('banner-role-info');
    const textRoleInfo = document.getElementById('text-role-info');
    const btnRefresh = document.getElementById('btn-refresh-slip');
    const btnTerbitkan = document.getElementById('btn-terbitkan-slip');
    const btnNavPersetujuan = document.getElementById('btn-nav-persetujuan');

    const alertSukses = document.getElementById('alert-sukses');
    const titleSukses = document.getElementById('title-sukses');
    const textSukses = document.getElementById('text-sukses');
    const btnCloseAlertSukses = document.getElementById('btn-close-alert-sukses');

    const alertError = document.getElementById('alert-error');
    const titleError = document.getElementById('title-error');
    const textError = document.getElementById('text-error');
    const listError = document.getElementById('list-error');
    const btnCloseAlertError = document.getElementById('btn-close-alert-error');

    const panelKoreksi = document.getElementById('panel-koreksi-slip');
    const textTargetKoreksi = document.getElementById('text-target-koreksi');
    const inputAlasanKoreksi = document.getElementById('input-alasan-koreksi');
    const errorAlasanKoreksi = document.getElementById('error-alasan-koreksi');
    const btnBatalKoreksi = document.getElementById('btn-batal-koreksi');
    const btnKonfirmasiKoreksi = document.getElementById('btn-konfirmasi-koreksi');

    const badgeTotalSlip = document.getElementById('badge-total-slip');
    const stateLoading = document.getElementById('state-slip-loading');
    const stateKosong = document.getElementById('state-slip-kosong');
    const stateTabel = document.getElementById('state-slip-tabel');
    const tbodySlip = document.getElementById('tbody-slip-gaji');

    let isBusy = false;
    let activeCorrectionSlip = null;

    const tokenParam = new URLSearchParams(window.location.search).get('token');
    if (selectAuthRole && tokenParam && VALID_ROLE_TOKENS.includes(tokenParam)) {
        selectAuthRole.value = tokenParam;
    }

    function getToken() {
        return selectAuthRole?.value || 'mock-payroll';
    }

    function getSelectedPeriodeId() {
        return selectPeriode?.value || 'semua';
    }

    function canManageSlips() {
        return getSlipPermissions(getToken()).canManage;
    }

    function updateRoleUiState() {
        const token = getToken();
        const perms = getSlipPermissions(token);

        setElementVisible(btnTerbitkan, perms.canManage, 'inline-flex');
        if (!perms.canManage) {
            closeCorrectionPanel();
        }

        if (perms.canManage) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `Peran <strong>${escapeHtml(token)}</strong> dapat menerbitkan slip, menerbitkan ulang (koreksi), melihat daftar slip, dan mengunduh PDF.`,
            });
        } else if (perms.isEmployeeScoped) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: `<strong>Mode baca-saja untuk peran ini (${escapeHtml(token)}):</strong> Karyawan hanya dapat melihat daftar dan mengunduh PDF slip gaji miliknya sendiri. Tombol Terbitkan Slip dan Terbitkan Ulang disembunyikan.`,
            });
        } else {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: `<strong>Mode baca-saja untuk peran ini (${escapeHtml(token)}):</strong> Hanya memiliki izin membaca daftar slip dan mengunduh PDF sesuai izin backend. Tombol Terbitkan Slip dan Terbitkan Ulang disembunyikan.`,
            });
        }
    }

    function hideAlerts() {
        if (alertSukses) {
            alertSukses.classList.add('hidden');
            alertSukses.classList.remove('flex');
        }
        if (alertError) {
            alertError.classList.add('hidden');
            alertError.classList.remove('flex');
        }
        if (errorAlasanKoreksi) {
            errorAlasanKoreksi.classList.add('hidden');
            errorAlasanKoreksi.textContent = '';
        }
    }

    function showSuccess(title, message) {
        hideAlerts();
        if (!alertSukses) return;
        if (titleSukses) titleSukses.textContent = title;
        if (textSukses) textSukses.textContent = message;
        alertSukses.classList.remove('hidden');
        alertSukses.classList.add('flex');
    }

    function showError(title, message, details = []) {
        hideAlerts();
        if (!alertError) return;
        if (titleError) titleError.textContent = title;
        if (textError) textError.textContent = message;
        if (listError) {
            listError.innerHTML = '';
            if (Array.isArray(details) && details.length > 0) {
                details.forEach((d) => {
                    const li = document.createElement('li');
                    li.textContent = d.field ? `${d.field}: ${d.message}` : (d.message || String(d));
                    listError.appendChild(li);
                });
                listError.classList.remove('hidden');
            } else {
                listError.classList.add('hidden');
            }
        }
        alertError.classList.remove('hidden');
        alertError.classList.add('flex');
    }

    function setBusy(busy) {
        isBusy = busy;
        if (btnRefresh) btnRefresh.disabled = busy;
        if (btnTerbitkan) btnTerbitkan.disabled = busy;
        if (btnKonfirmasiKoreksi) btnKonfirmasiKoreksi.disabled = busy;
    }

    function updateQueryParamAndLinks(periodeId) {
        try {
            const url = new URL(window.location.href);
            if (periodeId && periodeId !== 'semua') {
                url.searchParams.set('periodeId', periodeId);
            } else {
                url.searchParams.delete('periodeId');
            }
            window.history.replaceState({}, '', url.toString());
        } catch {
            // ignore
        }

        const q = periodeId && periodeId !== 'semua' ? `?periodeId=${encodeURIComponent(periodeId)}` : '';
        if (btnNavPersetujuan) btnNavPersetujuan.href = `/persetujuan-payroll${q}`;

        document.querySelectorAll('aside nav a').forEach((link) => {
            try {
                const linkUrl = new URL(link.href, window.location.origin);
                if (periodeId && periodeId !== 'semua') {
                    linkUrl.searchParams.set('periodeId', periodeId);
                } else {
                    linkUrl.searchParams.delete('periodeId');
                }
                link.href = linkUrl.pathname + linkUrl.search;
            } catch {
                // ignore
            }
        });
    }

    async function apiFetch(url, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
        try {
            const response = await fetch(url, {
                ...options,
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${getToken()}`,
                    ...(options.headers || {}),
                },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const err = new Error(data.message || `Permintaan gagal (${response.status}).`);
                err.status = response.status;
                err.code = data.code || 'API_ERROR';
                err.details = data.details || [];
                throw err;
            }
            return data;
        } finally {
            clearTimeout(timer);
        }
    }

    function openCorrectionPanel(slip) {
        if (!canManageSlips()) return;
        activeCorrectionSlip = slip;
        if (!panelKoreksi) return;
        if (textTargetKoreksi) {
            textTargetKoreksi.textContent = `Karyawan ${slip.employeeId} — Versi aktif saat ini v${slip.versi}. Penerbitan ulang akan membuat versi v${Number(slip.versi) + 1}.`;
        }
        if (inputAlasanKoreksi) inputAlasanKoreksi.value = '';
        if (errorAlasanKoreksi) {
            errorAlasanKoreksi.classList.add('hidden');
            errorAlasanKoreksi.textContent = '';
        }
        panelKoreksi.classList.remove('hidden');
        inputAlasanKoreksi?.focus();
    }

    function closeCorrectionPanel() {
        activeCorrectionSlip = null;
        if (panelKoreksi) panelKoreksi.classList.add('hidden');
        if (inputAlasanKoreksi) inputAlasanKoreksi.value = '';
    }

    function renderSlips(slips) {
        if (stateLoading) stateLoading.classList.add('hidden');
        updateRoleUiState();
        const hasManageAccess = canManageSlips();
        const selectedPeriode = getSelectedPeriodeId();
        const filtered = (Array.isArray(slips) ? slips : []).filter((slip) => {
            if (!selectedPeriode || selectedPeriode === 'semua') return true;
            const slipPeriode = String(slip.snapshot?.periodeId || slip.periodeId || '').toLowerCase();
            return slipPeriode === selectedPeriode.toLowerCase();
        });

        if (badgeTotalSlip) {
            badgeTotalSlip.textContent = `${filtered.length} slip`;
        }

        if (filtered.length === 0) {
            if (stateKosong) stateKosong.classList.remove('hidden');
            if (stateTabel) stateTabel.classList.add('hidden');
            if (tbodySlip) tbodySlip.innerHTML = '';
            return;
        }

        if (stateKosong) stateKosong.classList.add('hidden');
        if (stateTabel) stateTabel.classList.remove('hidden');

        if (!tbodySlip) return;
        tbodySlip.innerHTML = filtered.map((slip) => {
            const namaPeriode = slip.snapshot?.namaPeriode || slip.periodeId || '-';
            const gajiBersih = formatRupiah(slip.snapshot?.totalGajiBersih ?? slip.snapshot?.gajiBersih ?? 0);
            const alasan = slip.alasanKoreksi ? escapeHtml(slip.alasanKoreksi) : '<span class="text-slate-400 italic">&mdash;</span>';

            return `
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        <div class="font-semibold text-slate-900 text-xs">${escapeHtml(slip.employeeId)}</div>
                        <div class="font-mono text-[11px] text-slate-400">${escapeHtml(slip.slipId)}</div>
                    </td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-xs text-slate-700">${escapeHtml(namaPeriode)}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            v${escapeHtml(slip.versi)} &middot; ${escapeHtml(slip.status || 'Aktif')}
                        </span>
                    </td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-slate-900 text-xs">${escapeHtml(gajiBersih)}</td>
                    <td class="px-6 py-3.5 text-xs text-slate-600 max-w-xs">${alasan}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-right space-x-2">
                        ${hasManageAccess ? `
                        <button
                            type="button"
                            class="btn-koreksi-slip inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition-colors"
                            data-slip-id="${escapeHtml(slip.slipId)}"
                            data-employee-id="${escapeHtml(slip.employeeId)}"
                            data-versi="${escapeHtml(slip.versi)}"
                        >
                            Terbitkan Ulang
                        </button>
                        ` : ''}
                        <button
                            type="button"
                            class="btn-unduh-pdf inline-flex items-center px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition-colors"
                            data-slip-id="${escapeHtml(slip.slipId)}"
                        >
                            Unduh PDF
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        tbodySlip.querySelectorAll('.btn-koreksi-slip').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCorrectionPanel({
                    slipId: btn.dataset.slipId,
                    employeeId: btn.dataset.employeeId,
                    versi: btn.dataset.versi,
                });
            });
        });

        tbodySlip.querySelectorAll('.btn-unduh-pdf').forEach((btn) => {
            btn.addEventListener('click', () => {
                handleDownloadPdf(btn.dataset.slipId);
            });
        });
    }

    async function loadSlips() {
        const periodeId = getSelectedPeriodeId();
        updateQueryParamAndLinks(periodeId);

        if (stateLoading) stateLoading.classList.remove('hidden');
        if (stateKosong) stateKosong.classList.add('hidden');
        if (stateTabel) stateTabel.classList.add('hidden');
        setBusy(true);

        try {
            const res = await apiFetch('/api/payroll/v1/slip');
            renderSlips(res.data || []);
        } catch (err) {
            if (stateLoading) stateLoading.classList.add('hidden');
            showError('Gagal memuat daftar slip gaji', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleIssueSlips() {
        if (!canManageSlips()) return;
        const periodeId = getSelectedPeriodeId();
        if (!periodeId || periodeId === 'semua') {
            showError('Periode belum dipilih', 'Pilih satu periode spesifik terlebih dahulu sebelum menerbitkan slip.');
            return;
        }
        if (isBusy) return;
        hideAlerts();
        setBusy(true);

        try {
            const res = await apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/slip/terbit`, {
                method: 'POST',
            });
            await loadSlips();
            showSuccess('Slip gaji diterbitkan', `${res.total || 0} slip gaji berhasil diterbitkan dengan versi aktif v1.`);
        } catch (err) {
            showError('Gagal menerbitkan slip gaji', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleConfirmCorrection() {
        if (!canManageSlips() || !activeCorrectionSlip || isBusy) return;
        hideAlerts();

        const alasan = (inputAlasanKoreksi?.value || '').trim();
        if (alasan === '') {
            if (errorAlasanKoreksi) {
                errorAlasanKoreksi.textContent = 'Alasan koreksi wajib diisi.';
                errorAlasanKoreksi.classList.remove('hidden');
            }
            inputAlasanKoreksi?.focus();
            return;
        }

        setBusy(true);
        try {
            const res = await apiFetch(`/api/payroll/v1/slip/${encodeURIComponent(activeCorrectionSlip.slipId)}/koreksi`, {
                method: 'POST',
                body: JSON.stringify({ alasanKoreksi: alasan }),
            });
            closeCorrectionPanel();
            await loadSlips();
            showSuccess(
                'Slip berhasil diterbitkan ulang',
                `Slip ${res.employeeId} kini menggunakan versi aktif v${res.versi}.`,
            );
        } catch (err) {
            showError('Gagal menerbitkan ulang slip', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleDownloadPdf(slipId) {
        if (!slipId) return;
        hideAlerts();

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

        try {
            const response = await fetch(`/api/payroll/v1/slip/${encodeURIComponent(slipId)}/pdf`, {
                method: 'GET',
                signal: controller.signal,
                headers: {
                    Accept: 'application/pdf',
                    Authorization: `Bearer ${getToken()}`,
                },
            });

            if (!response.ok) {
                const errJson = await response.json().catch(() => ({}));
                throw new Error(errJson.message || `Gagal mengunduh PDF (${response.status}).`);
            }

            const blob = await response.blob();
            const blobUrl = URL.createObjectURL(blob);
            window.open(blobUrl, '_blank', 'noopener');
            setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
        } catch (err) {
            showError('Gagal mengunduh PDF slip', err.message);
        } finally {
            clearTimeout(timer);
        }
    }

    btnCloseAlertSukses?.addEventListener('click', hideAlerts);
    btnCloseAlertError?.addEventListener('click', hideAlerts);
    btnRefresh?.addEventListener('click', () => {
        hideAlerts();
        loadSlips();
    });
    selectPeriode?.addEventListener('change', () => {
        hideAlerts();
        closeCorrectionPanel();
        loadSlips();
    });
    selectAuthRole?.addEventListener('change', () => {
        hideAlerts();
        updateRoleUiState();
        closeCorrectionPanel();
        loadSlips();
    });

    btnTerbitkan?.addEventListener('click', handleIssueSlips);
    btnBatalKoreksi?.addEventListener('click', closeCorrectionPanel);
    btnKonfirmasiKoreksi?.addEventListener('click', handleConfirmCorrection);

    updateRoleUiState();
    loadSlips();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSlipGaji);
} else {
    initSlipGaji();
}