/**
 * Shared SDM Reference Helper (GET /api/payroll/v1/referensi-sdm)
 * Digunakan oleh Periode Payroll, Komponen Gaji, dan Pratinjau Perhitungan.
 */

export const EMPLOYEE_ID_PATTERN = /^[A-Za-z0-9-]+$/;
export const MAX_EMPLOYEE_ID_LENGTH = 64;
export const FALLBACK_EMPLOYEE_ID = 'EMP-001';
export const DEFAULT_F2_TEST_EMPLOYEE_ID = '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92';

export function isValidEmployeeId(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    return trimmed.length > 0 && trimmed.length <= MAX_EMPLOYEE_ID_LENGTH && EMPLOYEE_ID_PATTERN.test(trimmed);
}

export function formatSdmOptionText(item) {
    const nomor = String(item?.nomorPegawai || '').trim();
    const nama = String(item?.namaLengkap || '').trim();
    if (nomor && nama) return `${nomor} — ${nama}`;
    return nama || nomor || String(item?.employeeId || '');
}

export function formatSdmDatalistText(item) {
    const base = formatSdmOptionText(item);
    const jabatan = String(item?.namaJabatan || '').trim();
    return jabatan ? `${base} (${jabatan})` : base;
}

export function parseSdmReferencePayload(body) {
    if (!body || typeof body !== 'object' || typeof body.source !== 'string' || !Array.isArray(body.items)) {
        return null;
    }

    const items = [];
    for (const raw of body.items) {
        if (!raw || typeof raw !== 'object') return null;
        const employeeId = typeof raw.employeeId === 'string' ? raw.employeeId.trim() : '';
        const nomorPegawai = typeof raw.nomorPegawai === 'string' ? raw.nomorPegawai.trim() : '';
        const namaLengkap = typeof raw.namaLengkap === 'string' ? raw.namaLengkap.trim() : '';
        if (!isValidEmployeeId(employeeId) || !nomorPegawai || !namaLengkap) {
            return null;
        }
        items.push({
            employeeId,
            nomorPegawai,
            namaLengkap,
            jabatanId: typeof raw.jabatanId === 'string' ? raw.jabatanId.trim() : '',
            namaJabatan: typeof raw.namaJabatan === 'string' && raw.namaJabatan.trim() !== ''
                ? raw.namaJabatan.trim()
                : (typeof raw.jabatan === 'string' && raw.jabatan.trim() !== '' ? raw.jabatan.trim() : 'Belum tersedia'),
            statusKerja: typeof raw.statusKerja === 'string' ? raw.statusKerja.trim() : '',
        });
    }

    return {
        source: body.source,
        items,
    };
}

export async function fetchSdmReference({ token = '', fetchImpl = fetch, timeoutMs = 10000 } = {}) {
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timeoutId = controller ? setTimeout(() => controller.abort(), timeoutMs) : null;

    let response;
    try {
        response = await fetchImpl('/api/payroll/v1/referensi-sdm', {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                Authorization: `Bearer ${token}`,
            },
            ...(controller ? { signal: controller.signal } : {}),
        });
    } catch (err) {
        if (timeoutId) clearTimeout(timeoutId);
        const isAbort = Boolean(err && err.name === 'AbortError');
        return {
            ok: false,
            status: 0,
            code: isAbort ? 'REQUEST_TIMEOUT' : 'NETWORK_ERROR',
            message: isAbort
                ? 'Permintaan daftar referensi SDM melebihi batas waktu.'
                : 'Gagal menghubungi server saat memuat daftar referensi SDM.',
            details: [],
        };
    } finally {
        if (timeoutId) clearTimeout(timeoutId);
    }

    let body = null;
    try {
        body = await response.json();
    } catch {
        body = null;
    }

    if (!response.ok) {
        const defaultMessages = {
            401: 'Token autentikasi tidak valid atau tidak tersedia.',
            403: 'Peran tidak memiliki izin membaca referensi SDM.',
            502: 'Respons layanan referensi SDM F-2 tidak valid.',
            503: 'Layanan referensi SDM F-2 tidak dapat dihubungi.',
        };
        return {
            ok: false,
            status: response.status,
            code: body?.code || (response.status >= 500 ? 'SERVICE_UNAVAILABLE' : `HTTP_${response.status}`),
            message: body?.message || defaultMessages[response.status] || `Gagal memuat referensi SDM (HTTP ${response.status}).`,
            details: Array.isArray(body?.details) ? body.details : [],
        };
    }

    const parsed = parseSdmReferencePayload(body);
    if (!parsed) {
        return {
            ok: false,
            status: response.status,
            code: 'INVALID_API_RESPONSE',
            message: 'Format respons /api/payroll/v1/referensi-sdm tidak sesuai kontrak.',
            details: [],
        };
    }

    return {
        ok: true,
        source: parsed.source,
        items: parsed.items,
    };
}

