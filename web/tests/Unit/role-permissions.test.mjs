import test from 'node:test';
import assert from 'node:assert/strict';

import {
    getBpjsPermissions,
    getKomponenPermissions,
    getPeriodePermissions,
    getPersetujuanPermissions,
    getPratinjauPermissions,
    getRekapPermissions,
    getSlipPermissions,
    getTerminPermissions,
    resolveRoleFromToken,
} from '../../resources/js/role-permissions.js';

test('resolveRoleFromToken memetakan seluruh token mock ke peran backend', () => {
    assert.equal(resolveRoleFromToken('mock-admin-payroll'), 'admin_payroll');
    assert.equal(resolveRoleFromToken('mock-payroll'), 'petugas_payroll');
    assert.equal(resolveRoleFromToken('mock-petugas-payroll'), 'petugas_payroll');
    assert.equal(resolveRoleFromToken('mock-approver'), 'approver_payroll');
    assert.equal(resolveRoleFromToken('mock-manajemen'), 'manajemen');
    assert.equal(resolveRoleFromToken('mock-keuangan'), 'petugas_keuangan');
    assert.equal(resolveRoleFromToken('mock-e2'), 'layanan_e2');
    assert.equal(resolveRoleFromToken('mock-pm'), 'pm');
    assert.equal(resolveRoleFromToken('mock-karyawan'), 'karyawan');
    assert.equal(resolveRoleFromToken('mock-karyawan-2'), 'karyawan');
    assert.equal(resolveRoleFromToken('mock-tenaga-ahli'), 'tenaga_ahli');
    assert.equal(resolveRoleFromToken('unknown-token'), null);
    assert.equal(resolveRoleFromToken(''), null);
});

test('getBpjsPermissions selaras dengan BpjsRuleController (hanya admin_payroll bisa ubah)', () => {
    assert.deepEqual(getBpjsPermissions('mock-admin-payroll'), {
        role: 'admin_payroll',
        canRead: true,
        canWrite: true,
        isReadOnly: false,
    });

    for (const token of ['mock-payroll', 'mock-manajemen', 'mock-keuangan', 'mock-e2']) {
        const perms = getBpjsPermissions(token);
        assert.equal(perms.canRead, true, token);
        assert.equal(perms.canWrite, false, token);
        assert.equal(perms.isReadOnly, true, token);
    }

    assert.equal(getBpjsPermissions('mock-karyawan').canRead, false);
});

test('getPeriodePermissions memisahkan tulis/tarik cuti dari baca-saja dan referensi SDM', () => {
    for (const token of ['mock-payroll', 'mock-admin-payroll']) {
        const perms = getPeriodePermissions(token);
        assert.equal(perms.canRead, true);
        assert.equal(perms.canWrite, true);
        assert.equal(perms.canFetchLeave, true);
        assert.equal(perms.canReadSdm, true);
        assert.equal(perms.isReadOnly, false);
    }

    const approver = getPeriodePermissions('mock-approver');
    assert.equal(approver.canRead, true);
    assert.equal(approver.canWrite, false);
    assert.equal(approver.canFetchLeave, false);
    assert.equal(approver.canReadSdm, true);
    assert.equal(approver.isReadOnly, true);

    for (const token of ['mock-manajemen', 'mock-keuangan', 'mock-e2']) {
        const perms = getPeriodePermissions(token);
        assert.equal(perms.canRead, true, token);
        assert.equal(perms.canWrite, false, token);
        assert.equal(perms.canFetchLeave, false, token);
        assert.equal(perms.canReadSdm, false, token);
        assert.equal(perms.isReadOnly, true, token);
    }
});

test('getKomponenPermissions & getPratinjauPermissions membatasi tulis/hitung ke petugas & admin payroll', () => {
    for (const token of ['mock-payroll', 'mock-admin-payroll']) {
        assert.equal(getKomponenPermissions(token).canWrite, true);
        assert.equal(getKomponenPermissions(token).isReadOnly, false);
        assert.equal(getPratinjauPermissions(token).canPreview, true);
        assert.equal(getPratinjauPermissions(token).isReadOnly, false);
    }

    for (const token of ['mock-approver', 'mock-manajemen', 'mock-keuangan']) {
        assert.equal(getKomponenPermissions(token).canRead, false, token);
        assert.equal(getKomponenPermissions(token).canWrite, false, token);
        assert.equal(getKomponenPermissions(token).isReadOnly, true, token);
        assert.equal(getPratinjauPermissions(token).canPreview, false, token);
        assert.equal(getPratinjauPermissions(token).isReadOnly, true, token);
    }

    assert.equal(getKomponenPermissions('mock-approver').canReadSdm, true);
    assert.equal(getPratinjauPermissions('mock-manajemen').canReadSdm, false);
});

