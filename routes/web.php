<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// 아직 만들지 않은 페이지. 이름만 먼저 잡아 둔다.
Route::get('/projects', fn () => abort(404))->name('projects.index');
Route::get('/projects/{slug}', fn () => abort(404))->name('projects.show');
Route::get('/career', fn () => abort(404))->name('career');
Route::get('/contact', fn () => abort(404))->name('contact');
