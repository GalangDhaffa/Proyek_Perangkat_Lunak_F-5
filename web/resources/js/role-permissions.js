/**
 * Shared RBAC UI Role Permission Matrix - ERP Payroll F-5
 * Diselaraskan langsung dengan konstanta peran pada controller backend:
 * BpjsRuleController, PayrollPeriodController, SdmReferenceController,
 * PayrollComponentController, PayrollApprovalController, PayrollSlipController,
 * ExpertTerminController, dan RekapBiayaController.
 *
 * Catatan keamanan: Helper ini hanya untuk UX antarmuka (menyembunyikan tombol
 * tidak berwenang & menampilkan banner mode baca-saja). Validasi RBAC resmi
 * tetap ditegakkan di backend (403 FORBIDDEN).
 */

export const TOKEN_ROLE_MAP = {
    'mock-admin-payroll': 'admin_payroll',
    'mock-payroll': 'petugas_payroll',
    'mock-petugas-payroll': 'petugas_payroll',
    'mock-approver': 'approver_payroll',
    'mock-manajemen': 'manajemen',
    'mock-keuangan': 'petugas_keuangan',
    'mock-e2': 'layanan_e2',
    'mock-pm': 'pm',
    'mock-project-manager': 'pm',
    'mock-karyawan': 'karyawan',
    'mock-karyawan-2': 'karyawan',
    'mock-tenaga-ahli': 'tenaga_ahli',
};

export function resolveRoleFromToken(token) {
    if (typeof token !== 'string') return null;
    return TOKEN_ROLE_MAP[token.trim()] ?? null;
}

/**
 * Atur visibilitas elemen secara konsisten (class `hidden` + `style.display`)
 * agar utilitas Tailwind seperti `inline-flex`/`flex` tidak menimpa `hidden`.
 */
export function setElementVisible(el, visible, displayStyle = '') {
    if (!el) return;
    if (visible) {
        el.classList.remove('hidden');
        el.style.display = displayStyle;
    } else {
        el.classList.add('hidden');
        el.style.display = 'none';
    }
}

/**
 * Perbarui gaya banner info peran (biru untuk akses tulis, kuning amber untuk baca-saja).
 */
export function applyRoleBannerState(bannerEl, textEl, { isReadOnly = false, html = '', text = '' } = {}) {
    if (bannerEl) {
        bannerEl.classList.remove(
            'hidden',
            'bg-blue-50/70',
            'border-blue-200',
            'text-blue-900',
            'bg-amber-50/80',
            'border-amber-200',
            'text-amber-900',
        );
        if (isReadOnly) {
            bannerEl.classList.add('bg-amber-50/80', 'border-amber-200', 'text-amber-900');
        } else {
            bannerEl.classList.add('bg-blue-50/70', 'border-blue-200', 'text-blue-900');
        }
    }
    if (textEl) {
        if (html) {
            textEl.innerHTML = html;
        } else {
            textEl.textContent = text;
        }
        textEl.classList.remove('text-blue-800/90', 'text-amber-900');
        textEl.classList.add(isReadOnly ? 'text-amber-900' : 'text-blue-800/90');
    }
}

/**
 * BpjsRuleController:
 * - index & history: petugas_payroll, admin_payroll, manajemen, petugas_keuangan, layanan_e2
 * - update: admin_payroll
 */
export function getBpjsPermissions(token) {
    const role = resolveRoleFromToken(token);
    const readRoles = ['petugas_payroll', 'admin_payroll', 'manajemen', 'petugas_keuangan', 'layanan_e2'];
    const canRead = role !== null && readRoles.includes(role);
    const canWrite = role === 'admin_payroll';

    return {
        role,
        canRead,
        canWrite,
        isReadOnly: canRead && !canWrite,
    };
}

/**
 * PayrollPeriodController & SdmReferenceController:
 * - index & show: petugas_payroll, admin_payroll, approver_payroll, manajemen, petugas_keuangan, layanan_e2
 * - store, updateFull, updatePartial, getLeaveStatus: petugas_payroll, admin_payroll
 * - referensi-sdm: petugas_payroll, admin_payroll, approver_payroll
 */
export function getPeriodePermissions(token) {
    const role = resolveRoleFromToken(token);
    const readRoles = ['petugas_payroll', 'admin_payroll', 'approver_payroll', 'manajemen', 'petugas_keuangan', 'layanan_e2'];
    const writeRoles = ['petugas_payroll', 'admin_payroll'];
    const sdmRoles = ['petugas_payroll', 'admin_payroll', 'approver_payroll'];

    const canRead = role !== null && readRoles.includes(role);
    const canWrite = role !== null && writeRoles.includes(role);

    return {
        role,
        canRead,
        canWrite,
        canFetchLeave: canWrite,
        canReadSdm: role !== null && sdmRoles.includes(role),
        isReadOnly: canRead && !canWrite,
    };
}

/**
 * PayrollComponentController (komponen):
 * - show & update: petugas_payroll, admin_payroll
 * - referensi-sdm: petugas_payroll, admin_payroll, approver_payroll
 */
