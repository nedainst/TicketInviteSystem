<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScannerController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PublicSite\PublicController;
use Illuminate\Support\Facades\Route;

// Public & Guest Portal
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/events/{event:slug}', [PublicController::class, 'showEvent'])->name('events.show');
Route::post('/events/{event:slug}/register', [PublicController::class, 'register'])->name('events.register');
Route::get('/registration-status', [PublicController::class, 'registrationStatus'])->name('registration.status');
Route::get('/ticket/{code}', [PublicController::class, 'showTicket'])->name('ticket.show');
Route::post('/ticket/{code}/rsvp', [PublicController::class, 'updateRsvp'])->name('ticket.rsvp');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Admin & Operations Panel
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin,admin,operator'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Scanner (accessible by all staff roles including operator)
        Route::get('/scanner', [ScannerController::class, 'index'])->name('scanner');
        Route::post('/scanner/validate', [ScannerController::class, 'validateCode'])->name('scanner.validate');

        // Reports (accessible by all staff roles)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');

        // Events, Invitations, Registrations (super_admin & admin)
        Route::middleware('role:super_admin,admin')->group(function () {
            Route::get('/events', [EventController::class, 'index'])->name('events.index');
            Route::post('/events', [EventController::class, 'store'])->name('events.store');
            Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
            Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

            Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');
            Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
            Route::post('/invitations/{invitation}/send-email', [InvitationController::class, 'sendEmail'])->name('invitations.send-email');
            Route::post('/invitations/send-bulk-email', [InvitationController::class, 'sendBulkEmail'])->name('invitations.send-bulk-email');
            Route::post('/invitations/send-reminders', [InvitationController::class, 'sendReminders'])->name('invitations.send-reminders');
            Route::post('/invitations/test-email', [InvitationController::class, 'sendTestEmail'])->name('invitations.test-email');
            Route::post('/invitations/import', [InvitationController::class, 'importCsv'])->name('invitations.import');
            Route::get('/invitations/template', [InvitationController::class, 'downloadTemplate'])->name('invitations.template');
            Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

            Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
            Route::post('/registrations/{registration}/approve', [RegistrationController::class, 'approve'])->name('registrations.approve');
            Route::post('/registrations/{registration}/resend-email', [RegistrationController::class, 'resendEmail'])->name('registrations.resend-email');
            Route::post('/registrations/{registration}/reject', [RegistrationController::class, 'reject'])->name('registrations.reject');
            Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');
        });

        // Multi-admin management (super_admin only)
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        });
    });
