<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChalaniController;
use App\Http\Controllers\ChalaniEditController;
use App\Http\Controllers\ChalaniReportController;
use App\Http\Controllers\DartaController;
use App\Http\Controllers\DartaReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebugController;
use App\Http\Controllers\FiscalYearController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubjectSuggestController;
use Illuminate\Support\Facades\Route;

// ── Auth (index.php / ChangePassword.php / logout.php) ─────────────────────
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change.show');
Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change.submit');

// auth.session: a password change logs out the user's other sessions on their next request.
Route::middleware(['auth', 'auth.session'])->group(function () {

    // ── Dashboard ────────────────────────────────────────────────────────
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── My Profile ───────────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/change-password', [ProfileController::class, 'showChangePassword'])->name('profile.password');
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])
        ->middleware('throttle:5,1')   // at most 5 attempts per minute
        ->name('profile.password.update');

    // ── Darta module ─────────────────────────────────────────────────────
    Route::get('/darta', [DartaController::class, 'index'])->name('darta.index');
    Route::get('/darta/create', [DartaController::class, 'create'])->name('darta.create');
    Route::post('/darta', [DartaController::class, 'store'])->name('darta.store');
    Route::get('/darta/{id}/edit', [DartaController::class, 'edit'])->name('darta.edit');
    Route::post('/darta/{id}/edit', [DartaController::class, 'update'])->name('darta.update');
    Route::get('/darta/{id}/print', [DartaController::class, 'print'])->name('darta.print');
    Route::get('/darta-report', [DartaReportController::class, 'index'])->name('darta.report');
    Route::get('/subject-suggest', [SubjectSuggestController::class, 'index'])->name('subject.suggest');

    // ── Chalani module ───────────────────────────────────────────────────
    Route::get('/chalani', [ChalaniController::class, 'index'])->name('chalani.index');
    Route::post('/chalani/{id}/approve', [ChalaniController::class, 'approve'])->name('chalani.approve');
    Route::get('/chalani-report', [ChalaniReportController::class, 'index'])->name('chalani.report');

    // ── Edit Chalani (Super Admin only) ──────────────────────────────────
    Route::middleware('superadmin')->group(function () {
        Route::get('/chalani-edit', [ChalaniEditController::class, 'index'])->name('chalani-edit.index');
        Route::get('/chalani-edit/{fy}/{number}', [ChalaniEditController::class, 'edit'])
            ->whereNumber(['fy', 'number'])->name('chalani-edit.edit');
        Route::post('/chalani-edit/{fy}/{number}', [ChalaniEditController::class, 'update'])
            ->whereNumber(['fy', 'number'])->name('chalani-edit.update');
    });

    // ── Office master ────────────────────────────────────────────────────
    Route::get('/offices', [OfficeController::class, 'index'])->name('offices.index');
    Route::get('/offices/create', [OfficeController::class, 'create'])->name('offices.create');
    Route::post('/offices', [OfficeController::class, 'store'])->name('offices.store');
    Route::get('/offices/{id}/edit', [OfficeController::class, 'edit'])->name('offices.edit');
    Route::post('/offices/{id}/edit', [OfficeController::class, 'update'])->name('offices.update');
    Route::post('/offices/{id}/delete', [OfficeController::class, 'destroy'])->name('offices.destroy');
    Route::post('/offices/ajax-add', [OfficeController::class, 'ajaxAdd'])->name('offices.ajax-add');

    // ── Fiscal Year master ───────────────────────────────────────────────
    Route::get('/fiscal-years', [FiscalYearController::class, 'index'])->name('fiscal-years.index');
    Route::get('/fiscal-years/create', [FiscalYearController::class, 'create'])->name('fiscal-years.create');
    Route::post('/fiscal-years', [FiscalYearController::class, 'store'])->name('fiscal-years.store');
    Route::post('/fiscal-years/validate', [FiscalYearController::class, 'validateAjax'])->name('fiscal-years.validate');
    Route::get('/fiscal-years/{id}/edit', [FiscalYearController::class, 'edit'])->name('fiscal-years.edit');
    Route::post('/fiscal-years/{id}/edit', [FiscalYearController::class, 'update'])->name('fiscal-years.update');

    // ── Dev/debug utility (was unauthenticated in the legacy app — now gated) ──
    Route::get('/debug-columns', [DebugController::class, 'columns'])->name('debug.columns');
});
