<?php

use App\Http\Controllers\AcademicRankController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AwardPersonnelSearchController;
use App\Http\Controllers\ClassGroupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoricalEntryWindowController;
use App\Http\Controllers\OrganizationalUnitController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\SchoolAwardController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\StudentAwardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentImportHistoryController;
use App\Http\Controllers\StudentPromotionController;
use App\Http\Controllers\StudentReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('public.dashboard');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:dashboard.view'])
    ->name('dashboard');

Route::middleware('auth')->prefix('students')->name('students.')->group(function () {
    Route::get('/', [StudentController::class, 'index'])->middleware('can:students.view')->name('index');
    Route::get('/export', [StudentController::class, 'export'])->middleware('can:students.export')->name('export');
    Route::get('/reports/summary.xlsx', [StudentReportController::class, 'export'])->middleware('can:reports.export')->name('reports.summary.export');
    Route::get('/create', [StudentController::class, 'create'])->middleware('can:students.manage')->name('create');
    Route::post('/', [StudentController::class, 'store'])->middleware('can:students.manage')->name('store');

    Route::prefix('import')->name('import.')->middleware('can:students.import')->group(function () {
        Route::get('/', [StudentImportController::class, 'create'])->name('create');
        Route::post('/', [StudentImportController::class, 'store'])->name('store');
        Route::get('/template/{format}', [StudentImportController::class, 'template'])->name('template');
        Route::get('/{importBatch}/preview', [StudentImportController::class, 'preview'])->name('preview');
        Route::post('/{importBatch}/confirm', [StudentImportController::class, 'confirm'])->name('confirm');
        Route::delete('/{importBatch}', [StudentImportController::class, 'cancel'])->name('cancel');
    });

    Route::prefix('import-history')->name('import-history.')->middleware('can:students.import')->group(function () {
        Route::get('/', [StudentImportHistoryController::class, 'index'])->name('index');
        Route::get('/{importBatch}', [StudentImportHistoryController::class, 'show'])->name('show');
    });

    Route::prefix('class-groups')->name('class-groups.')->middleware('can:students.manage')->group(function () {
        Route::get('/', [ClassGroupController::class, 'index'])->name('index');
        Route::post('/', [ClassGroupController::class, 'store'])->name('store');
    });

    Route::prefix('promotions')->name('promotions.')->middleware('can:students.promote')->group(function () {
        Route::get('/', [StudentPromotionController::class, 'create'])->name('create');
        Route::post('/workbook', [StudentPromotionController::class, 'workbook'])->name('workbook');
    });

    Route::get('/{student}', [StudentController::class, 'show'])->middleware('can:students.view')->name('show');
    Route::get('/{student}/edit', [StudentController::class, 'edit'])->middleware('can:students.manage')->name('edit');
    Route::put('/{student}', [StudentController::class, 'update'])->middleware('can:students.manage')->name('update');
    Route::patch('/{student}/status', [StudentController::class, 'toggleStatus'])->middleware('can:students.manage')->name('toggle-status');
    Route::post('/{student}/enrollments', [StudentEnrollmentController::class, 'store'])->middleware('can:students.manage')->name('enrollments.store');
});

