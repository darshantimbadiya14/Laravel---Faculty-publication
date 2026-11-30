<?php

use App\Http\Controllers\FacultyController;
use App\Http\Controllers\PublicationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/publications');

Route::resource('faculties', FacultyController::class);
Route::resource('publications', PublicationController::class);