export function getKomponenPermissions(token) {
    const role = resolveRoleFromToken(token);
    const allowed = ['petugas_payroll', 'admin_payroll'];
    const sdmRoles = ['petugas_payroll', 'admin_payroll', 'approver_payroll'];

    const canAccess = role !== null && allowed.includes(role);

    return {
        role,
        canRead: canAccess,
        canWrite: canAccess,
        canReadSdm: role !== null && sdmRoles.includes(role),
        isReadOnly: !canAccess,
    };
}

/**
 * PayrollComponentController (pratinjau):
 * - preview: petugas_payroll, admin_payroll
 * - referensi-sdm: petugas_payroll, admin_payroll, approver_payroll
 */
export function getPratinjauPermissions(token) {
    const role = resolveRoleFromToken(token);
    const allowed = ['petugas_payroll', 'admin_payroll'];
    const sdmRoles = ['petugas_payroll', 'admin_payroll', 'approver_payroll'];

    const canPreview = role !== null && allowed.includes(role);

    return {
        role,
        canPreview,
        canEditComponents: canPreview,
        canReadSdm: role !== null && sdmRoles.includes(role),
        isReadOnly: !canPreview,
    };
}

/**
 * PayrollApprovalController & PayrollPeriodController:
 * - periode show: petugas_payroll, admin_payroll, approver_payroll, manajemen, petugas_keuangan, layanan_e2
 * - keputusan history: petugas_payroll, admin_payroll, approver_payroll, manajemen
 * - hitung & ajukan: petugas_payroll, admin_payroll
 * - keputusan (Setuju/Tolak): approver_payroll, admin_payroll
 */
export function getPersetujuanPermissions(token) {
    const role = resolveRoleFromToken(token);
    const historyRoles = ['petugas_payroll', 'admin_payroll', 'approver_payroll', 'manajemen'];
    const canReadHistory = role !== null && historyRoles.includes(role);
    const canCalculateOrSubmit = role === 'petugas_payroll' || role === 'admin_payroll';
    const canApproveOrReject = role === 'approver_payroll' || role === 'admin_payroll';

    return {
        role,
        canReadHistory,
        canCalculateOrSubmit,
        canApproveOrReject,
        isReadOnly: !canCalculateOrSubmit && !canApproveOrReject,
    };
}

/**
 * PayrollSlipController:
 * - index, show, pdf: karyawan (milik sendiri), petugas_payroll, admin_payroll, approver_payroll, manajemen, petugas_keuangan
 * - issue & correct: petugas_payroll, admin_payroll
 */
export function getSlipPermissions(token) {
    const role = resolveRoleFromToken(token);
    const readRoles = ['karyawan', 'petugas_payroll', 'admin_payroll', 'approver_payroll', 'manajemen', 'petugas_keuangan'];
    const manageRoles = ['petugas_payroll', 'admin_payroll'];

    const canRead = role !== null && readRoles.includes(role);
    const canManage = role !== null && manageRoles.includes(role);
    const isEmployeeScoped = role === 'karyawan';

    return {
        role,
        canRead,
        canManage,
        isEmployeeScoped,
        isReadOnly: canRead && !canManage,
    };
}

/**
 * ExpertTerminController:
 * - index: tenaga_ahli (milik sendiri), pm, petugas_payroll, admin_payroll, petugas_keuangan
 * - store, update, destroy (Draf): tenaga_ahli (milik sendiri), pm, petugas_payroll, admin_payroll
 * - verify: pm, admin_payroll
 * - pay: petugas_keuangan, admin_payroll
 */
export function getTerminPermissions(token) {
    const role = resolveRoleFromToken(token);
    const readRoles = ['tenaga_ahli', 'pm', 'petugas_payroll', 'admin_payroll', 'petugas_keuangan'];
    const writeRoles = ['tenaga_ahli', 'pm', 'petugas_payroll', 'admin_payroll'];

    const canRead = role !== null && readRoles.includes(role);
    const canCreateOrEdit = role !== null && writeRoles.includes(role);
    const canVerifyPm = role === 'pm' || role === 'admin_payroll';
    const canPay = role === 'petugas_keuangan' || role === 'admin_payroll';

    return {
        role,
        canRead,
        canCreateOrEdit,
        canDeleteDraft: canCreateOrEdit,
        canVerifyPm,
        canPay,
        isExpertScoped: role === 'tenaga_ahli',
        isReadOnlyData: canRead && !canCreateOrEdit,
    };
}

/**
 * RekapBiayaController:
 * - index: manajemen, petugas_keuangan, layanan_e2 (semua read-only)
 */
export function getRekapPermissions(roleOrToken) {
    const mappedRole = TOKEN_ROLE_MAP[roleOrToken] ?? roleOrToken;
    const allowedRead = ['manajemen', 'petugas_keuangan', 'layanan_e2'];
    const canRead = allowedRead.includes(mappedRole);

    return {
        role: canRead ? mappedRole : null,
        canRead,
        canWrite: false,
        isReadOnly: canRead,
        isNegativeTestCase: roleOrToken === 'unauthorized' || roleOrToken === 'forbidden',
    };
}
