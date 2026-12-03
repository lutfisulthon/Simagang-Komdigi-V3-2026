<?php

use App\Http\Controllers\Workspace\AttachmentController;
use App\Http\Controllers\Workspace\ChannelController;
use App\Http\Controllers\Workspace\DashboardController;
use App\Http\Controllers\Workspace\GroupController;
use App\Http\Controllers\Workspace\InsightController;
use App\Http\Controllers\Workspace\LabelController;
use App\Http\Controllers\Workspace\MessageController;
use App\Http\Controllers\Workspace\NotificationController;
use App\Http\Controllers\Workspace\EpicController;
use App\Http\Controllers\Workspace\SprintController;
use App\Http\Controllers\Workspace\TaskCommentController;
use App\Http\Controllers\Workspace\TaskController;
use App\Http\Controllers\Workspace\WorkspacePageController;
use Illuminate\Support\Facades\Route;

/*
| Modul Workspace. Satu prefix bersama untuk admin, mentor, dan intern;
| pembatasan akses lewat Policy, bukan prefix route per role.
*/
Route::middleware('auth')->prefix('workspace')->name('workspace.')->group(function () {
    // Halaman: daftar kelompok dan detail kelompok
    Route::get('/', [WorkspacePageController::class, 'index'])->name('index');
    Route::get('{workspace}', [WorkspacePageController::class, 'show'])->whereNumber('workspace')->name('show');

    // Endpoint JSON (tugas, channel, pesan, lampiran, dst.), dipakai juga oleh API mobile.
    require __DIR__.'/workspace-json.php';
});

// Lonceng notifikasi in-app (semua role yang login)
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('settings', [NotificationController::class, 'settings'])->name('settings');
    Route::get('preferences', [NotificationController::class, 'preferences'])->name('preferences');
    Route::put('preferences', [NotificationController::class, 'savePreferences'])->name('preferences.save');
    Route::post('read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    Route::post('{id}/read', [NotificationController::class, 'markRead'])->name('read');
});