test('getPersetujuanPermissions menegakkan pemisahan hitung/ajukan dan setujui/tolak', () => {
    const payroll = getPersetujuanPermissions('mock-payroll');
    assert.equal(payroll.canReadHistory, true);
    assert.equal(payroll.canCalculateOrSubmit, true);
    assert.equal(payroll.canApproveOrReject, false);
    assert.equal(payroll.isReadOnly, false);

    const approver = getPersetujuanPermissions('mock-approver');
    assert.equal(approver.canReadHistory, true);
    assert.equal(approver.canCalculateOrSubmit, false);
    assert.equal(approver.canApproveOrReject, true);
    assert.equal(approver.isReadOnly, false);

    const admin = getPersetujuanPermissions('mock-admin-payroll');
    assert.equal(admin.canReadHistory, true);
    assert.equal(admin.canCalculateOrSubmit, true);
    assert.equal(admin.canApproveOrReject, true);
    assert.equal(admin.isReadOnly, false);

    const manajemen = getPersetujuanPermissions('mock-manajemen');
    assert.equal(manajemen.canReadHistory, true);
    assert.equal(manajemen.canCalculateOrSubmit, false);
    assert.equal(manajemen.canApproveOrReject, false);
    assert.equal(manajemen.isReadOnly, true);
});

test('getSlipPermissions memisahkan terbit/koreksi untuk payroll & unduh baca-saja untuk karyawan/pembaca', () => {
    for (const token of ['mock-payroll', 'mock-admin-payroll']) {
        const perms = getSlipPermissions(token);
        assert.equal(perms.canRead, true);
        assert.equal(perms.canManage, true);
        assert.equal(perms.isReadOnly, false);
    }

    const emp = getSlipPermissions('mock-karyawan');
    assert.equal(emp.canRead, true);
    assert.equal(emp.canManage, false);
    assert.equal(emp.isEmployeeScoped, true);
    assert.equal(emp.isReadOnly, true);

    for (const token of ['mock-manajemen', 'mock-keuangan', 'mock-approver']) {
        const perms = getSlipPermissions(token);
        assert.equal(perms.canRead, true, token);
        assert.equal(perms.canManage, false, token);
        assert.equal(perms.isEmployeeScoped, false, token);
        assert.equal(perms.isReadOnly, true, token);
    }
});

test('getTerminPermissions selaras dengan ExpertTerminController untuk 5 peran termin', () => {
    const admin = getTerminPermissions('mock-admin-payroll');
    assert.deepEqual(admin, {
        role: 'admin_payroll',
        canRead: true,
        canCreateOrEdit: true,
        canDeleteDraft: true,
        canVerifyPm: true,
        canPay: true,
        isExpertScoped: false,
        isReadOnlyData: false,
    });

    const payroll = getTerminPermissions('mock-payroll');
    assert.equal(payroll.canCreateOrEdit, true);
    assert.equal(payroll.canVerifyPm, false);
    assert.equal(payroll.canPay, false);

    const pm = getTerminPermissions('mock-pm');
    assert.equal(pm.canCreateOrEdit, true);
    assert.equal(pm.canVerifyPm, true);
    assert.equal(pm.canPay, false);

    const keuangan = getTerminPermissions('mock-keuangan');
    assert.equal(keuangan.canRead, true);
    assert.equal(keuangan.canCreateOrEdit, false);
    assert.equal(keuangan.canDeleteDraft, false);
    assert.equal(keuangan.canVerifyPm, false);
    assert.equal(keuangan.canPay, true);
    assert.equal(keuangan.isReadOnlyData, true);

    const expert = getTerminPermissions('mock-tenaga-ahli');
    assert.equal(expert.canRead, true);
    assert.equal(expert.canCreateOrEdit, true);
    assert.equal(expert.canVerifyPm, false);
    assert.equal(expert.canPay, false);
    assert.equal(expert.isExpertScoped, true);
});

test('getRekapPermissions memastikan manajemen, keuangan, dan layanan_e2 bersifat baca-saja', () => {
    for (const key of ['manajemen', 'petugas_keuangan', 'layanan_e2', 'mock-manajemen', 'mock-keuangan', 'mock-e2']) {
        const perms = getRekapPermissions(key);
        assert.equal(perms.canRead, true, key);
        assert.equal(perms.canWrite, false, key);
        assert.equal(perms.isReadOnly, true, key);
    }

    assert.equal(getRekapPermissions('forbidden').isNegativeTestCase, true);
    assert.equal(getRekapPermissions('forbidden').canRead, false);
    assert.equal(getRekapPermissions('unauthorized').isNegativeTestCase, true);
});
