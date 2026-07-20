<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VulnerabilityController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NvdController;
use App\Http\Controllers\VirusTotalController;
use App\Http\Controllers\EvidenceFileController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\LogViewerController;

// Public
Route::get('/', function () {
    return view('welcome');
});

// Language Switch
Route::get('/lang/{locale}', function (string $locale) {
    // Only allow languages we actually support
    if (in_array($locale, ['en', 'pt_BR'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
})->name('lang.switch');

// Requires login
Route::middleware(['auth', 'verified'])->group(function () {


    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile management (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Analyst and Admin can access vulnerabilities (we'll build this next)
    Route::middleware(['role:admin|analyst'])->group(function () {
	    Route::resource('vulnerabilities', VulnerabilityController::class);
        Route::get('/nvd/lookup', [NvdController::class, 'lookup'])->name('nvd.lookup');
	    Route::get('/vulnerabilities/{vulnerability}/scan', [VirusTotalController::class, 'scan'])->name('vulnerabilities.scan');
	    Route::post('vulnerabilities/{vulnerability}/evidence', [EvidenceFileController::class, 'store'])->name('evidence.store');
	    Route::delete('evidence/{evidenceFile}', [EvidenceFileController::class, 'destroy'])->name('evidence.destroy');
    });

    // Evidence download — admin, analyst and viewer; per-record access is
    // still enforced by the policy check inside the controller.
    Route::middleware(['role:admin|analyst|viewer'])->group(function () {
        Route::get('evidence/{evidenceFile}/download', [EvidenceFileController::class, 'download'])->name('evidence.download');
    });

    // Admin only
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('users', UserController::class);

        // Audit log — read-only, append-only. Index route only.
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');

        // Application log tail — read-only, admin-only. No file param → no traversal.
        Route::get('/logs', [LogViewerController::class, 'index'])->name('logs.index');
    });

});

require __DIR__.'/auth.php';
