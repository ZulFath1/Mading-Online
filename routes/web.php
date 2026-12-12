<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SemesterController as AdminSemesterController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SsoController;
use Illuminate\Support\Facades\Route;

// Guest / Autentikasi (FR-01)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1,login')->name('login.store');
    Route::get('/auth/sso/redirect', [SsoController::class, 'redirect'])->name('sso.redirect');
    Route::get('/auth/sso/callback', [SsoController::class, 'callback'])->name('sso.callback');
});

// Terautentikasi & Akun Aktif
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Beranda, Kategori, Pencarian, Arsip (FR-03, FR-04, FR-05, FR-06, FR-08)
    Route::get('/', [PostController::class, 'index'])->name('home');
    Route::get('/postingan-saya', [PostController::class, 'myPosts'])->name('posts.mine');
    Route::get('/kategori/{slug}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/cari', [SearchController::class, 'index'])->name('search.index');
    Route::get('/cari/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1,search')->name('search.suggest');
    Route::get('/arsip', [ArchiveController::class, 'index'])->name('archive.index');
    Route::get('/arsip/{code}', [ArchiveController::class, 'show'])->name('archive.show');

    // CRUD Postingan & Lampiran Aman (FR-03)
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:10,1,posts')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');

    // Interaksi & Notifikasi (FR-09, FR-10)
    Route::post('/posts/{post}/like', [LikeController::class, 'toggle'])->middleware('throttle:30,1,likes')->name('posts.like');
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1,comments')->name('posts.comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1,reports')->name('reports.store');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Panel Moderasi — Dosen & Admin Prodi (FR-07)
    Route::middleware('role:dosen,admin')->group(function (): void {
        Route::get('/moderasi', [ModerationController::class, 'index'])->name('moderation.index');
        Route::post('/moderasi/{post}', [ModerationController::class, 'decide'])->name('moderation.decide');
    });

    // Panel Administrasi — Khusus Admin Prodi (FR-02, FR-04, FR-05, FR-07, FR-11)
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/export', [ExportController::class, 'csv'])->name('export');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/semesters', [AdminSemesterController::class, 'index'])->name('semesters.index');
        Route::post('/semesters', [AdminSemesterController::class, 'store'])->name('semesters.store');
        Route::post('/semesters/maintenance', [AdminSemesterController::class, 'runMaintenance'])->name('semesters.maintenance');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::patch('/reports/{report}', [AdminReportController::class, 'resolve'])->name('reports.resolve');
    });
});
