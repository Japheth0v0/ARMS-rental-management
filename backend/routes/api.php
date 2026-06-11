<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\UnitTypeController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WaterController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;

// ── Public ────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login']);

// ── Authenticated ─────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout',          [AuthController::class, 'logout']);
    Route::get('/me',               [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'updatePassword']);

    // Dashboard (role-aware)
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Super Admin
    Route::prefix('admin')->group(function () {
        Route::get('/stats',                         [SuperAdminController::class, 'stats']);
        Route::get('/landlords',                     [SuperAdminController::class, 'landlords']);
        Route::post('/landlords',                    [SuperAdminController::class, 'createLandlord']);
        Route::put('/landlords/{user}',              [SuperAdminController::class, 'updateLandlord']);
        Route::post('/landlords/{user}/deactivate',  [SuperAdminController::class, 'deactivateLandlord']);
    });

    // Apartments
    Route::get('/apartments',                                  [ApartmentController::class, 'index']);
    Route::post('/apartments',                                 [ApartmentController::class, 'store']);
    Route::get('/apartments/{apartment}',                      [ApartmentController::class, 'show']);
    Route::put('/apartments/{apartment}',                      [ApartmentController::class, 'update']);
    Route::post('/apartments/{apartment}/sell',                [ApartmentController::class, 'sell']);
    Route::delete('/apartments/{apartment}',                   [ApartmentController::class, 'destroy']);
    Route::post('/apartments/{apartment}/assign-caretaker',    [ApartmentController::class, 'assignCaretaker']);
    Route::post('/apartments/{apartment}/remove-caretaker',    [ApartmentController::class, 'removeCaretaker']);
    Route::get('/my-caretakers',                               [ApartmentController::class, 'myCaretakers']);

    // Unit Types
    Route::get('/unit-types',               [UnitTypeController::class, 'index']);
    Route::post('/unit-types',              [UnitTypeController::class, 'store']);
    Route::put('/unit-types/{unitType}',    [UnitTypeController::class, 'update']);
    Route::delete('/unit-types/{unitType}', [UnitTypeController::class, 'destroy']);

    // Units
    Route::get('/units',            [UnitController::class, 'index']);
    Route::post('/units',           [UnitController::class, 'store']);
    Route::put('/units/{unit}',     [UnitController::class, 'update']);
    Route::delete('/units/{unit}',  [UnitController::class, 'destroy']);

    // Tenants
    Route::get('/tenants',                       [TenantController::class, 'index']);
    Route::post('/tenants',                      [TenantController::class, 'store']);
    Route::get('/tenants/{tenant}',              [TenantController::class, 'show']);
    Route::put('/tenants/{tenant}',              [TenantController::class, 'update']);
    Route::post('/tenants/{tenant}/move-out',    [TenantController::class, 'moveOut']);
    Route::get('/tenants/{tenant}/balance',      [TenantController::class, 'balance']);

    // Payments
    Route::get('/payments',                       [PaymentController::class, 'index']);
    Route::post('/payments',                      [PaymentController::class, 'store']);
    Route::get('/payments/{payment}',             [PaymentController::class, 'show']);
    Route::get('/payments/{payment}/receipt',     [PaymentController::class, 'receiptData']);

    // Water
    Route::get('/water-readings',         [WaterController::class, 'index']);
    Route::post('/water-readings',        [WaterController::class, 'store']);

    // Inspections
    Route::get('/inspections',            [InspectionController::class, 'index']);
    Route::post('/inspections',           [InspectionController::class, 'store']);

    // Maintenance
    Route::get('/maintenance',                  [MaintenanceController::class, 'index']);
    Route::post('/maintenance',                 [MaintenanceController::class, 'store']);
    Route::put('/maintenance/{maintenance}',    [MaintenanceController::class, 'update']);
    Route::delete('/maintenance/{maintenance}', [MaintenanceController::class, 'destroy']);

    // Notifications
    Route::get('/notifications',                          [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read',     [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read',           [NotificationController::class, 'markAllRead']);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/rent-collection',   [ReportController::class, 'rentCollection']);
        Route::get('/defaulters',        [ReportController::class, 'defaulters']);
        Route::get('/occupancy',         [ReportController::class, 'occupancy']);
        Route::get('/financial-summary', [ReportController::class, 'financialSummary']);
        Route::get('/water',             [ReportController::class, 'waterReport']);
    });

    // Users / Caretakers
    Route::get('/users',            [UserController::class, 'index']);
    Route::post('/users',           [UserController::class, 'store']);
    Route::put('/users/{user}',     [UserController::class, 'update']);
    Route::delete('/users/{user}',  [UserController::class, 'destroy']);
});
