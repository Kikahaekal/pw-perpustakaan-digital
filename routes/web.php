<?php

use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookReaderController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\UserLoanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(
            auth()->user()->role === 'admin' ? 'admin.dashboard' : 'dashboard'
        );
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/books/{id}', [DashboardController::class, 'show'])->name('books.show');
    Route::get('/books/{buku}/read', [BookReaderController::class, 'show'])->name('books.read');
    Route::get('/books/{buku}/pdf', [BookReaderController::class, 'stream'])->name('books.pdf');
    Route::post('/books/{id}/favorite', [DashboardController::class, 'toggleFavorite'])->name('books.favorite');
    Route::post('/books/{id}/flag', [DashboardController::class, 'toggleFlag'])->name('books.flag');

    Route::get('/peminjaman', [UserLoanController::class, 'index'])->name('loans.index');
    Route::post('/books/{buku}/pinjam', [UserLoanController::class, 'store'])->name('loans.store');
    Route::post('/peminjaman/{peminjaman}/kembalikan', [UserLoanController::class, 'returnBook'])->name('loans.return');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('api')->name('api.')->group(function () {
        Route::apiResource('bukus', BukuController::class);
        Route::apiResource('kategoris', KategoriController::class);
        Route::apiResource('peminjamans', PeminjamanController::class);
    });
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports/loans', [AdminReportController::class, 'index'])->name('reports.loans');
    Route::get('/reports/loans/export/excel', [AdminReportController::class, 'exportExcel'])->name('reports.loans.excel');
    Route::get('/reports/loans/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.loans.pdf');
    Route::post('/books', [AdminBookController::class, 'store'])->name('books.store');
    Route::put('/books/{buku}', [AdminBookController::class, 'update'])->name('books.update');
    Route::delete('/books/{buku}', [AdminBookController::class, 'destroy'])->name('books.destroy');
});
