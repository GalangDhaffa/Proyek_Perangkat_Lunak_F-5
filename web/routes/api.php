<?php

use App\Http\Controllers\Api\BpjsRuleController;
use App\Http\Controllers\Api\ExpertTerminController;
use App\Http\Controllers\Api\PayrollApprovalController;
use App\Http\Controllers\Api\PayrollAuditLogController;
use App\Http\Controllers\Api\PayrollComponentController;
use App\Http\Controllers\Api\PayrollPeriodController;
use App\Http\Controllers\Api\PayrollSlipController;
use App\Http\Controllers\Api\RekapBiayaController;
use App\Http\Controllers\Api\SdmReferenceController;
use Illuminate\Support\Facades\Route;

Route::prefix('payroll/v1')->group(function () {
    // Rekap Biaya (API-K05-01 / FTR-K05-09)
    Route::get('/rekap-biaya', [RekapBiayaController::class, 'index']);
    Route::get('/referensi-sdm', [SdmReferenceController::class, 'index']);

    // Termin tenaga ahli (FTR-K05-08)
    Route::get('/termin', [ExpertTerminController::class, 'index']);
    Route::post('/termin', [ExpertTerminController::class, 'store']);
    Route::put('/termin/{terminId}', [ExpertTerminController::class, 'update']);
    Route::post('/termin/{terminId}/verifikasi', [ExpertTerminController::class, 'verify']);
    Route::post('/termin/{terminId}/bayar', [ExpertTerminController::class, 'pay']);
    Route::delete('/termin/{terminId}', [ExpertTerminController::class, 'destroy']);

    // Periode Payroll (API-K05-02 s.d API-K05-05 / FTR-K05-01)
    Route::get('/periode', [PayrollPeriodController::class, 'index']);
    Route::post('/periode', [PayrollPeriodController::class, 'store']);
    Route::get('/periode/{periodeId}', [PayrollPeriodController::class, 'show']);
    Route::get('/periode/{periodeId}/komponen', [PayrollComponentController::class, 'show']);
    Route::put('/periode/{periodeId}/komponen', [PayrollComponentController::class, 'update']);
    Route::post('/periode/{periodeId}/pratinjau', [PayrollComponentController::class, 'preview']);
    Route::put('/periode/{periodeId}', [PayrollPeriodController::class, 'updateFull']);
    Route::patch('/periode/{periodeId}', [PayrollPeriodController::class, 'updatePartial']);
    Route::get('/audit', [PayrollAuditLogController::class, 'index']);

    // Hitung, ajukan, dan putuskan payroll (FTR-K05-05)
    Route::post('/periode/{id}/hitung', [PayrollApprovalController::class, 'calculate']);
    Route::post('/periode/{id}/ajukan', [PayrollApprovalController::class, 'submit']);
    Route::post('/periode/{id}/keputusan', [PayrollApprovalController::class, 'decide']);
    Route::get('/periode/{id}/keputusan', [PayrollApprovalController::class, 'history']);

    // Penerbitan, pembacaan, koreksi, dan PDF slip gaji (FTR-K05-06/07)
    Route::post('/periode/{id}/slip/terbit', [PayrollSlipController::class, 'issue']);
    Route::post('/slip/{slipId}/koreksi', [PayrollSlipController::class, 'correct']);
    Route::get('/slip', [PayrollSlipController::class, 'index']);
    Route::get('/slip/{slipId}', [PayrollSlipController::class, 'show']);
    Route::get('/slip/{slipId}/pdf', [PayrollSlipController::class, 'pdf']);

    // Aturan dan riwayat tarif BPJS (FTR-K05-03)
    Route::get('/bpjs', [BpjsRuleController::class, 'index']);
    Route::put('/bpjs/{ruleId}', [BpjsRuleController::class, 'update']);
    Route::get('/bpjs/riwayat', [BpjsRuleController::class, 'history']);

    // Integrasi Cuti F-4 (API-K05-06 / FTR-K05-01)
    Route::get('/periode/{periodeId}/cuti', [PayrollPeriodController::class, 'getLeaveStatus']);

    // Integrasi Presensi F-3 (FTR-K05-01)
    Route::get('/periode/{periodeId}/presensi', [PayrollPeriodController::class, 'getAttendanceRecap']);
});
