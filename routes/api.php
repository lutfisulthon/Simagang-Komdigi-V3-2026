<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use App\Support\Realtime;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HolidayController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\LogbookController;
use App\Http\Controllers\Api\MicroSkillController;
use App\Http\Controllers\Api\SharingSessionController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\PublicChatController;
use App\Http\Controllers\Workspace\NotificationController;
use App\Http\Controllers\Api\Mentor\AttendanceController as MentorAttendanceController;
use App\Http\Controllers\Api\Mentor\CertificateController as MentorCertificateController;
use App\Http\Controllers\Api\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\Api\Mentor\InternController as MentorInternController;
use App\Http\Controllers\Api\Mentor\LogbookController as MentorLogbookController;
use App\Http\Controllers\Api\Mentor\MicroSkillController as MentorMicroSkillController;
use App\Http\Controllers\Api\Mentor\ReportController as MentorReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Endpoint untuk aplikasi mobile SIMAGANG (Flutter), dipanggil dengan
| header Authorization: Bearer <token Sanctum> dari /api/login.
| Aplikasi melayani dua peran: peserta magang (intern) dan mentor.
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ── Autentikasi ──────────────────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    // Profil: dipakai intern maupun mentor (isi respons menyesuaikan peran).
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile/fcm-token', [AuthController::class, 'updateFcmToken']);
    Route::post('/profile/update', [AuthController::class, 'updateProfile']);
    Route::post('/profile/update-photo', [AuthController::class, 'updatePhoto']);

    // Sharing session: jadwal untuk semua peserta.
    Route::get('/sharing-sessions', [SharingSessionController::class, 'index']);
    Route::get('/sharing-sessions/{id}', [SharingSessionController::class, 'show']);
    Route::post('/sharing-sessions/{id}/update-materi', [SharingSessionController::class, 'updateMateri']);

    // Cek hari libur (akhir pekan / libur resmi / libur kantor). ?date=YYYY-MM-DD, default hari ini (WITA).
    Route::get('/holiday/check', [HolidayController::class, 'check']);

    // Chatbot asisten SIMAGANG (RAG), controller sama dengan web. Body: { message }.
    Route::post('/chatbot', [ChatbotController::class, 'ask'])->middleware('throttle:15,1');

    // Notifikasi in-app: intern dan mentor. Controller sama dengan lonceng web, selalu dibalas JSON.
    Route::middleware('force-json')->prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/preferences', [NotificationController::class, 'preferences']);
        Route::put('/preferences', [NotificationController::class, 'savePreferences']);
        Route::post('/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/{id}/read', [NotificationController::class, 'markRead']);
    });

    // Realtime (Laravel Reverb, protokol Pusher). config: key/host/port/scheme atau null bila realtime mati.
    // broadcasting/auth: otorisasi channel privat (mis. private-public-chat) dengan token Sanctum, aturan di routes/channels.php.
    Route::get('/realtime/config', fn () => response()->json(['realtime' => Realtime::mobileConfig()]));
    Route::post('/broadcasting/auth', fn (Request $request) => Broadcast::auth($request));

    // Chat Publik: intern dan mentor. Memakai controller yang sama dengan web; kontrak JSON di docs/public-chat-backend.md.
    Route::middleware('public-chat')->prefix('public-chat/messages')->group(function () {
        Route::get('/', [PublicChatController::class, 'index']);
        Route::post('/', [PublicChatController::class, 'store'])->middleware('throttle:public-chat-messages');
        Route::post('/{id}/pin', [PublicChatController::class, 'pin'])->middleware('throttle:public-chat-messages');
        Route::delete('/{id}/pin', [PublicChatController::class, 'unpin']);
    });

    // Workspace (kelompok, tugas, channel): intern dan mentor, akses diatur Policy.
    // Daftar & detail kelompok versi JSON di sini; endpoint lain sama persis dengan web (routes/workspace-json.php).
    Route::prefix('workspace')->name('api.workspace.')->group(function () {
        Route::get('/', [WorkspaceController::class, 'index'])->name('index');
        Route::get('{workspace}', [WorkspaceController::class, 'show'])->whereNumber('workspace')->name('show');
        require __DIR__.'/workspace-json.php';
    });

    // ── Peserta magang ───────────────────────────────────────────────────
    Route::middleware('intern')->group(function () {
        // Attendance
        Route::get('/attendance/today', [AttendanceController::class, 'today']);
        Route::get('/attendance/history', [AttendanceController::class, 'history']);
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('/attendance/photo/{filename}', [AttendanceController::class, 'servePhoto']);
        Route::get('/attendance/document/{filename}', [AttendanceController::class, 'serveDocument'])->where('filename', '[^/]+');

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Logbooks
        Route::get('/logbooks/photo/{filename}', [LogbookController::class, 'servePhoto'])->where('filename', '[^/]+');
        Route::get('/logbooks', [LogbookController::class, 'index']);
        Route::get('/logbooks/tasks', [LogbookController::class, 'tasks']); // pilihan "Tugas terkait" dari Workspace
        Route::get('/logbooks/{id}', [LogbookController::class, 'show'])->whereNumber('id');
        Route::post('/logbooks', [LogbookController::class, 'store']);
        Route::put('/logbooks/{id}', [LogbookController::class, 'update']);
        Route::delete('/logbooks/{id}', [LogbookController::class, 'destroy']);

        // Micro Skills
        Route::get('/micro-skills', [MicroSkillController::class, 'index']);
        Route::get('/micro-skills/leaderboard', [MicroSkillController::class, 'leaderboard']);
        Route::post('/micro-skills', [MicroSkillController::class, 'store']);
        Route::post('/micro-skills/{id}', [MicroSkillController::class, 'update']); // POST karena multipart/form-data
        Route::delete('/micro-skills/{id}', [MicroSkillController::class, 'destroy']);
        Route::get('/micro-skills/photo/{filename}', [MicroSkillController::class, 'servePhoto']);

        // Laporan Akhir + Testimoni
        Route::get('/report', [ReportController::class, 'index']);
        Route::post('/report', [ReportController::class, 'store']);
        Route::post('/report/{id}', [ReportController::class, 'update'])->whereNumber('id'); // POST karena multipart/form-data
        Route::delete('/report/{id}/project-file', [ReportController::class, 'destroyProjectFile'])->whereNumber('id');
        Route::get('/report/{id}/download', [ReportController::class, 'download'])->whereNumber('id');
        Route::post('/report/{id}/testimonial', [ReportController::class, 'storeTestimonial'])->whereNumber('id');

        // Sertifikat
        Route::get('/certificate', [CertificateController::class, 'show']);
        Route::get('/certificate/{id}/download', [CertificateController::class, 'download'])->whereNumber('id');
    });

    // ── Mentor ───────────────────────────────────────────────────────────
    Route::middleware('mentor')->prefix('mentor')->group(function () {
        Route::get('/dashboard', [MentorDashboardController::class, 'index']);

        Route::get('/interns', [MentorInternController::class, 'index']);
        Route::get('/interns/search-suggest', [MentorInternController::class, 'searchSuggest']);
        Route::get('/interns/{id}', [MentorInternController::class, 'show'])->whereNumber('id');

        Route::get('/attendances', [MentorAttendanceController::class, 'index']);
        Route::get('/attendance/photo/{filename}', [MentorAttendanceController::class, 'servePhoto'])->where('filename', '[^/]+');

        Route::get('/logbooks', [MentorLogbookController::class, 'index']);
        Route::get('/logbooks/photo/{filename}', [MentorLogbookController::class, 'servePhoto'])->where('filename', '[^/]+');
        Route::get('/logbooks/{id}', [MentorLogbookController::class, 'show'])->whereNumber('id');
        Route::post('/logbooks/{id}/comment', [MentorLogbookController::class, 'comment'])->whereNumber('id');
        Route::post('/logbooks/{id}/approve', [MentorLogbookController::class, 'approve'])->whereNumber('id');

        Route::get('/micro-skills', [MentorMicroSkillController::class, 'index']);
        Route::get('/micro-skills/leaderboard', [MentorMicroSkillController::class, 'leaderboard']);
        Route::get('/micro-skills/photo/{filename}', [MentorMicroSkillController::class, 'servePhoto'])->where('filename', '[^/]+');
        Route::get('/micro-skills/{id}', [MentorMicroSkillController::class, 'show'])->whereNumber('id');

        Route::get('/reports', [MentorReportController::class, 'index']);
        Route::get('/reports/{id}', [MentorReportController::class, 'show'])->whereNumber('id');
        Route::post('/reports/{id}/grade', [MentorReportController::class, 'grade'])->whereNumber('id');
        Route::get('/reports/{id}/download', [MentorReportController::class, 'download'])->whereNumber('id');

        Route::get('/certificates', [MentorCertificateController::class, 'index']);
        Route::get('/certificates/form', [MentorCertificateController::class, 'form']);
        Route::post('/certificates', [MentorCertificateController::class, 'store']);
        Route::get('/certificates/{id}', [MentorCertificateController::class, 'show'])->whereNumber('id');
        Route::put('/certificates/{id}', [MentorCertificateController::class, 'update'])->whereNumber('id');
        Route::get('/certificates/{id}/download', [MentorCertificateController::class, 'download'])->whereNumber('id');
    });
});
