<?php

use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentImportHistoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->prefix('students')->name('students.')->group(function () {
    Route::get('/', [StudentController::class, 'index'])->middleware('can:students.view')->name('index');
    Route::get('/export', [StudentController::class, 'export'])->middleware('can:students.export')->name('export');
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

    Route::get('/{student}', [StudentController::class, 'show'])->middleware('can:students.view')->name('show');
    Route::get('/{student}/edit', [StudentController::class, 'edit'])->middleware('can:students.manage')->name('edit');
    Route::put('/{student}', [StudentController::class, 'update'])->middleware('can:students.manage')->name('update');
    Route::patch('/{student}/status', [StudentController::class, 'toggleStatus'])->middleware('can:students.manage')->name('toggle-status');
    Route::post('/{student}/enrollments', [StudentEnrollmentController::class, 'store'])->middleware('can:students.manage')->name('enrollments.store');
});