export function classifySdmSourceLabel(source) {
    if (source === 'f2') {
        return 'Referensi SDM F-2 Live';
    }
    if (source === 'seed_mock') {
        return 'Simulasi SDM (seed_mock)';
    }
    if (source === 'fallback_error') {
        return 'Fallback darurat (API SDM gagal)';
    }
    return 'Referensi SDM';
}

export function applySdmDirectoryToSelect({
    selectEl,
    bannerEl,
    result,
    preferredEmployeeId = '',
}) {
    const employeeMap = new Map();
    const preferred = String(preferredEmployeeId || '').trim();

    if (selectEl) {
        selectEl.innerHTML = '';
    }

    if (result?.ok && Array.isArray(result.items) && result.items.length > 0) {
        result.items.forEach(item => {
            employeeMap.set(item.employeeId, item);
            if (selectEl) {
                const opt = document.createElement('option');
                opt.value = item.employeeId;
                opt.textContent = formatSdmOptionText(item);
                selectEl.appendChild(opt);
            }
        });

        if (selectEl) {
            const matched = preferred
                ? result.items.find(item => item.employeeId.toLowerCase() === preferred.toLowerCase())
                : null;
            if (matched) {
                selectEl.value = matched.employeeId;
            } else if (isValidEmployeeId(preferred)) {
                const manualOpt = document.createElement('option');
                manualOpt.value = preferred;
                manualOpt.textContent = `${preferred} — ID dari parameter URL`;
                selectEl.appendChild(manualOpt);
                selectEl.value = preferred;
            } else {
                selectEl.value = result.items[0].employeeId;
            }
        }

        if (bannerEl) {
            if (result.source === 'seed_mock') {
                bannerEl.className = 'mt-2 px-3 py-2 rounded-lg text-[11px] font-medium border bg-amber-50 border-amber-200 text-amber-800';
                bannerEl.textContent = 'Sumber daftar karyawan masih simulasi (seed_mock) karena F2_SDM_MODE=mock, bukan data server F-2 live.';
                bannerEl.classList.remove('hidden');
            } else {
                bannerEl.classList.add('hidden');
                bannerEl.textContent = '';
            }
        }

        return {
            employeeMap,
            source: result.source,
            error: null,
        };
    }

    const fallbackError = !result?.ok
        ? result
        : {
            status: 200,
            code: 'EMPTY_SDM_LIST',
            message: 'Daftar karyawan SDM dari server kosong.',
        };

    if (selectEl) {
        const fallbackOpt = document.createElement('option');
        fallbackOpt.value = FALLBACK_EMPLOYEE_ID;
        fallbackOpt.textContent = `${FALLBACK_EMPLOYEE_ID} — Fallback darurat (API SDM gagal)`;
        selectEl.appendChild(fallbackOpt);

        if (isValidEmployeeId(preferred) && preferred.toUpperCase() !== FALLBACK_EMPLOYEE_ID) {
            const manualOpt = document.createElement('option');
            manualOpt.value = preferred;
            manualOpt.textContent = `${preferred} — ID dari parameter URL`;
            selectEl.appendChild(manualOpt);
            selectEl.value = preferred;
        } else {
            selectEl.value = FALLBACK_EMPLOYEE_ID;
        }
    }

    if (bannerEl) {
        const statusPart = fallbackError.status ? ` · HTTP ${fallbackError.status}` : '';
        bannerEl.className = 'mt-2 px-3 py-2 rounded-lg text-[11px] font-medium border bg-rose-50 border-rose-200 text-rose-800';
        bannerEl.textContent = `Gagal memuat referensi karyawan F-2 (${fallbackError.code}${statusPart}): ${fallbackError.message} Menggunakan fallback darurat ${FALLBACK_EMPLOYEE_ID} (bukan data F-2).`;
        bannerEl.classList.remove('hidden');
    }

    return {
        employeeMap,
        source: 'fallback_error',
        error: fallbackError,
    };
}
