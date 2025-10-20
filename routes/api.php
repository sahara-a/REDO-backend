<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientProjectController;
use App\Http\Controllers\ClientQuotationController;
use App\Http\Controllers\ProjectManagementController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ProgressController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user()->load('roles.permissions');
});


Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);


Route::middleware('auth:sanctum')->group(function () {
    // Permissions
    Route::apiResource('permissions', PermissionController::class);

    // Users
    Route::apiResource('users', UserController::class);
    Route::post('users/{id}/roles', [UserController::class, 'assignRoles']);

    // Roles
    Route::apiResource('roles', RoleController::class);
    Route::post('roles/{id}/permissions', [RoleController::class, 'assignPermissions']);

    // 🧾 Clients
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::get('/clients/{id}', [ClientController::class, 'show']);
    Route::put('/clients/{id}', [ClientController::class, 'update']);
    Route::delete('/clients/{id}', [ClientController::class, 'destroy']);

    // 🧱 Client Projects
    Route::get('/projects', [ClientProjectController::class, 'index']);
    Route::post('/projects', [ClientProjectController::class, 'store']);
    Route::get('/projects/{id}', [ClientProjectController::class, 'show']);
    Route::put('/projects/{id}/status', [ClientProjectController::class, 'updateStatus']);

    // 📎 Client Quotations
    Route::post('/quotations', [ClientQuotationController::class, 'store']);
    Route::get('/quotations/project/{projectId}', [ClientQuotationController::class, 'showByProject']);
    Route::delete('/quotations/{id}', [ClientQuotationController::class, 'destroy']);
    Route::get('/quotation/users', [ClientQuotationController::class, 'getQuotationUsers']);
    Route::get('/quotations/pending', [ClientQuotationController::class, 'pending']);
    Route::get('/quotations/approved', [ClientQuotationController::class, 'approved']);
    Route::get('/quotations/declined', [ClientQuotationController::class, 'declined']);
    Route::post('/quotations/{id}/action', [ClientQuotationController::class, 'approveOrReject']);


    Route::get('/allprojects/overview', [ProjectManagementController::class, 'overview']);
    Route::get('/allprojects/{id}', [ProjectManagementController::class, 'show']);

    // apis for details quotation managment
    Route::get('/quotation/{id}', [ClientQuotationController::class, 'show']);

    Route::prefix('quotations/{id}/finance')->group(function () {
        Route::get('/summary', [FinanceController::class, 'summary']);
        Route::post('/summary', [FinanceController::class, 'updateSummary']);
        Route::get('/', [FinanceController::class, 'list']);
        Route::post('/', [FinanceController::class, 'store']);
    });

    Route::prefix('quotations/{quotation}')->group(function () {
        // Scopes
        Route::get('progress/scopes',              [ProgressController::class,'indexScopes']);
        Route::post('progress/scopes',             [ProgressController::class,'storeScope']);
        Route::put('progress/scopes/{scope}',      [ProgressController::class,'updateScope']);
        Route::delete('progress/scopes/{scope}',   [ProgressController::class,'destroyScope']);

        // Tasks within a scope
        Route::get('progress/scopes/{scope}/tasks',                    [ProgressController::class,'indexTasks']);
        Route::post('progress/scopes/{scope}/tasks',                   [ProgressController::class,'storeTask']);
        Route::put('progress/scopes/{scope}/tasks/{task}',             [ProgressController::class,'updateTask']);
        Route::delete('progress/scopes/{scope}/tasks/{task}',          [ProgressController::class,'destroyTask']);
        Route::patch('progress/scopes/{scope}/tasks/{task}/status',    [ProgressController::class,'updateTaskStatus']);
    });

});


