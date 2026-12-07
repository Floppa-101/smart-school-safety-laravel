<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\HardwareApiController;
use App\Http\Controllers\Api\IncidentApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\MapDataApiController;
use App\Http\Controllers\Api\SensorApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/login/role/{role}', [AuthController::class, 'quickLogin'])->name('login.role');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/sso/login', [AuthController::class, 'ssoRedirect'])->name('sso.login');
Route::get('/sso-callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/map', [MapController::class, 'index'])->name('map');

    Route::get('/confirm-location', [LocationController::class, 'showConfirm'])->name('confirm-location');
    Route::post('/confirm-location', [LocationController::class, 'confirm'])->name('confirm-location.post');

    Route::get('/status', [LocationController::class, 'showStatus'])->name('status');
    Route::post('/status', [LocationController::class, 'updateStatus'])->name('status.post');

    Route::get('/report-incident', [IncidentController::class, 'showReportForm'])->name('report-incident');
    Route::post('/report-incident', [IncidentController::class, 'storeReport'])->name('report-incident.post');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications', [NotificationController::class, 'markRead'])->name('notifications.post');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');

    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('/incidents', [IncidentController::class, 'manage'])->name('incidents.index');
        Route::post('/incidents', [IncidentController::class, 'adminStore'])->name('incidents.store');
        Route::post('/incidents/status', [IncidentController::class, 'updateStatus'])->name('incidents.status');

        Route::get('/buildings', [BuildingController::class, 'index'])->name('buildings.index');
        Route::post('/buildings/rooms', [BuildingController::class, 'upsertRoom'])->name('buildings.rooms');
        Route::post('/buildings/sensors', [BuildingController::class, 'updateSensorStatus'])->name('buildings.sensors');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/status', [UserController::class, 'toggleStatus'])->name('users.status');
    });
});

// JSON API Dataflow Endpoints
Route::prefix('api')->group(function () {
    Route::match(['get', 'post'], '/auth', [AuthApiController::class, 'handle'])->name('api.auth');
    Route::post('/auth/login', [AuthApiController::class, 'login'])->name('api.auth.login');
    Route::get('/auth/session', [AuthApiController::class, 'session'])->name('api.auth.session');
    Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('api.auth.logout');

    Route::get('/incidents', [IncidentApiController::class, 'index'])->name('api.incidents.index');
    Route::post('/incidents', [IncidentApiController::class, 'store'])->name('api.incidents.store');

    Route::get('/location', [LocationApiController::class, 'show'])->name('api.location.show');
    Route::post('/location', [LocationApiController::class, 'store'])->name('api.location.store');

    Route::get('/map-data', [MapDataApiController::class, 'index'])->name('api.map-data');
    Route::post('/sensor', [SensorApiController::class, 'handle'])->name('api.sensor');
    Route::get('/hardware/status', [HardwareApiController::class, 'status'])->name('api.hardware.status');
    Route::post('/hardware/trigger', [HardwareApiController::class, 'trigger'])->name('api.hardware.trigger');
    Route::post('/hardware/telemetry', [HardwareApiController::class, 'telemetry'])->name('api.hardware.telemetry');
    Route::post('/hardware/reset', [HardwareApiController::class, 'reset'])->name('api.hardware.reset');
});