Route::middleware('auth')->prefix('awards')->name('awards.')->group(function () {
    Route::get('/personnel-search', [AwardPersonnelSearchController::class, 'search'])->name('personnel.search');

    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [StudentAwardController::class, 'index'])->middleware('can:awards.students.view')->name('index');
        Route::get('/search-students', [StudentAwardController::class, 'searchStudents'])->middleware('can:awards.students.manage-own')->name('search-students');
        Route::get('/create', [StudentAwardController::class, 'create'])->middleware('can:awards.students.manage-own')->name('create');
        Route::post('/', [StudentAwardController::class, 'store'])->middleware('can:awards.students.manage-own')->name('store');
        Route::get('/{award}', [StudentAwardController::class, 'show'])->middleware('can:awards.students.view')->name('show');
        Route::get('/{award}/edit', [StudentAwardController::class, 'edit'])->middleware('can:awards.students.manage-own')->name('edit');
        Route::put('/{award}', [StudentAwardController::class, 'update'])->middleware('can:awards.students.manage-own')->name('update');
        Route::delete('/{award}', [StudentAwardController::class, 'destroy'])->middleware('can:awards.students.manage-own')->name('destroy');
        Route::post('/{award}/attachments', [StudentAwardController::class, 'storeAttachment'])->middleware('can:awards.students.manage-own')->name('attachments.store');
        Route::delete('/{award}/attachments/{attachment}', [StudentAwardController::class, 'destroyAttachment'])->middleware('can:awards.students.manage-own')->name('attachments.destroy');
        Route::get('/{award}/attachments/{attachment}/download', [StudentAwardController::class, 'downloadAttachment'])->middleware('can:awards.students.view')->name('attachments.download');
    });

    Route::prefix('school')->name('school.')->group(function () {
        Route::get('/', [SchoolAwardController::class, 'index'])->middleware('can:awards.school.view')->name('index');
        Route::get('/create', [SchoolAwardController::class, 'create'])->middleware('can:awards.school.manage-all')->name('create');
        Route::post('/', [SchoolAwardController::class, 'store'])->middleware('can:awards.school.manage-all')->name('store');
        Route::get('/{award}', [SchoolAwardController::class, 'show'])->middleware('can:awards.school.view')->name('show');
        Route::get('/{award}/edit', [SchoolAwardController::class, 'edit'])->middleware('can:awards.school.manage-all')->name('edit');
        Route::put('/{award}', [SchoolAwardController::class, 'update'])->middleware('can:awards.school.manage-all')->name('update');
        Route::delete('/{award}', [SchoolAwardController::class, 'destroy'])->middleware('can:awards.school.manage-all')->name('destroy');
        Route::post('/{award}/attachments', [SchoolAwardController::class, 'storeAttachment'])->middleware('can:awards.school.manage-all')->name('attachments.store');
        Route::delete('/{award}/attachments/{attachment}', [SchoolAwardController::class, 'destroyAttachment'])->middleware('can:awards.school.manage-all')->name('attachments.destroy');
        Route::get('/{award}/attachments/{attachment}/download', [SchoolAwardController::class, 'downloadAttachment'])->middleware('can:awards.school.view')->name('attachments.download');
    });
});

Route::get('/settings/schools/{school}/logo', [SchoolController::class, 'logo'])
    ->name('settings.schools.logo');

Route::middleware('auth')->prefix('settings/schools')->name('settings.schools.')->group(function () {
    Route::get('/', [SchoolController::class, 'index'])->middleware('can:schools.view')->name('index');
    Route::get('/create', [SchoolController::class, 'create'])->middleware('can:schools.manage')->name('create');
    Route::post('/', [SchoolController::class, 'store'])->middleware('can:schools.manage')->name('store');
    Route::get('/{school}', [SchoolController::class, 'show'])->middleware('can:schools.view')->name('show');
    Route::get('/{school}/edit', [SchoolController::class, 'edit'])->middleware('can:schools.manage')->name('edit');
    Route::put('/{school}', [SchoolController::class, 'update'])->middleware('can:schools.manage')->name('update');
    Route::delete('/{school}', [SchoolController::class, 'destroy'])->middleware('can:schools.manage')->name('destroy');
    Route::delete('/{school}/logo', [SchoolController::class, 'deleteLogo'])->middleware('can:schools.manage')->name('logo.delete');
    Route::post('/{school}/set-default', [SchoolController::class, 'setDefault'])->middleware('can:schools.manage')->name('set-default');
    Route::patch('/{school}/toggle-active', [SchoolController::class, 'toggleActive'])->middleware('can:schools.manage')->name('toggle-active');
});

Route::middleware(['auth', 'can:organizational-units.manage'])
    ->prefix('settings/organizational-units')
    ->name('settings.organizational-units.')
    ->group(function () {
        Route::get('/', [OrganizationalUnitController::class, 'index'])->name('index');
        Route::get('/create', [OrganizationalUnitController::class, 'create'])->name('create');
        Route::post('/', [OrganizationalUnitController::class, 'store'])->name('store');

        Route::prefix('import')->name('import.')->group(function () {
            Route::get('/', [OrganizationalUnitController::class, 'importCreate'])->name('create');
            Route::get('/template', [OrganizationalUnitController::class, 'importTemplate'])->name('template');
            Route::post('/preview', [OrganizationalUnitController::class, 'importUpload'])->name('upload');
            Route::get('/preview/{token}', [OrganizationalUnitController::class, 'importPreview'])
                ->where('token', '[A-Za-z0-9]{40}')
                ->name('preview');
            Route::post('/preview/{token}/confirm', [OrganizationalUnitController::class, 'importConfirm'])
                ->where('token', '[A-Za-z0-9]{40}')
                ->name('confirm');
            Route::delete('/preview/{token}', [OrganizationalUnitController::class, 'importCancel'])
                ->where('token', '[A-Za-z0-9]{40}')
                ->name('cancel');
        });

        Route::get('/{organizationalUnit}/edit', [OrganizationalUnitController::class, 'edit'])->name('edit');
        Route::put('/{organizationalUnit}', [OrganizationalUnitController::class, 'update'])->name('update');
        Route::patch('/{organizationalUnit}/toggle-active', [OrganizationalUnitController::class, 'toggleActive'])->name('toggle-active');
    });

