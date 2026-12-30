<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ItemsController;
use App\Http\Controllers\DepartmentsController;
use App\Http\Controllers\OfficersController;
use App\Http\Controllers\InspectionExtractController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FinalBriefController;
use App\Http\Controllers\AssetScheduleController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CompanyFileNumberController;
use App\Http\Controllers\EvaluationController;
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
Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class);
    });

        Route::get('final-briefs', [FinalBriefController::class, 'index']);
    Route::post('final-briefs', [FinalBriefController::class, 'store']);
    Route::get('final-briefs/{finalBrief}', [FinalBriefController::class, 'show']);
    Route::put('final-briefs/{finalBrief}', [FinalBriefController::class, 'update']);
    Route::delete('final-briefs/{finalBrief}', [FinalBriefController::class, 'destroy']);
    Route::get('final-briefs/{finalBrief}/pdf', [FinalBriefController::class, 'downloadPdf']);});
    Route::get('/certificate/{finalBriefId}', [CertificateController::class, 'generate']);

    //    Route::get('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'show']);
    // Route::put('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'upsert']);
    // Route::get('final-briefs/{finalBrief}/certificate/pdf', [CertificateController::class, 'downloadPdf']);

    

Route::get('/companies/{company}/workflow-status', [CompanyWorkflowController::class, 'status']);
Route::get('/asset-schedules/{assetSchedule}/evaluation-draft', [AssetScheduleController::class, 'evaluationDraft']);

 Route::post('companies/{company}/file-number', [CompanyFileNumberController::class, 'store']);
 
    // --- Certificate (items 6, 8, 9, 10) — replaces the previous version ---
    Route::get('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'show']);
    Route::get('final-briefs/{finalBrief}/certificate/suggestions', [CertificateController::class, 'suggestions']);
    Route::put('final-briefs/{finalBrief}/certificate', [CertificateController::class, 'upsert']);
    Route::post('final-briefs/{finalBrief}/certificate/regenerate-reference', [CertificateController::class, 'regenerateReference']);
    Route::get('final-briefs/{finalBrief}/certificate/pdf', [CertificateController::class, 'downloadPdf']);
 
    // --- Evaluations (feeds Final Brief) ---
    Route::get('evaluations', [EvaluationController::class, 'index']);
    Route::post('evaluations', [EvaluationController::class, 'store']);
    Route::get('evaluations/{evaluation}', [EvaluationController::class, 'show']);
    Route::put('evaluations/{evaluation}', [EvaluationController::class, 'update']);
    Route::delete('evaluations/{evaluation}', [EvaluationController::class, 'destroy']);
    Route::post('evaluations/{evaluation}/push-to-final-briefs', [EvaluationController::class, 'pushToFinalBriefs']);
 
    // --- Asset Schedule ---
    // --- Asset Schedule (company + year scoped — comes BEFORE Final Brief
    //     in the workflow, so it's no longer nested under final-briefs) ---
    Route::get('asset-schedules', [AssetScheduleController::class, 'index']);
    Route::post('asset-schedules', [AssetScheduleController::class, 'store']);
    Route::get('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'show']);
    Route::put('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'update']);
    Route::delete('asset-schedules/{assetSchedule}', [AssetScheduleController::class, 'destroy']);
    Route::get('asset-schedules/{assetSchedule}/pdf', [AssetScheduleController::class, 'downloadPdf']);
 
    // --- Issuance Letter ---
    Route::get('final-briefs/{finalBrief}/issuance-letter', [IssuanceLetterController::class, 'show']);
    Route::put('final-briefs/{finalBrief}/issuance-letter', [IssuanceLetterController::class, 'upsert']);
    Route::get('final-briefs/{finalBrief}/issuance-letter/pdf', [IssuanceLetterController::class, 'downloadPdf']);

  
Route::get('/categories', [ItemsController::class, 'retrieveCategories']);
Route::post('/appraised-data-bank/search', [ItemsController::class, 'searchDataBank']);

Route::get('/items', [ItemsController::class, 'RetrieveAll']);
Route::post('/items', [ItemsController::class, 'store']);

Route::get('/departments', [DepartmentsController::class, 'RetrieveAll']);
Route::post('/departments', [DepartmentsController::class, 'store']);

Route::get('/officers', [OfficersController::class, 'RetrieveAll']);
Route::post('/officers', [OfficersController::class, 'store']);

Route::get('/inspection_extract', [InspectionExtractController::class, 'RetrieveAll']);
Route::post('/inspection_extract', [InspectionExtractController::class, 'store']);

Route::get('/companies', [CompanyController::class, 'RetrieveAll']);
Route::post('/companies', [CompanyController::class, 'store']);

Route::get('/company/{companyId}/status-report', [CompanyController::class, 'StatusReport']);