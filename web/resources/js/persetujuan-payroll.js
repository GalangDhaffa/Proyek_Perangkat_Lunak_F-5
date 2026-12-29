/**
 * Persetujuan Payroll Frontend Module - ERP PT Anaheim Nimbus Universal (Kelompok 5 F-5)
 * Mendukung FTR-K05-05: Hitung, Ajukan, Setujui/Tolak, dan Riwayat Keputusan.
 */

import {
    applyRoleBannerState,
    getPersetujuanPermissions,
    setElementVisible,
} from './role-permissions.js';

const REQUEST_TIMEOUT_MS = 10000;
const VALID_ROLE_TOKENS = ['mock-payroll', 'mock-approver', 'mock-admin-payroll', 'mock-manajemen'];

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

function formatDateTime(isoString) {
    if (!isoString) return '—';
    try {
        const d = new Date(isoString);
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(d);
    } catch {
        return String(isoString);
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

function getStatusBadgeClass(status) {
    switch (status) {
        case 'Disetujui':
            return 'inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'Menunggu Persetujuan':
            return 'inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
        case 'Dihitung':
            return 'inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200';
        default:
            return 'inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200';
    }
}

export function initPersetujuanPayroll() {
    const root = document.getElementById('persetujuan-payroll-app');
    if (!root) return;

    const selectPeriode = document.getElementById('select-periode');
    const selectAuthRole = document.getElementById('select-auth-role');
    const bannerRoleInfo = document.getElementById('banner-role-info');
    const textRoleInfo = document.getElementById('text-role-info');
    const badgeStatusPeriode = document.getElementById('badge-status-periode');
    const textPeriodeRingkasan = document.getElementById('text-periode-ringkasan');

    const alertSukses = document.getElementById('alert-sukses');
    const titleSukses = document.getElementById('title-sukses');
    const textSukses = document.getElementById('text-sukses');
    const btnCloseAlertSukses = document.getElementById('btn-close-alert-sukses');

    const alertError = document.getElementById('alert-error');
    const titleError = document.getElementById('title-error');
    const textError = document.getElementById('text-error');
    const listError = document.getElementById('list-error');
    const btnCloseAlertError = document.getElementById('btn-close-alert-error');

    const panelHasilHitung = document.getElementById('panel-hasil-hitung');
    const textHasilHitung = document.getElementById('text-hasil-hitung');

    const textareaCatatan = document.getElementById('textarea-catatan-keputusan');
    const errorCatatan = document.getElementById('error-catatan-keputusan');
    const wrapperAksiKeputusan = document.getElementById('wrapper-aksi-keputusan');

    const btnRefresh = document.getElementById('btn-refresh-persetujuan');
    const btnHitung = document.getElementById('btn-hitung-payroll');
    const btnAjukan = document.getElementById('btn-ajukan-payroll');
    const btnSetujui = document.getElementById('btn-setujui-payroll');
    const btnTolak = document.getElementById('btn-tolak-payroll');

    const btnNavPratinjau = document.getElementById('btn-nav-pratinjau');
    const btnNavSlipGaji = document.getElementById('btn-nav-slip-gaji');

    const badgeTotalKeputusan = document.getElementById('badge-total-keputusan');
    const stateLoading = document.getElementById('state-riwayat-loading');
    const stateKosong = document.getElementById('state-riwayat-kosong');
    const stateTabel = document.getElementById('state-riwayat-tabel');
    const tbodyRiwayat = document.getElementById('tbody-riwayat-keputusan');

    let periods = [];
    let isBusy = false;

    try {
        const parsed = JSON.parse(root.dataset.initialPeriods || '[]');
        if (Array.isArray(parsed)) {
            periods = parsed;
        }
    } catch {
        periods = [];
    }

    const tokenParam = new URLSearchParams(window.location.search).get('token');
    if (selectAuthRole && tokenParam && VALID_ROLE_TOKENS.includes(tokenParam)) {
        selectAuthRole.value = tokenParam;
    }

    function getToken() {
        return selectAuthRole?.value || 'mock-payroll';
    }

    function getSelectedPeriodeId() {
        return selectPeriode?.value || '';
    }

    function updateActionButtonsByRole() {
        const token = getToken();
        const perms = getPersetujuanPermissions(token);

        setElementVisible(btnHitung, perms.canCalculateOrSubmit, 'inline-flex');
        setElementVisible(btnAjukan, perms.canCalculateOrSubmit, 'inline-flex');
        setElementVisible(btnSetujui, perms.canApproveOrReject, 'inline-flex');
        setElementVisible(btnTolak, perms.canApproveOrReject, 'inline-flex');
        setElementVisible(wrapperAksiKeputusan, perms.canCalculateOrSubmit || perms.canApproveOrReject, 'flex');

        if (textareaCatatan) {
            textareaCatatan.disabled = !perms.canApproveOrReject;
            textareaCatatan.classList.toggle('bg-slate-50', !perms.canApproveOrReject);
            textareaCatatan.classList.toggle('text-slate-500', !perms.canApproveOrReject);
            textareaCatatan.classList.toggle('cursor-not-allowed', !perms.canApproveOrReject);
            textareaCatatan.classList.toggle('bg-white', perms.canApproveOrReject);
        }

        if (perms.isReadOnly) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: true,
                html: `<strong>Mode baca-saja untuk peran ini:</strong> Peran <strong>${escapeHtml(token)}</strong> hanya dapat melihat status periode dan riwayat keputusan. Seluruh tombol aksi (Hitung, Ajukan, Tolak, Setujui) disembunyikan dan catatan keputusan dinonaktifkan.`,
            });
        } else if (perms.canCalculateOrSubmit && perms.canApproveOrReject) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `Peran <strong>${escapeHtml(token)}</strong> (Admin Payroll) memiliki akses penuh untuk menghitung, mengajukan, menyetujui, atau menolak periode payroll.`,
            });
        } else if (perms.canCalculateOrSubmit) {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `Peran <strong>${escapeHtml(token)}</strong> (Petugas Payroll) hanya menampilkan tombol <strong>Hitung</strong> &amp; <strong>Ajukan</strong>. Aksi Tolak dan Setujui disembunyikan (khusus Approver / Admin Payroll).`,
            });
        } else {
            applyRoleBannerState(bannerRoleInfo, textRoleInfo, {
                isReadOnly: false,
                html: `Peran <strong>${escapeHtml(token)}</strong> (Approver Payroll) hanya menampilkan tombol <strong>Tolak</strong> &amp; <strong>Setujui</strong>. Aksi Hitung dan Ajukan disembunyikan (khusus Petugas / Admin Payroll).`,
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
        if (errorCatatan) {
            errorCatatan.classList.add('hidden');
            errorCatatan.textContent = '';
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
        const hasPeriod = Boolean(getSelectedPeriodeId());
        [btnRefresh, btnHitung, btnAjukan, btnSetujui, btnTolak].forEach((btn) => {
            if (!btn) return;
            btn.disabled = busy || (btn !== btnRefresh && !hasPeriod);
        });
    }

    function updateQueryParamAndLinks(periodeId) {
        if (!periodeId) return;
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('periodeId', periodeId);
            window.history.replaceState({}, '', url.toString());
        } catch {
            // ignore
        }

        const q = `?periodeId=${encodeURIComponent(periodeId)}`;
        if (btnNavPratinjau) btnNavPratinjau.href = `/pratinjau-perhitungan${q}`;
        if (btnNavSlipGaji) btnNavSlipGaji.href = `/slip-gaji${q}`;

        document.querySelectorAll('aside nav a').forEach((link) => {
            try {
                const linkUrl = new URL(link.href, window.location.origin);
                linkUrl.searchParams.set('periodeId', periodeId);
                link.href = linkUrl.pathname + linkUrl.search;
            } catch {
                // ignore
            }
        });
    }

    function renderPeriodStatus(periodeId, status, namaPeriode = null) {
        if (!periodeId) {
            if (badgeStatusPeriode) {
                badgeStatusPeriode.className = getStatusBadgeClass('Draf');
                badgeStatusPeriode.textContent = '-';
            }
            if (textPeriodeRingkasan) {
                textPeriodeRingkasan.textContent = 'Belum ada periode payroll yang tersedia.';
            }
            return;
        }

        if (badgeStatusPeriode) {
            badgeStatusPeriode.className = getStatusBadgeClass(status);
            badgeStatusPeriode.textContent = status || 'Draf';
        }

        const opt = selectPeriode?.querySelector(`option[value="${CSS.escape(periodeId)}"]`);
        const label = namaPeriode || (opt ? opt.textContent.replace(/\s*\([^)]*\)\s*$/, '') : periodeId);
        if (opt && status) {
            opt.dataset.status = status;
            opt.textContent = `${label} (${status})`;
        }

        if (textPeriodeRingkasan) {
            textPeriodeRingkasan.textContent = `Periode ${label} — ID: ${periodeId}`;
        }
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

    function renderHistory(items) {
        if (stateLoading) stateLoading.classList.add('hidden');
        const list = Array.isArray(items) ? items : [];
        if (badgeTotalKeputusan) {
            badgeTotalKeputusan.textContent = `${list.length} entri`;
        }

        if (list.length === 0) {
            if (stateKosong) stateKosong.classList.remove('hidden');
            if (stateTabel) stateTabel.classList.add('hidden');
            if (tbodyRiwayat) tbodyRiwayat.innerHTML = '';
            return;
        }

        if (stateKosong) stateKosong.classList.add('hidden');
        if (stateTabel) stateTabel.classList.remove('hidden');

        if (!tbodyRiwayat) return;
        tbodyRiwayat.innerHTML = list.map((item) => {
            const isApproved = item.keputusan === 'Setuju';
            const badgeClass = isApproved
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-rose-50 text-rose-700 border-rose-200';
            const actorName = item.diputuskanOleh?.nama || '-';
            const actorRole = item.diputuskanOleh?.peran || '-';
            const catatan = item.catatan ? escapeHtml(item.catatan) : '<span class="text-slate-400 italic">Tidak ada catatan</span>';

            return `
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-6 py-3.5 whitespace-nowrap text-xs text-slate-600">${escapeHtml(formatDateTime(item.diputuskanPada))}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border ${badgeClass}">
                            ${escapeHtml(item.keputusan || '-')}
                        </span>
                    </td>
                    <td class="px-6 py-3.5">
                        <div class="font-medium text-slate-800 text-xs">${escapeHtml(actorName)}</div>
                        <div class="text-[11px] text-slate-500">${escapeHtml(actorRole)}</div>
                    </td>
                    <td class="px-6 py-3.5 text-xs text-slate-700 max-w-md">${catatan}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-500">${escapeHtml(item.requestId || '-')}</td>
                </tr>
            `;
        }).join('');
    }

    async function loadPeriodAndHistory() {
        const periodeId = getSelectedPeriodeId();
        if (!periodeId) {
            renderPeriodStatus('', '');
            renderHistory([]);
            setBusy(false);
            return;
        }

        updateQueryParamAndLinks(periodeId);
        if (stateLoading) stateLoading.classList.remove('hidden');
        if (stateKosong) stateKosong.classList.add('hidden');
        if (stateTabel) stateTabel.classList.add('hidden');
        setBusy(true);

        try {
            const [periodData, historyData] = await Promise.all([
                apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}`),
                apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/keputusan`),
            ]);

            renderPeriodStatus(
                periodeId,
                periodData.status || periodData.statusPeriode || 'Draf',
                periodData.namaPeriode || periodData.nama_periode || null,
            );
            renderHistory(historyData.data || []);
        } catch (err) {
            if (stateLoading) stateLoading.classList.add('hidden');
            showError('Gagal memuat data persetujuan', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleCalculate() {
        const periodeId = getSelectedPeriodeId();
        if (!periodeId || isBusy || !getPersetujuanPermissions(getToken()).canCalculateOrSubmit) return;
        hideAlerts();
        setBusy(true);

        try {
            const res = await apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/hitung`, {
                method: 'POST',
            });
            renderPeriodStatus(periodeId, res.status || 'Dihitung');
            const totalNet = Array.isArray(res.data)
                ? res.data.reduce((sum, item) => sum + Number(item.gajiBersih || 0), 0)
                : 0;
            if (panelHasilHitung && textHasilHitung) {
                textHasilHitung.textContent = `${res.total || 0} karyawan dihitung. Total gaji bersih: ${formatRupiah(totalNet)}.`;
                panelHasilHitung.classList.remove('hidden');
            }
            showSuccess('Payroll berhasil dihitung', `Status periode kini ${res.status || 'Dihitung'} (${res.total || 0} karyawan).`);
        } catch (err) {
            showError('Gagal menghitung payroll', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleSubmit() {
        const periodeId = getSelectedPeriodeId();
        if (!periodeId || isBusy || !getPersetujuanPermissions(getToken()).canCalculateOrSubmit) return;
        hideAlerts();
        setBusy(true);

        try {
            const res = await apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/ajukan`, {
                method: 'POST',
            });
            renderPeriodStatus(periodeId, res.status || 'Menunggu Persetujuan');
            showSuccess('Periode diajukan untuk persetujuan', `Status periode kini ${res.status || 'Menunggu Persetujuan'}.`);
        } catch (err) {
            showError('Gagal mengajukan persetujuan', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    async function handleDecision(keputusan) {
        const periodeId = getSelectedPeriodeId();
        if (!periodeId || isBusy || !getPersetujuanPermissions(getToken()).canApproveOrReject) return;
        hideAlerts();

        const catatan = (textareaCatatan?.value || '').trim();
        if (keputusan === 'Tolak' && catatan === '') {
            if (errorCatatan) {
                errorCatatan.textContent = 'Catatan keputusan wajib diisi saat menolak persetujuan.';
                errorCatatan.classList.remove('hidden');
            }
            textareaCatatan?.focus();
            return;
        }

        setBusy(true);
        try {
            await apiFetch(`/api/payroll/v1/periode/${encodeURIComponent(periodeId)}/keputusan`, {
                method: 'POST',
                body: JSON.stringify({
                    keputusan,
                    catatan: catatan === '' ? null : catatan,
                }),
            });
            if (textareaCatatan) textareaCatatan.value = '';
            await loadPeriodAndHistory();
            showSuccess(
                keputusan === 'Setuju' ? 'Periode disetujui' : 'Periode ditolak',
                keputusan === 'Setuju'
                    ? 'Keputusan Setuju dicatat. Periode kini siap untuk penerbitan slip gaji.'
                    : 'Keputusan Tolak dicatat. Status periode dikembalikan ke Dihitung.',
            );
        } catch (err) {
            showError('Gagal mencatat keputusan', err.message, err.details);
        } finally {
            setBusy(false);
        }
    }

    btnCloseAlertSukses?.addEventListener('click', hideAlerts);
    btnCloseAlertError?.addEventListener('click', hideAlerts);
    btnRefresh?.addEventListener('click', () => {
        hideAlerts();
        updateActionButtonsByRole();
        loadPeriodAndHistory();
    });
    selectPeriode?.addEventListener('change', () => {
        hideAlerts();
        if (panelHasilHitung) panelHasilHitung.classList.add('hidden');
        loadPeriodAndHistory();
    });
    selectAuthRole?.addEventListener('change', () => {
        hideAlerts();
        updateActionButtonsByRole();
        loadPeriodAndHistory();
    });

    btnHitung?.addEventListener('click', handleCalculate);
    btnAjukan?.addEventListener('click', handleSubmit);
    btnSetujui?.addEventListener('click', () => handleDecision('Setuju'));
    btnTolak?.addEventListener('click', () => handleDecision('Tolak'));

    // Initial render from Blade data, then sync via API
    updateActionButtonsByRole();
    const initialId = getSelectedPeriodeId();
    const initialPeriod = periods.find((p) => String(p.uuid || p.id).toLowerCase() === initialId.toLowerCase());
    renderPeriodStatus(initialId, initialPeriod?.status || 'Draf', initialPeriod?.nama_periode || null);
    loadPeriodAndHistory();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPersetujuanPayroll);
} else {
    initPersetujuanPayroll();
}
