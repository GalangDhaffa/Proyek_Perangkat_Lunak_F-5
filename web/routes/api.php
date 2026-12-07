<?php

use App\Http\Controllers\Api\PayrollAuditLogController;
use App\Http\Controllers\Api\PayrollComponentController;
use App\Http\Controllers\Api\PayrollPeriodController;
use App\Http\Controllers\Api\RekapBiayaController;
use App\Http\Controllers\Api\SdmReferenceController;
use Illuminate\Support\Facades\Route;

Route::prefix('payroll/v1')->group(function () {
    // Rekap Biaya (API-K05-01 / FTR-K05-09)
    Route::get('/rekap-biaya', [RekapBiayaController::class, 'index']);
    Route::get('/referensi-sdm', [SdmReferenceController::class, 'index']);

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

    // Integrasi Cuti F-4 (API-K05-06 / FTR-K05-01)
    Route::get('/periode/{periodeId}/cuti', [PayrollPeriodController::class, 'getLeaveStatus']);
});
