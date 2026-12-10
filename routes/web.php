<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ProjectImageController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/career', CareerController::class)->name('career');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'send'])->middleware('throttle:5,1')->name('contact.send');

// ── 관리 화면 (사이트 주인 전용) ──
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('login');
        Route::post('/login', [LoginController::class, 'login'])->name('admin.login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');

        Route::get('/', [AdminProjectController::class, 'index'])->name('admin.projects.index');
        Route::get('/projects/create', [AdminProjectController::class, 'create'])->name('admin.projects.create');
        Route::post('/projects', [AdminProjectController::class, 'store'])->name('admin.projects.store');
        Route::get('/projects/{project}/edit', [AdminProjectController::class, 'edit'])->name('admin.projects.edit');
        Route::put('/projects/{project}', [AdminProjectController::class, 'update'])->name('admin.projects.update');
        Route::get('/projects/{project}/delete', [AdminProjectController::class, 'delete'])->name('admin.projects.delete');
        Route::delete('/projects/{project}', [AdminProjectController::class, 'destroy'])->name('admin.projects.destroy');

        Route::post('/uploads', [ProjectImageController::class, 'storeTemporary'])->name('admin.uploads.store');
        Route::post('/projects/{project}/images', [ProjectImageController::class, 'store'])->name('admin.projects.images.store');
        Route::delete('/projects/{project}/images/{name}', [ProjectImageController::class, 'destroy'])->name('admin.projects.images.destroy');
    });
});
