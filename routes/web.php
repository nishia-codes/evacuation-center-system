<?php

use Illuminate\Support\Facades\Route;

// ADMIN CONTROLLERS
use App\Http\Controllers\Admin\EvacuationCenterController;
use App\Http\Controllers\Admin\EvacuationRecordController;
use App\Http\Controllers\admin\HouseholdController as AdminHouseholdController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\BhwController;
use App\Http\Controllers\Admin\DisasterEventController;
use App\Http\Controllers\Admin\EventRecordController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;

// AUTH CONTROLLERS
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterBarangayAdminController;

// SUPER ADMIN CONTROLLERS
use App\Http\Controllers\SuperAdmin\SuperAdminController;
use App\Http\Controllers\SuperAdmin\BarangayController;
use App\Http\Controllers\SuperAdmin\AdminVerificationController;

// USER CONTROLLERS
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\HouseholdController as UserHouseholdController;
use App\Http\Controllers\User\EvacueeMonitoringController;

Route::get('/', [LoginController::class, 'showLogin'])->name('login');
Route::get('/login', [LoginController::class, 'showLogin'])->name('login.form');

Route::middleware('guest')->group(function () {
    Route::post('/login', [LoginController::class, 'redirectByRole'])->name('login.redirect');
    Route::get('/register/barangay-admin', [RegisterBarangayAdminController::class, 'create'])->name('register.barangay-admin');
    Route::post('/register/barangay-admin', [RegisterBarangayAdminController::class, 'store'])->name('register.barangay-admin.store');
    Route::get('/register/barangay-admin/submitted', function () {
        abort_unless(session('application_submitted') === true, 404);
        return view('auth.registration-submitted');
    })->name('register.barangay-admin.submitted');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('superadmin')
    ->name('superadmin.')
    ->middleware(['auth', 'role:superadmin'])
    ->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/register-barangay', [BarangayController::class, 'create'])->name('register-barangay');
        Route::post('/register-barangay', [BarangayController::class, 'store'])->name('register-barangay.store');
        Route::get('/barangay-management', [SuperAdminController::class, 'barangayManagement'])->name('barangay-management');
        Route::put('/barangay-management/{id}', [SuperAdminController::class, 'updateBarangay'])->whereNumber('id')->name('barangay-management.update');
        Route::delete('/barangay-management/{id}', [SuperAdminController::class, 'destroyBarangay'])->whereNumber('id')->name('barangay-management.destroy');
        Route::get('/admin-verification-approval', [AdminVerificationController::class, 'index'])->name('admin-verification');
        Route::get('/admin-verification/{id}/document/{type}', [AdminVerificationController::class, 'document'])->whereNumber('id')->name('admin-verification.document');
        Route::get('/admin-verification/{id}/documents/{type}', [AdminVerificationController::class, 'document'])->whereNumber('id')->name('admin-verification.documents');
        Route::post('/admin-verification/{id}/approve', [AdminVerificationController::class, 'approve'])->whereNumber('id')->name('admin-verification.approve');
        Route::post('/admin-verification/{id}/reject', [AdminVerificationController::class, 'reject'])->whereNumber('id')->name('admin-verification.reject');
        Route::get('/secretary-accounts', [SuperAdminController::class, 'secretaryAccounts'])->name('secretary-accounts');
        Route::put('/secretary-accounts/{id}', [SuperAdminController::class, 'updateSecretaryAccount'])->whereNumber('id')->name('secretary-accounts.update');
        Route::patch('/secretary-accounts/{id}/toggle-status', [SuperAdminController::class, 'toggleSecretaryAccountStatus'])->whereNumber('id')->name('secretary-accounts.toggle-status');
        Route::delete('/secretary-accounts/{id}', [SuperAdminController::class, 'destroySecretaryAccount'])->whereNumber('id')->name('secretary-accounts.destroy');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/user-management', [BhwController::class, 'index'])->name('user-management');
        Route::get('/user-management/create', [BhwController::class, 'create'])->name('create-bhw');
        Route::post('/user-management/create', [BhwController::class, 'store'])->name('create-bhw.store');
        Route::get('/user-management/{bhw}/edit', [BhwController::class, 'edit'])->whereNumber('bhw')->name('bhw.edit');
        Route::put('/user-management/{bhw}', [BhwController::class, 'update'])->whereNumber('bhw')->name('bhw.update');
        Route::put('/user-management/{bhw}/reset-password', [BhwController::class, 'resetPassword'])->whereNumber('bhw')->name('bhw.reset-password');
        Route::patch('/user-management/{bhw}/disable', [BhwController::class, 'disable'])->whereNumber('bhw')->name('bhw.disable');
        Route::patch('/user-management/{bhw}/enable', [BhwController::class, 'enable'])->whereNumber('bhw')->name('bhw.enable');
        Route::get('/user-management/{bhw}/activity', [BhwController::class, 'activity'])->whereNumber('bhw')->name('bhw.activity');
        Route::delete('/user-management/{bhw}', [BhwController::class, 'destroy'])->whereNumber('bhw')->name('bhw.destroy');

        Route::get('/disaster-management', [DisasterEventController::class, 'index'])->name('disaster-management');
        Route::get('/disaster-management/create', [DisasterEventController::class, 'create'])->name('disaster-management.create');
        Route::post('/disaster-management', [DisasterEventController::class, 'store'])->name('disaster-management.store');
        Route::get('/disaster-management/events/{id}', [DisasterEventController::class, 'show'])->whereNumber('id')->name('disaster-management.events.show');
        Route::get('/disaster-management/events/{id}/edit', [DisasterEventController::class, 'edit'])->whereNumber('id')->name('disaster-management.events.edit');
        Route::put('/disaster-management/events/{id}', [DisasterEventController::class, 'update'])->whereNumber('id')->name('disaster-management.events.update');
        Route::patch('/disaster-management/events/{id}/status', [DisasterEventController::class, 'updateStatus'])->whereNumber('id')->name('disaster-management.events.status');
        Route::delete('/disaster-management/events/{id}', [DisasterEventController::class, 'destroy'])->whereNumber('id')->name('disaster-management.events.destroy');

        Route::prefix('disaster-management/events/{eventId}')
            ->name('disaster-management.events.')
            ->controller(EventRecordController::class)
            ->group(function () {
                Route::post('/areas', 'storeArea')->whereNumber(['eventId'])->name('areas.store');
                Route::put('/areas/{areaId}', 'updateArea')->whereNumber(['eventId', 'areaId'])->name('areas.update');
                Route::delete('/areas/{areaId}', 'destroyArea')->whereNumber(['eventId', 'areaId'])->name('areas.destroy');

                Route::post('/instructions', 'storeInstruction')->whereNumber(['eventId'])->name('instructions.store');
                Route::put('/instructions/{instructionId}', 'updateInstruction')->whereNumber(['eventId', 'instructionId'])->name('instructions.update');
                Route::delete('/instructions/{instructionId}', 'destroyInstruction')->whereNumber(['eventId', 'instructionId'])->name('instructions.destroy');

                Route::post('/announcements', 'storeAnnouncement')->whereNumber(['eventId'])->name('announcements.store');
                Route::put('/announcements/{announcementId}', 'updateAnnouncement')->whereNumber(['eventId', 'announcementId'])->name('announcements.update');
                Route::delete('/announcements/{announcementId}', 'destroyAnnouncement')->whereNumber(['eventId', 'announcementId'])->name('announcements.destroy');
            });

        Route::prefix('evacuation-centers')
            ->name('evacuation-centers.')
            ->controller(EvacuationCenterController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::patch('/{id}/status', 'updateStatus')->whereNumber('id')->name('status');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });

        Route::prefix('evacuation-records')
            ->name('evacuation-records.')
            ->group(function () {
                Route::get('/', [EvacuationRecordController::class, 'index'])->name('index');
                Route::post('/', [EvacuationRecordController::class, 'store'])->name('store');
                Route::get('/{id}', [EvacuationRecordController::class, 'show'])->whereNumber('id')->name('show');
                Route::put('/{id}', [EvacuationRecordController::class, 'update'])->whereNumber('id')->name('update');
                Route::delete('/{id}', [EvacuationRecordController::class, 'destroy'])->whereNumber('id')->name('destroy');
            });

        // HOUSEHOLD RECORDS (ADMIN)
        Route::prefix('household-records')
            ->name('household.')
            ->group(function () {
                Route::get('/', [AdminHouseholdController::class, 'index'])->name('index');
                Route::get('/review-queue', [AdminHouseholdController::class, 'reviewQueue'])->name('review-queue');
                Route::get('/{household}/review', [AdminHouseholdController::class, 'review'])->whereNumber('household')->name('review');
                Route::post('/{household}/approve', [AdminHouseholdController::class, 'approve'])->whereNumber('household')->name('approve');
                Route::post('/{household}/return', [AdminHouseholdController::class, 'returnToBhw'])->whereNumber('household')->name('return');
                Route::get('/{household}', [AdminHouseholdController::class, 'show'])->whereNumber('household')->name('show');
                Route::get('/{household}/edit', [AdminHouseholdController::class, 'edit'])->whereNumber('household')->name('edit');
                Route::put('/{household}', [AdminHouseholdController::class, 'update'])->whereNumber('household')->name('update');
                Route::patch('/{household}/archive', [AdminHouseholdController::class, 'archive'])->whereNumber('household')->name('archive');
                Route::delete('/{household}', [AdminHouseholdController::class, 'destroy'])->whereNumber('household')->name('destroy');
            });

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::prefix('settings')
            ->name('settings')
            ->controller(SettingsController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::put('/account', 'updateAccount')->name('.account.update');
                Route::put('/system', 'updateSystem')->name('.system.update');
                Route::post('/system/backup', 'triggerBackup')->name('.system.backup');
                Route::put('/barangay', 'updateBarangay')->name('.barangay.update');
                Route::put('/puroks', 'updatePuroks')->name('.puroks.update');
            });
    });

