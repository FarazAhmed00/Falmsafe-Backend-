<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ClinicalRecordController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CallController;
use Illuminate\Support\Facades\Broadcast;

// PUBLIC ROUTES
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/doctors', [UserController::class, 'getAllDoctors']);
Route::get('/doctors/{id}', [UserController::class, 'getDoctor']);
Route::get('/doctors/{id}/reviews', [ReviewController::class, 'getDoctorReviews']);

// PROTECTED ROUTES
Route::middleware('auth:sanctum')->group(function () {

    Route::middleware('auth:sanctum')->post('/broadcasting/auth', function (Request $request) {
        return Broadcast::auth($request);
    });

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/profile', [ProfileController::class, 'getProfile']);
    Route::put('/profile/update-profile', [ProfileController::class, 'updateProfile']);

    Route::get('/patients', [UserController::class, 'getAllPatients']);
    Route::get('/patients/{id}', [UserController::class, 'getPatient']);

    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::get('/appointments/all', [AppointmentController::class, 'getBothAppointments']);
    Route::get('/appointments/{id}', [AppointmentController::class, 'show']);
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::put('/appointments/{id}', [AppointmentController::class, 'update']);
    Route::delete('/appointments/{id}', [AppointmentController::class, 'destroy']);

    Route::post('/appointments/{appointment}/review', [ReviewController::class, 'store']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    Route::prefix('clinical-records')->group(function () {
        Route::get('/', [ClinicalRecordController::class, 'index']);
        Route::get('/{appointment_id}', [ClinicalRecordController::class, 'show']);
        Route::post('/{appointment_id}/upload-files', [ClinicalRecordController::class, 'uploadFiles']);
        Route::get('/{recordId}/download/{fileIndex}', [ClinicalRecordController::class, 'downloadFile']);
    });

    // Chat Routes
    Route::prefix('messages')->group(function () {
        Route::get('/{appointment_id}', [ChatController::class, 'fetchMessages']);
        Route::post('/', [ChatController::class, 'sendMessage']);
        Route::post('/{appointment_id}/mark-read', [ChatController::class, 'markAsRead']);

        Route::get('/chats/active', [ChatController::class, 'getActiveChats']);
        Route::get('/unread/count', [ChatController::class, 'getUnreadCount']);
        Route::get('/{appointment_id}/unread/count', [ChatController::class, 'getAppointmentUnreadCount']);
        Route::delete('/{message_id}', [ChatController::class, 'deleteMessage']);
    });

    Route::prefix('calls')->group(function () {
        Route::post('/initiate', [CallController::class, 'initiateCall']);
        Route::post('/token', [CallController::class, 'generateToken']);
        Route::put('/{call_id}/status', [CallController::class, 'updateStatus']);
        Route::get('/history/{appointment_id}', [CallController::class, 'getCallHistory']);
    });


});
