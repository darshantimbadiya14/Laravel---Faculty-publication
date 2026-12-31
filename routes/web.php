<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoiLookupController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\FacultyLoginController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\PublicationDocumentController;
use App\Http\Controllers\PublicationExportController;
use App\Http\Controllers\PublicationImportController;
use App\Http\Controllers\PublicationReviewController;
use App\Http\Controllers\PublicationTrashController;
use App\Http\Controllers\ResearchDashboardController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', ResearchDashboardController::class)->name('dashboard');

    // These come before the resource, otherwise "publications/trash" would be read as a publication id.
    Route::prefix('publications')->name('publications.')->group(function () {
        Route::get('export', [PublicationExportController::class, 'excel'])->name('export');
        Route::get('report', [PublicationExportController::class, 'report'])->name('report');
        Route::get('doi-lookup', DoiLookupController::class)->middleware('throttle:20,1')->name('doi-lookup');

        Route::get('import', [PublicationImportController::class, 'create'])->name('import');
        Route::post('import', [PublicationImportController::class, 'store'])->name('import.store');
        Route::get('import/template', [PublicationImportController::class, 'template'])->name('import.template');

        Route::get('trash', [PublicationTrashController::class, 'index'])->name('trash');
        Route::patch('trash/{publication}', [PublicationTrashController::class, 'restore'])->withTrashed()->name('restore');
        Route::delete('trash/{publication}', [PublicationTrashController::class, 'destroy'])->withTrashed()->name('force-delete');

        Route::get('{publication}/document', PublicationDocumentController::class)->name('document');
        Route::patch('{publication}/review', PublicationReviewController::class)->name('review');
    });

    Route::resource('publications', PublicationController::class);

    Route::put('faculties/{faculty}/login', FacultyLoginController::class)->name('faculties.login');
    Route::resource('faculties', FacultyController::class);

    Route::get('activity-logs', [ActivityLogController::class, 'index'])
        ->middleware(RoleMiddleware::class.':admin')
        ->name('logs.index');
});