Route::prefix('user')
    ->name('user.')
    ->middleware(['auth', 'role:user'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // HOUSEHOLD REGISTRATION & MASTERLIST (BHW / USER)
        Route::prefix('household')
            ->name('household.')
            ->group(function () {
                Route::get('/', [UserHouseholdController::class, 'index'])->name('index');
                Route::get('/register', [UserHouseholdController::class, 'create'])->name('create');
                Route::post('/', [UserHouseholdController::class, 'store'])->name('store');
                Route::get('/{household}', [UserHouseholdController::class, 'show'])->whereNumber('household')->name('show');
                Route::get('/{household}/edit', [UserHouseholdController::class, 'edit'])->whereNumber('household')->name('edit');
                Route::put('/{household}', [UserHouseholdController::class, 'update'])->whereNumber('household')->name('update');
                Route::delete('/{household}', [UserHouseholdController::class, 'destroy'])->whereNumber('household')->name('destroy');
            });

        Route::prefix('evacuation-records')
            ->name('evacuee.')
            ->group(function () {
                Route::get('/', [EvacueeMonitoringController::class, 'index'])->name('monitoring');
                Route::post('/', [EvacueeMonitoringController::class, 'store'])->name('records.store');
                Route::get('/{id}', [EvacueeMonitoringController::class, 'show'])->whereNumber('id')->name('records.show');
                Route::put('/{id}', [EvacueeMonitoringController::class, 'update'])->whereNumber('id')->name('records.update');
                Route::put('/{id}/movement', [EvacueeMonitoringController::class, 'updateMovement'])->whereNumber('id')->name('records.movement.update');
                Route::delete('/{id}', [EvacueeMonitoringController::class, 'destroy'])->whereNumber('id')->name('records.destroy');
            });
    });
