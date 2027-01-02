<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ItemsController;
use App\Http\Controllers\DataBankRequestController;
use App\Http\Controllers\DepartmentsController;
use App\Http\Controllers\OfficersController;
use App\Http\Controllers\InspectionExtractController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FinalBriefController;
use App\Http\Controllers\AssetScheduleController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CompanyFileNumberController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvaluationPdfController;
use App\Http\Controllers\PushEvaluationController;
use App\Http\Controllers\FinalBriefStatusController;
use App\Http\Controllers\IssuanceLetterController;
use App\Http\Controllers\CompanyWorkflowController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [AuthController::class, 'login']);

// Everything below needs a signed-in user. The `permission:` keys are listed in
// config/permissions.php and given to roles on the Roles page.
Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // --- Users and roles ---
    Route::middleware('permission:users.manage')->group(function () {
        Route::post('users/assign-role', [UserController::class, 'assignRole']);
        Route::apiResource('users', UserController::class);
        Route::get('roles', [RoleController::class, 'index']);
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('roles', [RoleController::class, 'store']);
        Route::put('roles/{role}', [RoleController::class, 'update']);
        Route::delete('roles/{role}', [RoleController::class, 'destroy']);
    });

    // --- Companies: anyone signed in can read them, the other records refer to them ---
    Route::get('/companies', [CompanyController::class, 'RetrieveAll']);
    Route::get('/company/{companyId}/status-report', [CompanyController::class, 'StatusReport']);
    Route::get('/companies/{company}/workflow-status', [CompanyWorkflowController::class, 'status']);
    Route::get('/departments', [DepartmentsController::class, 'RetrieveAll']);
    Route::get('/officers', [OfficersController::class, 'RetrieveAll']);
    Route::middleware('permission:companies.manage')->group(function () {
        Route::post('/companies', [CompanyController::class, 'store']);
        Route::post('companies/{company}/file-number', [CompanyFileNumberController::class, 'store']);
    });

    // --- Central Data Bank ---
    Route::middleware('permission:items.view')->group(function () {
        Route::get('/categories', [ItemsController::class, 'retrieveCategories']);
        Route::get('/appraised-data-bank/categories', [ItemsController::class, 'dataBankCategories']);
        Route::post('/appraised-data-bank/search', [ItemsController::class, 'searchDataBank']);
        Route::get('/appraised-data-bank/{id}', [ItemsController::class, 'showDataBankItem'])->whereNumber('id');
        Route::get('/items', [ItemsController::class, 'RetrieveAll']);
    });
    Route::middleware('permission:items.manage')->group(function () {
        Route::post('/items', [ItemsController::class, 'store']);
        Route::post('/appraised-data-bank/import', [ItemsController::class, 'importDataBank']);
        Route::put('/appraised-data-bank/{id}', [ItemsController::class, 'updateDataBankItem'])->whereNumber('id');

        // Converting extract items into data bank records
        Route::get('/appraised-data-bank/extract-items', [DataBankRequestController::class, 'extractItems']);
        Route::post('/appraised-data-bank/requests', [DataBankRequestController::class, 'store']);
    });
    Route::middleware('permission:items.approve')->group(function () {
        Route::get('/appraised-data-bank/requests', [DataBankRequestController::class, 'index']);
        Route::post('/appraised-data-bank/requests/{dataBankRequest}/approve', [DataBankRequestController::class, 'approve']);
        Route::post('/appraised-data-bank/requests/{dataBankRequest}/reject', [DataBankRequestController::class, 'reject']);
    });

    // --- Inspection extracts ---
    Route::get('/inspection_extract', [InspectionExtractController::class, 'RetrieveAll'])->middleware('permission:extracts.view');
    Route::middleware('permission:extracts.manage')->group(function () {
        Route::post('/inspection_extract', [InspectionExtractController::class, 'store']);
        Route::post('/departments', [DepartmentsController::class, 'store']);
        Route::post('/officers', [OfficersController::class, 'store']);
    });

    // --- Asset schedules (company + year scoped — they come BEFORE the final
    //     brief in the workflow, so they are not nested under final-briefs) ---
    Route::middleware('permission:asset-schedules.view')->group(function () {
        Route::get('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'show']);
        Route::get('asset-schedules/{assetSchedule}/pdf', [AssetScheduleController::class, 'downloadPdf']);
    });
    // Evaluations are generated from asset schedules
    Route::middleware('permission:asset-schedules.view,evaluations.manage')->group(function () {
        Route::get('asset-schedules', [AssetScheduleController::class, 'index']);
        Route::get('asset-schedules/{assetSchedule}/evaluation-draft', [AssetScheduleController::class, 'evaluationDraft']);
    });
    Route::middleware('permission:asset-schedules.manage')->group(function () {
        Route::post('asset-schedules', [AssetScheduleController::class, 'store']);
        Route::put('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'update']);
    });
    Route::delete('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'destroy'])->middleware('permission:asset-schedules.delete');

    // --- Evaluations (feed the final brief) ---
    Route::middleware('permission:evaluations.view')->group(function () {
        Route::get('evaluations', [EvaluationController::class, 'index']);
        Route::get('evaluations/{evaluation}', [EvaluationController::class, 'show']);
        Route::get('evaluations/{evaluation}/pdf', EvaluationPdfController::class);
    });
    Route::middleware('permission:evaluations.manage')->group(function () {
        Route::post('evaluations', [EvaluationController::class, 'store']);
        Route::put('evaluations/{evaluation}', [EvaluationController::class, 'update']);
        Route::post('evaluations/{evaluation}/push-to-final-briefs', PushEvaluationController::class);
    });
    Route::delete('evaluations/{evaluation}', [EvaluationController::class, 'destroy'])->middleware('permission:evaluations.delete');

    // --- Final briefs. Certificates are issued from this list, so it answers both. ---
    Route::get('final-briefs', [FinalBriefController::class, 'index'])->middleware('permission:final-briefs.view,certificates.view');
    Route::middleware('permission:final-briefs.view')->group(function () {
        Route::get('final-briefs/{finalBrief}', [FinalBriefController::class, 'show']);
        Route::get('final-briefs/{finalBrief}/pdf', [FinalBriefController::class, 'downloadPdf']);
    });
    Route::middleware('permission:final-briefs.manage')->group(function () {
        Route::post('final-briefs', [FinalBriefController::class, 'store']);
        Route::put('final-briefs/{finalBrief}', [FinalBriefController::class, 'update']);
        Route::put('final-briefs/{finalBrief}/status', FinalBriefStatusController::class);
    });
    Route::delete('final-briefs/{finalBrief}', [FinalBriefController::class, 'destroy'])->middleware('permission:final-briefs.delete');

    // --- Certificates and issuance letters ---
    Route::middleware('permission:certificates.view')->group(function () {
        Route::get('/certificate/{finalBriefId}', [CertificateController::class, 'generate']);
        Route::get('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'show']);
        Route::get('final-briefs/{finalBrief}/certificate/suggestions', [CertificateController::class, 'suggestions']);
        Route::get('final-briefs/{finalBrief}/certificate/pdf', [CertificateController::class, 'downloadPdf']);
        Route::get('final-briefs/{finalBrief}/issuance-letter', [IssuanceLetterController::class, 'show']);
        Route::get('final-briefs/{finalBrief}/issuance-letter/pdf', [IssuanceLetterController::class, 'downloadPdf']);
    });
    Route::middleware('permission:certificates.manage')->group(function () {
        Route::put('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'upsert']);
        Route::post('final-briefs/{finalBrief}/certificate/regenerate-reference', [CertificateController::class, 'regenerateReference']);
        Route::put('final-briefs/{finalBrief}/issuance-letter', [IssuanceLetterController::class, 'upsert']);
    });
});