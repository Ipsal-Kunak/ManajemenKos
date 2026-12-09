<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\OccupancyController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/rooms/available', [BookingController::class, 'publicRooms']);
Route::post('/rooms/{room}/bookings', [BookingController::class, 'store']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/announcements', [AnnouncementController::class, 'index']);

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('rooms', RoomController::class)->except(['index', 'show']);
        Route::get('rooms', [RoomController::class, 'index']);
        Route::get('rooms/{room}', [RoomController::class, 'show']);
        Route::apiResource('tenants', TenantController::class);
        Route::apiResource('announcements', AnnouncementController::class)->except(['index']);
        Route::get('occupancies', [OccupancyController::class, 'index']);
        Route::post('occupancies/check-in', [OccupancyController::class, 'checkIn']);
        Route::patch('occupancies/{occupancy}/check-out', [OccupancyController::class, 'checkOut']);
        Route::get('invoices', [InvoiceController::class, 'index']);
        Route::post('invoices/generate', [InvoiceController::class, 'generate']);
        Route::get('payments', [PaymentController::class, 'index']);
        Route::patch('payments/{payment}/review', [PaymentController::class, 'review']);
        Route::get('complaints', [ComplaintController::class, 'index']);
        Route::patch('complaints/{complaint}', [ComplaintController::class, 'update']);
        Route::get('bookings', [BookingController::class, 'index']);
        Route::patch('bookings/{booking}/review', [BookingController::class, 'review']);
        Route::get('dashboard', [DashboardController::class, 'admin']);
        Route::get('reports/summary', [ReportController::class, 'summary']);
    });

    Route::middleware('role:tenant')->group(function () {
        Route::get('my/invoices', [InvoiceController::class, 'mine']);
        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store']);
        Route::get('my/complaints', [ComplaintController::class, 'mine']);
        Route::post('complaints', [ComplaintController::class, 'store']);
        Route::get('my/dashboard', [DashboardController::class, 'tenant']);
        Route::patch('my/profile', [TenantController::class, 'updateMyProfile']);
    });
});
