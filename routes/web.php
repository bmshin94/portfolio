<?php

use App\Http\Controllers\CareerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');

// 아직 만들지 않은 페이지. 이름만 먼저 잡아 둔다.
Route::get('/career', CareerController::class)->name('career');
Route::get('/contact', fn () => abort(404))->name('contact');