Route::middleware(['auth', 'can:positions.manage'])
    ->prefix('settings/positions')
    ->name('settings.positions.')
    ->group(function () {
        Route::get('/', [PositionController::class, 'index'])->name('index');
        Route::get('/create', [PositionController::class, 'create'])->name('create');
        Route::post('/', [PositionController::class, 'store'])->name('store');
        Route::get('/{position}/edit', [PositionController::class, 'edit'])->name('edit');
        Route::put('/{position}', [PositionController::class, 'update'])->name('update');
        Route::patch('/{position}/toggle-active', [PositionController::class, 'toggleActive'])->name('toggle-active');
    });

Route::middleware(['auth', 'can:academic-ranks.manage'])
    ->prefix('settings/academic-ranks')
    ->name('settings.academic-ranks.')
    ->group(function () {
        Route::get('/', [AcademicRankController::class, 'index'])->name('index');
        Route::get('/create', [AcademicRankController::class, 'create'])->name('create');
        Route::post('/', [AcademicRankController::class, 'store'])->name('store');
        Route::get('/{academicRank}/edit', [AcademicRankController::class, 'edit'])->name('edit');
        Route::put('/{academicRank}', [AcademicRankController::class, 'update'])->name('update');
        Route::patch('/{academicRank}/toggle-active', [AcademicRankController::class, 'toggleActive'])->name('toggle-active');
    });

Route::middleware(['auth', 'can:personnel.manage'])
    ->prefix('settings/personnel')
    ->name('settings.personnel.')
    ->group(function () {
        Route::get('/', [PersonnelController::class, 'index'])->name('index');
        Route::get('/create', [PersonnelController::class, 'create'])->name('create');
        Route::post('/', [PersonnelController::class, 'store'])->name('store');
        Route::get('/{personnel}/photo', [PersonnelController::class, 'photo'])->name('photo');
        Route::get('/{personnel}/edit', [PersonnelController::class, 'edit'])->name('edit');
        Route::put('/{personnel}', [PersonnelController::class, 'update'])->name('update');
        Route::patch('/{personnel}/toggle-active', [PersonnelController::class, 'toggleActive'])->name('toggle-active');
    });

Route::middleware(['auth', 'can:academic-years.manage'])
    ->prefix('settings/academic-years')
    ->name('settings.academic-years.')
    ->group(function () {
        Route::get('/', [AcademicYearController::class, 'index'])->name('index');
        Route::get('/{academicYear}', [AcademicYearController::class, 'show'])->name('show');
        Route::patch('/{academicYear}', [AcademicYearController::class, 'update'])->name('update');
        Route::post('/{academicYear}/open', [AcademicYearController::class, 'open'])->name('open');
        Route::post('/{academicYear}/close', [AcademicYearController::class, 'close'])->name('close');
        Route::post('/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent'])->name('set-current');

        Route::post('/{academicYear}/historical-entry-windows', [HistoricalEntryWindowController::class, 'store'])
            ->middleware('can:historical-entry-windows.manage')
            ->name('historical-entry-windows.store');
        Route::patch('/{academicYear}/historical-entry-windows/{historicalEntryWindow}/cancel', [HistoricalEntryWindowController::class, 'cancel'])
            ->middleware('can:historical-entry-windows.manage')
            ->name('historical-entry-windows.cancel');
    });

Route::middleware(['auth', 'can:users.view'])
    ->prefix('settings/users')
    ->name('settings.users.')
    ->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])
            ->middleware('can:users.create')->name('create');
        Route::post('/', [UserController::class, 'store'])
            ->middleware('can:users.create')->name('store');
        Route::get('/{user}/permissions', [UserController::class, 'editPermissions'])
            ->middleware('can:users.update')->name('permissions.edit');
        Route::put('/{user}/permissions', [UserController::class, 'updatePermissions'])
            ->middleware('can:users.update')->name('permissions.update');
    });
